# zenX Template v1.0.33

A universal commerce template for Zen Cart 2.0.0-2.2.3, built on Bootstrap 5.3
(vendored locally). Mobile-first, accessible, and override-based.
jQuery is loaded the way Zen Cart core loads it: from the
code.jquery.com CDN with a fallback to core's own copy in
`template_default/jscript/` — this package does not bundle jQuery.
It makes no core-file edits and works for any retail or service business: your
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

- **v1.0.33** — Library review fix: alternate-language (hreflang) links on Zen Cart 2.0.0-2.0.2 are no longer double-encoded (the `&` separators stay `&amp;`, not `&amp;amp;`, so search engines keep the product, category and language), and an `x-default` alternate is added like core hreflang.php. Product-card buttons keep equal width whatever their label (Quick View is no longer squeezed by a long Choose Options label). The translatable-labels file moved to `includes/languages/english/extra_definitions/zenx_bootstrap5/lang.zenx_template.php`, where Zen Cart actually loads it (delete the old copy under `includes/languages/english/zenx_bootstrap5/` if you copied v1.0.32). The availability filter now places products whose Shipping field is NULL. Color Options swatches show only when you have named your flooring category in Template Settings. Tile initials handle accented first letters. **Upgrade notes for stores coming from v1.0.27 or earlier:** the flooring words are blank by default now — a flooring store that upgrades only the template loses its "/sq ft" price labels and its free-shipping amount until it sets them in zenX Template Settings (flooring category name, carpet/sheet/plank words or per-sq-ft category ids, accessory words, free-shipping amount/tags); stores that already saved those settings keep them. Enter one phone number per phone setting, with nothing after it but an extension. Use with Template Settings v1.0.17.
- **v1.0.32** — Library review fixes. Phone links: extensions (`EXT 5`, `X5`, `EXTENSION 12`) and notes after a toll-free number no longer dial extra digits, and a spaced slash inside one number (`030 / 12345678`) no longer cuts it to the area code; toll-free words with at least seven letters (`1-800-FLOWERS`) dial their keypad digits, shorter ones show as plain text. Free shipping: the product page no longer treats zenX Shipping rule 1 as the free rule — enter the Shipping tags that ship free in `ZENX_TPL_FREE_SHIPPING_TAGS` (empty by default, so nothing is promised until you name them; a freight tag never counts, zenX Shipping's own free-rule switch/threshold/max length are honoured, and the wording is now "may qualify"). Stores still on Advanced Shipper keep its method 1 values until zenX Shipping tables exist. Also: pop-up cart amount in your currency, catalog PDF prices always in the store default currency, defaults aligned with Template Settings (blank free-shipping amount = off, breadcrumb colors, Parts label), calculator currency separators decoded, availability filter no longer lists in-stock items as Ships from Vendor, hreflang links on Zen Cart 2.0.x, shipping estimator shows rates it already has without a postcode, blocked-checkout stock notice styled as an error, translatable labels (`lang.zenx_template.php`), per-sq-ft category ids override name matching, and the search call-us line shows after a valid date search with no matches. **Upgrade notes:** if you relied on category 9 being left out of the free-shipping message, enter `9` in the no-free-shipping categories setting; if you use zenX Shipping, enter your free-shipping tags or the message stays hidden. Use with Template Settings v1.0.17.
- **v1.0.31** — hardcoded-audit: store-specific category IDs/names, shop showcase tiles, free-shipping banner wording, search price ranges, hidden brands, contact page, map/reviews defaults, calculator tile/underlayment starting values and recently-viewed/cookie-notice days are now Template Settings (general defaults; existing shops keep their saved values). Use with Template Settings v1.0.17.
- **v1.0.30** — free-shipping eligibility now reads the zenX Shipping tag map (method 1) when zenX Shipping is installed, falling back to Advanced Shipper method 1 values on stores still using it. Upgrade with Template Settings v1.0.14.
- **v1.0.29** — category names, keywords, the extra menu link and the free shipping message exclusions come from zenX Template Settings v1.0.13 (Store Rules). Upgrade both together.
- **v1.0.28** — advice fixes: phone links, store currency in template messages, free shipping amount 0, readable banners, message `class`/`lang`/`dir` kept, and clearer upgrade warnings. Plain file copy.
- **v1.0.27** — the pop-up cart's free shipping message now says "eligible items" instead of "eligible tools & supplies", so it suits any kind of store.
- **v1.0.26** — made the footer and product help message files plain text so they open correctly in every admin editor; ordinary words such as "online = ..." in a message are no longer removed; the shipped product help message is still recognised after an editor saves it; automatic text colors prefer white or navy before black.

- **v1.0.25** — added the standard direct-access guard to the template PHP files, made the preview picture smaller, and removed repeated changelog entries.

- **v1.0.24** — phone links: `+1` is now added only when your store's
  own country (Admin > Configuration > My Store > Country) is in the
  North American Numbering Plan — the United States, Canada, the US
  territories (Puerto Rico, Guam, U.S. Virgin Islands, American Samoa,
  Northern Mariana Islands), Bermuda and the NANP Caribbean countries.
  A store anywhere else dials its number exactly as typed, so a
  ten-digit Indian number or an eleven-digit Chinese number starting
  with 1 is never turned into a `+1` number. `(+44) ...`, the trunk
  zero in `+44 (0)20 ...`, and extensions written `ext. 12`, `x12` or
  `#12` are also understood now. **No phone number:** your wording is
  never rewritten. A footer/product-help message that does not mention
  `{phone}` shows exactly as you typed it; a message that does contain
  `{phone}` is hidden as a whole while no number is set — including
  anything else it says, such as opening hours — so remove `{phone}`
  from the message or set a number if you want it shown (the shipped
  product-help message still shows without its call sentence, and the
  shipped footer message is hidden). A custom shipping-estimator note
  that mentions `{phone}` likewise falls back to the default note when
  no number is set. "Dark" header style: the Sign In / My Account /
  Log Off button no longer goes white-on-white with keyboard (Tab)
  focus on a dark, mid-blue or mid-gray header background, and its
  phone link is white; the "light" footer style's store name and
  message are readable again; the home page banner lead text is white;
  a text-only number no longer starts the header line with a stray
  "·"; the contrast guard can now pick black, so mid-gray bars such as
  `#777777` pass 4.5:1; category tile pictures are shown whole
  (`object-fit: contain`) instead of cropped.

- **v1.0.23** — dark/mid-tone header colours fixed: prices, headings,
  the welcome bar and the home page banner no longer turn white-on-white
  when the header background is dark (the page accent colour is now
  guarded against white, and the logo/minimal-header buttons use the
  header text colour). The header phone link, Sign In button and
  address/hours line are contrast-guarded against the header background.
  Phone links are built in one place: a leading `+` you typed is kept,
  `+1` is added only for a ten-digit North American number (an
  eleven-digit number starting with 1 is normalised), and other numbers
  (for example `020 ...` or `01 23 ...`) dial exactly as typed — the
  header, banner, Quick View and every other phone link now agree. The
  call-us number is now used by every "call us" section, including the
  product-help and footer messages (`{phone}`), Call for Price, the home
  page banner, the pop-up cart, Quick View, newsletter messages and
  catalog downloads; the header and footer contact block keep the store
  phone. A store with no phone number anywhere no longer shows
  "Questions? Call ." or an empty header phone link. The shipping
  estimator note's "contact us" link is no longer double-escaped, and a
  custom note's `{phone}` is removed cleanly (any wording) when the
  store has no number (superseded in v1.0.24: the note is no longer
  edited — see above). The three settings behind this —
  `ZENX_TPL_CALL_US_PHONE`, `ZENX_TPL_SHIPPING_NOTE_ENABLED` and
  `ZENX_TPL_SHIPPING_NOTE_TEXT` — are set in the companion **zenX
  Template Settings v1.0.17** plugin (call-us phone on its
  Header & Menu tab; shipping note on its Cart & Checkout tab); without
  that plugin the template uses the store telephone from Admin >
  Configuration > My Store and the default note wording. A normal
  product page no longer stops with a fatal error on a store without
  the companion wholesale plugin (`zenx_wholesale_price()` is now
  called only when it exists). The package no longer bundles jQuery:
  it is loaded from the code.jquery.com CDN with core's fallback copy,
  exactly as the core template does. Crafted array parameters
  (`zenx_color[]=`, `zenx_price[]=`, `error_message[]=`, and their
  neighbours) no longer stop the search, listing, or header with a
  PHP error. The duplicate template screenshot at the template root
  was removed; the copy Zen Cart's Template Selection preview reads
  (`images/screenshot.png`) remains. Upgrading an existing
  install: also delete `includes/templates/zenx_bootstrap5/jscript/jquery.min.js`
  and `includes/templates/zenx_bootstrap5/screenshot.png` — copying
  the new files over does not remove them.

- **v1.0.22** — order-history search no longer stops with a fatal error
  on Zen Cart 2.0.x/2.1.x when an order's status has no name in the
  shopper's language (the `TEXT_UNKNOWN_ORDERS_STATUS_NAME` constant,
  added in Zen Cart 2.2, is now used only when it exists). Call-us
  phone: a product with no description now shows the real linked number
  (raw PHP was printed into the page and the number was missing), and
  every "call us" section uses one number — the new
  `ZENX_TPL_CALL_US_PHONE` setting when set, otherwise the Template
  Settings "Store phone" (`ZENX_TPL_HEADER_PHONE`), otherwise the
  store's customer-service/store telephone from Admin > Configuration >
  My Store. Nothing is hard-coded, and when no number exists anywhere
  the sentence is shown without a dangling "Call us at .". The shipped
  product-help message now includes `{phone}` (existing stores: add
  `{phone}` in Tools > Define Pages Editor if you want the number
  there). `html_header.php` brought up to Zen Cart 2.2.3 core
  (`X-Content-Type-Options: nosniff`, escaped store name in the author
  meta). Stock badge, product-page
  availability, and the listing/search availability filter now agree:
  a Stock item with none on hand badges "Ships from Vendor" (was "Out
  of Stock" beside a "Ships from Vendor" availability line), and the
  filter gains a separate "Special Order" option so blank-Shipping
  items are no longer listed under "Ships from Vendor". Shipping
  estimator note: `ZENX_TPL_SHIPPING_NOTE_ENABLED` turns the "Shipping
  look too high?" note off and `ZENX_TPL_SHIPPING_NOTE_TEXT` replaces
  its wording (`{phone}` = linked call-us number, `{contact}` = linked
  "contact us"). Cookie-notice button is now at least 44x44 px. The
  contrast guard now also covers the header, footer, and button
  colour pairs, and the default mid-gray text colours were darkened
  to pass WCAG 4.5:1 on white, cream, and the breadcrumb background.

- **v1.0.21** — product page stock line restyled (label badge, pipe
  separators, in-store count, box coverage, minimum order) and a
  choose-a-color callout style.

- **v1.0.20** — flooring unit labels: carpet, carpet tile, and sheet
  vinyl now read "/sq ft" like plank/laminate/hardwood/tile (the
  quantity calculator still shows the per-square-yard equivalent at
  price x 9). Shipping estimator: a "Shipping look too high?" note at
  the bottom of the estimator (page and pop-up) invites shoppers to
  contact the store — with the store's customer-service phone number
  when one is set — before checking out. Product attributes: the
  template now ships its own attributes template with the redundant
  "Please Choose:" heading removed. Attribute image swap: clicking a swapped attribute
  image opens that image in the lightbox instead of the original
  product image, and the swap stands down when zenX Attribute Stock
  owns image swapping so the two never fight (legacy
  `data-jns-attrib-image(s)` attribute names are still accepted for
  older observers). Template version string corrected (it read
  1.0.18 inside the 1.0.19 package). The template screenshot now
  ships in `images/` where Zen Cart's Template Selection preview
  looks for it.

- **v1.0.19** — Brands page completed (Template Settings > Brands):
  manufacturer website link under each brand (uses the URL saved on
  Catalog > Manufacturers, through the stock redirect so clicks are
  counted; brands with no URL show no link), link label, logos and
  names toggles, total/featured count line, find-a-brand filter,
  brands with no products, desktop columns, sort order, section
  headings, and a hide-manufacturer-IDs list that also applies to
  the homepage brand scroller.

- **v1.0.18** — stock badge logic fixed: a vendor shipping method/tag
  in the Shipping field (or the ships_from_vendor flag, or Flooring)
  now badges Ships from Vendor instead of Special Order. Special
  Order is only for items that are not stocked and not vendor-shipped
  (blank Shipping, e.g. labor/service). The product page Availability
  line follows the same rules.

- **v1.0.17** — all three stock badge labels are editable in zenX
  Template Settings > Product Page (In-stock, Ships-from-vendor, and
  Special-order badge labels; blank keeps the default). The labels are
  used on product cards, the product page availability line, and the
  listing/search availability filters.

- **v1.0.16** — Zen Cart 2.0/2.1 compatibility: page-JavaScript loading
  falls back to the pre-2.2 directory scan when
  `PageLoader::listModulePagesFiles()` is unavailable, and the hreflang
  module (added in 2.1) is skipped on 2.0. Tested on 2.0.0, 2.0.1,
  2.1.0, 2.2.1, 2.2.2, and 2.2.3.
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
  fail WCAG 4.5:1, the text swaps to white, navy or black, whichever reads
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

- Zen Cart **2.0.0 through 2.2.3** (tested on 2.0.0, 2.0.1, 2.1.0,
  2.2.1, 2.2.2, and 2.2.3).
- PHP 8.0 or later (Zen Cart 2.2.x itself requires PHP 8.2 or later).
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
**zenX Template Settings** plugin (separate package; **v1.0.15**). **Availability:** Template Settings v1.0.17 is a separate submission from this template and is not yet in the Zen Cart Plugin Library. Until it is, the shipping-note settings cannot be changed; the template still works, using your My Store telephone and the default shipping note.
Settings live in that plugin's `ZENX_TPL_*` configuration, so they
survive template-file upgrades. In that plugin, under **Tools > zenX
Template Settings**:

- **Header & Menu tab** — "Store phone" (shown in the header and footer
  contact block) and "Call-us phone (optional)"
  (`ZENX_TPL_CALL_US_PHONE`).
- **Cart & Checkout tab** — "Shipping estimator note"
  (`ZENX_TPL_SHIPPING_NOTE_ENABLED`) and its custom wording
  (`ZENX_TPL_SHIPPING_NOTE_TEXT`, both added in Template Settings
  v1.0.10). The custom wording is plain text — HTML typed there shows
  as text, not markup — with `{phone}` for the linked call-us number
  and `{contact}` for a linked "contact us". Blank wording uses the
  default note.

The footer message and the product-page help message are editable in
**Tools > Define Pages Editor** (`define_zenx_footer_message.php` and
`define_zenx_product_help.php`); use `{phone}` to insert your linked
call-us phone number, or leave a message blank to hide it.

**Which number shows where (the one definition):** every "call us"
section — product page help, footer message, Call for Price, search
with no matches, home page banner, pop-up cart, Quick View, newsletter
messages, catalog downloads and the shipping-estimator note — shows
the call-us number: `ZENX_TPL_CALL_US_PHONE` when set, otherwise the
Template Settings "Store phone", otherwise the store telephone from
Admin > Configuration > My Store. The header, footer contact block,
mobile menu, contact-page heading, invoice and catalog PDF page
footer keep the store phone. Set the call-us phone only when the
"call us" sections should show a different number from the header.
With no number anywhere, those sections omit
the number (no dangling "Call .") and the header shows no phone link.
Your own wording is never edited: a footer/product-help message
without `{phone}` shows exactly as typed, and a message containing
`{phone}` is hidden as a whole (everything else it says, opening
hours included) until you set a number or remove `{phone}` from it;
the shipped product-help message is the one exception and shows
without its call sentence. A custom shipping note containing
`{phone}` falls back to the default note.

**How to type phone numbers:** digits with `+ ( ) - .` and spaces, for
example `555-123-4567`, `1-555-123-4567` or `+44 20 7946 0958`. A
leading `+` is kept in the tap-to-call link. Without a `+`, `+1` is
added only when your store's country (Admin > Configuration > My
Store) uses `+1` — the United States, Canada, the US territories,
Bermuda and the NANP Caribbean — and the number is ten digits (or
eleven starting with 1); a store in any other country dials its
number exactly as typed, so type the `+` and country code if you
want one shown. `(+44) ...` and `+44 (0)20 ...` are understood. A
toll-free word with at least seven letters ("1-800-FLOWERS") dials
its keypad digits; a shorter one ("1-800-FLOORS") shows as plain
text with no link, so spell those out in digits. An extension
(`ext. 12`, `x12`, `#12`) is left out of the link.

## Companion plugins (all optional)

These zenX plugins were built alongside this template. Each is a
separate free (GPL) package — none of them is a paid add-on, and none
is required: the template works without them and simply does not show
the related feature. Install only the ones you want, from their own
Zen Cart Plugin Library listings as they are published there.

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

## Upgrade

**Save your messages first.** The copy replaces `define_zenx_footer_message.php`
and `define_zenx_product_help.php`. If you edited either, keep a copy and paste
your wording back with the Define Pages Editor.

Back up first, copy the new `includes/` folder over your store's
`includes/` (keeping structure), then re-check homepage, category,
product, cart, checkout, login, and My Account. There is no Plugin Manager
upgrade step for a template, and your Template Settings configuration is
not stored in these files.

**Upgrading to v1.0.20 or later — carpet priced by the square yard:**
since v1.0.20 the unit label for carpet, carpet tile, and sheet vinyl
reads "/sq ft" (before, carpet read "/sq yd"). The label changed, the
price did not. If your store prices carpet **by the square yard**, the
displayed price is still your per-square-yard price but now sits next
to a "/sq ft" label — check your carpet prices and either convert them
to per-square-foot (divide by 9) or do not upgrade until you have. The
quantity calculator still shows the per-square-yard equivalent
(price x 9).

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
- jQuery is not vendored in this package: it loads from the
  code.jquery.com CDN (as Zen Cart core does), falling back to core's
  own `template_default/jscript/jquery.min.js` copy.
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
