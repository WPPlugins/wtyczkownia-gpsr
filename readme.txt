=== Wtyczkownia - Product Safety (GPSR) for WooCommerce ===
Contributors: wtyczkownia
Tags: gpsr, product safety, manufacturer, responsible person, woocommerce
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

EU General Product Safety Regulation (GPSR) for WooCommerce: manufacturer, responsible person in the EU, warnings and documents on every product page.

== Description ==

Since 13 December 2024 every online shop selling to consumers in the EU must show on the product page who made the product, who is responsible for it in the EU, how to identify it and how to use it safely (GPSR, Regulation (EU) 2023/988, article 19). This plugin keeps that data in one place and shows it on every product.

**Enter it once, use it everywhere**

* Companies: manufacturers, responsible persons in the EU and importers with their postal address, e-mail and website. Enter each one once and pick it where you need it.
* Set the data for a whole brand, a category or the shop. Every product takes the first value it finds: variation, product, brand, category, shop default.
* A product or a variation can always have its own values.

**What the plugin keeps**

* Manufacturer, responsible person in the EU and importer.
* Type or model, batch or serial number. The SKU and GTIN of WooCommerce are shown too.
* Safety warnings and safety information.
* Documents: manual, safety sheet, declaration of conformity (PDF).

**For your customers**

* A "Product safety" tab next to the description, or the information under the add to cart button.
* Block "Product safety (GPSR)" for block themes and the shortcode `[wtyczkownia_gpsr]` for page builders.
* Variations with their own model, batch or manufacturer show their own data when the customer chooses them.

**For you**

* WooCommerce → GPSR: a list of all products missing data: manufacturer, an operator in the EU, product identification, image, safety warnings and documents. What is required on every product page comes first.
* A warning when the manufacturer is outside the EU and there is no responsible person or importer in the EU.
* The product screen says what is missing and what the product inherits, and from where.

**Works with**

* Simple and variable products, block and classic themes, WooCommerce Brands and the popular brand plugins.
* HPOS (High-Performance Order Storage).
* Translation ready.

The plugin does not connect to any external service. It helps you comply but is not legal advice: you are responsible for the data of your products.

== Installation ==

1. Install and activate the plugin.
2. WooCommerce → GPSR → Companies: add the manufacturers, responsible persons and importers.
3. Pick them in your brands or categories (Products → Brands or Categories), or as shop defaults in WooCommerce → GPSR → Settings.
4. WooCommerce → GPSR shows the products that still miss data.

== Frequently Asked Questions ==

= Who is a "responsible person in the EU"? =

A company based in the EU that is responsible for the product: the manufacturer itself, the importer, an authorised representative or a fulfilment service provider. Products of manufacturers from outside the EU can be sold only when there is one.

= I sell my own products. Do I need all this? =

Yes, but it is quick: add your own company once and choose it as the shop default manufacturer. You are in the EU, so no responsible person is needed.

= Where does the information appear in a block theme? =

In the "Product Details" block of the product template, as its own tab. You can also add the block "Product safety (GPSR)" anywhere in the template.

= Must the warnings be in Polish? =

They must be in a language customers in the country you sell to understand. If you sell in several countries, write them in all those languages.

= Are virtual products checked? =

No. The list of missing data looks only at published products that are not virtual. A product can also be left out of the checks by hand, e.g. a gift card.

= Is the data deleted with the plugin? =

No, unless you tick it in the settings.

== Screenshots ==

1. Product safety tab on the product page.
2. Products missing data.
3. Companies.
4. Product safety in the product screen.
5. Settings.

== Changelog ==

= 1.0.1 =
* The product list and the product screen also show missing warnings and documents.

= 1.0.0 =
* First release.
