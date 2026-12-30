# Skill layout

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Skill layout (no shared docker stack)

This skill does not ship its own docker infrastructure. It assumes the
plugin under test already has a per-plugin test stack at
`<plugin>/docker/docker-compose.yml` — scaffolded by the
`elgg-test-writer` skill (which copies templates into the plugin repo).

Every docker command below is run **from the plugin root** and
references `docker/docker-compose.yml` relative to that root. If the
plugin does not yet have a `docker/` directory, run the deterministic
bootstrap script from the `elgg-test-writer` skill first:

```bash
<path-to-elgg-test-writer>/bin/scaffold-docker.sh
```

The script infers `PLUGIN_ID` and the Elgg major version from the
plugin's `composer.json` and writes the full docker stack under
`<plugin>/docker/`. See the `elgg-test-writer` SKILL.md for details.

Each plugin ends up with its own isolated stack (own containers,
volumes, network, and ports scoped to `${PLUGIN_ID}-elgg{N}`) — nothing
is shared between plugins, and this skill never touches anything
outside the plugin repository.
