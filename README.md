# VSK News Core

Editorial news-management plugin for the **VSK Awadh** Hindi news portal ([vskawadh.com](https://vskawadh.com)).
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
| **Editorial labels** | Taxonomy `vsk_label` with colours. Defaults: विशेष समाचार, बड़ी खबर, एक्सक्लूसिव, विश्लेषण, महत्वपूर्ण, संपादकीय. Column + filter on the Posts screen. |
| **Settings** | General, Breaking, Featured, Trending, Metadata, Labels, Display, Database maintenance, Plugin updates. |

### Blocks (category "VSK News")

`vsk-news-core/breaking-news`, `featured-news`, `trending-news`, `latest-news`, `category-news`. All are dynamic and rendered on the server, with inspector controls for article count, category, layout (grid/list/hero), columns, image, excerpt, date, label and category visibility.

### Shortcodes

```text
[vsk_breaking_news mode="scroll|static" title="ब्रेकिंग न्यूज़" count="10" speed="50" interval="5"]
[vsk_featured_news count="6" layout="grid|list|hero" columns="3" category="12"]
[vsk_trending_news period="day|week|month|all" count="5" show_rank="1" show_views="1"]
[vsk_latest_news count="6" category="rajniti" offset="0"]
[vsk_category_news category="12" count="4" title="राजनीति"]
```

Shared attributes: `show_image`, `show_excerpt`, `show_date`, `show_label`, `show_category`, `image_size`, `class`. `category` accepts an ID or a slug.

### Template tags (for themes)

```php
if ( function_exists( 'vsk_news_core_get_meta' ) ) {
	echo esc_html( vsk_news_core_get_meta( 'subtitle' ) );      // subtitle, reporter, editor, image_caption, image_credit, update_note
	echo (int) vsk_news_core_reading_time();                     // minutes
	echo wp_kses_post( vsk_news_core_label_badge() );            // coloured label badge
	vsk_news_core_breaking_ticker();                             // prints the ticker (e.g. in header.php)
	vsk_news_core_get_views(); vsk_news_core_is_featured(); vsk_news_core_is_breaking(); vsk_news_core_get_label();
}
```

### REST API (`/wp-json/vsk-news-core/v1`)

| Method | Route | Access |
|---|---|---|
| POST | `/views/{id}` | Public; validated, de-duplicated, rate-limited |
| GET | `/breaking` | Public |
| GET | `/trending?period=&count=&category=` | Public |
| POST | `/breaking/order`, `/featured/order` | Editors (`edit_others_posts`) |
| GET | `/posts/search?search=` | Authors and above (`edit_posts`) |

### Hooks

Filters: `vsk_news_core_editor_capability`, `vsk_news_core_admin_capability`, `vsk_news_core_breaking_items`, `vsk_news_core_bot_pattern`, `vsk_news_core_client_ip`, `vsk_news_core_update_repository`.
Actions: `vsk_news_core_loaded`, `vsk_news_core_migrated`, `vsk_news_core_view_recorded`, `vsk_news_core_breaking_changed`, `vsk_news_core_featured_changed`.

## Installation

1. Download **`vsk-news-core.zip`** from [GitHub Releases](https://github.com/nirvanfreelancing-design/vsk-news-core/releases). Do not use "Source code (zip)": it lacks the bundled `vendor/` folder.
2. WordPress → Plugins → Add New → Upload Plugin → choose the ZIP → Install → Activate.
3. Open **VSK News** in the admin menu.

Updates then appear under Dashboard → Updates like any other plugin. See [docs/RELEASING.md](docs/RELEASING.md) for updating, releasing and rolling back.

## Development

```bash
composer install          # dev tools: PHPUnit, PHPCS/WPCS, PHPCompatibility, PHPStan
composer lint             # php -l on every file
composer phpcs            # WordPress Coding Standards + PHP 7.4+ compatibility
composer phpstan          # static analysis (level 5, WordPress stubs)
composer test             # PHPUnit unit tests (Brain Monkey WordPress doubles)
bin/build-zip.sh          # production ZIP in build/vsk-news-core.zip
```

The unit tests use test doubles. They do **not** replace testing in real WordPress. Use `tests/integration/` on a throwaway site and follow [docs/STAGING-CHECKLIST.md](docs/STAGING-CHECKLIST.md) before every production release.

### Project layout

```
vsk-news-core.php        Bootstrap (constants, autoloader, hooks)
uninstall.php            Opt-in data removal
includes/                One class per module (VSK\NewsCore namespace, class-*.php files)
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

The plugin headers declare **GPL-2.0-or-later**, the licence WordPress expects for plugins (the bundled Plugin Update Checker is MIT, which is compatible). A `LICENSE` file will be added once VSK Awadh confirms the licence.
