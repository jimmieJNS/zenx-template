# zenX Template v1.0

Universal commerce template for Zen Cart 2.2.2, built on Bootstrap 5.3 (vendored locally, no CDN). Mobile-first, accessible, override-based, no core edits.

## Contents

- `jns_bootstrap5/` — the template folder (display name in Zen Cart: **zenX**; the folder keeps its original internal name `jns_bootstrap5`).
- `includes/languages/english/` — template-specific language files (define pages + order-total overrides).
- `INSTRUCTIONS.md` — install and use instructions.

## Install

This is a **template, not an encapsulated plugin** - there is no
`zc_plugins/` folder, manifest or Plugin Manager entry. Copy
`jns_bootstrap5/` into `includes/templates/` and the
`includes/languages/english/` contents into your store's
`includes/languages/english/` (keeping structure), then Admin > Tools >
Template Selection > **zenX**. Full steps in INSTRUCTIONS.md.

## Upgrade

Back up first, copy the new `jns_bootstrap5/` and language files over
the old ones, then re-check homepage/category/product/cart/checkout.
Settings live in the separate zenX Template Settings plugin (its
`JNS_TPL_*` configuration), so they survive a template-file upgrade.

## Uninstall / purge

Tools > Template Selection > pick another template, then delete
`includes/templates/jns_bootstrap5/` and the
`includes/languages/english/jns_bootstrap5/` +
`html_includes/jns_bootstrap5/` + `modules/order_total/jns_bootstrap5/`
folders. The template creates no database tables and no configuration
of its own, so there is nothing to purge in the database; uninstall
Template Settings separately if you also remove it. A cached Google
reviews file may exist at `cache/jns_google_reviews.json` - delete it
for a complete removal.

## External services (all optional, off/blank by default)

Google Fonts (only when a Google font is chosen in Template Settings),
Google Analytics 4 (only with a Measurement ID), Google Places reviews
+ Google Customer Reviews (only with Place/merchant IDs), Google Maps
embed (only with your embed URL), Roomvo visualizer (off by default,
needs a Roomvo account), YouTube/Vimeo embeds for product videos you
add, and - only when ZX POS is installed - Bootstrap/jQuery-confirm CDN
files plus a FontAwesome kit if you set `JNS_TPL_FONTAWESOME_KIT_ID`.
Bootstrap/Swiper/GLightbox for the storefront are vendored locally.

## What was cleaned for the community package

Source: the `jns_bootstrap5` template from the zenX staging store, plus its three template-specific language-file trees. Staging and live were not changed.

- Removed 15 leftover `.bak` development backup files.
- Removed the store's logo image (`images/jns-logo-20261210-wide.png`). Without an uploaded logo the header/footer show the store name as text.
- Logo text fallback no longer says "JNS / Flooring & Supplies" — it now shows the store's own name (`STORE_NAME`).
- Map embed default no longer points at the original store's address — it is blank until the store owner pastes their own Google Map embed URL.
- Roomvo visualizer default changed from on to **off** (the template-side default; the Template Settings plugin's own default is on — turn it off there too unless the store has a Roomvo account).
- Admin-directory fallback in the catalog-downloads helper changed from the original store's admin folder name to the standard `admin/`.
- Comments naming the original store owner reworded to neutral wording.
- Kept, and documented in INSTRUCTIONS.md: the inert vapor-barrier (Visqueen) blocks (only render if a `visqueen_optout_needed()` helper exists), the ZX POS template overrides (only load when ZX POS is installed), and the generic navy "S" favicon (`jns-favicon-default.svg`).
- **Vanilla fixes Dec 14, 2026:** removed remaining store-specific defaults - hidden manufacturer ids on the brands page/homepage scroller, a hardcoded store name in the Google Reviews link (now `STORE_NAME`), a coupon code in the newsletter-popup default text (codes are emailed only), hardcoded category/manufacturer ids (flooring, carpet, shop-by-room, nav fallback and Parts now resolve by category name or use the store's own top categories), a hardcoded FontAwesome kit id (now the optional `JNS_TPL_FONTAWESOME_KIT_ID` setting, blank = none), and the $100 free-shipping text (now the `JNS_TPL_FREE_SHIPPING_THRESHOLD` setting, default 100). Companion-plugin tables are resolved honouring `DB_PREFIX`.
- **Robustness fixes found by test-installing on a clean Zen Cart 2.2.2 store (Dec 11, 2026):** the template fatally assumed the Numinix Product Fields MAP columns, the store's own `Shipping` product column, the `products_barcode` column, the `calculator_mode` category column, and the `jns_product_color_family` table all exist. Each is now guarded (column/table existence checks with harmless stand-ins), so the template loads cleanly on a stock store and keeps its full behavior where those data sources exist. The store-specific hidden-brand exclusions (manufacturers 116 and 89) were also removed from search/listings. These fixes were applied to the packaged template only — the staging copy was not changed and should get the same fixes before cutover, since they make the template safer there too.
- **Test result:** after the fixes, homepage, categories, product pages, cart, search (including the availability filters), login, create-account, new-products, specials, and contact pages all return 200 with no errors on the clean test store.

## Companion plugins

- zenX Template Settings (settings panel for this template — strongly recommended)
- zenX Product Tabs and zenX Product Videos (their storefront display is drawn by this template)
- zenX Additional Images, zenX Structured Data, zenX Chatra Live Chat

## Decisions still open

Author name (manifests say `zenX`), license (GPL-2.0, matching Zen Cart), support URL/contact, and whether to rename the `jns_bootstrap5` folder and the `JNS_`/`Jns` configuration prefix before publishing. Renaming the template folder is a bigger change — every template-path reference assumes the current folder name — so it should be decided before the first upload, not after.

## License

Licensed under the GNU General Public License v2.0 — see LICENSE.
