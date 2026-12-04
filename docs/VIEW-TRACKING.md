# View tracking: how it works and its limitations

## Flow

1. On a single published article, `assets/js/views.js` is loaded, except for previews, for users who can edit the article, and when tracking is disabled.
2. Once the page is visible, the script sends `POST /wp-json/advercio-news-core/v1/views/{id}`. It skips the request if this browser already counted this article within the dedupe window (stored in `localStorage`).
3. The server (`Trending_News::track()`):
   - rejects anything that is not a published, non-password-protected `post` (HTTP 404);
   - excludes bots by user agent, and users who can edit the article;
   - builds an **anonymous fingerprint**: an HMAC-SHA256 of IP + user agent (or user ID when logged in), keyed with the site's `NONCE_SALT` and the current date, truncated to 32 hex characters;
   - de-duplicates: one count per fingerprint per article per dedupe window (default 30 minutes);
   - rate-limits: at most N counted views per fingerprint per hour (default 60; HTTP 429 beyond that);
   - records the view with two primary-key upserts (daily row + all-time row).
4. Rankings are aggregated by SQL over the requested date range and cached (default 10 minutes).

Because counting happens in the browser, it keeps working behind page caches (WP Super Cache, LiteSpeed, Cloudflare APO, and so on).

## Privacy

- Raw IP addresses and user agents are never written to the database.
- The fingerprint changes every day and cannot be reversed without the site secret.
- Dedupe and rate-limit keys expire automatically.
- The browser stores only `advercio_v_{postId}` → timestamp in `localStorage`, no personal data.

The site's privacy policy should still mention anonymous view counting.

## Database load

- Each **counted** view costs 2 single-row `INSERT … ON DUPLICATE KEY UPDATE` writes on primary keys.
- **Without a persistent object cache**, dedupe and rate limiting use transients, so each new view adds about 2–3 small writes to `wp_options`. These rows are not autoloaded and expire on their own (WordPress deletes expired transients daily).
- **With Redis or Memcached** (recommended for production), dedupe and rate limiting are atomic in-memory operations with no extra database writes.

## Known limitations

- **These are counts of page views, not unique visitors.** One person on two devices or browsers counts twice. Several people behind one NAT or office IP with the same browser version can be de-duplicated into one view within the window.
- **Visitors with JavaScript disabled or blocked**, and requests from link-preview bots, are not counted.
- **Bot detection is by user agent** and is best-effort. Headless browsers are excluded on purpose. Customise with the `advercio_news_core_bot_pattern` filter.
- **Behind a reverse proxy or CDN**, `REMOTE_ADDR` is the proxy's IP, so all visitors share one IP. The user agent still separates them, but dedupe becomes coarser and the rate limit is shared. Fix this with the `advercio_news_core_client_ip` filter, only for a trusted proxy header:
  ```php
  add_filter( 'advercio_news_core_client_ip', function ( $ip ) {
      // Only if the site is really behind Cloudflare.
      return isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : $ip;
  } );
  ```
- **The public endpoint can be called directly.** Dedupe and rate limits bound the inflation one client can cause. A distributed attacker with many IPs could still inflate counts, so treat the rankings as editorial guidance, not audited metrics.
- **Transient races**: without an object cache, two simultaneous requests from the same visitor can occasionally both be counted.
- **Day boundaries** use the site timezone (Settings → General). Changing the timezone does not rewrite past rows.
- **Retention**: daily rows older than the retention setting (default 400 days) are purged daily. All-time totals are kept.
- Rankings and dashboard stats are cached, so new views can take up to the cache time to show.
