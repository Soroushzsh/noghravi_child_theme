# RC13 — shop sidebar and mobile drawer

This candidate is for protected staging only. It changes the product filter
interface, not price units, stock rules, accounts, payment or basket performance.

## Installation and rollback

Keep the current Flatsome parent, companion and **Shop Sidebar** widgets.
Back up the child including local edits, then replace only the child using
the private `noghravi-child.zip`. Do not import the demo or install the GitHub
source ZIP. Keep directory protection, noindex and synthetic content. Refresh
affected staging asset caches and confirm `filters.css` and `filters.js`
load on the shop with version `1.0.0-rc.13` but not on basket or checkout.

To roll back, restore the staging backup and refresh affected assets. The
unchanged RC12 ZIP SHA-256 is
`5db60515c66943b2c1fb79b7af4a959ab03fb524a1587f0424f546fcf613f71b`.
No widget edits or data migration are required.

## Design boundaries

R13-01: The range reads the classic WooCommerce price widget's bounds and
step. Its handles have no names; only the existing price inputs are submitted.
Missing or incompatible bounds leave precise manual entry available.

R13-02: The regular desktop sidebar and the mobile drawer share one panel.
Keep the native search and category destinations. These are navigation, not
deferred form edits. The button applies price and stock together. Stock appears
only when supported by the store companion. The reset link clears price and
stock, not the current category, search, sort or unrelated facets. The native
toolbar is the fallback without the expected sidebar or drawer structure.

R13-03: Run `tests/catalog_range.py`, `tests/catalog_filters.py` and
`tests/catalog_mobile.py` with Python in the offline browser test environment.
Run `node tests/catalog_input.cjs` for emulated touch and arrow key input.
Before acceptance, repeat against the installed candidate:

1. Test `/shop/`, a category, search results, no results and page 2 at
   320/390/480/768/849/850/1024/1440 px. Confirm one entry point: desktop
   sidebar or mobile «فیلترها». Check drawer scrolling, Escape, focus return,
   rotation and reopening. Ensure widgets and product cards remain usable.
2. Expand categories and price with Enter/Space. Verify actual links and the
   current category. Adjust both handles using touch and arrow keys. Type
   `۱۱٬۰۰۰٬۰۰۰` as the maximum; check `max_price=11000000`, correct products
   and no implicit minimum. Invalid or inverted prices must stay editable.
3. Combine stock and price, reload, remove each chip independently and reset.
   Verify no stale page number, lost sort or extra actions. Check browser Back,
   Quick View, wishlist and basket. On an isolated copy check no JS, missing
   widgets, unavailable range metadata and no companion.

Do not use real customer data, submit orders or enable outbound messaging.
