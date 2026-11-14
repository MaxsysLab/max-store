# Max Store

> **Lab project. Not for production.**
> Max Store is unfinished, it has known security problems, and it does not pay anyone.
> It is published so that new developers and interns have a real WooCommerce extension
> to read, repair and extend. Do not run it on a site with real customers, orders or
> money. What is wrong with it is written down in
> [docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md).

Max Store is a WordPress plugin for WooCommerce, meant to let several vendors each run
a store on one WooCommerce site. A vendor registers, gets a store and a portal page,
and manages products, orders and a small team from there. The site's owner approves
stores, and the plugin keeps a ledger of a commission on each sale. How much of that
works today is the next section.

## Where it stands

Version 2.1.1. This is the state on 13 November 2026.

**Seen working** on a throwaway site (WordPress 7.1.4, WooCommerce 11.3.0, PHP 8.3,
SQLite, in WordPress Playground): the plugin activates and creates its two pages, its table and
its roles; a vendor registers and reaches the portal; the dashboard, products, orders
and team lists answer; a vendor creates a product; an owner adds a manager and removes
one; a vendor changes the status of an order of their own store. The rules for who may
do what in the portal are covered by the tests in [`tests/`](tests/).

**Not built or not working:** the separation between stores itself (users, products
and orders share one set of numbers, so a new account can take over a product that has
the same number), payouts (the plugin records a vendor's Stripe account and sends no
money), approval (a store that is waiting for approval can already do everything),
orders from the shop's normal checkout (they never reach a store), and parts of
WooCommerce's current order storage. There are nineteen open entries in the
[known issues](docs/KNOWN-ISSUES.md), from one-line fixes to design questions.

**Not tested at all:** the checkout, the commission ledger, refunds, the Stripe link,
image uploads, MySQL, and any other WordPress or PHP version. The portal has been
exercised by calling its addresses, not by a person in a browser.

**The WordPress Plugin Check tool,** the checker the plugin directory uses, reports 39
errors and 146 warnings on this version (40 and 148 on 2.1.0), on the 31 of its 36
checks that ran on the test site. Clearing them is known issue 7.

When a version has been tested and we consider it safe for production, this page will
say so. Until then, treat it as study material.

## Try it

You need Node.js. From this folder:

```bash
npx @wp-playground/cli server --port 9400 \
  --mount "$PWD:/wordpress/wp-content/plugins/max-store" \
  --mount "$PWD/tests/mu-plugins:/wordpress/wp-content/mu-plugins" \
  --blueprint tests/blueprint.json
```

That starts a throwaway WordPress on your own machine with WooCommerce and Max Store
active. Register a vendor at `http://127.0.0.1:9400/vendor-register/`, or sign in at
`/wp-admin/` as `admin` with the password `password` (Playground's default) and look
under WooCommerce > Max Stores. Nothing is kept when you stop it.

The second `--mount` adds a test helper that the tests need. It opens routes that need
no sign-in, so it belongs on a throwaway site only. Leave that line out if you only
want to look around.

To run the tests, see [tests/README.md](tests/README.md).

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
| `includes/class-admin-dashboard.php` | WooCommerce > Max Stores: the list of stores, approve and close |
| `templates/portal-canvas.php` | The bare page the portal is drawn on |
| `assets/` | The portal's script (Alpine.js) and stylesheet |

Three ideas carry the design, and each has an open question in the known issues: a
store is a taxonomy term that products, orders and users are all attached to (issue 4,
the most serious one); each store can set its own price and stock for a product in a
separate table; and the portal is one page that talks to `admin-ajax.php`.

## Contributing

Fork it and try something. [CONTRIBUTING.md](CONTRIBUTING.md) says where to start and
what a good pull request looks like. Every pull request is checked for PHP syntax on
PHP 7.4 to 8.4, for secrets, and for a sign-off on each commit.

Security problems on the known list are ordinary pull requests. For a new one, see
[SECURITY.md](SECURITY.md).

## Changes

- **2.1.1** (November 2026). First public version. Closed three access holes in the
  portal, each inside one function and each with tests: a store owner could delete any
  user who was not a store owner, the site's administrator included; any vendor could
  change any order's status; and with WooCommerce's current order storage every vendor
  was shown every order. The portal no longer says payouts are automatic. True plugin
  header, licence, and an admin notice that this is a lab project. No other behaviour
  changed, and the plugin is still not safe to run on a real site.
- **2.1.0** (files dated December 2025). The plugin as it was written, kept unchanged
  as the first commit of this repository.

## Who stands behind it

Published as open source by Maxsys International Incorporated, a nonprofit
(maxsys.org), through [MaxsysLab](https://github.com/MaxsysLab), its lab for the
public. Built by CSEAM Technology Corporation. It is not in use on any of our live
sites.

## License

GPL-2.0-or-later. See [`LICENSE`](LICENSE).

Copyright 2025-2026 Maxsys International Incorporated.
