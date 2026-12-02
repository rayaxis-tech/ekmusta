=== Ekmusta – Wholesale & B2B for WooCommerce ===
Contributors: tierlywp
Tags: woocommerce, wholesale, b2b, wholesale prices, minimum order
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.1
WC requires at least: 9.0
WC tested up to: 11.3
Stable tag: 1.0.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Wholesale accounts with approval, wholesale prices, minimum order quantities and a fast order grid for WooCommerce.

== Description ==

Ekmusta turns a WooCommerce store into a wholesale store without replacing your theme or checkout. Trade customers apply, you approve them, and from then on they see wholesale prices and order in bulk from the same store your retail customers use.

= Free features =

**Wholesale accounts**

* Application form block. Visitors create an account; existing customers apply with the account they have.
* Review applications under WooCommerce → Ekmusta, or approve them automatically.
* Emails to the store when someone applies, and to the buyer when approved.

**Wholesale pricing**

* One wholesale price level for all approved buyers: a percentage off the regular price.
* Optional fixed wholesale price on any product or variation.
* Wholesale prices show everywhere for approved buyers: shop, product pages, cart, checkout.
* A wholesale buyer never pays more than the current retail price.
* Optionally hide prices from visitors who are not logged in.

**Bulk ordering**

* Order grid: every variation of a product in one table with quantity steppers, shown on product pages for approved buyers.
* Wholesale catalogue pattern: every product with an order grid, a category list, list and grid views, and search by name or SKU across the whole catalogue.
* Minimum order quantity per product or store-wide, checked on the server at cart and checkout.

**Built for current WordPress**

* Blocks and the Interactivity API. No jQuery on the storefront.
* Works with the block cart and checkout and with High-Performance Order Storage.
* Uses your store's currency, price format and tax display settings.
* Override any Ekmusta layout from your theme, the same way as WooCommerce templates: copy it to `yourtheme/ekmusta/`.

= Ekmusta Pro =

[Ekmusta Pro](https://ekmusta.com/) adds what larger wholesale stores need:

* **Multiple pricing tiers.** Silver, Gold, Platinum or your own names, each with its own discount and fixed prices. Assign each account a tier.
* **Quick order by SKU.** Buyers paste a list or upload their order spreadsheet, check every line (prices, minimums, stock, options) and add it all to the cart at once.
* **Catalogue import and export.** Export SKUs with tier prices, minimums, regular and sale prices and stock to a spreadsheet. Edit it, import it back, and see every change before it is saved.
* **Volume pricing.** An extra discount when a buyer orders enough units of a product, for example 50+ units an extra 5% off. Shown live in the order grid.
* **Category pricing.** A different tier discount for chosen categories, for example less on low-margin lines.
* **Tax-exempt tiers.** Buyers in a tier you mark as exempt pay no tax.
* **Payment and shipping per customer type.** Offer invoice or bank transfer to wholesale buyers only, keep local pickup for retail, or limit a method to chosen tiers.
* **Wholesale dashboard** in My Account: spend and savings this year, a "buy again" list and one-click reorder of past orders, also from the full order list.
* **Your brand colours.** Choose the colour of Ekmusta's buttons and the catalogue header. The free edition uses a neutral Charcoal style.

= What it does not do =

Request-a-quote, purchase orders with payment terms, and VAT number checks are not part of this version.

= External services =

Ekmusta uses the Freemius SDK (freemius.com) for optional usage data, and for licences and updates of the separate Pro version. Nothing is sent unless you opt in on the screen shown after activation, or activate a Pro licence. If you opt in, Freemius receives the site address, your name and email address, the plugin and SDK versions and whether the plugin is active; diagnostic information and the list of installed plugins and themes are only shared if you leave those options on. [Freemius terms](https://freemius.com/terms/) and [privacy policy](https://freemius.com/privacy/).

== Installation ==

1. Install and activate WooCommerce.
2. Install Ekmusta from Plugins → Add New, then activate it.
3. Open WooCommerce → Ekmusta → Setup guide and follow the four steps.

= Source code =

The JavaScript in `build/` is compiled from the human-readable source in the `src/` folder, which ships with the plugin. To rebuild it, use Node.js 20+ and [@wordpress/scripts](https://www.npmjs.com/package/@wordpress/scripts) 30:

* `wp-scripts build --experimental-modules --webpack-src-dir=src/blocks --output-path=build/blocks`
* `wp-scripts build src/admin/index.js --output-path=build/admin`
* `wp-scripts build src/editor/product-moq.js --output-path=build/editor`

`build/admin/index.js` also bundles open-source packages from npm (WordPress components and their dependencies), each under its own GPL-compatible licence.

== Frequently Asked Questions ==

= Does it work with my theme? =

Yes. The blocks work in any block or classic theme.

= Where do I set a fixed wholesale price? =

Edit the product. The wholesale price field is in the General tab under the regular and sale price. For variable products it is on each variation.

= Who has to meet the minimum order quantity? =

Approved wholesale buyers only. Retail customers are not affected.

= Can I have different prices for different wholesale customers? =

The free version has one wholesale price level for every approved buyer. Ekmusta Pro adds multiple tiers, so each account can get its own level.

= What happens to my data when I delete the plugin? =

Nothing, unless you switch on "Delete all plugin data when the plugin is deleted" in the settings.

== Screenshots ==

1. Order grid on a product page for an approved buyer.
2. Wholesale application form.
3. Accounts screen with applications to review.
4. Settings: wholesale discount, minimums and display options.

== Changelog ==

= 1.1.0 (unreleased) =
* New: shortcodes for page builders and classic themes: [ekmusta_registration], [ekmusta_catalog], [ekmusta_order_grid] and [ekmusta_quick_order] (Pro).
* New: native Elementor widgets (Ekmusta – Wholesale category): order grid, application form, catalogue and quick order (Pro).
* Fix: the catalogue bar no longer overflows on narrow phone screens in some themes.
* Fix: hidden screen-reader labels inside Ekmusta elements stay hidden in templates that don't load the theme's styles.

= 1.0.0 =
* First public release, in a free edition and Pro.
* Free: wholesale applications and approval, one wholesale price level, fixed wholesale prices, minimum order quantities, the bulk order grid, the wholesale catalogue with list and grid views and full-catalogue search, hidden prices for visitors, and wholesale revenue in the admin.
* Pro: multiple pricing tiers, volume pricing, category pricing, tax-exempt tiers, payment and shipping methods per customer type, quick order by SKU or CSV with a review step, catalogue import and export, the wholesale dashboard with amount saved, buy again and one-click reorder, and your own brand colours.
