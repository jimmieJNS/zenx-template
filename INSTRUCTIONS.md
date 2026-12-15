# zenX Template — Instructions

Version 1.0 · Requires Zen Cart 2.2.2 · Author: zenX · License: GPL-2.0 (same licence as Zen Cart)

## What it is

zenX is a universal commerce template for Zen Cart 2.2.2, built on Bootstrap 5.3 (vendored locally — no CDN). Mobile-first, accessible, override-based with no core-file edits. It is the storefront the zenX plugins were built for: it draws the Product Tabs and Product Videos galleries, the Collection Colors swatches, the Ajax pop-up cart, the quantity calculators, the sale countdowns, the Google Reviews badge, and the other zenX features. It works on its own, but the full feature set needs the companion zenX plugins (see "Companion plugins" below).

What you get in this package:

- `jns_bootstrap5/` — the template folder. Copy it into your store's `includes/templates/` directory. (The folder keeps its original internal name `jns_bootstrap5`; the template's display name in Zen Cart is **zenX**.)
- `includes/languages/english/` — template-specific language files (define pages and order-total language overrides). Copy the contents into your store's `includes/languages/english/` directory, keeping the folder structure.
- This `INSTRUCTIONS.md` and a `README.md`.

## Requirements

- Zen Cart **2.2.2** (the template was built and tested on 2.2.2; it has not been tested on earlier versions).
- PHP 8.2 or later (same as Zen Cart 2.2.2).
- No other plugin is required for the template to display. The zenX Template Settings plugin is strongly recommended — without it, the template runs on its built-in defaults and you cannot change its colours, fonts, labels, or feature toggles from admin.

## Install

1. **Back up your store** — files and database — and keep that backup somewhere safe. Test on a copy of your store first if you can. Do not change the live template on your live store without testing.
2. Copy the `jns_bootstrap5` folder into your store's `includes/templates/` directory, so you have `includes/templates/jns_bootstrap5/`.
3. Copy the `includes/languages/english/` contents from this package into your store's `includes/languages/english/` directory, keeping the folder structure (`html_includes/jns_bootstrap5/`, `jns_bootstrap5/`, `modules/order_total/jns_bootstrap5/`).
4. In admin, go to **Tools > Template Selection**, pick **zenX** from the list, and save. Your storefront now uses zenX.
5. If you installed the **zenX Template Settings** plugin, go to **Tools > zenX Template Settings** to set your logo, favicon, colours, fonts, labels, and feature toggles. Without that plugin, the template uses its defaults: no uploaded logo (your store name shows as text), navy `#17365d` accents, and the optional features listed below in their default state.
6. Check the storefront: homepage, a category page, a product page, cart, checkout, login, and My Account. Check on a phone as well as a desktop.

## Upgrade

Back up files and database first. Copy the new `jns_bootstrap5/` folder
over `includes/templates/jns_bootstrap5/` and the new language files
over `includes/languages/english/` (keeping structure), then re-check
homepage, category, product, cart, checkout, login and My Account. Your
settings are not in these files - they live in the zenX Template
Settings plugin's `JNS_TPL_*` configuration and survive the upgrade.
There is no Plugin Manager upgrade step for a template.

## How to use it

- **Logo and favicon:** upload them in **Tools > zenX Template Settings > Logo** (needs the Template Settings plugin). Logo files must be named `jns-logo-<name>.png` (or .jpg/.svg/.webp) and live in the template's `images/` folder; favicons must be named `jns-favicon-<name>.ico/.png/.svg`. Without an uploaded logo, the header and footer show your store name as text.
- **Colours, fonts, labels:** also in Template Settings. The template reads the `JNS_TPL_*` settings; if the plugin is not installed, the built-in defaults apply.
- **Homepage:** the template shows your store's New Products, Specials, Featured Products, and categories from your catalog — nothing is hardcoded. There are no sample pictures or demo categories in this package; your own catalog supplies the content.
- **Product pages:** the gallery supports Swiper slides, GLightbox, and hover zoom (toggleable in Template Settings). If you have the Product Tabs and Product Videos plugins installed, their tabs and video gallery appear on product pages automatically.
- **Calculators:** flooring/thinset/grout/patch quantity calculators appear on product pages when the Template Settings calculator options are enabled and the product has the relevant data.
- **To go back:** in **Tools > Template Selection**, pick your previous template. Your old template's files are untouched by installing zenX.

## Companion plugins

These zenX plugins were built for this template. They are separate packages — install each one the same way (copy into `zc_plugins/`, then **Modules > Plugin Manager > Install**):

- **zenX Template Settings** (required for the settings panel) — branding, fonts, colours, labels, feature toggles, calculators, reCAPTCHA, map, Ajax pop-up cart.
- **zenX Product Tabs** — admin manager for product-page tabs; the tabs are drawn by this template.
- **zenX Product Videos** — admin manager for product videos; the video gallery is drawn by this template.
- **zenX Additional Images** — admin gallery image manager; the template displays the gallery images it manages.
- **zenX Structured Data** — JSON-LD structured data; works with any template, but was built alongside zenX.
- **zenX Chatra Live Chat** — manages the Chatra widget; the template positions its own buttons clear of the Chatra button.

## Optional features and their defaults

- **Roomvo visualizer:** the template can show a floating Roomvo visualizer button on product pages, but it is **off by default** in this package. Turn it on only if your store has a Roomvo account — in **Tools > zenX Template Settings**, set the Roomvo toggle on. Without an account, leave it off.
- **Google Map:** the map on the contact page is blank by default. Paste your own Google Map embed URL into the Map setting in Template Settings.
- **Google Reviews:** off unless you enter your Google Place ID and merchant ID in Template Settings.
- **Vapor barrier (Visqueen) acknowledgment:** the cart, checkout-payment, and one-page-checkout templates contain a vapor-barrier acknowledgment block for click-lock flooring, but it only appears if a `visqueen_optout_needed()` helper function exists in your store. On a store without that helper, the block never renders and checkout is unaffected. It is flooring-specific and inert elsewhere.
- **ZX POS templates:** the template folder includes `templates/zxpos/` overrides and `jscript/zxpos2/` assets for the ZX POS point-of-sale plugin. They only load when ZX POS is installed; on a store without it, they are unused files. ZX POS is a separate third-party plugin and is not included here.
- **Catalog downloads:** the homepage "Download Our Catalog" section is off by default and needs the Printable Catalog plugin to generate the catalog.

## Works on a stock store

The template was built on a store that has several optional data sources, and it degrades gracefully when they are absent instead of crashing:

- **MAP prices** (`map_enabled` / `map_price` from the Numinix Product Fields plugin), the store's own **Shipping** column, the **barcode** column, and the **calculator_mode** category column are only read when they exist. Without them, MAP messages, the In Stock / Ships from Vendor filter (which then uses quantity on hand), and the calculators simply do not apply.
- **Color filters** only appear when the `jns_product_color_family` table exists. Without it, listings and search show no color filter and no color chips.
- The **vapor-barrier block** only renders if a `visqueen_optout_needed()` helper exists; the **newsletter popup** only checks the newsletter-signups table if it exists; the **Roomvo** button and **Google Map** are off/blank by default.

## Uninstall

In **Tools > Template Selection**, pick another template, then delete
the `includes/templates/jns_bootstrap5/` folder and the
`includes/languages/english/jns_bootstrap5/`,
`html_includes/jns_bootstrap5/` and
`modules/order_total/jns_bootstrap5/` folders. The template creates no
database tables and no configuration of its own, so there is no
database purge; settings live in the Template Settings plugin, if
installed — uninstall that plugin separately if you remove it. Delete
`cache/jns_google_reviews.json` if present (cached Google reviews).

## Notes and conflicts

- The template overrides many core template files; if you have another template or plugin that also overrides the same files, the last one installed wins for that file. Install zenX on a test copy first and compare the pages that matter to you.
- Bootstrap, Swiper, and GLightbox JavaScript and CSS are vendored inside the template folder — no CDN is used for the storefront. External services are all optional and off/blank by default: Google Fonts (only when a Google font is chosen), Google Analytics 4 (only with a Measurement ID), Google Places reviews and Google Customer Reviews (only with Place/merchant IDs), Google Maps embed (only with your embed URL), Roomvo (off by default), YouTube/Vimeo embeds for product videos you add, and, only when ZX POS is installed, Bootstrap/jQuery-confirm CDN files plus a FontAwesome kit if `JNS_TPL_FONTAWESOME_KIT_ID` is set. The free-shipping threshold text uses the `JNS_TPL_FREE_SHIPPING_THRESHOLD` setting (default 100); match it to your shipping module.
- The template does not change your catalog, customers, orders, or prices. Switching templates is reversible.

---
*zenX template for Zen Cart. Install on a test copy of your store first, and keep a backup.*

## Tested on a clean store

Test-installed Dec 11, 2026 on a fresh Zen Cart 2.2.2 store with only the demo catalog. Several places in the template assumed the original store's extra data existed and crashed on a stock store; all were fixed so the template degrades gracefully (see "Works on a stock store" above). The template's coupon / gift-voucher language files also called `zen_config()`, a helper that only exists when the One-Page Checkout plugin is installed; on a stock store that crashed the admin Modules > Order Total page. Fixed: the check now runs only when the helper exists. After the fixes, homepage, categories, product pages, cart, search (including the availability filters), login, create-account, new-products, specials, and contact pages all return 200 with no errors on the clean test store.
