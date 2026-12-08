# Changelog

## 1.0.11 - 2026-12-07

- Exclude headers, navigation landmarks, menu items, mobile drawers and static menu thumbnails before carousel discovery, repeated-card detection and decoration.
- Ignore navigation product-image links when counting repeated product cards; never decorate an ancestor containing navigation.
- Preserve known WooCommerce/Brizy grids and classless repeated-card detection. No menu images, URLs, settings or product metadata changed.
- Retain Chromium regressions for navigation exclusions, positive grid behavior and real desktop/phone hover verification.

## 1.0.10 - 2026-08-26

- Adds drag-to-reorder and move-up/down buttons to the product editor carousel image list.
- Adds a grab-handle to each image for drag-and-drop reordering.
- Adds up/down arrow buttons for fine-grained position control.
- Preserves focal point, zoom, and framing controls during reordering.
- Keeps the v1.0.9 classless product-grid detection and v1.0.8 crossfade animation.

## 1.0.9 - 2026-08-26

- Restored Brizy/WooCommerce product-grid detection for grids that do not expose the expected wrapper classes.
- Added repeated product-card pattern detection: containers with multiple product image links can qualify as product grids even without canonical Woo/Brizy classes.
- Preserved the v1.0.7 standalone-image protection: a single image linked to a product is still ignored because it has no repeated product-card siblings.

## 1.0.8 - 2026-08-26

- Replaced same-image opacity fade swapping with an overlay crossfade for smoother carousel transitions.
- Keeps the outgoing image visible while the incoming carousel image fades in, then commits the real image behind the overlay.
- Preserves responsive picture/source restoration and per-image focal/zoom framing during crossfades.
- Guards overlapping transitions with a sequence token so rapid arrow clicks cannot commit stale images out of order.

## 1.0.7 - 2026-08-26

- Restricted frontend decoration to likely WooCommerce/Brizy product-grid cards.
- Stopped standalone linked images from being decorated just because their link points at a product with carousel images.
- Tightened fallback product-link discovery to require a product-grid context before resolving/decorating a card.

## 1.0.6 - 2026-08-26

- Added a drag/click visual crop-position preview for each carousel image in the product editor.
- Added a focal-point marker and rule-of-thirds grid overlay for judging the card-frame crop.
- Added a zoom slider paired with the existing sanitized zoom number input.
- Uses WordPress `medium` images for the admin crop preview when available, with thumbnail fallback.

## 1.0.5 - 2026-08-26

- Added per-image framing controls to the product editor meta box: focal X, focal Y, and zoom.
- Changed active carousel image display from `contain` to `cover` so vertical images fill the product card frame without distortion.
- Applies each image's focal point and zoom on the frontend using `object-position`, `transform`, and `transform-origin`.
- Keeps backward compatibility with previously saved `_bpic_carousel_image_ids` values that were plain attachment ID arrays.

## 1.0.4 - 2026-08-26

- Added active-carousel `object-fit: contain` styling so portrait/vertical designated images keep their original aspect ratio instead of stretching to the product-card image box.
- Changed the admin media picker to use additive multi-select mode.
- Fixed product editor image selection to append newly selected image IDs and skip duplicates instead of replacing the existing carousel image list.

## 1.0.3 - 2026-08-26

- Fixed hover auto-rotation not starting when the pointer entered a Brizy card wrapper instead of the inner `<img>` node.
- Changed carousel swaps to use each designated image's full-size URL when available instead of the WooCommerce thumbnail URL.
- Preserved and restored the original Brizy/WooCommerce image attributes on hover-off: `src`, `srcset`, `sizes`, `loading`, `alt`, and parent `<picture><source>` attributes.
- Ensured manual arrow clicks mark the card as active and restart the rotation timer.

## 1.0.2 - 2026-08-26

- Fixed frontend enhancer not loading/decorating some Brizy category/product-grid pages when the module renders outside the main WooCommerce query.
- Expanded default Brizy/WooCommerce product card selectors.
- Added fallback card discovery from product links.
- Cleared parent `<picture><source>` `srcset`/`sizes` values during image swaps so responsive image sources do not override carousel image changes.

## 1.0.1 - 2026-08-26

- Added bundled Plugin Update Checker wiring for WordPress plugin-page updates from GitHub releases.
- Added GitHub Actions release workflow that publishes `brizy-product-image-carousel.zip` with the correct WordPress plugin root folder.
- Added WordPress.org-style `readme.txt` with lockstep `Stable tag: 1.0.1`.
- Verified release asset packaging includes the plugin root, main plugin file, `readme.txt`, bundled updater, and updater registration class.

## 1.0.0 - 2026-08-26

- Initial standalone Brizy Product Image Carousel plugin.
- Added WooCommerce product editor meta box for designated hover carousel images.
- Added Settings → Brizy Product Carousel for enable/context/timing/animation/preload/loop/selectors/arrow styling/debug options.
- Added frontend hover-only carousel enhancement for product thumbnail grids.
- Added nonce-protected AJAX fallback for Brizy product grids rendered outside the main WooCommerce query.
- Added uninstall cleanup for plugin option and product meta.
- Added CLI lint/test tooling and stored-data documentation.
