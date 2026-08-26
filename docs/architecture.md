# Architecture

Brizy Product Image Carousel avoids modifying Brizy internals directly. Instead it uses a layered enhancement model:

1. **Product admin layer** stores an ordered list of designated attachment IDs in product post meta.
2. **Settings layer** stores global animation/timing/context/selector options in one WordPress option.
3. **Frontend data layer** scans the current WooCommerce query and exposes only products that have designated carousel images.
4. **AJAX fallback layer** resolves visible Brizy product links to product IDs when Brizy renders a separate grid query.
5. **Frontend enhancement layer** matches visible product cards by product permalink, decorates matching cards with hover arrows, and swaps image sources while hovered.

## Why URL matching?

Brizy product card markup can vary by module/template/version. Product links are the most stable identifier visible in the rendered card. If a card cannot be matched, no carousel is attached and the grid remains usable.

The AJAX fallback is same-origin and nonce-protected. It accepts at most 60 visible product URLs per request and returns public carousel image data only for URLs resolving to WooCommerce products with designated images.

## GitHub updates

The plugin bundles YahnisElsts Plugin Update Checker under `vendor/` and registers it from `includes/class-bpic-updater.php`.

- Repository: `https://github.com/bigberryj/brizy-product-image-carousel`
- Branch: `main`
- Release asset filter: `brizy-product-image-carousel.zip`
- Private repository token source: `BPIC_GITHUB_ACCESS_TOKEN` constant or environment variable

The first updater-enabled ZIP must be manually installed once. Future releases should be tagged and published with a ZIP asset built by `.github/workflows/release-plugin.yml`.

## Security notes

- Product save uses nonce verification and `edit_product` capability checks.
- Settings use `manage_woocommerce` capability and strict sanitisation.
- Image IDs are positive integers only and deduped.
- Frontend data is emitted through WordPress script localisation and escaped/sanitised before output.
- JavaScript removes `srcset`, `sizes`, and `loading` before image swaps to avoid browser/source-set conflicts.
