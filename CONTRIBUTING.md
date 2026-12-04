# Contributing to Advercio News Core

## Branches

| Branch | Purpose |
|---|---|
| `main` | Stable, released code only. Release tags are created from `main`. |
| `development` | Integration branch for the next release. |
| `feature/<topic>` | One feature or fix; open a pull request into `development`. |

Flow: `feature/*` → PR → `development` → (staging verified) → PR → `main` → tag `vX.Y.Z` → release workflow.

Never force-push `main` or `development`. Never commit secrets, `.env` files, database dumps or `vendor/`.

## Local setup

```bash
composer install
composer check      # lint + phpcs + phpstan + phpunit
```

On Windows, run the commands from Git Bash. `bin/build-zip.sh` needs bash, `tar`, `zip` and Composer.

## Coding rules

- WordPress Coding Standards (`composer phpcs` must pass; fix with `composer phpcbf`).
- PHP 7.4 compatible syntax: no union types, no `match`, no named arguments, no enums.
- Namespace `Advercio\NewsCore`; class `Foo_Bar` lives in `includes/class-foo-bar.php`.
- Global functions, hooks and options are prefixed `advercio_news_core_`; meta keys use `_advercio_`.
- **Security**: check capabilities, verify nonces (`check_admin_referer` / REST `permission_callback`), sanitize input on the way in, escape output on the way out, and use `$wpdb->prepare()` for every query that takes a value.
- **Text**: every user-facing string goes through `__()` / `esc_html__()` with the `advercio-news-core` text domain.
- Prefer WordPress APIs over new dependencies. Discuss any new Composer runtime dependency before adding it.

## Database changes

1. Add a migration method to `Installer::migrations()` keyed by the new schema version.
2. Make it idempotent and **non-destructive**: never drop or truncate editorial or view data.
3. Bump `ADVERCIO_NEWS_CORE_DB_VERSION` in `advercio-news-core.php`.
4. Add a unit test, and run `tests/integration/lifecycle.php` on a throwaway site.

## Tests

- Unit tests (`tests/Unit`) use Brain Monkey to stub WordPress. They test plugin logic only.
- Anything touching queries, hooks, the editor or rendering must also be checked in real WordPress (`tests/integration/` and [docs/STAGING-CHECKLIST.md](docs/STAGING-CHECKLIST.md)).

## Changelog and versions

Add every user-visible change under `## [Unreleased]` in `CHANGELOG.md`. Versioning follows SemVer:
- patch (1.0.x): fixes only;
- minor (1.x.0): backwards-compatible features, which may include additive migrations;
- major (x.0.0): breaking changes to blocks, shortcodes, hooks or template tags.

Release steps are in [docs/RELEASING.md](docs/RELEASING.md).
