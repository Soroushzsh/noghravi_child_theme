# 005 — Load child assets by feature, not by disabling WooCommerce

The staging basket is a WooCommerce block and checkout is classic. Cold first
byte and delivery of the block's dependencies both take meaningful time. A
client-side change cannot fix time spent waiting for the server.

Keep the common shell, card/notice styling, cart fragments, Store API and
provider dependency graph intact. Determine account, catalog, wishlist and
Builder assets before output where possible. Observe rendered shortcodes,
blocks, widget content and native product loops for embeds not visible in
the main post. Check cheap markers first, then use the WordPress tag processor
only for missing assets. Never render content twice to discover dependencies.
Tradeoff: a previously unknown embedded section may receive late CSS; test
custom layouts with an empty browser cache and an asset optimizer enabled.

Retain lazy loading of both viewport-specific campaign rows; hint priority
only on the first eligible image of each named slider. Do not fetch both
sets eagerly, guess media URLs or change saved Builder content.

No theme-level shared page caching, API response caching, script reordering,
gateway selection, provider registration, identity writes or synthetic
order completion. WordPress owns the site icon, the configured SEO provider
owns canonical policy and WooCommerce owns product schema. Avoid emitting
competing canonicals, fake payment methods or invented delivery states.
