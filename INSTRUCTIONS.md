# zenX Template — Instructions

Version 1.0.15 · Requires Zen Cart 2.2.2 · Author: zenX · License: GPL-2.0
(the same license as Zen Cart)

## What it is

zenX is a universal commerce template for Zen Cart 2.2.2, built on
Bootstrap 5.3 (vendored locally — no CDN). It is mobile-first, accessible,
and override-based, with no core-file edits. It is the storefront the zenX
plugins were built for: it draws the Product Tabs and Product Videos
galleries, color swatches, the Ajax pop-up cart, quantity calculators,
sale countdowns, and the Google Reviews badge. It works on its own, but
the full feature set needs the companion zenX plugins (see "Companion
plugins" below) — all of them optional.

What you get in this package:

- `includes/templates/zenx_bootstrap5/` — the template folder (its
  display name in Zen Cart is **zenX**).
- `includes/languages/english/` — template-specific language files
  (define pages and order-total language overrides).
- `README.md`, this `INSTRUCTIONS.md`, and `LICENSE` at the package root.

This is a template, not an encapsulated plugin: there is no
`zc_plugins/` folder, manifest, or Plugin Manager entry.

## Requirements

- Zen Cart **2.2.2** (built and tested on 2.2.2; earlier versions are not
  tested).
- PHP 8.2 or later (the same as Zen Cart 2.2.2).
- No other plugin is required for the template to display. The zenX
  Template Settings plugin is strongly recommended — without it, the
  template runs on its built-in defaults and you cannot change its
  colours, fonts, labels, or feature toggles from admin.

## Install

1. **Back up your store** — files and database — and keep that backup
   somewhere safe. Test on a copy of your store first if you can. Do not
   change the template on your live store without testing.
2. Copy the `includes/` folder from this package into your store root,
   keeping the structure, so you have
   `includes/templates/zenx_bootstrap5/` and the language files under
   `includes/languages/english/` (`html_includes/zenx_bootstrap5/`,
   `zenx_bootstrap5/`, `modules/order_total/zenx_bootstrap5/`).
3. In admin, go to **Tools > Template Selection**, pick **zenX** from the
   list, and save. Your storefront now uses zenX.
4. If you installed the **zenX Template Settings** plugin, go to
   **Tools > zenX Template Settings** to set your logo, favicon, colours,
   fonts, labels, and feature toggles. Without that plugin, the template
   uses its defaults: no uploaded logo (your store name shows as text), a
   generic zenX "X" favicon, navy `#17365d` accents, and the optional
   features below in their default (off) state.
5. Check the storefront: homepage, a category page, a product page, cart,
   checkout, login, and My Account. Check on a phone as well as a desktop.

## Upgrade

Back up files and database first. Copy the new `includes/` folder over
your store's `includes/` (keeping structure), then re-check homepage,
category, product, cart, checkout, login, and My Account. Your settings
are not in these files — they live in the zenX Template Settings plugin's
`ZENX_TPL_*` configuration and survive the upgrade. There is no Plugin
Manager upgrade step for a template.

**Product PDFs (v1.0.14):** legacy `product_extra_fields` file_1..file_4
PDFs are now read from `product_documents/` (the same folder uploaded
Product Tabs PDFs use), not `product_extra_files/`. If your store kept
those PDFs in `product_extra_files/`, move/merge its contents into
`product_documents/` when upgrading.

**From v1.0.0 (`jns_bootstrap5`) to v1.0.1 (`zenx_bootstrap5`):** the
rename means the new files land beside the old template instead of
overwriting it. Copy the package in, then **Tools > Template
Selection** > pick **zenX** > save, and re-check **Tools > Layout Boxes
Controller** for the new template. Settings dual-read: `ZENX_TPL_*`
wins, pre-rename `JNS_TPL_*` values are honoured, and pre-rename
companion plugins, endpoint files, define-page files, and logo/favicon
filenames keep working. Rollback is switching Template Selection back
to the old folder; once the storefront checks out, delete the old
`jns_bootstrap5` template and language folders.

## How to use it

- **Logo and favicon:** upload them in
  **Tools > zenX Template Settings > Logo** (needs the Template Settings
  plugin). Logo files must be named `zenx-logo-<name>.png` (or
  .jpg/.svg/.webp) and live in the template's `images/` folder; favicons
  must be named `zenx-favicon-<name>.ico/.png/.svg`. Without an uploaded
  logo, the header and footer show your store name as text; without an
  uploaded favicon, a generic zenX "X" favicon is used.
- **Breadcrumb style:** Tools > zenX Template Settings > Styles > Breadcrumb style — Simple (default), Pill, Chevron, or Slash, with colors, text size, separator, optional home icon, and a live preview. Visual only; SEO BreadcrumbList structured data is unaffected.
- **Colours, fonts, labels:** also in Template Settings. The template
  reads the `ZENX_TPL_*` settings; if the plugin is not installed, the
  built-in defaults apply. Note the nav contrast guard: if your chosen
  mega-menu text colour would be unreadable on your chosen bar colour
  (below the WCAG 4.5:1 minimum), the template keeps your bar colour
  and swaps the bar text to white or navy, whichever reads best. The
  "More" dropdown, vertical category rail and mega-menu panels always
  keep dark links on their white background.
- **Homepage:** the template shows your store's New Products, Specials,
  Featured Products, and categories from your catalog — nothing is
  hardcoded. There are no sample pictures or demo categories in this
  package; your own catalog supplies the content.
- **Product pages:** the gallery supports Swiper slides, GLightbox, and
  hover zoom (toggleable in Template Settings). If you have the Product
  Tabs and Product Videos plugins installed, their tabs and video gallery
  appear on product pages automatically.
- **Footer and product-help messages:** editable in
  **Tools > Define Pages Editor** (`define_zenx_footer_message.php`,
  `define_zenx_product_help.php`). Use `{phone}` to insert your linked
  header phone number; leave a message blank to hide it.
- **Calculators:** quantity calculators appear on product pages when the
  Template Settings calculator options are enabled and the product has the
  relevant data.
- **To go back:** in **Tools > Template Selection**, pick your previous
  template. Your old template's files are untouched by installing zenX.

## Optional features and their defaults

Features that need a companion plugin are **off by default** in the
template alone. Each one renders only when you explicitly turn it on in
Template Settings *and* the plugin that serves it is installed, so a stock
store never shows a form, button, or link pointing at a missing endpoint:

- **Footer newsletter form and homepage newsletter pop-up** — need the
  zenX Newsletter Signup plugin.
- **Product Quick View** (button on product cards plus the pop-up) and
  **instant search suggestions** — need the zenX Template Settings plugin,
  which provides their Ajax endpoints.
- **Catalog PDF downloads** (the "Download Our Catalog" link, catalog
  page section, and homepage section) — need the catalog page and PDF
  download endpoint from the zenX Printable Catalog plugin. With no
  catalog categories configured, the catalog uses your store's own
  top-level categories.
- **"Report a Price" button and Beat-a-Price Guarantee text** on
  product pages — need the **zenX Beat-a-Price / Report a Price**
  plugin installed and enabled (it provides the `report_a_price` page
  and the `ZENX_REPORT_PRICE_ENABLED` setting). Without that plugin,
  neither the button nor the guarantee text is shown.

Other optional integrations are off or blank by default and load only when
you configure them:

- **Roomvo visualizer:** off by default. Turn it on only if your store
  has a Roomvo account.
- **Google Map:** blank by default. Paste your own Google Map embed URL
  into the Map setting in Template Settings.
- **Google Reviews, Google Analytics 4, Google Fonts:** only with your
  Place/merchant IDs, Measurement ID, or chosen Google font.
- **Free-shipping threshold text** uses the
  `ZENX_TPL_FREE_SHIPPING_THRESHOLD` setting; match it to your shipping
  module.

## Companion plugins

These zenX plugins were built for this template. They are separate
packages — install each one the same way (copy into `zc_plugins/`, then
**Modules > Plugin Manager > Install**). All are optional:

- **zenX Template Settings** — branding, fonts, colours, labels, feature
  toggles, calculators, reCAPTCHA, map, Ajax pop-up cart, and the Quick
  View / search-suggestions Ajax endpoints.
- **zenX Newsletter Signup** — serves the footer newsletter form and the
  homepage newsletter pop-up.
- **zenX Product Tabs** — admin manager for product-page tabs; the tabs
  are drawn by this template.
- **zenX Product Videos** — admin manager for product videos; the video
  gallery is drawn by this template.
- **zenX Additional Images** — admin gallery image manager; the template
  displays the gallery images it manages.
- **zenX Printable Catalog** — catalog PDF downloads.
- **zenX Beat-a-Price / Report a Price** — the product-page
  "Report a Price" button and Beat-a-Price Guarantee text; without it
  installed and enabled, the template shows neither.
- **zenX Structured Data** — JSON-LD structured data; works with any
  template, but was built alongside zenX.
- **zenX Chatra Live Chat** — manages the Chatra widget; the template
  positions its own buttons clear of the Chatra button.

## Works on a stock store

The template degrades gracefully when optional data sources are absent
instead of crashing:

- **MAP prices** (`map_enabled` / `map_price`), a **Shipping** product
  column, the **barcode** column, and the **calculator_mode** category
  column are only read when they exist. Without them, MAP messages and
  the calculators simply do not apply, and the stock labels and the
  availability filter fall back to quantity on hand alone: **In Stock**
  when quantity is above zero, **Special Order** when it is not — on
  product cards, in the availability filter, and on the product page.
  "Ships from Vendor" wording only appears on stores that carry the
  Shipping column that says so.
- **Color filters** only appear when the `zenx_product_color_family` table
  exists. Without it, listings and search show no color filter and no
  color chips.
- A **vapor-barrier acknowledgment** block exists in the cart and
  checkout-payment templates for stores that use one, but it only renders
  if a `visqueen_optout_needed()` helper and its language constants exist
  in your store. On a store without them, the block never renders and
  checkout is unaffected.

## Uninstall

In **Tools > Template Selection**, pick another template, then delete the
`includes/templates/zenx_bootstrap5/` folder and the
`includes/languages/english/zenx_bootstrap5/`,
`includes/languages/english/html_includes/zenx_bootstrap5/`, and
`includes/languages/english/modules/order_total/zenx_bootstrap5/` folders,
and the two message files in `includes/languages/english/html_includes/`
(`define_zenx_footer_message.php` and `define_zenx_product_help.php`).
The template creates no database tables and no configuration of its own,
so there is no database purge; settings live in the Template Settings
plugin, if installed — uninstall that plugin separately if you remove it.
Delete `cache/zenx_google_reviews.json` if present (cached Google
reviews). If you used the zenX Printable Catalog plugin, also delete
the `catalog-downloads/` folder in your store root if present
(generated catalog PDFs written by the template).

## Notes and conflicts

- The template overrides many core template files; if you have another
  template or plugin that also overrides the same files, the last one
  installed wins for that file. Install zenX on a test copy first and
  compare the pages that matter to you.
- Bootstrap, jQuery, Swiper, and GLightbox JavaScript and CSS are
  vendored inside the template folder (MIT-licensed; see README credits)
  — no CDN is used for the storefront.
- The template does not change your catalog, customers, orders, or
  prices. Switching templates is reversible.

## Support

- Download: the Zen Cart Plugin Library listing for **zenX Template**
  is the download source for this package — get the current release
  there, not from any other site or repository.
- Zen Cart forum support thread:
  https://www.zen-cart.com/threads/207553
  ("zenX — Bootstrap 5 template + 20 plugins, built for a real store")

## Credits

Bootstrap, jQuery, Swiper, and GLightbox are MIT-licensed libraries
credited in `README.md`. The returns templates and their style sheets
are Bootstrap 5 adaptations of **Flexible Return Authorization (RMA)**
by **divavocals** (with **rbarbour**), based on the original
**Returns Authorization** by **Clyde Jones**.
`jscript/jscript_dynamic_price_updater.php` is **Dynamic Price
Updater** by **Dan Parry**, **Erik Kerkhoven**, **mc12345678**, and
**torvista**, kept with its original header. The order-total language
files keep lat9's One-Page Checkout attribution.

---

*zenX Template v1.0.15 for Zen Cart 2.2.2. Install on a test copy of your
store first, and keep a backup.*
