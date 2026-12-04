# Architecture, database and migrations

## Request lifecycle

1. `advercio-news-core.php` defines constants, checks PHP ≥ 7.4, loads `vendor/autoload.php` (if present), the class autoloader and `includes/functions.php`.
2. `plugins_loaded` → `Plugin::instance()` builds every module and calls its `register()`, which only adds hooks.
3. `init` (priority 1–6): updater, taxonomy, post type and meta registration. Priority 20: block registration and `Installer::maybe_upgrade()`.
4. Admin-only modules (`Admin`, `Dashboard`) are created only when `is_admin()`.

Settings are never read before `init`, so translations load correctly.

## Modules

| Class | File | Responsibility |
|---|---|---|
| `Plugin` | class-plugin.php | Boot, module registry, capability helpers |
| `Installer` | class-installer.php | Activation, deactivation, tables, migrations, default labels |
| `Settings` | class-settings.php | Schema-driven settings (one option), Settings API, sanitization |
| `Admin` | class-admin.php | Menu, assets, notices, settings screen, maintenance actions |
| `Dashboard` | class-dashboard.php | Statistics screen |
| `Breaking_News` | class-breaking-news.php | Headlines model, scheduling, admin CRUD handlers |
| `Featured_News` | class-featured-news.php | Featured model, ordering, expiry, admin handlers |
| `Trending_News` | class-trending-news.php | View recording, rankings, stats, purge |
| `View_Limiter` | class-view-limiter.php | Dedupe and rate limiting (object cache or transients) |
| `Article_Meta` | class-article-meta.php | Post meta registration, meta box, reading time |
| `News_Labels` | class-news-labels.php | `advercio_label` taxonomy, colours, admin column/filter |
| `Renderer` | class-renderer.php | Shared HTML for blocks and shortcodes (all escaping here) |
| `Blocks` / `Shortcodes` | class-blocks.php / class-shortcodes.php | Thin adapters to `Renderer` |
| `Rest_Api` | class-rest-api.php | `advercio-news-core/v1` routes |
| `Cron` | class-cron.php | Daily purge, hourly cache refresh |
| `Updater` | class-updater.php | Plugin Update Checker wiring |

## Data storage

Native WordPress storage is used wherever it fits. Custom tables are used only for view counts, which are high-volume, numeric and need aggregation.

| Data | Storage | Keys |
|---|---|---|
| Breaking headlines | Private post type `advercio_breaking` | `post_title` = headline, `menu_order` = priority; meta `_advercio_bn_url`, `_advercio_bn_post_id`, `_advercio_bn_start`, `_advercio_bn_end` (UTC timestamps), `_advercio_bn_enabled`, `_advercio_bn_source_post` |
| Featured state | Post meta on the article | `_advercio_featured` (`active`/`disabled`), `_advercio_featured_order`, `_advercio_featured_expiry` |
| Article metadata | Post meta (REST-registered, protected `_` keys) | `_advercio_subtitle`, `_advercio_reporter`, `_advercio_editor`, `_advercio_image_caption`, `_advercio_image_credit`, `_advercio_update_note`, `_advercio_reading_time`, `_advercio_reading_time_auto`, `_advercio_priority`, `_advercio_breaking` |
| Editorial labels | Taxonomy `advercio_label` | term meta `advercio_label_color` |
| Settings | Option `advercio_news_core_settings` (autoloaded array) | sections → fields, see `Settings::schema()` |
| Schema version | Options `advercio_news_core_db_version`, `advercio_news_core_version` | |
| Daily views | Table `{prefix}advercio_views_daily` | see below |
| All-time views | Table `{prefix}advercio_views_total` | see below |

### Custom tables

```sql
CREATE TABLE {prefix}advercio_views_daily (
  post_id   BIGINT UNSIGNED NOT NULL,
  view_date DATE NOT NULL,                 -- site timezone
  views     INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (post_id, view_date),        -- one row per article per day; upsert target
  KEY date_views (view_date, views)        -- period range scans for rankings and stats
);

CREATE TABLE {prefix}advercio_views_total (
  post_id     BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  views       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  last_viewed DATETIME NULL,               -- UTC
  KEY views (views)                        -- all-time ranking without a full sort
);
```

Sizing: about 1,000 articles read per day × 400 days of retention gives roughly 400k small rows in the daily table, which is comfortable for InnoDB. Rankings are cached, for 10 minutes by default.

## Migrations

- `ADVERCIO_NEWS_CORE_DB_VERSION` (main file) is the schema version the code expects.
- `Installer::maybe_upgrade()` runs on every request at `init:20` (one option read). If the stored version is older, it runs each pending entry of `Installer::migrations()` in order and records progress after each step. A 5-minute transient lock prevents concurrent runs.
- This also covers updates that do not fire the activation hook (one-click and automatic updates).
- `dbDelta()` only adds missing tables, columns and indexes. It never drops anything.

**Rules for new migrations** (also in CONTRIBUTING.md): idempotent, additive, no data destruction, bump the constant, add a test.

Current migrations:

| Version | Changes |
|---|---|
| 1.0.0 | Create both view tables; merge default settings (keeps existing values); seed the six default labels (skips existing ones, never overwrites edits). |

## Lifecycle and data safety

| Event | Effect |
|---|---|
| Activate | Create tables, add default settings if absent, schedule cron. |
| Update (any method) | Migrations run on the next request; nothing is deleted. |
| Deactivate | Unschedule cron only. All data is kept. |
| Delete (uninstall) | Unschedule cron. Data is removed **only** if Settings → Database Maintenance → "Delete all Advercio News Core data" is enabled. Articles and their content are never deleted; only `_advercio_*` meta, labels, headlines, tables and options are removed. Multisite: applied to each site. |

These behaviours were verified on WordPress 7.1.5 (SQLite) with `tests/integration/lifecycle.php`. Repeat on MySQL staging (see STAGING-CHECKLIST.md).

## Security model

| Action | Check |
|---|---|
| View dashboard, trending | `edit_posts` |
| Manage breaking, featured, labels; set featured/breaking on an article | `edit_others_posts` (filter `advercio_news_core_editor_capability`) |
| Settings, maintenance | `manage_options` (filter `advercio_news_core_admin_capability`) |
| Article meta fields | `edit_post` for that article |
| Admin-post handlers | Capability + `check_admin_referer()` nonce |
| REST writes | `permission_callback` + cookie nonce (`wp-api-fetch`) |
| Public REST view endpoint | No auth by design; post must be a published, non-password `post`; bots and editors excluded; dedupe + hourly rate limit |

Other measures:
- All SQL that takes values uses `$wpdb->prepare()`. Table names come from internal constants.
- All output is escaped in views and in `Renderer`.
- External URLs are limited to `http`/`https`. External ticker links get `rel="noopener noreferrer"`.
- Settings are re-validated when read, so values written outside the Settings API are still safe.
- Raw IP addresses are never stored (see VIEW-TRACKING.md).
- No file uploads or file writes. No credentials or tokens in the code.
