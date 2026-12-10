=== Autuskey Bulk Upload ===
Contributors: wpautuskey
Donate link: https://autuskey.com/
Tags: WooCommerce, bulk upload, product uploader, bulk product upload WooCommerce, upload multiple products
Requires at least: 6.5
Tested up to: 7.2
Requires Plugins: woocommerce
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Ceate multiple products from a single page in WooCommerce with Autuskey Bulk Upload – the fastest way to manage your store's inventory.

== Description ==

Autuskey Bulk Upload lets administrators create and publish multiple simple products from one page. Add a blank product card or duplicate an existing card, fill in the details, choose media library images, and save the batch.

Features:
* Product name, plain-text description, regular price, and optional SKU.
* Optional percentage discounts calculated using the store's price precision.
* Optional stock quantities: blank disables stock management; zero marks the product out of stock.
* Searchable category selector showing full category paths at any depth. The chosen category and its ancestors are assigned. Leaving the default uses WooCommerce's default category.
* Optional shipping class, including a genuine No Shipping Class option.
* Multiple media library images and a featured-image choice for each product.
* Duplicate cards retain details and images but clear the SKU.
* Server-side validation, duplicate SKU checks, and WooCommerce product API saving.
* Actual saved counts, per-product errors, and restoration of rows requiring correction.
* Redirect after submission and duplicate-submission protection.
* Styles, JavaScript, and media assets load only on the uploader screen.

Products are published immediately. This plugin creates new simple products; it does not update existing products, import/export CSV files, create variations, or import images from external URLs. The same description is used for the full and short descriptions. Weight, dimensions, attributes, and downloadable products are not provided by this form.

== Installation ==

1. Install and activate WooCommerce.
2. Upload and activate Autuskey Bulk Upload through Plugins > Add New > Upload Plugin.
3. Open Bulk Product Uploader > Bulk Upload Settings to enable discount, SKU, stock, and shipping fields as needed.
4. Open Bulk Product Uploader, enter product details, and choose images.
5. Click Save Products or Save All Products. Review the saved count and any errors.

The uploader requires manage_options, edit_products, and publish_products permissions. Settings remain administrator-only.

== Frequently Asked Questions ==

= Does this import CSV files or update existing products? =
No. It creates new simple products using the on-screen form. Use WooCommerce's CSV tools for CSV imports or updates.

= How are images added? =
Choose or upload images through the WordPress media library. Select a radio button to choose the featured image. Remaining images form the product gallery. Image upload availability follows your WordPress media permissions.

= How do discounts work? =
Enable Discount in settings and choose a percentage. The preview updates when the regular price or discount changes. The server recalculates the price when saving. Zero discount leaves the sale price blank. Prices accept a decimal point or comma, without thousands separators.

= What happens when validation fails? =
No products are saved if any row fails initial validation. The submitted rows are restored for correction. If a save fails after validation, successful rows are excluded from the retry form. If a product was created before an error, its ID is reported so you can inspect it before trying again. Results and retry data are retained for one hour; they are not permanent drafts.

= How many products can I save at once? =
The form supports up to 100 products per submission. PHP input limits, execution time, and image counts may require smaller batches. An incomplete submission is rejected. Save smaller batches on constrained hosting.

= Can I save drafts or variable products? =
No. Products are published immediately, and only simple products are supported.

== Screenshots ==

1. **Bulk Product Uploader Dashboard**  
   ![Screenshot showing the bulk product uploader dashboard interface.](assets/screenshot-1.png)

2. **Upload Products Screen**  
   ![Screenshot of the bulk product uploader settings.](assets/screenshot-2.png)

== Changelog ==

= 1.0.0 =
* Initial release.
* Upload multiple WooCommerce simple products from one page.
* Clean and user-friendly interface.

= 1.0.1 =
* Admin UI refreshed: updated layout and styles for the Bulk Product Uploader to improve clarity and match modern admin form patterns.
* All plugin styles and scripts scoped to the `.abu-admin` container to avoid affecting other admin pages. See `css/bulk-upload.css` and `js/bulk-upload.js`.
* Improved form controls: taller inputs, refined padding, placeholders and focus states for better usability.
* SKU and Stock fields are placed side-by-side beneath the product name to reduce vertical spacing.
* Images dropzone styling and thumbnail presentation improved for a cleaner upload experience.
* Accessibility fixes: labels now have matching `for` attributes and input `id`s are regenerated when cloning product blocks.
* Subcategory loading now uses WordPress AJAX (`admin-ajax.php`) with nonce checks to reliably populate dependent category selects.
* Minor bug fixes and layout resilience updates so sections collapse gracefully when optional fields are disabled.

= 1.0.2 =
* Save products through WC_Product_Simple with validated prices, SKUs, stock, categories, shipping classes, and images.
* Fix discount rounding, stale sale prices, blank sale prices, and stock status.
* Fix No Shipping Class creating an unintended taxonomy term.
* Replace dependent category dropdowns with one searchable selector showing full category paths.
* Report actual save results, preserve retry rows, and protect against duplicate submissions.
* Preserve featured-image choices and scope image removal to the current product.
* Clear SKU when duplicating a card and remove the 10-character SKU limit.
* Add WooCommerce dependency and explicit permission checks.
* Restrict admin assets to the uploader, declare jQuery dependency, and scope CSS.
* Improve labels, keyboard controls, mobile layout, and store-currency display.
* Remove unused category endpoint and legacy helper functions.
* Correct documentation to describe supported features and limitations.

== Upgrade Notice ==

= 1.0.2 =
Back up your site before upgrading. Existing products are not migrated or repaired by this update. Existing discount, SKU, stock, and shipping settings are retained. The category-depth setting is retired; the new selector supports all depths. Clear cached plugin assets after updating. Verify a small batch on a staging store before production use.

== Support ==

For support, updates, or feature requests, please visit [Autuskey Support](https://autuskey.com/wordpress-development-services).

== Contact ==

[Give us a call here or reach out to our expert team via this email.](projects@autuskey.com)
