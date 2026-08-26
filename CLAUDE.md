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
- Frontend fallback discovery must not decorate arbitrary linked images; require a WooCommerce/Brizy product-grid context before treating a product link as a carousel card.
- Brizy product grids may lack stable Woo/Brizy wrapper classes; allow repeated product-card pattern detection, but never let a single standalone product-linked image qualify on its own.
- Preserve the original card image attributes before swapping carousel images and restore them on hover-off; otherwise Brizy/WooCommerce responsive thumbnails can be downgraded permanently in the DOM.
- Admin media selection must append new carousel images and dedupe by attachment ID; do not replace the whole selected list when the user returns later to add one more image.
- Admin carousel image list must support drag-to-reorder and move-up/down buttons so users can control the carousel rotation order without removing and re-adding images.
- Active carousel images should fill the card frame without distortion: use cover/crop behavior, preserve aspect ratio, and apply per-image focal point/zoom controls from product meta.
- Fade animation should use an overlay crossfade rather than fading the only image out before swapping; preserve original responsive image restoration and per-image framing.
- Admin framing UI should provide a visual drag/click preview for focal point plus numeric X/Y/zoom controls for precision/fallback.
- Product meta can be old-style `int[]` or new-style item arrays `{id,x,y,zoom}`; keep backward compatibility with existing saved products.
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
