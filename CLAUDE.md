# Brizy Product Image Carousel

Standalone WordPress plugin for WooCommerce/Brizy product thumbnail grids.

## Rules

- Featured product image remains the default non-hover thumbnail.
- Carousel uses only images designated in each product's **Brizy Carousel Images** metabox.
- Carousel starts only on hover/focus of the product image/card.
- Arrows are hover/focus only.
- Do not hard-patch Brizy internals unless URL/selector matching becomes impossible.
- Category/product grids may be rendered by Brizy outside the main `$wp_query`; keep AJAX fallback enabled by default and enqueue frontend assets when it is enabled.
- Brizy/theme markup varies; frontend JS must discover cards from selectors and product links, not rely only on `li.product`.
- Preserve the original card image attributes before swapping carousel images and restore them on hover-off; otherwise Brizy/WooCommerce responsive thumbnails can be downgraded permanently in the DOM.
- Keep settings sanitisation strict: literal `1` for booleans, whitelists for contexts/animation, bounded integers for timing, positive IDs for images.
- Keep GitHub updater versions in lockstep: plugin header `Version`, `BPIC_VERSION`, stub `BPIC_VERSION`, and `readme.txt` `Stable tag`.
- Never hardcode GitHub updater tokens. Use `BPIC_GITHUB_ACCESS_TOKEN` in `wp-config.php` or server env only.

## Verification

Run before claiming done:

```bash
php qa/lint.php
php tests/run-tests.php
node --check assets/js/frontend.js
node --check assets/js/admin.js
```
