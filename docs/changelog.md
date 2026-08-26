# Changelog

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
