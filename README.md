# Noghravi storefront

Persian RTL storefront for WordPress, WooCommerce, Flatsome and YITH Wishlist.
This repository contains the **custom source overlay**, optional WooCommerce companion,
UX Builder template and regression tests. It is **not** an installable theme as cloned.
Do not install GitHub’s “Download ZIP” or copy the test tools into a web root.

## Build the private theme

From a Git checkout, with Python 3 and the owner-supplied original RC10 child ZIP:

```sh
python3 package_theme.py /private/rc10/noghravi-child.zip /private/new/noghravi-child.zip
```

Create the destination directory first. The output file must not exist. The command checks
the RC10 SHA-256, reads the custom overlay from **committed HEAD** and prints the new hash.
It does not need WordPress, a server, GitHub credentials or a network connection.
RC10 supplies the unchanged localized child bootstrap, header, commercial fonts,
translations, media and other private assets. Keep the input and output private.
The original internal `build.py` additionally requires the private full workspace.

Keep the licensed `flatsome` parent installed. Back up the child and configuration
before replacing the theme on protected staging. Do not reimport an existing demo.
No settings, roles, payment gateways or accounts are changed by packaging.

## Development

- [RC15 sidebar search and staging retest](docs/rc15-staging.md)
- [RC14 staging and acceptance matrix](docs/rc14-staging.md)
- [Release operations and rollback](docs/release-operations.md)
- [Asset loading and provider boundaries](docs/adr/005-storefront-loading.md)
- [RC13 shop sidebar and staging retest](docs/rc13-staging.md)
- [RC12 catalog, wishlist and checkout](docs/rc12-staging.md)
- [RC11 scope and acceptance criteria](docs/rc11-plan.md)
- [Staging settings and retest instructions](docs/rc11-staging.md)
- [Source and package boundaries](docs/adr/004-public-source.md)

```sh
python3 -B tests/test_builder.py
for t in catalog_sidebar asset_scope account_orders auth_views storefront_labels; do php -n "tests/$t.php" || exit 1; done
for f in noghravi-child/assets/ng/*.js tests/*.cjs; do node --check "$f" || exit 1; done
find noghravi-child noghravi-store tests -name '*.php' -exec php -l {} \;
```

Browser fixtures require the private parent ZIP in `../current-theme/flatsome-fa.zip`,
Chrome and the isolated test environment described in their source. Archive comparisons
also require private prior candidates. Never run seeders or fixture adapters against
online staging or production. A commit or passing fixture is not deployment approval.
