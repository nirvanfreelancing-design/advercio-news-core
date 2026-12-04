# Changelog

All notable changes to VSK News Core are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

The release workflow copies the section matching the tag (for example `## [1.0.0]`) into the GitHub Release notes, so every release needs a section here.

## [Unreleased]

## [1.0.0] - Unreleased

First production version. Not yet tagged or released.

### Added
- Plugin foundation: namespaced autoloader, module bootstrap, activation, deactivation and opt-in uninstall.
- Database layer: `vsk_views_daily` and `vsk_views_total` tables, schema versioning and an idempotent migration runner.
- VSK News admin menu with a branded interface: dashboard cards, data tables, empty states, confirmation dialogs.
- Dashboard with live statistics, a 14-day views chart, trending, recently published and recently updated articles.
- Breaking News manager: CRUD, enable/disable, priority, drag-and-drop ordering, scheduling, article or external links, live preview, scrolling and static ticker.
- Featured News manager: search, multi-select, ordering, expiry, enable/disable, preview.
- Trending News: REST view beacon, duplicate prevention, rate limiting, bot/editor/preview exclusion, daily/weekly/monthly/all-time rankings, retention purge.
- Article metadata meta box with REST-registered post meta and automatic Devanagari reading time.
- Editorial labels taxonomy with colours, six default Hindi labels, Posts column and filter.
- Settings screen (Settings API) with nine sections, including database maintenance and update information.
- Gutenberg blocks: Breaking News, Featured News, Trending News, Latest News, Category News.
- Shortcodes: `[vsk_breaking_news]`, `[vsk_featured_news]`, `[vsk_trending_news]`, `[vsk_latest_news]`, `[vsk_category_news]`.
- Template tags for themes and a public REST API.
- GitHub Releases updates through Plugin Update Checker 5.
- Tooling: Composer, PHPUnit + Brain Monkey, PHPCS (WordPress Coding Standards, PHPCompatibilityWP), PHPStan, GitHub Actions test and release workflows, production ZIP builder.
