<?php

declare(strict_types=1);

namespace ElggMigrate\Tests;

use ElggMigrate\PostMigrationVerifier;
use PHPUnit\Framework\TestCase;

/**
 * A detector must only fire from the tier where its pattern actually breaks.
 * Run against a branch that legitimately sits on an older tier, a rule that
 * ignores the target reports correct code as a violation and can never be
 * cleared — which makes every fleet-wide scan of the lower tiers useless.
 */
final class PostMigrationVerifierTierScopeTest extends TestCase
{
    private const LEGACY_HANDLERS = "<?php\n"
        . "function demo_menu(\$hook, \$type, \$return, \$params) {\n\treturn \$return;\n}\n"
        . "function demo_saved(\$event, \$type, \$object) {\n\treturn true;\n}\n";

    public function testLegacyHandlerSignatureIsValidOn3x(): void
    {
        $this->assertSame([], $this->legacySignatureViolations('3.x'));
    }

    public function testLegacyHandlerSignatureFlaggedFrom4x(): void
    {
        foreach (['4.x', '5.x', '6.x', '7.x'] as $target) {
            $this->assertNotEmpty($this->legacySignatureViolations($target), "not flagged at {$target}");
        }
    }

    public function testOwnDetectMimeTypeMethodIsNotTheRemovedCoreOne(): void
    {
        $own = "<?php\nnamespace Demo;\nclass Upload {\n\tpublic function detectMimeType() {\n\t\treturn 'x';\n\t}\n"
            . "\tpublic function type() {\n\t\treturn \$this->detectMimeType();\n\t}\n}\n";
        $inherited = "<?php\nnamespace Demo;\nclass Doc extends \\ElggFile {\n\tpublic function type() {\n\t\treturn \$this->detectMimeType();\n\t}\n}\n";
        $other = "<?php\n\$mime = \$file->detectMimeType();\n";

        $this->assertSame([], $this->removedMethodFiles(['classes/Demo/Upload.php' => $own]));
        $this->assertSame(
            ['classes/Demo/Doc.php', 'lib/other.php'],
            $this->removedMethodFiles(['classes/Demo/Doc.php' => $inherited, 'lib/other.php' => $other]),
        );
    }

    public function testPrivateSettingMethodsAreValidOn4xAndRemovedFrom5x(): void
    {
        $files = ['lib/a.php' => "<?php\n\$t = \$entity->getPrivateSetting('icontime');\n\$entity->setPrivateSetting('icontime', time());\n"];
        $this->assertSame([], $this->removedMethodFiles($files, '4.x'));
        $this->assertSame(['lib/a.php'], $this->removedMethodFiles($files, '5.x'));
        $this->assertSame(['lib/a.php'], $this->removedMethodFiles($files, '7.x'));

        $own = "<?php\nclass Store {\n\tpublic function getPrivateSetting(\$n) {\n\t\treturn 1;\n\t}\n\tpublic function x() {\n\t\treturn \$this->getPrivateSetting('a');\n\t}\n}\n";
        $this->assertSame([], $this->removedMethodFiles(['classes/Store.php' => $own], '7.x'));
    }

    /** @return array<int, string> files reported for the removed ElggFile::detectMimeType() */
    private function removedMethodFiles(array $files, string $target = '7.x'): array
    {
        $dir = sys_get_temp_dir() . '/elgg-migrate-tierscope-' . bin2hex(random_bytes(6));
        foreach ($files as $rel => $code) {
            @mkdir(dirname("$dir/$rel"), 0777, true);
            file_put_contents("$dir/$rel", $code);
        }
        try {
            $hits = array_filter(
                (new PostMigrationVerifier())->verify($dir, $target)->violations,
                fn($v) => $v->category === 'removed-method',
            );
            $out = array_values(array_unique(array_map(fn($v) => $v->file, $hits)));
            sort($out);
            return $out;
        } finally {
            exec('rm -rf ' . escapeshellarg($dir));
        }
    }

    /** @return array<int, \ElggMigrate\Violation> */
    private function legacySignatureViolations(string $target): array
    {
        $dir = sys_get_temp_dir() . '/elgg-migrate-tierscope-' . bin2hex(random_bytes(6));
        mkdir($dir, 0777, true);
        file_put_contents($dir . '/start.php', self::LEGACY_HANDLERS);
        try {
            return array_values(array_filter(
                (new PostMigrationVerifier())->verify($dir, $target)->violations,
                fn($v) => $v->category === 'legacy-handler-signature',
            ));
        } finally {
            unlink($dir . '/start.php');
            rmdir($dir);
        }
    }
}
