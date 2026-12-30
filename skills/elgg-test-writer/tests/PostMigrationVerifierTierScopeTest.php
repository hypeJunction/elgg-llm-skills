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
