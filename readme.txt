=== Max Store ===
Tags: woocommerce, multi-vendor, vendor management, inventory, store management
Requires at least: 6.5
Tested up to: 7.1
Stable tag: 2.1.3
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A multi-vendor WooCommerce plugin with individual store portals and per-store product pricing and stock. For practice and test sites only.

== Description ==

Max Store is an early-stage WooCommerce extension that lets multiple vendors manage stores from one WooCommerce installation.

Vendors can register, access an individual store portal, manage products, and work with a small team. The site administrator can view and manage stores from the WordPress dashboard.

Features include:

* Vendor registration with an email address, store name, and password.
* An individual portal for each vendor.
* Store owner and store manager roles.
* Product management through the vendor portal.
* Per-store product pricing and stock records.
* Store order and customer views.
* A dashboard with store information and activity.
* Store team management.
* Store branding options.
* An administrator screen for viewing, approving, and closing stores.

Max Store requires WooCommerce to be installed and activated.

**Important: Max Store is early work from MaxsysLab and is intended for practice and test sites only. It is not recommended for live or production stores.** Important security, store-isolation, checkout, and compatibility work remains unfinished.

Some features are incomplete or have not been fully tested. In particular, orders placed through the shop's normal checkout are not yet connected to vendor stores, and payouts are not implemented.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the Max Store plugin folder to the `/wp-content/plugins/` directory, or install the plugin ZIP through the WordPress dashboard.
3. Go to the Plugins screen in WordPress.
4. Activate Max Store.
5. The plugin creates two pages during activation: Store Portal and Vendor Register.
6. Vendors can register through the Vendor Register page.
7. Site administrators can view and manage stores under WooCommerce > Max Stores.

Newly registered stores are pending approval by default unless automatic approval has been enabled in the plugin configuration. Today pending is only a label: a pending vendor can already use the portal.

== Frequently Asked Questions ==

= Does Max Store require WooCommerce? =

Yes. WooCommerce must be installed and activated for Max Store to load its main functionality.

= Is Max Store ready for a live website? =

No. It is currently an experimental project intended for practice and test environments. Do not use it on a live store or for real customer transactions.

= How do vendors register? =

Vendors can use the Vendor Register page created during plugin activation. The registration form requests an email address, store name, and password.

= How are new stores approved? =

New stores are pending by default. An administrator can review and approve stores under WooCommerce > Max Stores. Today pending is only a label: a pending vendor can already use the portal.

= Does Max Store process payments or vendor payouts? =

No. The current Stripe integration only links a vendor's Stripe account and stores its account ID. Payment transfers and automatic payouts are not implemented.

= Do orders from the normal WooCommerce checkout appear in the vendor portal? =

Not yet. Orders created through the shop's normal checkout are not currently assigned to vendor stores, so they do not appear in the vendor order list.

= Can the portal text be translated? =

The portal is not yet fully localized. Many of its labels are currently hard-coded in the portal template and JavaScript. Full translation support remains a separate piece of work.

== External Services ==

Max Store uses the following external services in parts of its interface:

= jsDelivr =

The vendor portal loads Alpine.js version 3.13.3 from the jsDelivr CDN to provide interactive portal functionality. A browser requests this script when the portal page loads. The request may share the visitor's IP address, browser information, and requested resource with the CDN provider.

Service: https://www.jsdelivr.com/
Terms: https://www.jsdelivr.com/terms/acceptable-use-policy
Privacy: https://www.jsdelivr.com/terms/privacy-policy

= Google Fonts =

The portal template loads the Inter font from Google Fonts to display its interface. When a relevant portal page is loaded, the visitor's browser connects to Google's font servers. This request may share the visitor's IP address and browser request information with Google.

Service: https://fonts.google.com/
Privacy: https://policies.google.com/privacy

= Stripe Connect =

Vendors can use the Stripe Connect option in the portal settings to link a Stripe account, when the site administrator has configured the required Stripe application credentials. The vendor is redirected to Stripe to authorize the connection. The plugin then exchanges the authorization code with Stripe and stores the connected Stripe account ID for the vendor's store.

This integration does not process customer payments or send vendor payouts.

Service: https://stripe.com/
Terms: https://stripe.com/legal
Privacy: https://stripe.com/privacy

== Help and contributing ==

Found a bug, have a question, or want to help finish it? The code, the issues and the contributing guide are at https://github.com/MaxsysLab/max-store

The known issues are written up at https://github.com/MaxsysLab/max-store/blob/main/docs/KNOWN-ISSUES.md. If you find a security problem that is not listed there, please tell us privately first: security@maxsys.org

== Changelog ==

= 2.1.3 =
* Added this readme.txt in the WordPress plugin directory's format.
* Added a link to the project on the Plugins screen, and where to get help.
* The downloaded ZIP no longer carries the known issues list; it is on GitHub.
* No change to how the plugin works.

= 2.1.2 =
* Updated the plugin's admin notice and description to clarify that Max Store is early work intended for practice and test sites.

= 2.1.1 =
* Added access checks for store-owner team management.
* Restricted vendor order status updates to orders associated with the vendor's store.
* Improved filtering of orders displayed in the vendor portal.
* Corrected portal wording to clarify that payouts are not implemented.
* Updated the plugin header and added a license declaration.

= 2.1.0 =
* Initial version of the plugin code in this repository.
