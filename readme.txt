=== Advercio News Core ===
Contributors: advercio
Tags: news, breaking news, featured posts, trending, editorial
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Editorial news management for WordPress news sites: breaking news ticker, featured news, trending news, article metadata, editorial labels and Gutenberg blocks.

== Description ==

Advercio News Core is an editorial engine for WordPress news portals, built first for the VSK Awadh Hindi news portal. It works with any theme.

* **Dashboard**: published, breaking, featured and view statistics, trending and recent articles.
* **Breaking News**: headlines with scheduling, priority, drag-and-drop order, article or external links, scrolling or static ticker.
* **Featured News**: pick, order, disable and expire featured articles.
* **Trending News**: privacy-friendly view tracking with de-duplication, rate limiting and daily, weekly, monthly and all-time rankings.
* **Article metadata**: subtitle, reporter, editor, image caption and credit, reading time, priority, update note.
* **Editorial labels**: विशेष समाचार, बड़ी खबर, एक्सक्लूसिव, विश्लेषण, महत्वपूर्ण, संपादकीय, plus your own with custom colours.
* **Blocks**: Advercio Breaking News, Featured News, Trending News, Latest News, Category News.
* **Shortcodes**: `[advercio_breaking_news]`, `[advercio_featured_news]`, `[advercio_trending_news]`, `[advercio_latest_news]`, `[advercio_category_news]`.
* **Updates** from GitHub Releases through the WordPress Updates screen.

== Installation ==

1. Download `advercio-news-core.zip` from the GitHub Releases page (not "Source code").
2. In WordPress go to Plugins → Add New → Upload Plugin, choose the ZIP and activate.
3. Open **Advercio News** in the admin menu.

== Frequently Asked Questions ==

= Is my data deleted when I deactivate or update the plugin? =

No. Deactivation and updates never delete data. Data is removed only when the plugin is deleted AND "Delete all Advercio News Core data" is enabled in Settings → Database Maintenance.

= Do view counts work with page caching? =

Yes. Views are recorded by a small script calling the REST API after the page loads, so cached pages are still counted.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
