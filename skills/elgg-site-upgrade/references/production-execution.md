# Part B: execute (production checklist)

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

# PART B: EXECUTE (production checklist)

Part B is deterministic on purpose. Production upgrades are high-stakes and
hard to reverse, so improvisation is the failure mode, not the feature. The
checklist below is strict: every step has a verification check, and if any
check fails you STOP and decide between fix-forward and rollback.

The only legitimate variation is the **deployment model**. A single-server
site runs the checklist top-to-bottom as written. A blue-green or rolling
deployment may move steps 2 (maintenance mode) and 3–5 (code + core +
upgrade) off the live nodes and into the idle ones, then swap. The *gates*
don't change — you still need backup, verified restore, code update, core
update, upgrade script, verification, cache flush, and post-upgrade
monitoring in that dependency order. What changes is where each step runs.

If you're not sure what deployment model applies, run the checklist as
written. For the blue-green model end-to-end — go/no-go gates, backup, chain
migrate, smoke, DNS flip, seconds-fast rollback, backup/restore round-trip
proof, and the guarded stale-plugin-entity prune — copy
`references/cutover-runbook.md` into the site repo and fill its placeholders.

## Pre-Flight

- [ ] All migration branches tested in Docker (Part A complete)
- [ ] Maintenance window scheduled
- [ ] Team notified
- [ ] Rollback plan documented

## Execution Checklist

### 1. BACKUP

- [ ] Database dump: `mysqldump -u root -p elgg > elgg_backup_$(date +%Y%m%d).sql`
- [ ] Data directory: `tar czf elgg_data_$(date +%Y%m%d).tar.gz /path/to/data/`
- [ ] Code snapshot: `git tag pre-upgrade-$(date +%Y%m%d)`
- [ ] **Verify backup is restorable** (test restore on a separate server)

### 2. ENABLE MAINTENANCE MODE

- [ ] Add to `settings.php`: `$CONFIG->elgg_maintenance_mode = true;`
- [ ] Or via admin UI: Admin → Settings → Advanced → Maintenance Mode

### 3. UPDATE PLUGIN CODE

- [ ] Merge migration branches for all plugins:
  ```bash
  # For each plugin with upstream repo
  cd ~/plugins-workspace/<plugin>
  git checkout migrate/elgg-{N}.x
  # Symlinks in mod/ already point here

  # For the project repo (custom plugins)
  cd <project>
  git merge migrate/elgg-{N}.x
  ```

### 4. UPDATE ELGG CORE

- [ ] `composer require elgg/elgg:~{N}.0`
- [ ] `composer update`
- [ ] Verify: `php vendor/bin/elgg-cli --version`

### 5. RUN UPGRADE

- [ ] Synchronous: `php vendor/bin/elgg-cli upgrade -v`
- [ ] Async: `php vendor/bin/elgg-cli upgrade async -v`
- [ ] Or web: visit `upgrade.php`, then `admin/upgrades`
- [ ] If stuck: `php vendor/bin/elgg-cli upgrade async -v --force`

### 6. VERIFY

- [ ] Site loads: `curl -sL https://your-site.com/ | grep '<title>'`
- [ ] Admin panel works: log in as admin, check plugins page
- [ ] Key features work: test critical user journeys
- [ ] No PHP errors in logs: `tail /var/log/elgg/error.log`
- [ ] Cron runs: `php vendor/bin/elgg-cli cron -v`

### 7. FLUSH CACHES

- [ ] `php vendor/bin/elgg-cli cache:clear`
- [ ] Or: Admin → Settings → Advanced → Flush Caches

### 8. DISABLE MAINTENANCE MODE

- [ ] Remove `$CONFIG->elgg_maintenance_mode` from settings.php
- [ ] Or via admin UI

### 9. POST-UPGRADE

- [ ] Monitor error logs for 24 hours
- [ ] Verify email notifications still work
- [ ] Verify cron jobs run successfully
- [ ] Update documentation

## Rollback Procedure

If the upgrade fails and cannot be fixed:

```bash
# 1. Restore database
mysql -u root -p elgg < elgg_backup_YYYYMMDD.sql

# 2. Restore code
git checkout pre-upgrade-YYYYMMDD
composer install

# 3. Restore data directory (if changed)
tar xzf elgg_data_YYYYMMDD.tar.gz -C /

# 4. Flush caches
rm -rf data/system_cache/* data/views_simplecache/*

# 5. Verify site works
curl -sL https://your-site.com/ | grep '<title>'
```

---


## Beads Formula

This workflow is available as a beads formula for structured task tracking:

```bash
# If using beads for issue tracking:
bd mol pour elgg-site-upgrade --var project=/path/to/project --var from=2.x --var to=3.x --var port=8380

# Or install the formula first:
cp formulas/elgg-site-upgrade.formula.json .beads/formulas/
```

The formula creates a hierarchy of issues with dependencies, ensuring each gate is verified before proceeding. The formula definition lives in `formulas/elgg-site-upgrade.formula.json`.

---

See [references/REFERENCE.md](references/REFERENCE.md) for version tables, troubleshooting, and migration learnings.
