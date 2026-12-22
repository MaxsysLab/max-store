# Tests

These tests run the plugin over HTTP in a throwaway WordPress with WooCommerce and check
who is allowed to do what: registration, the portal, the team, products and orders. The
three access holes closed in 2.1.1 each have tests here that fail on 2.1.0.

They need a WordPress where two folders are mounted:

- this plugin, as `wp-content/plugins/max-store`;
- `tests/mu-plugins`, as `wp-content/mu-plugins`. It holds a test helper that lets the
  script look inside the site and create a user or an order. **Never install it on a
  real site**: it opens routes that need no sign-in.

With the WordPress Playground command-line tool (`@wp-playground/cli`), from a clone of
this repository (the ZIP from GitHub's Code button leaves the tests out):

```bash
npx @wp-playground/cli server --port 9400 \
  --mount "$PWD:/wordpress/wp-content/plugins/max-store" \
  --mount "$PWD/tests/mu-plugins:/wordpress/wp-content/mu-plugins" \
  --blueprint tests/blueprint.json
```

and, in another terminal, once it says it is ready:

```bash
bash tests/run.sh http://127.0.0.1:9400
```

The script prints PASS or FAIL for each case and exits with an error if any failed. At
the end it runs four of the open known issues and prints OPEN for each; those do not
fail the run, and one prints FIXED once someone has fixed it. It takes several minutes:
Playground runs PHP slowly.

**Use a fresh site for a result you rely on.** The script creates its own accounts and
stores with new names on each run, so it can be run again on the same site. But from
the second run on, known issue 4 (users, products and orders sharing numbers) moves
products and orders of earlier runs into the new stores. An order-list check can then
fail, or the script can stop with SETUP FAILED. That is the issue showing itself, not a
new fault.

**Which order storage is tested.** The plugin behaves differently on WooCommerce's two
order storages (known issue 11), so say which one a run used. The test helper reports
it: `http://127.0.0.1:9400/wp-json/mstest/v1/state` shows `"hpos": true` when orders
are in WooCommerce's own tables and `false` when they are posts. On these throwaway
sites WooCommerce switched a new site to its own tables some minutes after setup, as
long as no order existed yet: once right after an administrator's first admin screen,
once with no sign-in at all. So read the setting before a run; do not assume it. A
site whose setup had already made an order stayed on the old storage. To get one, add
this to the end of the PHP in `tests/blueprint.json`:
`$o = wc_create_order(); $o->add_product($p, 1); $o->calculate_totals(); $o->set_status('processing'); $o->save();`

The same site is a good place to try the plugin by hand. Sign in at `/wp-admin/` as
`admin` with the password `password` (Playground's own default), or register a vendor at
`/vendor-register/`.

What the tests do not cover is listed at the end of
[docs/KNOWN-ISSUES.md](../docs/KNOWN-ISSUES.md).
