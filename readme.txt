=== Dioprix – Pricing & Discount Rules for WooCommerce ===
Contributors: ciertosoft
Tags: woocommerce, discounts, pricing, cart, quantity discount
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Percentage, fixed and quantity discounts for products, categories and the whole cart, shown clearly on the storefront.

== Description ==
Dioprix adds automatic pricing and discount rules to WooCommerce and shows every offer clearly to your customers.

**Rule types**

* Percentage discount, fixed discount and fixed item price.
* Quantity discount with several steps ("3 pcs −10%, 5 pcs −15%").
* A percentage or fixed discount on the whole cart, optionally from a cart amount ("10% off orders from €150").

**Where a rule applies**

Selected products or variations, product categories or the whole cart, with excluded products and categories, quantity and subtotal ranges and start and end dates.

**How offers are shown**

* Discounted prices with the old price crossed out in the catalog, on the product page and in the cart, including variations of variable products.
* A promo badge on product images in the catalog and on the product page.
* An offer card on the product page with editable texts, color and switches, and the end date of the promotion.

**Control**

Rule order and sections, stacking mode (all matching rules, the best discount or the first matching rule), WooCommerce coupon compatibility, rule diagnostics, export and import, and a clean admin with live previews. Works with the classic and the block cart and with WooCommerce High-Performance Order Storage (HPOS).

**Pro edition**

Dioprix Pro adds "Buy N, get M" (free or at a discount), a discount on every N-th item, bonus products and gifts to choose with a progress bar in the cart, a sign-up discount with a sign-up popup for guests, cart amount tiers, a minimum order amount, discounts by product tags and attributes, weekdays, time, customer groups and purchase history (new, returning and loyal customers), more badge shapes and colors, coupon, discount-step and countdown blocks on the product page, an announcement bar and analytics with revenue, orders and top products. Rules exported from the Free edition can be imported into Pro.

== Installation ==
1. Upload the ZIP in Plugins > Add New > Upload Plugin, or install the plugin from the WordPress plugin directory.
2. Activate WooCommerce, then activate Dioprix.
3. Open the Dioprix menu, switch on the calculation engine in Settings and create your first rule.

== Frequently Asked Questions ==

= Do the discounts work with WooCommerce coupons? =
Yes. In Settings > Storefront and compatibility you choose whether coupons are combined with the discount rules or whether the rules are suspended while a coupon is applied.

= Several rules match the same product. Which one is used? =
By default all matching rules are applied in the rule order. In Settings > General you can apply only the best discount or only the first matching rule instead, and every rule can stop the rules after it.

= What happens to Pro rules if I switch back to the Free edition? =
They stay in the database unchanged and are marked "Pro" in the rules list, but they are not applied. Rules limited by weekdays, time, customer groups or purchase history are not applied either, so they never reach customers they were not meant for.

= What happens when I upgrade to Pro? =
Dioprix Pro is a separate, complete edition. Upload it in Plugins > Add New > Upload Plugin and activate it: Pro switches the Free edition off and continues with your rules and settings, nothing has to be set up again. The files and data of the Free edition are not deleted, so you can switch back at any time.

= Does the plugin send data to other sites? =
No. The plugin makes no requests to external servers and loads no external scripts, fonts or images. Links to ciertosoft.com and WordPress.org open only when you click them.

= Can developers extend the plugin? =
Yes. Actions and filters for rule sections, rule types, rule form fields, runtime conditions and settings tabs are listed in includes/class-dioprix-extensions.php.

== Screenshots ==
1. Rules list: product, category and cart rules with drag-and-drop order.
2. Rule editor: rule types, products, conditions and display settings.
3. Product page: promo badge and an offer card with quantity discount steps.
4. Cart: discounted prices with the old price crossed out and a cart discount line.
5. Shop page: promo badges and crossed-out prices in the catalog.

== Changelog ==
= 1.0.0 =
* First release of the Free edition: percentage, fixed and fixed-price discounts, quantity discounts, cart discounts, crossed-out prices, promo badges and offer cards.
* Ready for Dioprix Pro: rules and settings are kept when you switch editions in either direction.
* Extension points (actions and filters) for developers.

== Upgrade Notice ==
= 1.0.0 =
First release of the Free edition.
