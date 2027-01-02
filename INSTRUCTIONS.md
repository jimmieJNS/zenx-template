# zenX Template — Instructions

Version 1.0.33 · Requires Zen Cart 2.0.0-2.2.3 · Author: zenX · License: GPL-2.0
(the same license as Zen Cart)

## What it is

zenX is a universal commerce template for Zen Cart 2.0.0-2.2.3, built on
Bootstrap 5.3 (vendored locally). jQuery loads the way Zen Cart
core loads it — code.jquery.com CDN with a fallback to core's own
copy in `template_default/jscript/`; this package does not bundle
jQuery. It is mobile-first, accessible,
and override-based, with no core-file edits. It is the storefront the zenX
plugins were built for: it draws the Product Tabs and Product Videos
galleries, color swatches, the Ajax pop-up cart, quantity calculators,
sale countdowns, and the Google Reviews badge. It works on its own, but
some optional features use companion zenX plugins (see "Companion
plugins" below) — all of them optional, free, and none required.

What you get in this package:

- `includes/templates/zenx_bootstrap5/` — the template folder (its
  display name in Zen Cart is **zenX**).
- `includes/languages/english/` — template-specific language files
  (define pages and order-total language overrides).
- `README.md`, this `INSTRUCTIONS.md`, and `LICENSE` at the package root.

This is a template, not an encapsulated plugin: there is no
`zc_plugins/` folder, manifest, or Plugin Manager entry.

## Requirements

- Zen Cart **2.0.0 through 2.2.3** (tested on 2.0.0, 2.0.1, 2.1.0,
  2.2.1, 2.2.2, and 2.2.3).
- PHP 8.0 or later (Zen Cart 2.2.x itself requires PHP 8.2 or later).
- No other plugin is required for the template to display. The zenX
  Template Settings plugin is strongly recommended — without it, the
  template runs on its built-in defaults and you cannot change its
  colours, fonts, labels, or feature toggles from admin. **Availability:** Template Settings v1.0.17 is a separate submission from this template and is not yet in the Zen Cart Plugin Library. Until it is, the shipping-note settings cannot be changed; the template still works, using your My Store telephone and the default shipping note.

## Install

1. **Back up your store** — files and database — and keep that backup
   somewhere safe. Test on a copy of your store first if you can. Do not
   change the template on your live store without testing.
2. Copy the `includes/` folder from this package into your store root,
   keeping the structure, so you have
   `includes/templates/zenx_bootstrap5/` and the language files under
   `includes/languages/english/` (`html_includes/zenx_bootstrap5/`,
   `zenx_bootstrap5/`, `extra_definitions/zenx_bootstrap5/`, `modules/order_total/zenx_bootstrap5/`).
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

**Before upgrading:** the copy replaces the footer and product help
message files. If you edited either message, save a copy of
`define_zenx_footer_message.php` and `define_zenx_product_help.php` first,
then paste your wording back with the Define Pages Editor. Leave out any
`<?php ... ?>` block from your old copy.

Back up files and database first. Copy the new `includes/` folder over
your store's `includes/` (keeping structure), then re-check homepage,
category, product, cart, checkout, login, and My Account. Apart from those two messages, your settings
are not in these files — they live in the zenX Template Settings plugin's
`ZENX_TPL_*` configuration and survive the upgrade. There is no Plugin
Manager upgrade step for a template.

**v1.0.33:** — Library review fix: alternate-language (hreflang) links on Zen Cart 2.0.0-2.0.2 are no longer double-encoded (the `&` separators stay `&amp;`, not `&amp;amp;`, so search engines keep the product, category and language), and an `x-default` alternate is added like core hreflang.php. Product-card buttons keep equal width whatever their label (Quick View is no longer squeezed by a long Choose Options label). The translatable-labels file moved to `includes/languages/english/extra_definitions/zenx_bootstrap5/lang.zenx_template.php`, where Zen Cart actually loads it (delete the old copy under `includes/languages/english/zenx_bootstrap5/` if you copied v1.0.32). The availability filter now places products whose Shipping field is NULL. Color Options swatches show only when you have named your flooring category in Template Settings. Tile initials handle accented first letters. **Upgrade notes for stores coming from v1.0.27 or earlier:** the flooring words are blank by default now — a flooring store that upgrades only the template loses its "/sq ft" price labels and its free-shipping amount until it sets them in zenX Template Settings (flooring category name, carpet/sheet/plank words or per-sq-ft category ids, accessory words, free-shipping amount/tags); stores that already saved those settings keep them. Enter one phone number per phone setting, with nothing after it but an extension. Use with Template Settings v1.0.17.

**v1.0.32:** Library review fixes. Phone links: extensions (`EXT 5`, `X5`, `EXTENSION 12`) and notes after a toll-free number no longer dial extra digits, and a spaced slash inside one number (`030 / 12345678`) no longer cuts it to the area code; toll-free words with at least seven letters (`1-800-FLOWERS`) dial their keypad digits, shorter ones show as plain text. Free shipping: the product page no longer treats zenX Shipping rule 1 as the free rule — enter the Shipping tags that ship free in `ZENX_TPL_FREE_SHIPPING_TAGS` (empty by default, so nothing is promised until you name them; a freight tag never counts, zenX Shipping's own free-rule switch/threshold/max length are honoured, and the wording is now "may qualify"). Stores still on Advanced Shipper keep its method 1 values until zenX Shipping tables exist. Also: pop-up cart amount in your currency, catalog PDF prices always in the store default currency, defaults aligned with Template Settings (blank free-shipping amount = off, breadcrumb colors, Parts label), calculator currency separators decoded, availability filter no longer lists in-stock items as Ships from Vendor, hreflang links on Zen Cart 2.0.x, shipping estimator shows rates it already has without a postcode, blocked-checkout stock notice styled as an error, translatable labels (`lang.zenx_template.php`), per-sq-ft category ids override name matching, and the search call-us line shows after a valid date search with no matches. **Upgrade notes:** if you relied on category 9 being left out of the free-shipping message, enter `9` in the no-free-shipping categories setting; if you use zenX Shipping, enter your free-shipping tags or the message stays hidden. Use with Template Settings v1.0.17.

**v1.0.31:** hardcoded-audit settings conversion (see README). Use with Template Settings v1.0.17.

**v1.0.30:** free-shipping eligibility reads the zenX Shipping tag map (method 1) when zenX Shipping is installed, with Advanced Shipper method 1 as fallback. Upgrade with Template Settings v1.0.14.

**v1.0.29:** category names, keywords, the extra menu link and the free shipping message exclusions are settings in zenX Template Settings v1.0.13 (Store Rules tab). Upgrade both together.

**v1.0.28:** phone links handle more ways of writing a number; prices in template messages use your store's currency; a free shipping amount of 0 hides the free shipping message; banners stay readable with a light main color; messages keep `class`, `lang` and `dir`; the call-us line no longer shows for a mistyped search date or price. Plain file copy.

**v1.0.27:** the pop-up cart's free shipping message now says "eligible items" instead of "eligible tools & supplies", so it suits any kind of store.

**v1.0.26:** made the footer and product help message files plain text so they open correctly in every admin editor; ordinary words such as "online = ..." in a message are no longer removed; the shipped product help message is still recognised after an editor saves it; automatic text colors prefer white or navy before black.

**v1.0.25:** added the standard direct-access guard to the template PHP files, made the preview picture smaller, and removed repeated changelog entries.

**v1.0.24:** phone links add `+1` only when your store's country
(Admin > Configuration > My Store) is in the North American Numbering
Plan (United States, Canada, US territories, Bermuda, NANP
Caribbean); stores elsewhere dial exactly as typed. With no phone
number set, your footer/product-help wording is never rewritten: a
message without `{phone}` shows as typed, a message with `{phone}`
is hidden whole (opening hours in it included) until you set a
number or remove `{phone}`, and a custom shipping note with
`{phone}` falls back to the default note. "Dark" header style Sign
In button fixed white-on-white on Tab focus; dark-header phone link,
"light" footer store name/message, banner lead text, stray "·"
before a text-only number, mid-gray contrast, and category tile
pictures shown whole instead of cropped. Plain file-copy upgrade; no
database step.

**v1.0.23:** the package no longer bundles jQuery (CDN + core
fallback, as core does), crafted array parameters such as
`zenx_color[]=` no longer error the search/listing/header, and the
duplicate root screenshot was removed (the Template Selection
preview copy in `images/` remains; on an existing install
delete `includes/templates/zenx_bootstrap5/jscript/jquery.min.js`
and `includes/templates/zenx_bootstrap5/screenshot.png`, as copying
over does not remove them). Dark/mid-tone header colours no longer turn prices,
headings, the welcome bar or the home page banner white-on-white, and
the header phone link/Sign In button stay readable on any header
background. Phone links are built in one place (leading `+` kept, `+1`
only for ten-digit North American numbers, other numbers dial as
typed). The call-us number now reaches every "call us" section (see
"Call-us phone number" under How to use it — that is the one
definition); a store with no phone number shows no "Call ." text and
no empty header link. The call-us and shipping-note settings are in
the companion **zenX Template Settings v1.0.17** (Header &
Menu and Cart & Checkout tabs). Plain file-copy upgrade; no database
step.

**v1.0.22:** order-history search fixed on Zen Cart 2.0.x/2.1.x
(missing order-status constant); call-us sections show one configurable
number — `ZENX_TPL_CALL_US_PHONE` when set, else the Template Settings
"Store phone", else Admin > Configuration > My Store telephone — and a
product with no description shows the linked number instead of raw PHP
with the number missing. Existing stores: the shipped product-help
message gained `{phone}`; add `{phone}` to your copy in Tools > Define
Pages Editor if you want the number in that message. Availability
badge/filter wording aligned (Stock at qty 0 = Ships from Vendor;
blank-Shipping items get their own Special Order filter option).
Shipping-estimator note can be turned off
(`ZENX_TPL_SHIPPING_NOTE_ENABLED`) or reworded
(`ZENX_TPL_SHIPPING_NOTE_TEXT`, with `{phone}` and `{contact}`
placeholders). `html_header.php` updated to Zen Cart 2.2.3 core.
Cookie button 44 px minimum; contrast guard extended to header,
footer, and button colours. Plain file-copy upgrade as above; no
database step.

**v1.0.20 — carpet priced by the square yard, read this before
upgrading:** carpet/carpet tile/sheet vinyl unit labels now read
"/sq ft" (calculator still shows the per-square-yard equivalent); the
shipping estimator gains a "Shipping look too high?" contact note; the
attributes template ships with the template (no "Please Choose:"
heading); attribute image swap opens the swapped image in the
lightbox and stands down when zenX Attribute Stock owns swapping.
No settings changes; upgrade is a plain file copy as above. **If your
store prices carpet by the square yard:** the label changed from
"/sq yd" to "/sq ft" but your price did not — the displayed price is
still per square yard next to a per-square-foot label. Convert carpet
prices to per-square-foot (divide by 9) or hold the upgrade until you
have. The calculator still shows the per-square-yard equivalent
(price x 9).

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
- **Call-us phone number (the one definition):** every "call us"
  section shows the same number — product page help, footer message,
  no-description products, Call for Price, search with no matches, home
  page banner, pop-up cart, Quick View, newsletter messages, catalog
  downloads and the shipping-estimator note. That number is
  `ZENX_TPL_CALL_US_PHONE` when set, otherwise the Template Settings
  "Store phone" (`ZENX_TPL_HEADER_PHONE`), otherwise the store
  telephone in Admin > Configuration > My Store. The header, footer
  contact block, mobile menu, contact-page heading, invoice and
  catalog PDF page footer keep the store phone. Set the call-us
  setting only if the "call us" sections should show a different
  number from the header. With no number anywhere, the sections omit
  the number (no "Call .") and the header shows no phone link, and
  your wording is never rewritten: a product-help/footer message
  without `{phone}` shows exactly as typed, while a message that
  contains `{phone}` is hidden as a whole — everything else it says,
  such as opening hours, is hidden with it — until you set a number
  or remove `{phone}` from the message. (The shipped product-help
  message still shows, without its call sentence.) The product-help
  and footer messages (Tools > Define Pages Editor) insert the
  call-us number with `{phone}`. Type `{phone}` by itself, not inside a link, because it
  is already a tap-to-call link. Where to set it: companion **zenX
  Template Settings**, Tools > zenX Template Settings > Header &
  Menu > "Call-us phone (optional)". Type numbers as digits with
  `+ ( ) - .` and
  spaces (`555-123-4567`, `+44 20 7946 0958`); a leading `+` is kept
  in the tap-to-call link. Without a `+`, `+1` is added only when
  your store's country (Admin > Configuration > My Store) uses `+1`
  — the United States, Canada, the US territories (Puerto Rico,
  Guam, U.S. Virgin Islands, American Samoa, Northern Mariana
  Islands), Bermuda and the NANP Caribbean countries — and the
  number is ten digits, or eleven starting with 1. A store in any
  other country dials its number exactly as typed, so include the
  `+` and country code yourself if you want them. `(+44) ...` and
  the trunk zero in `+44 (0)20 ...` are understood. A toll-free
  word with at least seven letters ("1-800-FLOWERS") dials its
  keypad digits; a shorter one ("1-800-FLOORS") shows as plain text
  with no link, so spell those out in digits. An extension
  (`ext. 12`, `x12`, `#12`) is left out of the link.
- **Shipping-estimator note:** Tools > zenX Template Settings > Cart &
  Checkout (Template Settings v1.0.17) — turn the "Shipping
  look too high?" note off, or replace its wording. Custom wording is
  plain text (HTML shows as text, not markup); `{phone}` inserts the
  linked call-us number and `{contact}` a linked "contact us". Blank
  wording uses the default note. With no phone number set, a custom
  note that mentions `{phone}` is not edited — the default note is
  shown instead; a custom note without `{phone}` shows as typed.
- **Breadcrumb style:** Tools > zenX Template Settings > Styles > Breadcrumb style — Simple (default), Pill, Chevron, or Slash, with colors, text size, separator, optional home icon, and a live preview. Visual only; SEO BreadcrumbList structured data is unaffected.
- **Colours, fonts, labels:** also in Template Settings. The template
  reads the `ZENX_TPL_*` settings; if the plugin is not installed, the
  built-in defaults apply. Note the nav contrast guard: if your chosen
  mega-menu text colour would be unreadable on your chosen bar colour
  (below the WCAG 4.5:1 minimum), the template keeps your bar colour
  and swaps the bar text to white, navy or black, whichever reads best. The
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
  call-us phone number (see "Call-us phone number" above); leave a
  message blank to hide it. With no phone number set, a message
  containing `{phone}` is hidden whole (see above).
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
free (GPL) packages — none is a paid add-on and none is required.
Install only the ones you want, each the same way (copy into
`zc_plugins/`, then **Modules > Plugin Manager > Install**), from
their own Zen Cart Plugin Library listings as they are published
there. All are optional:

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

**zenX Google Reviews** (separate plugin): where you enter the Google
Place and merchant IDs for reviews.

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
- Bootstrap, Swiper, and GLightbox JavaScript and CSS are vendored
  inside the template folder (MIT-licensed; see README credits).
  jQuery is the exception: it loads from the code.jquery.com CDN
  with core's local fallback copy, exactly as the core template
  does, and is not bundled in this package. Optional Google Fonts /
  Analytics / Reviews / Maps integrations also load from Google when
  you configure them; they are off by default.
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

Bootstrap, Swiper, and GLightbox are MIT-licensed libraries vendored
in this package and credited in `README.md`; jQuery (MIT) loads from
the CDN/core fallback described above and is not bundled here. The returns templates and their style sheets
are Bootstrap 5 adaptations of **Flexible Return Authorization (RMA)**
by **divavocals** (with **rbarbour**), based on the original
**Returns Authorization** by **Clyde Jones**.
`jscript/jscript_dynamic_price_updater.php` is **Dynamic Price
Updater** by **Dan Parry**, **Erik Kerkhoven**, **mc12345678**, and
**torvista**, kept with its original header. The order-total language
files keep lat9's One-Page Checkout attribution.

---

*zenX Template v1.0.33 for Zen Cart 2.0.0-2.2.3. Install on a test copy of your
store first, and keep a backup.*
