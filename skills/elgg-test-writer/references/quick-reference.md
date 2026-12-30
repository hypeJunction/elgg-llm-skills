# Quick reference and what to test

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## Quick Reference

| Elgg | Unit Base | Integration Base | Session API |
|------|-----------|-----------------|-------------|
| 2.x | `PHPUnit\Framework\TestCase` | Custom bootstrap | N/A |
| 3.x | `\Elgg\UnitTestCase` | `\Elgg\IntegrationTestCase` | `elgg_get_session()->setLoggedInUser()` |
| 4.x | `\Elgg\UnitTestCase` | `\Elgg\IntegrationTestCase` | `elgg_get_session()->setLoggedInUser()` |
| 5.x+ | `\Elgg\UnitTestCase` | `\Elgg\IntegrationTestCase` | `_elgg_services()->session_manager->setLoggedInUser()` |

### What to test

| Category | Source | PHPUnit | Playwright |
|----------|--------|---------|------------|
| Entity types | `elgg-plugin.php`, `activate.php` | CRUD lifecycle, class mapping | — |
| Actions | `actions/` directory | Input validation, side effects, permissions | Form submit → assert DB state |
| Routes | route registrations | URL resolution, response codes | Navigate → assert page renders |
| Hooks/Events | handler registrations | Handler execution, return values | — |
| Views | `views/` directory | Render without errors | Assert UI elements visible |
| Permissions | permission hooks | Owner can edit, non-owner cannot | Login as different users, assert access |
| Forms | form views + actions | — | Fill form, submit, assert UI + DB |
| Listings | list views | — | Navigate, assert items, pagination |
| Modals/Widgets | JS-driven UI | — | Trigger, assert appear/function |
| Admin pages | `views/default/admin/` | — | Navigate, assert renders |
| AJAX | async actions | — | Trigger action, assert UI update + DB |

---
