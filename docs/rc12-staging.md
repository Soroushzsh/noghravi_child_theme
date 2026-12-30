# RC12 — catalog, wishlist and classic checkout

Staging candidate only. No schema, account policy, catalog, payment, SEO, caching
or provider settings changes. No demo reimport or companion replacement.

## Installation

1. Keep staging authentication, noindex, synthetic data and outbound delivery safeguards.
   Record current widget placements and back up the installed child and any local edits.
2. After approval, upload the privately built `noghravi-child.zip` as a replacement
   for the current child. Do not upload the repository ZIP. Clear only affected staging
   caches and confirm `1.0.0-rc.12` on the theme assets.
3. If the shop sidebar has real widgets, **keep them**. The older RC11 recommendation
   to select No Sidebar is optional for a genuinely empty shop, not a prerequisite.

## Retest

- **Q01** On a standard Flatsome archive with a registered but unconfigured shop
  sidebar, the child requests the native no-sidebar layout for this request only.
  Verify an empty sidebar separately on a disposable copy. Custom archives and
  assigned widgets must not be removed. With widgets, check the sidebar on desktop.
  At 320–849 px, expand «فیلتر» and use «گزینه‌های بیشتر فروشگاه» to open
  the native drawer. Verify Escape, focus return, active filter chips, sorting,
  price/stock submission, clearing filters, category, search, no results and page 2.
- **Q07/Q10** On a product with YITH automatic placement enabled, verify a single
  available wishlist action at mobile and desktop sizes. Test a separate product
  and unavailable gallery control. On a narrow saved-items table verify the
  remove button does not overlap the thumbnail. Check price, five share controls,
  add/remove and persisted empty state after a refresh.
- **Q08** On Persian classic checkout with Iran selected, check both billing and
  separate shipping. Province must precede city, the initial prompt must reflect
  whether options are available, and changing the province must refresh city and
  district through the address provider. Check the visible label, not only the
  underlying option. Confirm the same field values, required status, shipping
  rates and totals. The block checkout and other languages are not targets.
- Repeat Quick View, basket amounts and badges from [RC11](rc11-staging.md).
  Follow the full release checklist, including isolated authenticated and sandbox
  order tests. Do not infer payment readiness from the order summary.

## Recovery

Restore the original staging backup, clear affected caches and repeat a shop,
product, wishlist and basket smoke test. No data migration to reverse.
The unmodified RC11 archive SHA-256 is
`eb96c35823890dbb782dfe6794687324b9426ad2b0c2d2f827c7c04ad6671b4f`.
