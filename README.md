# Max Store

Max Store lets several vendors each run a store on one WooCommerce site. A vendor
signs up, gets a store and a simple portal of their own, and looks after products and a
small team from there. The site's owner keeps the list of stores, and the plugin keeps
a ledger of what each store has earned.

We wrote it for our own projects, and we are opening it in MaxsysLab so that students,
interns and anyone curious about WooCommerce can run it, read it and help finish it. It
is a real plugin with real work left in it, and that is what makes it a good place to
learn.

## Try it in a few minutes

You need Git and Node.js:

```bash
git clone https://github.com/MaxsysLab/max-store.git
cd max-store
npx @wp-playground/cli server --port 9400 \
  --mount "$PWD:/wordpress/wp-content/plugins/max-store" \
  --mount "$PWD/tests/mu-plugins:/wordpress/wp-content/mu-plugins" \
  --blueprint tests/blueprint.json
```

Clone it rather than downloading the ZIP from GitHub's Code button: the ZIP holds the
plugin only, without the files that set up the practice site. To install it on a test
site without Git, take the ZIP from [Releases](https://github.com/MaxsysLab/max-store/releases).

When it says it is ready, you have a WordPress on your own machine with WooCommerce and
Max Store switched on. It is a practice site: it is gone when you stop it, so you can
try anything.

- Open `http://127.0.0.1:9400/vendor-register/` and register a vendor. You land in the
  vendor's portal. Add a product, add a manager, look around.
- Sign in at `http://127.0.0.1:9400/wp-admin/` as `admin` with the password `password`
  (Playground's default) and open WooCommerce, then Max Stores, to see the same store
  from the owner's side.

The second `--mount` line adds a small helper that the tests use. It opens routes that
need no sign-in, which is fine on a practice site and nowhere else. Leave the line out
if you only want to look around.

## Where it stands

Version 2.1.3. On a practice site the first walk works today: the plugin activates, a
vendor registers and reaches the portal, adds products, adds and removes a manager, and
changes the status of an order that belongs to the store. Forty automated checks cover
who may do what in the portal, and they pass with both of the ways WooCommerce stores
orders. [tests/README.md](tests/README.md) shows how to run them.

The parts still to build are the interesting ones. Payouts are not written yet: the
plugin records which Stripe account belongs to a store and sends no money. Orders
placed through the shop's normal checkout do not reach a vendor's list yet. And the way
a store's members are recorded needs a redesign before stores are properly separate
from one another, which is the most valuable piece of work in the project (issue 4).
Some of what is left touches security, so please keep Max Store to practice and test
sites for now. When a version is ready for a live store, this page will say so.

We have not yet tested the checkout, the earnings ledger, refunds, the Stripe link,
image uploads or MySQL, and nobody has walked the portal in a browser: the checks call
the same addresses the portal's own script calls. If you try any of these, tell us what
you find. That is a contribution too.

## Where you can help

Everything that is left is written up, one piece at a time, in the
[issues](https://github.com/MaxsysLab/max-store/issues) and in
[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md). Each one says where the code is and what
happens. Seven are marked as good first issues: small and self-contained. The three
repairs already made in 2.1.1 are there as worked examples of the pattern we like:
reproduce it, write the test that fails, make the small change.

Fork it and try something. You do not need to ask first.
[CONTRIBUTING.md](CONTRIBUTING.md) says what a good pull request looks like. Every pull
request is checked for PHP syntax on PHP 7.4 to 8.4, for secrets, and for a sign-off on
each commit. If you find a security problem that is not on the list, please tell us
privately first, as [SECURITY.md](SECURITY.md) describes.

## How it is built

There is no build step. Everything is plain PHP, one script and one stylesheet.

| File | What it does |
|---|---|
| `max-store.php` | Loads everything once WooCommerce is present; on activation creates the table, the roles and the two pages |
| `includes/class-core.php` | The `max_store` taxonomy (a store is a term), the owner and manager roles, store fields in the admin, store branding on order emails and on the account page |
| `includes/class-registration.php` | The public registration form: creates the account and the store |
| `includes/class-portal.php` | The portal page: the sign-in form and the single-page screen a vendor works in |
| `includes/class-portal-ajax.php` | Every action the portal can take: lists, products, orders, team, settings. Start here to understand who may do what |
| `includes/class-helpers.php` | "Which store is this user's?" and "may this user touch this object?" |
| `includes/class-isolation.php` | Limits admin lists and the WooCommerce REST API to one store; decides which store a request is about |
| `includes/class-inventory-db.php` | The plugin's own table: one price and one stock per store and product |
| `includes/class-product-data.php` | Per-store price and stock on the product edit screen, and on the shop's pages |
| `includes/class-commissions.php` | Writes the vendor's share and the platform's share on each order line |
| `includes/class-stripe-connect.php` | Links a vendor's Stripe account (stores its id; nothing more) |
| `includes/class-settings.php` | The Max Store tab in WooCommerce's settings |
| `includes/class-admin-dashboard.php` | WooCommerce, Max Stores: the list of stores, approve and close |
| `templates/portal-canvas.php` | The bare page the portal is drawn on |
| `assets/` | The portal's script (Alpine.js) and stylesheet |

Three ideas carry the design, and each has an open question worth thinking about: a
store is a taxonomy term that products, orders and users are all attached to (issue 4);
each store can set its own price and stock for a product in a separate table; and the
portal is one page that talks to `admin-ajax.php`.

## Changes

- **2.1.3** (December 2026). A `readme.txt` in the WordPress plugin directory's format,
  the first contribution from outside the lab
  ([pull request 20](https://github.com/MaxsysLab/max-store/pull/20)). The practice-site
  steps start from a clone, the test script runs on a new site, the plugin links back
  here, and the downloaded ZIP leaves the known issues list to GitHub. No change to how
  the plugin works.
- **2.1.2** (November 2026). Words only: the notice shown in the admin and the plugin's
  description now say plainly that this is early work for practice and test sites.
- **2.1.1** (November 2026). First public version. Three repairs in the portal, each
  inside one function and each with tests: an owner can remove only a manager of their
  own store, a vendor can change only their own store's orders, and a vendor's order
  list holds only their own store's orders. The portal's text about payouts was
  corrected. Licence and plugin header added.
- **2.1.0** (files dated December 2025). The plugin as it was written, kept unchanged
  as the first commit of this repository.

## Who stands behind it

Published as open source by Maxsys International Incorporated, a nonprofit
(maxsys.org), through [MaxsysLab](https://github.com/MaxsysLab), its lab for the
public. Built by CSEAM Technology Corporation.

## License

GPL-2.0-or-later. See [`LICENSE`](LICENSE).

Copyright 2025-2026 Maxsys International Incorporated.
