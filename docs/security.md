# Security Notes

## Trust boundaries

- Product carousel images are saved from `wp-admin` product edit screens.
- Global settings are saved from Settings → Brizy Product Carousel.
- Frontend visitors only receive sanitized product image URLs and alt text for products already present in the current query.
- AJAX fallback accepts visible product URLs from the page and resolves only same-site WooCommerce products with configured designated images.
- GitHub updater token, if needed for a private repository, is read only from `BPIC_GITHUB_ACCESS_TOKEN` constant or environment variable.

## Controls

- Product meta save requires a valid nonce and `edit_product` capability.
- Settings page requires `manage_woocommerce`.
- Settings values are whitelisted/clamped:
  - contexts: fixed allowlist
  - animation: `fade`, `slide`, `none`
  - timing: bounded integers
  - booleans: literal `1` only
  - selectors: tags stripped and length-limited
  - colors: hex/rgb/rgba allowlist
- Attachment IDs are converted to positive integers and deduped.
- AJAX fallback is nonce-protected and capped at 60 URLs per request.
- No GitHub token is committed or displayed by the plugin.

## Known limitations

The frontend enhancement depends on product-card markup containing a product permalink and image. If a Brizy template removes the product link entirely, use the advanced selectors or add a link back into the card template.
