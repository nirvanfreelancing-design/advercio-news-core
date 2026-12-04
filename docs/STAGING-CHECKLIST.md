# Staging verification checklist

Unit tests (PHPUnit + Brain Monkey) check the plugin's logic in isolation. They do **not** prove the plugin works inside the real VSK Awadh site. Run this checklist on a **staging copy** of the live site (same PHP version, MySQL/MariaDB, theme, caching and security plugins) before every production release.

## What has already been verified, and where

| Verified | Environment |
|---|---|
| PHP syntax, WPCS, PHP 7.4+ compatibility, 45 unit tests | Local PHP 8.3 |
| PHPUnit on PHP 7.4–8.4, PHPStan, ZIP build | GitHub Actions (on first push) |
| Activation, migrations, labels, all modules, shortcodes, blocks, REST permissions, view counting, deactivate/reactivate/upgrade/uninstall data safety (48 + 7 checks) | Throwaway **WordPress 7.1.5 on SQLite**, PHP 8.3 |
| Admin screens load without PHP notices; forms, drag-and-drop, delete confirmations, block editor meta box save and block previews | Same site, headless Chromium |
| Smoke test (48 checks) and full lifecycle; tables created as InnoDB/utf8mb4 with the designed keys; re-running the schema changes nothing; Hindi text stored correctly | **MariaDB 10.11** (strict SQL mode) with WordPress 7.1.5 / PHP 8.3, WordPress 6.2.6 / PHP 8.3 and **WordPress 6.2.6 / PHP 7.4.33**; **MySQL 8.0.46** (default modes incl. ONLY_FULL_GROUP_BY) with WordPress 7.1.5 / PHP 8.3 |
| All admin screens, settings, breaking CRUD and drag-reorder, featured, labels, maintenance, block editor meta save, block previews, front end on desktop and mobile | MariaDB 10.11, WordPress 7.1.5 and 6.2.6, headless Chromium |
| View tracking over real HTTP: dedupe, bot exclusion, 404 for non-articles, rate limit (60 counted, then 429), 100 truly concurrent visitors counted exactly once each in one daily row | MariaDB 10.11, PHP built-in server with 8 workers |
| Performance at the documented size (400,000 daily rows): period rankings 1–8 ms, all-time 0.1 ms, dashboard sums about 4 ms, all on indexes; daily purge removed 29,000 rows in 181 ms | MariaDB 10.11 |

Observed limitation (documented in VIEW-TRACKING.md): without a persistent object cache, 20 simultaneous identical requests from one visitor counted 3 instead of 1. Browsers do not send such bursts because the script remembers counted views.

**Not verified yet (needs the real staging site)**: the real VSK Awadh theme, its caching/security plugins and CDN/proxy, MySQL 5.7 (MariaDB 10.11 and MySQL 8.0 were tested), multisite, a real update from GitHub Releases, and real visitor traffic.

## 1. Install

- [ ] Take a full backup (files + database) of staging.
- [ ] Upload `advercio-news-core.zip` from the GitHub Release through Plugins → Add New → Upload. Activate it.
- [ ] No PHP errors in `wp-content/debug.log` (enable `WP_DEBUG_LOG` on staging).
- [ ] Tables `wp_advercio_views_daily` and `wp_advercio_views_total` exist (Settings → Database Maintenance shows row counts).
- [ ] Six default labels exist with colours.

## 2. Breaking news

- [ ] Add a headline linked to an article, one with an external URL, one scheduled for tomorrow, and one disabled. Statuses show Live / Live / Scheduled / Disabled.
- [ ] Drag to reorder → "Order saved" → order persists after reload.
- [ ] Live preview matches the website. Test scroll and static modes, a custom label and custom colours.
- [ ] A scheduled headline appears after its start time and disappears after its end time (allow up to 1 hour for the cache).
- [ ] Ticking "Breaking news" on an article creates a "From article" headline; unticking disables it.
- [ ] Deleting asks for confirmation.
- [ ] `[advercio_breaking_news]` and the block render; the ticker pauses on hover; reduced-motion users get no animation.

## 3. Featured news

- [ ] Search, select several articles, "Add selected".
- [ ] Reorder, set an expiry in the past → status "Expired" and hidden on the site.
- [ ] Disable/enable keeps the position. "Remove" does not delete the article.
- [ ] Featured block/shortcode shows the same order.

## 4. Trending and views

- [ ] As a logged-out visitor (normal browser, private window), open an article → the views count rises by 1. Reload → no change (dedupe).
- [ ] As an editor, open an article → no count.
- [ ] Behind the production CDN/proxy, check that different visitors are counted separately (see the `advercio_news_core_client_ip` filter in VIEW-TRACKING.md).
- [ ] With the page cache enabled, cached pages are still counted (check the network tab for `POST …/views/{id}` → 200).
- [ ] Dashboard figures (today/week/month/total) are plausible; Trending screen filters by period and category.
- [ ] Security plugins/WAF do not block `POST /wp-json/advercio-news-core/v1/views/*`.

## 5. Article metadata and labels

- [ ] In the block editor, fill every Advercio Article Details field, save, reload → values persist.
- [ ] An empty reading time is auto-calculated; a manual value overrides it.
- [ ] A user with the Author role sees the meta box but cannot change featured/breaking status.
- [ ] Create, rename, recolour and delete a label; the Posts list label column and filter work.

## 6. Blocks and theme

- [ ] Insert all five blocks; inspector controls change the preview; publish; the front end matches.
- [ ] Test grid/list/hero layouts on mobile (≤ 390 px), tablet and desktop.
- [ ] With the VSK Awadh theme, check that styles do not clash. If the theme styles Advercio markup itself, disable "Load the plugin front-end stylesheet".

## 7. Settings and maintenance

- [ ] Change a value on each settings tab and save; other tabs keep their values.
- [ ] Clear caches, purge old history and repair tables all succeed. "Reset statistics" needs `RESET` typed.

## 8. Updates (do once before relying on one-click updates)

- [ ] The repository is **public** (required for token-less updates).
- [ ] Install release N on staging, publish release N+1 (or a test release), then Dashboard → Updates → "Check again" → the update is offered → update → data intact, version updated, Settings → Plugin Updates shows the new schema.
- [ ] Optionally enable auto-updates for the plugin and confirm the next release is applied.

## 9. Data safety

- [ ] Deactivate → reactivate: all headlines, featured items, metadata and views remain.
- [ ] Delete the plugin with "Delete all data" **off** → reinstall → data is still there.
- [ ] (Throwaway copy only) Delete with the option **on** → plugin data removed, articles intact.

## 10. Performance

- [ ] Query Monitor on the home page with all blocks: no slow (> 50 ms) Advercio queries; no duplicate queries in loops.
- [ ] With a persistent object cache, confirm no `advnc_` transient rows appear in `wp_options`.

Record the WordPress version, PHP version, database version, theme and result for each section in the release pull request.
