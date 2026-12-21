=== OrderSpool – Thermal Receipts & 4x6 Packing Slips for WooCommerce ===
Contributors: dream9517
Tags: woocommerce, thermal-printer, packing-slip, receipt, order-printing
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Design and bulk print 80mm/58mm thermal receipts, kitchen tickets & 4x6 packing slips for WooCommerce. Live preview, SVG barcodes & HPOS ready.

== Description ==

**OrderSpool for WooCommerce** is a fast, lightweight **thermal receipt, kitchen ticket, and 4x6 packing slip printer** built for restaurants, cafes, bakeries, flower shops, retail counters, and fulfillment warehouses — without bloated DomPDF library conflicts, broken paper margins, or third-party cloud lock-in.

Design clean **80mm / 58mm thermal receipts** and **4x6 warehouse packing slips** visually with real WooCommerce order previews, print single orders in one click, or select 30+ orders and batch-print them cleanly in one continuous print job. 100% self-hosted on your own WordPress site for full customer data privacy.

= Free Core Features (100% Free, Unlimited Prints) =

* **3 Ready-to-Use Professional Templates**:
  * **80mm Thermal Receipt** — clean layout for retail counters, cafes, and pickup orders.
  * **58mm Compact Kitchen Ticket** — compact narrow-roll ticket highlighting quantities and special instructions.
  * **4x6 Thermal Packing Slip** — warehouse-ready packing slip with prominent SKUs, variation details, and Code 128 order barcode.
* **Visual Template Designer with Live Real-Order Preview**: Toggle store logo, address, order number, date, shipping/pickup method, customer details, SKU, item meta, prices, totals, highlighted customer notes, order barcode/QR code, and custom header/footer text while previewing your actual recent WooCommerce orders.
* **Highlighted Customer Notes**: High-contrast inverted note box so kitchens and packing stations never miss allergy warnings or delivery instructions.
* **Crisp Inline SVG Barcodes & QR Codes**: Generated natively in PHP (Code 128B & QR Code) with zero external image requests — razor-sharp on 203 DPI thermal printers.
* **One-Click & Bulk Batch Printing**: Print right from the **WooCommerce > Orders** list (single row quick print or Bulk Actions) and the Order Edit sidebar.
* **Anti-Duplicate Packing Protection**: Tracks printed count (`Printed x1`) and last printed timestamp per order, plus a dedicated **Print History** log.
* **100% HPOS Compatible**: Built natively with WooCommerce CRUD APIs (`wc_get_order()`) and officially declares High-Performance Order Storage (`custom_order_tables`) compatibility.
* **Multilingual Receipts & Translation-Ready UI**: Switch each template's receipt/packing-slip language (Auto, EN, DE, FR, ES, IT, NL, PT, ZH, JA) with instant live preview, plus full `@wordpress/i18n` translation support.
* **Zero DomPDF Conflicts**: Pure HTML + `@page` precision CSS printing means no PHP PDF library collisions with invoicing or accounting plugins.

= Need Hands-Free Automatic Order Printing? =

For busy kitchens and warehouses that want every new WooCommerce order to print automatically without clicking a browser button, the optional **OrderSpool Pro** add-on (available separately) adds direct **Star CloudPRNT** and **Epson Server Direct Print** (no PC required), a lightweight Windows/macOS local silent agent for standard USB/LAN ESC/POS and 4x6 label printers, multi-printer routing rules, and offline printer alerts — **100% direct-to-store with no third-party PrintNode subscription and no per-print fees**.

= Source Code & Build Instructions =

The admin interface is built with React, TypeScript, and `@wordpress/scripts`. Full unminified source code is included inside this plugin under the `src/` directory along with `package.json`, `package-lock.json`, and `tsconfig.json`.

To rebuild the compiled assets in `build/`:

1. Install Node.js 18+ and run `npm install` inside the plugin root directory.
2. Run `npm run build` (or `npm run start` for development watch mode).

== Installation ==

1. Ensure **WooCommerce** is installed and activated.
2. Upload the `orderspool-for-woocommerce` folder to `/wp-content/plugins/` or install directly via **Plugins > Add New** in WordPress.
3. Activate **OrderSpool – Thermal Receipts & 4x6 Packing Slips for WooCommerce**.
4. Open **WooCommerce > OrderSpool** to customize your 80mm, 58mm, and 4x6 templates.
5. Go to **WooCommerce > Orders** to print individual orders or batch-print multiple selected orders via Bulk Actions.

== Frequently Asked Questions ==

= Does this plugin work with WooCommerce HPOS (High-Performance Order Storage)? =

Yes. OrderSpool uses WooCommerce CRUD APIs exclusively and supports both HPOS (`wc-orders`) and legacy post-based order tables.

= Why does OrderSpool avoid DomPDF? =

Many WordPress stores run multiple invoice/PDF plugins that bundle conflicting versions of DomPDF, causing fatal PHP errors, missing multilingual fonts, or broken thermal margins. OrderSpool outputs lightweight precision HTML + `@page` CSS with inline SVG barcodes for fast, conflict-free printing.

= Can I print 4x6 packing slips on a Rollo, Munbyn, or Zebra thermal label printer? =

Yes. Select the **4x6 Thermal Packing Slip** template (configured with `@page { size: 4in 6in; }`) and choose your 4x6 thermal printer in the browser print dialog.

= Are there any limits on how many orders I can print in the Free version? =

No. Single printing, bulk batch printing, live preview, printed status badges, and print history are completely unlimited in the Free version — with no monthly print caps or external account required.

= Does OrderSpool send my WooCommerce order data to an external cloud server? =

No. OrderSpool runs 100% inside your own WordPress/WooCommerce site. Your customer names, addresses, phone numbers, and order details never pass through a third-party cloud printing relay.

= Which thermal receipt and 4x6 label printers are supported? =

Any printer installed in your operating system works with browser one-click and bulk printing in the Free version — including **Star Micronics** (TSP143, mC-Print3), **Epson** (TM-T88, TM-m30), **Rollo**, **Munbyn**, **Zebra**, **Brother**, and standard 80mm / 58mm USB or LAN thermal receipt printers.

== Screenshots ==

1. Visual template editor with live real-order preview (80mm receipt, 58mm kitchen ticket, and 4x6 packing slip).
2. WooCommerce Orders list with Printed status badges, quick Receipt / 4x6 Slip buttons, and Bulk Print actions.
3. Precision multi-page batch print preview with highlighted customer notes and crisp inline SVG barcodes/QR codes.
4. Manual Print History log tracking every single and batch print event.

== Changelog ==

= 1.0.1 =
* Added Order Meta & fee extraction support across receipt and packing slip templates.
* Added extension hooks for Pro custom layout rendering and template workbench integration.
* Added standalone Pro coexistence safeguard preventing duplicate constant definitions.

= 1.0.0 =
* Initial release on WordPress.org.
* Visual template designer with 80mm receipt, 58mm compact ticket, and 4x6 thermal packing slip templates.
* Real-order live preview, inline SVG Code 128B & QR barcodes, HPOS-compatible single and bulk printing, printed count tracking, and print history log.

== Upgrade Notice ==

= 1.0.1 =
Adds Order Meta & fee support, Pro custom layout hooks, and seamless standalone Pro coexistence.

= 1.0.0 =
Initial release of OrderSpool – Thermal Receipts & 4x6 Packing Slips for WooCommerce.
