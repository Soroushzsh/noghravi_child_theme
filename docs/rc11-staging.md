# RC11 first pass — staging checklist

**Not a production release.** The child version is `1.0.0-rc.11`. The companion is
unchanged. A candidate ZIP does not contain WordPress settings or change provider policy.

## Before replacing anything

1. Keep the staging password challenge and noindex policy active. Verify the isolated
   database and test-only delivery/payment safeguards. Back up the installed child,
   record local changes and export the current settings. Keep those materials private.
2. Record the installed WooCommerce, Flatsome, YITH and address plugin versions.
   Check the current theme ZIP against the known RC10 hash if the original is available.
3. Capture comparison timings on RC10 first, both empty and filled basket, cold
   and warm. Do not cache personalized HTML, WooCommerce AJAX or Store API responses.
4. Run PHP lint and the WooCommerce integration tests on a disposable environment
   before replacing the staged child. Do not run local fixture scripts on hosting.

## Configuration work (operator, not part of the ZIP)

Make one change at a time and record before/after values. Stop if a setting controls
additional owner content or changes a business rule.

- **Q01:** Check Appearance → Customize → WooCommerce → Product Catalog.
  Select Grid, **No Sidebar**, four/three/two products per row for desktop/tablet/phone
  and the ordinary header. Keep sorting and result count enabled. Check category
  overrides and existing sidebar widgets first. Verify one functional «فیلتر» and no
  English widget instructions on shop, category, search, no-results and page 2.
- **Q02:** Confirm the owner’s signup provider and a safe mail/SMS sink before enabling
  registration. For the native route check WooCommerce → Settings → Accounts & Privacy
  → creation on My account. Verify the assigned account page, signup link, recovery,
  duplicate handling and login/logout. Do not enable a second provider or real messages.
- **Q10:** If YITH adds another product-page button in addition to the theme control,
  check the single-product placement setting. Test **Use shortcode** on the staging
  copy only if the theme heart remains available. Check both desktop gallery and
  mobile header; restore the previous setting if either disappears.
- **Q09/Q11:** Confirm the approved review policy, Woo review setting, individual
  product eligibility and visible review tab before testing as an eligible customer.
  Configure an approved WordPress Site Icon and verify successful icon requests.
- **Q08:** Identify the Iranian checkout fields provider before changing field order.
  Check blank province, preselected Tehran and switching provinces; ensure that city
  and district reset and recalculate shipping correctly. No validation bypasses.

## Candidate retest

After authorization, replace only `noghravi-child.zip` via Upload Theme. Do not
reimport the demo. Clear only affected staging caches and confirm the CSS version.

| Area | Acceptance |
|---|---|
| Q03/Q06 | On `/shop/`, open «مشاهده» by keyboard and touch. Verify dialog name, Persian close label, Tab, Shift+Tab, Escape and restored focus. Add once: one increment, one popup, «مشاهده سبد خرید» opens the right basket. Test failed add, POST/reload and enabled AJAX path. No popup for unrelated messages. Recheck regular and sticky adds. |
| Q04 | Compare Quick View, basket and refreshed checkout. Use the zero-decimal Toman test store: 11,000,000 × 2 = 22,000,000 and 10,000,000 + 11,000,000 = 21,000,000. Verify compact Persian grouping, an actual small 22, unchanged input values and underlying totals. |
| Q07 | Inspect both narrow table and mobile-list YITH templates at 320, 390 and 480 px. Check unit price, title, stock, add/remove hit targets and sharing after refresh. CSS cannot recover a price the plugin did not render. Capture redacted markup if missing. Check desktop and empty wishlist too. |
| Q05/Q12 | Repeat performance measurements and compare with the baseline. Check page headings, canonical URLs, structured data and icon IDs against the approved SEO policy. No production indexing changes. |

Repeat the full private 50-check matrix, including previous passes. Registration,
shipping, reviews, variable items and sandbox checkout remain gates until verified.

**Rollback:** Restore the backed-up child and only the settings changed in this pass.
Clear affected staging caches and retest login, shop, basket and the failing case.
No database migration is required by this candidate.
