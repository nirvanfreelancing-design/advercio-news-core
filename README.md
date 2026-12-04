# Advercio News Core

Editorial news-management plugin for WordPress news portals, built first for the **VSK Awadh** Hindi news portal ([vskawadh.com](https://vskawadh.com)).
It is theme-independent: the future VSK Awadh theme (or any theme) consumes its blocks, shortcodes and template tags.

| | |
|---|---|
| Version | 1.0.0 |
| Requires | WordPress 6.2+, PHP 7.4+ (MySQL 5.7+/MariaDB 10.3+) |
| Licence | GPL-2.0-or-later (pending owner confirmation, see below) |
| Updates | GitHub Releases → WordPress Updates screen |

## Features

| Module | What it does |
|---|---|
| **Dashboard** | Published / breaking / featured counts; total, today, 7-day and 30-day views; 14-day chart; trending, recently published and recently updated articles; quick actions. |
| **Breaking News** | Add, edit, delete, enable/disable headlines; priority + drag-and-drop order; start/end schedule; link to an article or an external URL; live preview; scrolling or static ticker. Ticking "Breaking news" on an article creates a linked headline automatically. |
| **Featured News** | Search and multi-select articles; drag-and-drop order; per-article expiry; enable/disable without losing position; preview. |
| **Trending News** | View tracking through a cache-friendly REST beacon; duplicate prevention; rate limiting; bot and editor/preview exclusion; daily, weekly, monthly and all-time rankings. |
| **Article metadata** | Subtitle, reporter, editor, image caption, image credit, reading time (auto for Devanagari), editorial priority, featured/breaking status, editorial label, update note. Uses the normal editor; works in the block editor and the classic editor. |
| **Editorial labels** | Taxonomy `advercio_label` with colours. Defaults: विशेष समाचार, बड़ी खबर, एक्सक्लूसिव, विश्लेषण, महत्वपूर्ण, संपादकीय. Column + filter on the Posts screen. |
| **Settings** | General, Breaking, Featured, Trending, Metadata, Labels, Display, Database maintenance, Plugin updates. |

### Blocks (category "Advercio News")

`advercio-news-core/breaking-news`, `featured-news`, `trending-news`, `latest-news`, `category-news`. All are dynamic and rendered on the server, with inspector controls for article count, category, layout (grid/list/hero), columns, image, excerpt, date, label and category visibility.

### Shortcodes

```text
[advercio_breaking_news mode="scroll|static" title="ब्रेकिंग न्यूज़" count="10" speed="50" interval="5"]
[advercio_featured_news count="6" layout="grid|list|hero" columns="3" category="12"]
[advercio_trending_news period="day|week|month|all" count="5" show_rank="1" show_views="1"]
[advercio_latest_news count="6" category="rajniti" offset="0"]
[advercio_category_news category="12" count="4" title="राजनीति"]
```

Shared attributes: `show_image`, `show_excerpt`, `show_date`, `show_label`, `show_category`, `image_size`, `class`. `category` accepts an ID or a slug.

### Template tags (for themes)

```php
if ( function_exists( 'advercio_news_core_get_meta' ) ) {
	echo esc_html( advercio_news_core_get_meta( 'subtitle' ) );      // subtitle, reporter, editor, image_caption, image_credit, update_note
	echo (int) advercio_news_core_reading_time();                     // minutes
	echo wp_kses_post( advercio_news_core_label_badge() );            // coloured label badge
	advercio_news_core_breaking_ticker();                             // prints the ticker (e.g. in header.php)
	advercio_news_core_get_views(); advercio_news_core_is_featured(); advercio_news_core_is_breaking(); advercio_news_core_get_label();
}
```

### REST API (`/wp-json/advercio-news-core/v1`)

| Method | Route | Access |
|---|---|---|
| POST | `/views/{id}` | Public; validated, de-duplicated, rate-limited |
| GET | `/breaking` | Public |
| GET | `/trending?period=&count=&category=` | Public |
| POST | `/breaking/order`, `/featured/order` | Editors (`edit_others_posts`) |
| GET | `/posts/search?search=` | Authors and above (`edit_posts`) |

### Hooks

Filters: `advercio_news_core_editor_capability`, `advercio_news_core_admin_capability`, `advercio_news_core_breaking_items`, `advercio_news_core_bot_pattern`, `advercio_news_core_client_ip`, `advercio_news_core_update_repository`.
Actions: `advercio_news_core_loaded`, `advercio_news_core_migrated`, `advercio_news_core_view_recorded`, `advercio_news_core_breaking_changed`, `advercio_news_core_featured_changed`.

## Installation

1. Download **`advercio-news-core.zip`** from [GitHub Releases](https://github.com/nirvanfreelancing-design/advercio-news-core/releases). Do not use "Source code (zip)": it lacks the bundled `vendor/` folder.
2. WordPress → Plugins → Add New → Upload Plugin → choose the ZIP → Install → Activate.
3. Open **Advercio News** in the admin menu.

Updates then appear under Dashboard → Updates like any other plugin. See [docs/RELEASING.md](docs/RELEASING.md) for updating, releasing and rolling back.

## Development

```bash
composer install          # dev tools: PHPUnit, PHPCS/WPCS, PHPCompatibility, PHPStan
composer lint             # php -l on every file
composer phpcs            # WordPress Coding Standards + PHP 7.4+ compatibility
composer phpstan          # static analysis (level 5, WordPress stubs)
composer test             # PHPUnit unit tests (Brain Monkey WordPress doubles)
bin/build-zip.sh          # production ZIP in build/advercio-news-core.zip
```

The unit tests use test doubles. They do **not** replace testing in real WordPress. Use `tests/integration/` on a throwaway site and follow [docs/STAGING-CHECKLIST.md](docs/STAGING-CHECKLIST.md) before every production release.

### Project layout

```
advercio-news-core.php        Bootstrap (constants, autoloader, hooks)
uninstall.php            Opt-in data removal
includes/                One class per module (Advercio\NewsCore namespace, class-*.php files)
admin/{css,js,views}/    Admin UI
assets/{css,js}/         Front-end styles, ticker, view beacon
blocks/                  block.json per block + editor.js (no build step)
tests/Unit/              PHPUnit unit tests
tests/integration/       Scripts for a real (throwaway) WordPress
docs/                    Architecture, view tracking, staging, releasing
.github/workflows/       tests.yml, release.yml
```

More: [Architecture and database](docs/ARCHITECTURE.md) · [View tracking](docs/VIEW-TRACKING.md) · [Staging checklist](docs/STAGING-CHECKLIST.md) · [Releasing, updates and rollback](docs/RELEASING.md) · [Contributing](CONTRIBUTING.md) · [Changelog](CHANGELOG.md)

## Licence

The plugin headers declare **GPL-2.0-or-later**, the licence WordPress expects for plugins (the bundled Plugin Update Checker is MIT, which is compatible). A `LICENSE` file will be added once the licence is confirmed.
