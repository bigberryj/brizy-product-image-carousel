=== Brizy Product Image Carousel ===
Contributors: bigberryj
Tags: woocommerce, brizy, product gallery, carousel, product images
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.11
License: MIT
License URI: https://opensource.org/licenses/MIT

Adds hover-only carousel behaviour to WooCommerce product thumbnails in Brizy/category product grids using product-specific designated images.

== Description ==

Brizy Product Image Carousel enhances WooCommerce product thumbnail grids, including Brizy WooCommerce Products/category layouts.

The normal WooCommerce featured image remains the default thumbnail. The carousel uses only images designated in each product editor. Rotation starts only when hovering/focusing a product image/card, and previous/next arrows appear only while hovering/focusing.

Global settings are available under Settings > Brizy Product Carousel for animation, timing, contexts, preload, loop, selectors, arrow styling, AJAX fallback, and debug logging.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/brizy-product-image-carousel` or install the ZIP from Plugins > Add New > Upload Plugin.
2. Activate the plugin through the WordPress Plugins screen.
3. Edit WooCommerce products and choose images in the Brizy Carousel Images meta box.
4. Adjust Settings > Brizy Product Carousel if needed.

Important: the first updater-enabled release must be installed manually. Future releases published on GitHub can be installed from the WordPress Plugins update screen.

== GitHub Updates ==

This plugin uses Plugin Update Checker to read releases from:

https://github.com/bigberryj/brizy-product-image-carousel

If the GitHub repository is private, define a read-only token in `wp-config.php` or the server environment:

`BPIC_GITHUB_ACCESS_TOKEN`

Do not commit the token to the plugin.

== Changelog ==

= 1.0.11 =
* Keep header and mobile menu images static: navigation, menu thumbnails and their ancestors are never treated as product cards.
* Preserve carousel rotation and arrows on genuine WooCommerce/Brizy product grids.

= 1.0.10 =
* Adds drag-to-reorder and move-up/down buttons to the product editor carousel image list.
* Adds a grab-handle to each image for drag-and-drop reordering.
* Adds up/down arrow buttons for fine-grained position control.
* Preserves focal point, zoom, and framing controls during reordering.
* Keeps the v1.0.9 classless product-grid detection and v1.0.8 crossfade animation.

= 1.0.9 =
* Restores Brizy/WooCommerce product-grid detection for grids that do not expose the expected wrapper classes.
* Adds repeated product-card pattern detection while still ignoring one-off standalone product-linked images.
* Keeps the v1.0.7 standalone-image protection without requiring exact Brizy/Woo grid class names.

= 1.0.8 =
* Replaces same-image fade swapping with a smoother overlay crossfade.
* Keeps the outgoing image visible while the incoming carousel image fades in.
* Preserves responsive picture/source restoration and per-image focal/zoom framing during crossfades.

= 1.0.7 =
* Restricts frontend decoration to likely WooCommerce/Brizy product-grid cards.
* Stops standalone linked images from being treated as product carousel cards.
* Tightens product-link fallback discovery to require a product-grid context.

= 1.0.6 =
* Adds a drag/click visual crop-position preview for each carousel image in the product editor.
* Adds a focal-point marker and rule-of-thirds grid to make the card-frame crop easier to judge.
* Adds a zoom slider paired with the saved zoom number field.
* Uses medium-size images for admin crop previews when available.

= 1.0.5 =
* Adds per-carousel-image focal point controls in the product editor.
* Adds per-carousel-image zoom controls for better centered crops.
* Changes active carousel images to fill the card frame with centered/cropped cover behaviour while preserving aspect ratio.
* Keeps backward compatibility with existing saved attachment ID lists.

= 1.0.4 =
* Preserves image aspect ratio during active carousel display to avoid skewed portrait/vertical images.
* Fixes the product editor image picker so new selections append instead of replacing existing carousel images.
* Allows adding one carousel image now and returning later to add more.

= 1.0.3 =
* Fixed auto-rotation starting too narrowly by binding hover to the decorated product card.
* Uses full designated image URLs for carousel swaps to avoid blurry hover images.
* Restores the original image `src`, `srcset`, `sizes`, `loading`, and `<picture><source>` attributes on hover-off.

= 1.0.2 =
* Improved Brizy category/product-grid detection.
* Enqueues the frontend enhancer on non-standard Brizy pages when AJAX fallback is enabled.
* Clears picture/source srcset data during image swaps for better theme/page-builder compatibility.

= 1.0.1 =
* Added bundled Plugin Update Checker wiring.
* Added GitHub release ZIP workflow and verified release asset packaging.

= 1.0.0 =
* Initial standalone Brizy Product Image Carousel plugin.
* Added WooCommerce product editor meta box for designated hover carousel images.
* Added frontend hover-only carousel enhancement for product thumbnail grids.
* Added Settings > Brizy Product Carousel.
* Added GitHub update support via Plugin Update Checker.
