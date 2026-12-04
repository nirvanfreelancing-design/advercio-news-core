# Installing, updating, releasing and rolling back

## How updates reach WordPress

`includes/class-updater.php` uses [Plugin Update Checker 5](https://github.com/YahnisElsts/plugin-update-checker) (bundled in `vendor/` inside the release ZIP):

- It checks `https://github.com/nirvanfreelancing-design/advercio-news-core` for the **latest stable GitHub Release**. Drafts and pre-releases are ignored.
- It **requires** the release asset named exactly `advercio-news-core.zip` (built by `release.yml`, root folder `advercio-news-core/`). GitHub's automatic "Source code" archives are never used, because their folder name and missing `vendor/` would break the plugin.
- The release version comes from the tag (`v1.2.3` → `1.2.3`). WordPress offers the update when it is newer than the installed `Version:` header.
- No token is bundled, so **the repository must be public** for updates to work. With a private repository, the update check fails quietly and no update is offered.
- Works with one-click updates, Dashboard → Updates, and WordPress auto-updates (enable it per plugin on the Plugins screen).
- Updates replace plugin files only. Database data is untouched, and pending migrations run on the next request.

The repository URL can be changed with the `advercio_news_core_update_repository` filter. Update checks can be turned off in Settings → Plugin Updates.

## First installation

1. Open the repository's Releases page and download `advercio-news-core.zip` (not "Source code").
2. WordPress → Plugins → Add New → Upload Plugin → Install → Activate.
3. Optionally verify the download: `sha256sum advercio-news-core.zip` should match `advercio-news-core.zip.sha256` from the release.

## Release process (maintainers)

Releases are never automatic: one only happens when a maintainer pushes a `vX.Y.Z` tag.

1. On `development`: finish the changes; CI is green.
2. Bump the version in **three** places (CI fails if they differ):
   - `advercio-news-core.php` header `Version:` and `ADVERCIO_NEWS_CORE_VERSION`;
   - `readme.txt` `Stable tag:`.
   If the schema changed, bump `ADVERCIO_NEWS_CORE_DB_VERSION` and add the migration.
3. `CHANGELOG.md`: move the `[Unreleased]` items into `## [X.Y.Z] - YYYY-MM-DD`.
4. Complete [STAGING-CHECKLIST.md](STAGING-CHECKLIST.md) using the ZIP artifact from the CI "Build ZIP" job.
5. Open a PR `development` → `main`, review, merge.
6. Tag the merge commit on `main` and push the tag:
   ```bash
   git checkout main && git pull
   git tag -a v1.0.0 -m "Advercio News Core 1.0.0"
   git push origin v1.0.0
   ```
7. `release.yml` then: checks the tag format and that it matches the version strings and changelog → checks the commit is on `main` → runs the full test workflow → builds the ZIP → publishes the GitHub Release with notes from `CHANGELOG.md`, the ZIP and a SHA-256 checksum.
8. Optional approval gate: in GitHub → Settings → Environments → `release`, add required reviewers. The publish step then waits for approval.

Pre-release testing: build the ZIP from the CI artifact or with `bin/build-zip.sh`. Do not publish pre-release tags. They are deliberately not matched by the workflow.

## Rollback

Plugin data is never deleted by updates or deactivation, so rolling back the code is safe as long as no migration has made an incompatible schema change. Migrations are additive by policy, so older code ignores new columns or options.

1. **Back up first** (files + database).
2. Download the previous release's `advercio-news-core.zip` from GitHub Releases.
3. Either:
   - WordPress 5.5+: Plugins → Add New → Upload Plugin → choose the older ZIP → **"Replace current with uploaded"** (WordPress shows a downgrade warning; confirm); or
   - via SFTP: rename `wp-content/plugins/advercio-news-core` to `advercio-news-core-bad`, upload and extract the older ZIP to `wp-content/plugins/advercio-news-core`, then delete the renamed folder after checking the site.
4. To stop the newer version from being re-installed automatically, temporarily disable auto-updates for Advercio News Core, or untick Settings → Plugin Updates.
5. If a broken release is already public, publish a fixed patch release (for example `1.0.2`) rather than deleting the bad release. Sites update forward to the fix.
6. If a migration has to be reversed (should not happen when the rules are followed), restore the database backup taken in step 1.

## Building locally

```bash
composer install
bin/build-zip.sh          # → build/advercio-news-core.zip
bin/check-version.sh v1.0.0
```
