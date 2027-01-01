# RC14 — release candidate, not production approval

Replace only the child on protected staging. First back up the installed child
and local edits. Use the private `noghravi-child.zip`, not GitHub's source ZIP.
Keep Flatsome, the existing companion, widgets, saved homepage, indexing rules,
currency and providers as installed. Do not reimport the demo. Refresh affected
staging asset caches and check `1.0.0-rc.14`. No migration or option writes.

## What changed and what to verify

| Work | Scope | Acceptance on the installed build |
|---|---|---|
| R14-01 · senior | `inc/storefront.php`, `inc/commerce.php` | Check the named Builder storefront, the two independent hero rows, navigation, Quick View, standalone product, cart recommendations, customer and wishlist screens. Check nested UX blocks and third-party optimizer output. No flashes of unstyled content, missing handlers or second set of hidden hero downloads. Compare timings with the same device, route and network. |
| R14-02 · senior | `assets/ng/filters.js` | Repeat [RC13](rc13-staging.md). Applied prices and slider edits use grouped Persian display. Focus restores exact editable text. `۱۱٬۰۰۰٬۰۰۰` must submit `11000000`; clearing must not add a zero bound. |
| R15 · senior + lead | Registration and customer contract tests | Verify native sign-up, switch back to login, errors and recovery. No provider change. Test actual identity flows separately with isolated users, a mail sink and fake SMS. Test correct history, logout, address and profile persistence, and privacy with multiple accounts. |
| R16 · lead | `assets/ng/checkout.js` | On classic Persian checkout only, a failed submit with focus still at Place Order should focus Woo's refreshed error list. Never take focus from a provider field or alter totals. Actual sandbox payment, coupon, stock, shipping and recovery are separate gates. |
| R17 · lead | `inc/commerce.php` | In Persian product searches, untranslated “Pages found” and “Posts found” become Persian. Check zero results, quick form submission and page matches. Verify the accessible H1 on the named blank-template homepage and breadcrumb-only shop; check for duplicate H1s in edited templates. Confirm the selected SEO plugin, canonical URLs (including pagination), schema and approved WordPress site icon. No staging robots, analytics IDs or trust credentials should be copied to production. |
| R18 · DevOps + lead | [Operations](release-operations.md), test inventory | Record installed candidate evidence, cache isolation, backup/restore rehearsal, monitoring, stop criteria and independent production approval. |

### Optional inventory

An authorized operator with WP-CLI may run the following from the protected
staging WordPress root, keeping the script outside the served tree:

```sh
wp eval-file /private/tests/release_preflight.php
```

The script reports versions, published WC page flags, registration/review
switches, icon, SEO plugin presence and related flags. No provider URL, keys,
customer values or order data are requested. Review output privately; an
enabled setting is not a successful customer test. WP-CLI loads the site's
normal plugins. This inventory is not required for installation.

## Acceptance status before installation

IDs follow the owner's design handoff. **Blocked** means the full acceptance
criterion has not yet been evidenced, even if a component passed. Earlier
guest staging results were on RC13 or older, not installed RC14.

| IDs | Status | Available evidence / outstanding gate |
|---|---|---|
| A01–02 | Blocked | Private ZIP comparison, component tests and earlier responsive evidence; compare actual baseline, PHP logs and real-device layouts after install. |
| A03–04 | Blocked | Editable template and demo archive tests; operator must edit, save, preview and restore slides, destinations and section order. |
| A05 | Blocked | RC13 synthetic price/stock, search and pagination checks plus RC14 component tests; repeat on installed candidate, including rapid submit and Back. |
| A06–08 | Blocked | Browser fixtures and earlier guest cart checks; still need variation, price change, sale, authenticated wishlist, coupon/shipping and sandbox payment lifecycle. |
| A09–11 | Blocked | Isolated order rendering and ownership checks; still need controlled account, history, address, invoice and tracking evidence. |
| A12–15 | Blocked | Guest email signup display and wrapper routing are not OTP, phone-change or private identity validation. Confirm approved adapter policies and synthetic fixtures. Never install test adapters in a customer environment. |
| A16–17 | Blocked | Keyboard, touch emulation and notice checks in Chrome. Test multi-account cache isolation, physical touch devices, Firefox, Safari, zoom and assisted navigation. |
| A18 | Blocked | Cold basket performance misses the proposed budget on RC13. Compare installed RC14, confirm SEO ownership, analytics, site icon and operational rollback. |

**Rollback:** restore the backed-up child only, clear affected caches, verify
login, shop, basket, checkout and asset versions. Do not overwrite orders or
sessions. Original RC13 child SHA-256:
`279f910aaf297004fffbcbe9b74e17a31d69c44f6cd505a9448b17ca115da621`.
