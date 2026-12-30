# Phase 0 - scaffold the plugin's docker stack

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

### Phase 0: Scaffold the plugin's docker stack

Before any test work, run the bootstrap script to copy the per-plugin
docker stack into the plugin repository. The script is deterministic —
no prompts, no LLM inference. It resolves `PLUGIN_ID` from
`composer.json`, `manifest.xml`, or the directory name, infers the Elgg
major version from the `elgg/elgg` composer constraint, and writes
every file from `templates/<elggN>/` into `<plugin>/docker/`.

```bash
# From inside the plugin directory:
$SKILL/bin/scaffold-docker.sh

# Or from anywhere:
$SKILL/bin/scaffold-docker.sh --plugin-dir=/abs/path/to/plugin

# Pin the version explicitly if composer.json is ambiguous:
$SKILL/bin/scaffold-docker.sh --elgg-version=elgg4
```

The script writes:

    <plugin>/docker/Dockerfile
    <plugin>/docker/docker-compose.yml
    <plugin>/docker/elgg-install.sh       (chmod +x)
    <plugin>/docker/elgg-composer.json
    <plugin>/docker/index.php
    <plugin>/docker/.env.example
    <plugin>/docker/.env                  (PLUGIN_ID filled in)
    <plugin>/DEVELOPMENT.md               (if missing)
    <plugin>/.gitignore                   (ensures docker/.env + test-runner artifacts)

Existing files are left alone unless `--force` is passed. After the
scaffold runs, every subsequent command — `docker compose -f
docker/docker-compose.yml ...` — touches only files inside the plugin
repo and never reaches into the skill directory.
