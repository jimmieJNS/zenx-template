# zenX Template v1.0.15

A universal commerce template for Zen Cart 2.2.2, built on Bootstrap 5.3
(vendored locally — no CDN). Mobile-first, accessible, override-based, and
with no core-file edits. It works for any retail or service business: your
own catalog, categories, and store name supply the content, and nothing in
the package assumes a particular store.

This is a **template, not an encapsulated plugin** — there is no
`zc_plugins/` folder, manifest, or Plugin Manager entry.

## Features

- Bootstrap 5.3 responsive layout: sticky header, mega menu, utility
  banner, category tiles, brand scroller, and a configurable footer.
- Product listings and search results with chip filters (brand, price,
  availability, and color families when that data exists in your store).
- Product pages with a Swiper image slider, GLightbox gallery, hover zoom,
  attribute swatches, price/stock badges, and optional quantity
  calculators.
- Homepage sections drawn from your own catalog: hero, new products,
  specials, featured products, categories, and brands.
- Cart, checkout payment, account, contact, brands, returns, and
  order-status pages restyled to match.
- Works on a stock store: optional data sources (MAP price columns, a
  barcode column, color-family tables, calculator columns) are only read
  when they exist, and the template degrades gracefully without them.
- Optional integrations are off or blank by default and only load when you
  configure them: Google Fonts, Google Analytics 4, Google reviews,
  Google Maps embed, and the Roomvo visualizer.
- Features that need a companion plugin — footer newsletter form and
  homepage newsletter pop-up, Product Quick View, instant search
  suggestions, catalog PDF downloads, and the product-page
  "Report a Price" button with its Beat-a-Price Guarantee text — are
  **off by default** and only render when you explicitly turn them on
  *and* the plugin that serves them is installed. A stock store never
  shows a form, button, or link that points at a missing endpoint.
- Product options are shown whenever a product has them, including
  options that do not change the price, and a Call for Price product
  cannot be added to the cart — its product page shows a call prompt
  instead of the quantity box and Add to Cart button.
- Stock labels follow your store's own data: on a stock Zen Cart store
  they come from quantity on hand alone (In Stock / Special Order).

## Changelog

- **v1.0.15** — breadcrumb styles: Simple (default, unchanged look),
  Pill, Chevron, and Slash, with link / current-page / background /
  separator colors, text size, separator character, and an optional
  home icon, all set in zenX Template Settings > Styles (with a live
  preview there). Styling is visual only — the SEO BreadcrumbList
  structured data (zenX Structured Data) is unchanged. Without the
  settings plugin the breadcrumb keeps its classic Simple look.

- **v1.0.14** — legacy product PDF links (`product_extra_fields`
  file_1..file_4) now resolve from `product_documents/`, the same
  folder uploaded Product Tabs PDFs use, instead of the retired
  `product_extra_files/` folder. If you upgrade a store that kept
  those PDFs in `product_extra_files/`, move/merge that folder's
  contents into `product_documents/`.

- **v1.0.13** — horizontal category bar links stay readable on hover
  and keyboard focus under the Dark and Minimal header styles: the
  Dark preset's white hover text (drawn for a navy bar) and the
  Minimal bar-text colour outranked the base hover rule once the bar
  took its colour from the settings (default cream), so the link
  could disappear; hover/focus now keep the readable blue-on-white
  pair under every header style. Shipping estimator: a city value
  sent as a list (`zone_city[]`) is now ignored instead of logging
  an "Array to string conversion" PHP warning and being kept as the
  visitor's city.

- **v1.0.12** — vertical category rail readable under every header
  style: the v1.0.11 navy-link rule for the rail was less specific
  than the Dark and Minimal header-style bar rules, so under those two
  styles the rail links still took the bar text colour and could be
  white-on-white; the rail, "More" menu and mega-menu panel rules
  (hover and keyboard focus included) now outrank the bar rules.
  Shipping estimator City field works on a stock store: stock Zen
  Cart never stores the typed city, so the template now remembers it
  itself, keeps it in the field and shows it in the quote summary.
  Estimator rates also show when the store does not require a
  postcode. Card action buttons are at least 44px tall.

- **v1.0.11** — nav contrast guard scoped to the bar: when the guard
  turns bar text white on a dark/blue bar, the "More" dropdown, the
  vertical category rail and mega-menu panels (all on white) now keep
  dark navy links instead of inheriting white-on-white. Listing cards
  for calculator and attribute products show Choose Options (linking to
  the product page, calculator anchor for calculator products) instead
  of Add to Cart, so options/calculations cannot be bypassed from a
  card. Shipping estimator gains a City field and shows the city in
  the quote summary. Includes v1.0.10 (estimator rates on a stock
  store), v1.0.9, v1.0.8 and v1.0.7 below.

- **v1.0.10** — shipping estimator rates now show on a stock store.
  The estimator template waited for a ZIP-entered flag that only a
  customized `shipping_estimator.php` sets; it now derives that flag
  itself (logged-in shoppers, or a postcode entered in the estimator),
  so entering a ZIP shows the rates table instead of the ZIP prompt
  forever.

- **v1.0.9** — cart / checkout stock notice is now a pale-blue
  information notice (`zenx-stock-warning`) instead of the pink
  error bar. Real payment/message errors stay red. The notice text
  itself comes from your store language files
  (`OUT_OF_STOCK_CAN_CHECKOUT`), so drop-ship stores can word it as
  ship-direct instead of backorder.

- **v1.0.8** — cookie notice is fully responsive: its text can shrink
  and wrap inside the fixed footer block, the accept button cannot force
  horizontal overflow, and on small phones the message and button stack
  within the viewport (including safe-area spacing).

- **v1.0.7** — mobile product-card buttons fixed: Quick View / Add to
  Cart could overflow narrow 2-column cards and get cut off at the card
  edge; they now shrink/wrap and stack full-width on small phones. Nav
  contrast guard: if the configured mega-menu text/background colours
  fail WCAG 4.5:1, the text swaps to white or navy, whichever reads
  best (dark text on a blue nav bar was hard to read).

- **v1.0.6** — support routing only, no storefront changes: the template
  description in `template_info.php` (what Tools > Template Selection
  shows) now names the Zen Cart Plugin Library as the download source
  and links the support thread
  https://www.zen-cart.com/threads/207553 — support is in that forum
  thread. README/INSTRUCTIONS version bumped to match.

- **v1.0.5** — products priced by attributes (base price 0, options carry
  the price) are no longer treated as Call for Price: they show core's
  "Starting at: ..." price and keep their Add to Cart button, on cards,
  the product page, and catalog PDFs. Call for Price now means the
  product is flagged Call for Price, or has no price at all (base price
  0, not free, no priced attributes). The two message files now also
  ship in `includes/languages/english/html_includes/` itself, so they
  appear in **Tools > Define Pages Editor** as the instructions say
  (the `zenx_bootstrap5/` copies remain the template overrides the
  editor edits). Read-only product options are shown again, and the
  "Product not found" phone link is drawn.

- **v1.0.4** — header category menu stays on one row: labels no longer
  wrap when a store has many top-level categories. Categories that do
  not fit move into a trailing "More" dropdown (their own mega/simple
  menus still open from there) and move back when there is room; without
  JavaScript the row scrolls sideways instead of wrapping.

- **v1.0.2** — single-popup guard: when the zenX Newsletter Signup
  plugin's own popup is enabled, the template no longer renders a second
  newsletter pop-up on top of it (the plugin popup is the one that
  shows). Fixes two stacked pop-ups when both were turned on.

- **v1.0.1** — everything renamed from the old `jns` prefix to `zenX`:
  template folder `zenx_bootstrap5`, `zenx_*` functions and files,
  `ZENX_TPL_*` settings, `zenx-` CSS classes. Settings, companion
  plugins, tables, and files from before the rename are still read
  (dual-read), so an existing store keeps its configuration; see
  "Upgrade" below. Product options that do not change the price are shown
  again; Call for Price products can no longer be added to the cart;
  the "Report a Price" button and Beat-a-Price text only appear when
  the zenX Beat-a-Price / Report a Price plugin is installed and
  enabled; stock labels fall back to quantity on hand (In Stock /
  Special Order) on stores without a Shipping column, and the mobile
  menu heading uses your store name; Flexible Return Authorization and
  Dynamic Price Updater authors credited; double-escaped links fixed.
- **v1.0.0** — first Library release.

## Requirements

- Zen Cart **2.2.2** (built and tested on 2.2.2; earlier versions are not
  tested).
- PHP 8.2 or later (the same as Zen Cart 2.2.2).
- No other plugin is required for the template to display.

## Install

1. **Back up your store** — files and database — and test on a copy first
   if you can.
2. Copy the `includes/` folder from this package into your store root,
   keeping the structure. You should end up with
   `includes/templates/zenx_bootstrap5/` (the template folder; its display
   name in Zen Cart is **zenX**) and the template language files under
   `includes/languages/english/`.
3. In admin, go to **Tools > Template Selection**, pick **zenX**, and
   save.
4. Check the storefront: homepage, a category page, a product page, cart,
   checkout, login, and My Account — on a phone as well as a desktop.

Full steps, upgrade, and uninstall instructions are in `INSTRUCTIONS.md`.

## Settings

The template runs on sensible built-in defaults by itself: your store name
shows as text until you add a logo, accents are navy `#17365d`, and the
optional features above stay off.

For a settings panel — logo and favicon upload, colours, fonts, labels,
feature toggles, calculators, map, and more — install the companion
**zenX Template Settings** plugin (separate package). Settings live in
that plugin's `ZENX_TPL_*` configuration, so they survive template-file
upgrades.

The footer message and the product-page help message are editable in
**Tools > Define Pages Editor** (`define_zenx_footer_message.php` and
`define_zenx_product_help.php`); use `{phone}` to insert your linked header
phone number, or leave a message blank to hide it.

## Companion plugins (all optional)

These zenX plugins were built alongside this template. Each is a separate
package; the template works without them and simply does not show the
related feature.

- **zenX Template Settings** — the settings panel described above; also
  provides the Ajax endpoints for Product Quick View and instant search
  suggestions.
- **zenX Newsletter Signup** — serves the footer newsletter form and the
  homepage newsletter pop-up.
- **zenX Product Tabs** and **zenX Product Videos** — their tabs and video
  gallery are drawn by this template on product pages.
- **zenX Additional Images** — admin gallery image manager; the template
  displays the gallery images it manages.
- **zenX Printable Catalog** — catalog PDF downloads.
- **zenX Beat-a-Price / Report a Price** — serves the product-page
  "Report a Price" button and Beat-a-Price Guarantee text. Without this
  plugin installed and enabled, neither the button nor the guarantee
  text is shown.
- **zenX Structured Data** — JSON-LD structured data.
- **zenX Chatra Live Chat** — manages the Chatra widget; the template
  positions its own buttons clear of the Chatra button.

## Upgrade

Back up first, copy the new `includes/` folder over your store's
`includes/` (keeping structure), then re-check homepage, category,
product, cart, checkout, login, and My Account. There is no Plugin Manager
upgrade step for a template, and your Template Settings configuration is
not stored in these files.

**Upgrading from v1.0.0 (the `jns_bootstrap5` folder):** v1.0.1 renamed
the template folder to `zenx_bootstrap5`, so copying the new files does
not overwrite the old template — both folders sit side by side. After
copying, go to **Tools > Template Selection**, pick **zenX** (the
`zenx_bootstrap5` folder), and save; also re-check **Tools > Layout
Boxes Controller** for the new template if you use sideboxes. Your
settings carry over: the template reads `ZENX_TPL_*` settings first and
falls back to the pre-rename `JNS_TPL_*` values your companion plugins
stored, and older companion plugins (Ajax endpoints, newsletter and
catalog endpoints, define-page files, logo/favicon files) keep working
through the same dual-read. Keep the old `jns_bootstrap5` folder until
you have checked the storefront — switching Template Selection back to
it is the rollback — then delete it and the matching old language
folders (`includes/languages/english/jns_bootstrap5/`,
`html_includes/jns_bootstrap5/`, `modules/order_total/jns_bootstrap5/`).

## Uninstall

In **Tools > Template Selection**, pick another template, then delete
`includes/templates/zenx_bootstrap5/` and the
`includes/languages/english/zenx_bootstrap5/`,
`includes/languages/english/html_includes/zenx_bootstrap5/`, and
`includes/languages/english/modules/order_total/zenx_bootstrap5/` folders,
and the two message files in `includes/languages/english/html_includes/`
(`define_zenx_footer_message.php` and `define_zenx_product_help.php`).
The template creates no database tables and no configuration of its own,
so there is nothing to purge in the database. If you also remove the
Template Settings plugin, uninstall it separately. A cached Google
reviews file may exist at `cache/zenx_google_reviews.json` — delete it for
a complete removal. If you used the zenX Printable Catalog plugin, the
template may also have written a `catalog-downloads/` folder in your
store root (generated catalog PDFs) — delete that folder too. Switching templates is reversible; your previous
template's files are untouched.

## Support

- Download: the Zen Cart Plugin Library listing for **zenX Template**
  is the download source for this package — get the current release
  there, not from any other site or repository.
- Zen Cart forum support thread:
  https://www.zen-cart.com/threads/207553
  ("zenX — Bootstrap 5 template + 20 plugins, built for a real store")

Please include your Zen Cart and PHP versions and the page where you see
the problem when asking for help.

## License and credits

Licensed under the GNU General Public License v2.0 — see `LICENSE`.

Vendored third-party libraries, each under its own MIT license:

- **Bootstrap 5.3.9** — Copyright 2011–2026 The Bootstrap Authors (MIT).
- **jQuery 3.7.1** — Copyright OpenJS Foundation and other contributors
  (MIT).
- **Swiper 14.5.0** — Copyright 2014–2026 Vladimir Kharlampidi (MIT).
- **GLightbox** — Copyright 2018–2026 Biati Digital (MIT).

The order-total language files under
`includes/languages/english/modules/order_total/zenx_bootstrap5/` are
generic coupon/gift-voucher instruction text, guarded so they only apply
when a one-page checkout is enabled; the original attribution (lat9,
One-Page Checkout) is retained in those files.

Other third-party code adapted in this template, credited in the files
themselves:

- **Flexible Return Authorization (RMA)** by **divavocals** (with
  **rbarbour**), based on the original **Returns Authorization** by
  **Clyde Jones** (Zen Cart Plugin Library #1692) — the returns
  templates (`tpl_returns_default.php`,
  `tpl_returns_request_default.php`, `popup_returns/tpl_main_page.php`)
  and their style sheets are Bootstrap 5 adaptations of that plugin's
  templates.
- **Dynamic Price Updater** by **Dan Parry** (Chrome), **Erik
  Kerkhoven** (Design75), **mc12345678**, and **torvista** —
  `jscript/jscript_dynamic_price_updater.php` is that plugin's script,
  kept with its original header; it only runs when Dynamic Price
  Updater is installed and enabled.
