# Known issues

This is the work that is left on Max Store, written down so that anyone can pick up a
piece of it. Each entry is also a GitHub issue with the same number: entry 4 is issue
#4 in this repository.

Each entry says where the code is, what happens, and how we know:

- **Seen by running** means it was reproduced on a throwaway site: WordPress 7.1.4 with
  WooCommerce 11.3.0, PHP 8.3 and SQLite, in WordPress Playground, on 13 and 14
  November 2026.
- **By reading** means it follows from the code and nobody has run it yet. Confirming
  one of these, or showing it is wrong, is a useful contribution on its own.

Entries marked **first issue** are small and self-contained. The rest need a design
decision or touch several files; talk the approach over in the entry's issue before
starting.

Four of the entries seen by running (1, 3, 9 and 13) are also written as cases at the
end of `tests/run.sh`. They print OPEN and do not fail the run. Fix one and its line
prints FIXED.

When you close an entry, move it to "Closed" at the end with the version that closed
it.

## Access and security

### 1. A store that is waiting for approval can already do everything

`includes/class-registration.php` creates the store with the status `pending`, and an
administrator approves it under WooCommerce > Max Stores. Nothing else looks at that
status. `verify_request()` in `includes/class-portal-ajax.php` and `render_portal()` in
`includes/class-portal.php` check the sign-in, the role and that a store exists, and
never the status. A store marked `closed` or `closure_requested` is treated the same.

**Seen by running:** a vendor registered, the store was `pending`, and the vendor
published a product at once.

What a fix has to decide: what a pending vendor may see (probably a "waiting for
approval" page) and whether products made before approval are drafts.

### 2. Registration is open to anyone and signs the new account in at once

The plugin publishes the page `/vendor-register/` when it is activated. Anyone who
fills the form gets an account with the store-owner role and is signed in immediately
(`process_registration()` in `includes/class-registration.php`). The email address is
not confirmed, and there is no limit on how often the form can be sent.

**Seen by running:** registration and the immediate sign-in. The missing limit is by
reading.

### 3. A vendor can approve their own store, and set any Stripe account id

`save_term_fields()` in `includes/class-core.php` runs whenever a store's term is
edited, and copies `store_status` and `stripe_user_id` from the request with no check
of who is asking. It was written for the administrator's edit screen. But a vendor
renaming their store on the My Account page also edits the term
(`save_vendor_account_fields()` in the same file), so the same code runs for them, and
two extra fields in that form are accepted.

**Seen by running:** a vendor sent the account form with `store_status=active` and a
made-up `stripe_user_id`; the store became active and the made-up id was stored.

**First issue:** check `current_user_can( 'manage_woocommerce' )` and the screen's
nonce in `save_term_fields()`. The test is already written: it is one of the OPEN
lines at the end of `tests/run.sh`.

### 4. Users, products and orders share one set of numbers

**This is the most important piece of work in the project.**

The store taxonomy is attached to products, orders, coupons and users together
(`register_taxonomy()` in `includes/class-core.php`). WordPress keeps one table of
"object number belongs to term", and it does not record what kind of object the number
is. So user 14 and product 14 are the same row as far as a store is concerned.

When a vendor registers, or an owner adds a manager, the new user is put in the store
with `wp_set_object_terms()`, which replaces whatever that number belonged to before.
If a product or an order has the same number as the new user, it is moved into the new
user's store.

**Seen by running:** the tests were run several times on one site. In the second run a
new manager got user number 14. Product 14, which belonged to a store from the first
run, was from then on a product of the new manager's store. Another new manager got
number 12, and product 12, which belonged to no store, became their store's. In the
third run, orders 22 and 23 from the run before appeared in the new stores' order
lists; two of the new users will have taken those numbers.

What follows from it:

- Registration is open (issue 2), and each new account takes the next user number. So
  anyone can take over products and orders by registering accounts until the numbers
  line up. That part is by reading; the move itself was seen.
- Every "does this belong to my store?" check in the plugin rests on this table:
  `can_manage_object()` in `includes/class-helpers.php`, and the checks added in 2.1.1.
  None of them can be relied on until this is fixed.
- The team list (`get_team()`) is built from every object in the store, so a user whose
  number equals one of the store's products is listed as a member. By reading.
- A store's "Products" count in the admin list counts its users too. By reading.

A real fix moves store membership out of the taxonomy (user meta, or a small table),
keeps the taxonomy for products, and gives orders their own link to a store. It touches
registration, the team actions, the helpers and the admin list. Agree the design in
issue #4 before starting.

### 5. The admin actions check a nonce and no capability

`handle_actions()` in `includes/class-admin-dashboard.php` approves or closes a store
when the address carries a valid nonce. It runs on `admin_init`, which also fires on
`admin-ajax.php` for any visitor, and it never calls `current_user_can()`.
The nonce is hard to obtain without the admin screen, so this is a missing second lock
and not an open door.

**By reading.** **First issue.**

### 6. Anyone can choose which store's prices they see

`detect_store_context()` in `includes/class-isolation.php` takes the store from an
`X-Max-Store` header or a `store_context` address parameter for any visitor who is not
signed in. That is meant for a separate front end. It also means any visitor can switch
the prices and stock the site shows them to any store's. Whether that is acceptable
depends on what the stores are; it should at least be a setting.

**By reading.**

### 7. WordPress Plugin Check: 40 errors and 148 warnings on 2.1.0

The checker the WordPress plugin directory uses reported, on the plugin as received:
output that is not escaped (21 places), translated text printed without escaping (8),
SQL that is not prepared (3), no licence in the header, no `readme.txt`, a script and a
placeholder image loaded from other sites, and a stylesheet printed inside a template.
Most of the warnings are request data read without a nonce check (51) or without
`wp_unslash()` (28).

On 2.1.1 the count is 39 errors and 146 warnings, on the 31 of its 36 checks that ran
on the test site. **Many of these are first issues:** one file at a time, escape what is printed and unslash what is read. When
the count reaches zero, add the Plugin Check job to `.github/workflows/ci.yml`.

## Money

### 8. There are no payouts

Linking Stripe (`includes/class-stripe-connect.php`) stores the vendor's Stripe account
id and nothing else. No code anywhere charges, transfers or pays out. The PayPal
address on the settings tab is stored and never used. The link asks Stripe for
`read_write` access that nothing uses.

Until 2.1.1 the portal told vendors that payments were processed automatically. It now
says payouts are not built. Building them is a project of its own, with real money in
it, and needs a written design first.

**By reading** for the absence of payout code. The Stripe link itself has not been run:
it needs a Stripe test account.

### 9. An empty price or stock is saved as zero

In the portal's product form, an empty price is meant to say "use the product's own
price". `Max_Store_Inventory_DB::set()` in `includes/class-inventory-db.php` passes
`null` through `$wpdb->prepare()` with `%s`, which turns it into an empty string, and
the database stores 0. The product is then free in that store's context. The portal's
script also sends the text `null` when a product has no store price yet
(`saveProduct()` in `assets/js/max-store-portal.js`).

**Seen by running** on SQLite: saving with both fields empty stored price 0 and stock
0. On MySQL in strict mode the insert may fail instead; that is by reading.

**First issue:** build the query so that `NULL` is written as `NULL`. The test is one
of the OPEN lines at the end of `tests/run.sh`.

### 10. The commission ledger is thin

`includes/class-commissions.php` writes the vendor's share and the platform's share on
each order line when an order becomes processing or completed. One rate applies to the
whole site. A product in two stores is credited to the first one only. An order that
is cancelled after it was processing keeps its ledger lines; only refunds are reversed.

**By reading.**

## Fit with WooCommerce

### 11. Orders are treated as posts

WooCommerce now keeps orders in its own tables by default (high-performance order
storage). Max Store counts orders with SQL on the posts table
(`get_dashboard_stats()`) and filters the admin order list with `pre_get_posts`
(`includes/class-isolation.php`). On a site with the new storage the first returns
nothing and the second is expected to stop filtering.

**Seen by running** on a site with the new storage on: the dashboard counted no
active orders for a store that had one (with the old storage it counted one), and on
2.1.0 the order list showed a new vendor every order on the site. The order list was
closed in 2.1.1 (see "Closed"). Still open: the dashboard's count, and the filter on
the admin order list, which is by reading.

### 12. Orders from the normal checkout never belong to a store

An order gets its store only when it is created through the REST API
(`tag_order_with_store()` in `includes/class-isolation.php`). An order placed through
the shop's own checkout is never tagged, so it does not appear in any vendor's order
list, and the per-store stock is never reduced
(`reduce_store_stock()` in `includes/class-product-data.php` needs the tag).

**By reading.** An order holding products of two stores has no answer in the current
model at all.

### 13. Every vendor sees every product on the site

`get_store_inventory()` and `count_products()` in `includes/class-inventory-db.php`
list all published products, whichever store they belong to. Editing is limited to the
vendor's own, so the list offers an Edit button that then answers "Access Denied".

**Seen by running.** What a fix has to decide: is the catalogue shared, with each
store setting its own price and stock, or does each store have its own products? The
code is half of each.

### 14. Deleting a product destroys its image first

`delete_product()` in `includes/class-portal-ajax.php` deletes the product's image
permanently and then moves the product to the trash. A product restored from the trash
has lost its image, and an image used by another product is gone for both. The same
happens to the old image when a new one is uploaded (`save_product_data()`).

**By reading.** **First issue.**

### 15. Saving a store's price also changes the product's own price

`save_product_data()` writes the price and stock into the store's row and into the
product's own WooCommerce fields. With issue 13 undecided this is harmless today,
because a vendor can only edit their own products; under a shared catalogue it would
be wrong.

**By reading.**

## Front end and packaging

### 16. Code and fonts are loaded from other sites

The portal loads Alpine.js from jsDelivr (`enqueue_assets()` in
`includes/class-portal.php`) and the Inter typeface from Google Fonts
(`templates/portal-canvas.php`). A product with no image may fall back to an image
from `via.placeholder.com` (`get_products()`). The WordPress plugin directory does not
accept scripts loaded from a CDN, and every one of these tells another company who
visited the page.

**Seen by running** for the script and the typeface. **First issue:** ship Alpine.js
inside the plugin, use the system typeface or ship the font, and use WooCommerce's own
placeholder image.

### 17. The portal takes over more than the portal

`load_canvas_template()` in `includes/class-portal.php` replaces the theme's page for
the WooCommerce account screens of vendors and administrators.
`force_portal_logout()` sends every user of the site, customers included, to the
portal page when they sign out. The template hides the theme's header and footer by
guessing their class names.

**By reading.**

### 18. Nothing is cleaned up when the plugin is deleted

There is no `uninstall.php`. The inventory table, the settings (the Stripe keys among
them), the two roles and the two pages stay behind.

**By reading.** **First issue,** with one decision to write down first: what is
removed and what is kept.

### 19. The portal's text cannot be translated

Most of the portal's labels are plain text inside the template and the script.

This is a longer job than a first issue. Talk the approach over in the issue before
starting. The other half of this entry, the missing `readme.txt`, was closed in 2.1.3.

## Closed

### Closed in 2.1.3

- **There was no `readme.txt`.** The WordPress plugin directory needs one in its own
  format. It is in the repository now: the first contribution to Max Store from outside
  the lab ([pull request 20](https://github.com/MaxsysLab/max-store/pull/20)), read
  against the plugin statement by statement before it was merged. This was half of
  entry 19. The other half, the portal's translation, is still open above.

### Closed in 2.1.1

Each of the three access holes has tests in `tests/run.sh` that fail on 2.1.0. They are
here as worked examples of the pattern: reproduce, write the failing test, make the
small change. All three are local repairs inside one function each. They do not make
the plugin safe: issue 4 sits underneath them.

- **A store owner could delete any user who was not a store owner, an administrator
  included, with that user's posts.** `delete_team_member()` in
  `includes/class-portal-ajax.php` checked that the target was not the caller and not a
  store owner, and never that the target belonged to the caller's store. It now removes
  only a user whose single role is store manager and who belongs to the caller's store,
  and hands that user's content to the owner. Seen by running, before and after: on
  2.1.0 the test's store owner deleted the test site's administrator.
  Issue 4 still limits how far "belongs to the caller's store" can be trusted.
- **Any vendor could change the status of any order on the site.**
  `update_order_status()` in the same file checked the sign-in and the role, and never
  the order. It now requires an order of the caller's store and one of the four
  statuses the portal offers. Seen by running, before and after.
- **Every vendor was shown every order on the site,** with the customer's name and the
  total, on a site that uses WooCommerce's current order storage. `get_orders()` in the
  same file filtered with a taxonomy query, which that storage ignores. It now starts
  from the store's own list of objects and checks each order again before showing it.
  Seen by running, before and after, with the new storage on: on 2.1.0 each of two
  vendors was shown all six orders on the test site. The new code was also run with the
  old storage, where it passes; the old code did not leak there in the one case tried.
- **The portal told vendors that payments were processed automatically.** They are not
  (issue 8). The text now says so.
- **The plugin header named a placeholder author and called the plugin an enterprise
  edition.** It now says what the plugin is, and an admin notice says it is a lab
  project.

## What has not been tested at all

The tests cover who may do what in the portal. Nothing has been run for: the checkout
and store prices on the shop's pages, the commission ledger, refunds, the Stripe link,
image uploads, the admin screens for stores, the REST API filtering, MySQL (the test
site uses SQLite), WooCommerce's new order storage, or any WordPress and PHP version
other than the ones named at the top. A browser has not been pointed at the portal:
the checks call the same addresses the portal's script calls.
