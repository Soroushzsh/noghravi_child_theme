# RC15 — product search while suggestions load

CSS-only change plus version. Flatsome sets a loading class while autocomplete
is fetching suggestions. On RC14 that class made an immediate pointer click
land on the button's parent instead of submitting the product query.

Back up the current child, then replace it on protected staging with the
private `noghravi-child.zip`. Keep widgets, content and providers in place.
No demo reimport or settings changes. Refresh affected staging CSS caches and
confirm `filters.css?ver=1.0.0-rc.15`.

1. On the shop and a product category, try 320, 390, 849, 850 and 1440 px.
   At mobile widths open the drawer. Type or paste «دستبند» and immediately
   click or tap the magnifier while suggestions are still loading.
2. Verify a single search with `post_type=product` and the complete query.
   Retest after suggestions arrive, select an individual suggestion and
   use Enter. Test Persian prices, clear filters and check browser Back.
3. Busy or disabled controls, basket buttons and payment controls must retain
   their existing behavior. Repeat [RC14 acceptance](rc14-staging.md) and
   [release operations](release-operations.md) before considering production.
   This update does not resolve cold basket performance or configure payments.

Rollback: restore the protected backup and refresh only affected asset caches.
Original RC14 child SHA-256:
`bdb70accafcc057f6373323b3828cb200b3bcb5512af76c16f6dab38e0e58ea7`.
