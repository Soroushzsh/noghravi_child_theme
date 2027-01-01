# Release operations — Flatsome child on cPanel

This is an advisory checklist, not an execution record or production approval.
RC15 is for protected staging only. Follow the [search retest](rc15-staging.md),
use the [candidate acceptance matrix](rc14-staging.md)
and repeat [the sidebar tests](rc13-staging.md).

## Before touching staging

- [ ] Record the environment, candidate version, source commit, private ZIP
  SHA-256, installed baseline, and WordPress/PHP/Flatsome/WooCommerce/YITH and
  companion versions. Verify the cPanel document root targets staging, not
  production. Install only the privately packaged child, not the source ZIP;
  leave the parent, plugins, widgets and content in place. Do not reimport the demo.
- [ ] Require access protection **and** noindex. Use a separate database,
  isolated cache namespace and synthetic users/products. Disable real payments,
  email/SMS, fulfillment webhooks and live analytics. Do not submit orders on
  shared staging; if checkout acceptance requires test orders, use a separately
  approved isolated copy with sandbox providers and synthetic data.
- [ ] Verify a private, timestamped backup of the installed child (including local
  edits), affected settings and database. Confirm restore access and rehearse
  restoring the previous child and only affected settings on an isolated copy.
  Record the backup and rehearsal status before approval.

## Evidence to collect

- [ ] Test mobile and desktop home, catalog/filter, product, wishlist, cart,
  checkout, and sign-in/account flows. Check totals, cart persistence across
  sign-in, and expected status/assets. Verify cart, checkout, account, wishlist
  and WooCommerce session/AJAX responses bypass shared page/CDN caching.
  With caches enabled, use a guest and two synthetic accounts in separate
  browser profiles; compare carts, wishlists and account content, then verify
  refresh and Back after logout reveal no private data. Check cache status and
  response behavior, not headers alone.
- [ ] Compare the installed baseline and RC15 on the same staging stack,
  routes, test data, device/network profile and cache settings. Measure cold
  (fresh browser and controlled staging cache state) and warm repeat visits
  separately, including the cart and checkout. Keep session bypass in both
  cases. Capture sample count, median/p75 TTFB and LCP, cache status, and a
  sanitized waterfall. Correlate slow TTFB with cPanel CPU, memory, I/O and
  entry-process limits, PHP errors and available DB timings; for slow LCP after
  the response starts, inspect the LCP asset, request priority and render blockers.
  Do not purge production caches or enable public debug output for diagnosis.
- [ ] **Open release blocker:** Cold performance is unresolved. Prior RC12
  Woo Cart block observations were TTFB **>3 s** and cold LCP **7–12 s**;
  one RC13 sample was 3.76 s TTFB and 10.62 s LCP. On installed RC14 three
  instrumented guest pairs measured cold LCP 5.91–19.27 s and repeat LCP
  1.59–3.76 s. These are not field percentiles or proof of a regression.
  Reproduce the prior setup where feasible and
  also test the intended cart configuration. Record the difference explicitly;
  warm results do not close the blocker. Agree cold budgets before testing.
- [ ] Record each check as **Pass / Fail / Blocked / Not applicable**, with
  timestamp, environment, exact build, expected/observed result and evidence.
  Include baseline and candidate 5xx rate, p95 request latency, checkout
  failures, PHP fatal counts, and available cPanel resource headroom. Mark
  unavailable signals; keep logs and traces private and redact secrets and
  customer data from shared evidence.

## Approval, incident response and rollback

- [ ] Before any live change, the release owner must separately approve the
  exact ZIP/hash, window, test evidence, verified backup, rollback owner and
  agreed thresholds. A passing fixture or staging result is not approval.
  RC15 has no production approval.
- [ ] Proposed rollout stop thresholds for owner sign-off: **any** cross-user
  data exposure, checkout outage, incorrect total or duplicate order; **two
  consecutive** failed storefront/cart probes one minute apart; or **5xx >1%**
  over five minutes (at least 100 requests). At low traffic, use the probe rule
  and investigate new PHP fatals or cPanel limit faults immediately. Stop the
  rollout, notify the owner and preserve sanitized evidence.
- [ ] For an authorized rollback, restore the previous child and only the
  affected settings or content revisions; invalidate affected assets and page
  caches without flushing sessions. Recheck storefront, sign-in, cart and
  checkout, and confirm error and latency recovery. **Never restore a stale
  full database for a theme rollback.** Preserve orders, payments, stock and
  customer updates. If data recovery is needed, escalate for a separately
  approved recovery plan that reconciles intervening transactions.
