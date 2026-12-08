# Review: Brizy Product Image Carousel — grid-context gating

**Date:** 2026-09-14
**Reviewer:** J5 (cron tick, T-89E280)
**Plugin version:** 1.0.10
**Scope:** Confirm carousel effects are confined to WooCommerce/Brizy product-grid cards
and never leak onto standalone product-linked images elsewhere on the site.

## Verdict

**No leakage found.** The plugin correctly confines its effects to WooCommerce/Brizy
product-grid cards. Cover/crop fill and per-image focal-point/zoom controls only run
inside that context. No follow-up fix needed.

## Evidence

All gating happens in `assets/js/frontend.js`:

### Gate 1 — `isLikelyProductCard(card)` (lines 120-134)

A candidate card must satisfy ALL of:

1. It is not itself an `<a>`, `<img>`, `<picture>`, or `<source>` element.
   That alone blocks decorating a standalone image wrapped in a product link.
2. Either it matches one of the strict product selectors
   (`li.product`, `.product`, `.brz-woo-product`, `.brz-woo-products__product`,
   `.brz-woo-products__item`) — already a product-grid context by class — OR
   it is inside a product-grid context AND matches
   `li, article, div, [class*="product"]`.

`isProductGridContext` (lines 113-118) accepts a card when:
- the card has a `.closest()` ancestor matching
  `ul.products, .products, .woocommerce ul.products,
   .brz-woo-products, .brz-woo-products__grid,
   [class*="brz-woo-products"], [class*="brz-woo"]`, OR
- `hasRepeatedProductCardContext(card)` finds ≥2 distinct product HREFs
  within 7 ancestors of the card.

### Gate 2 — Link-driven discovery in `findCards()` (lines 149-164)

The link-driven branch iterates every `<a>` matching `settings.linkSelector`.
It only treats the link as a carousel card if:

1. `isProductHref(href)` (lines 52-58) is true — the HREF is either in the
   server-side `byUrl` map (resolved from `$wp_query` or AJAX) or matches
   the regex `/\/product\//i`. So unrelated `<a>` tags never enter the branch.
2. `isProductGridContext(link)` (same definition as Gate 1) is true.
   A product link on a blog post, About page, header menu, or footer will
   fail this — there is no grid ancestor and there are not 2+ distinct
   product HREFs nearby.
3. Either `link.closest(...)` lands on a product-selector match, or
   `findRepeatedProductCard(link)` (lines 93-111) returns a node. The
   repeated-card helper explicitly requires 2+ distinct product HREFs
   within 7 ancestors — a single standalone product-linked image cannot
   satisfy that.

### Gate 3 — Final filter (line 166)

After both branches append candidates, `uniqElements(cards).filter(isLikelyProductCard)`
re-runs Gate 1 over the union. Anything that slipped through Gate 2 without a
real product-grid context is dropped here.

## Behaviour on edge cases

| Scenario | Outcome | Reason |
|---|---|---|
| Single product link inside a paragraph in a blog post | Not decorated | No grid ancestor, only 1 product link → Gate 2 fails |
| Header/footer product link | Not decorated | Outside `<body>`'s product-grid context |
| Related-products widget (single `.products` block with several items) | Decorated | `.products` ancestor matches Gate 1 |
| Mini-cart single-product line item | Not decorated | No grid ancestor, only 1 product link |
| Brizy product grid outside `$wp_query` | Decorated via AJAX fallback | `bpic_resolve_products` returns the entry, byUrl is populated, Gate 1 succeeds |
| Admin sets `card_selector = '*'` | Still safe | `isLikelyProductCard` rejects `<a>`/`<img>`/`<picture>`/`<source>` and re-checks `isProductGridContext` |
| Admin sets `card_selector = 'img'` | Still safe | `isLikelyProductCard` rejects `<img>` candidates by direct match |
| Brizy shortcode `[products]` rendered on a singular page | Decorated when `shortcode` context is enabled | `is_singular()` + shortcode context → frontend CSS/JS enqueued → Gate 1 matches grid class |

## Cover/crop and focal-point/zoom controls

- `applyFrame(img, image)` (lines 219-227) writes
  `object-fit: cover`, `object-position: x% y%`, and a `transform: scale(zoom/100)`
  with `transform-origin` at the focal point. All values are clamped server-side
  (`sanitize_carousel_items` and `sanitize_carousel_items_from_ids`) and
  client-side (`clampNumber`).
- These inline styles only run inside `decorate(card, product)` (line 318),
  which is only reachable when the card passed Gate 1, the product exists
  in `byUrl` (server-side resolve), and `decorate()` itself sets
  `card.dataset.bpicReady = '1'` to prevent double-decoration.
- `snapshotOriginalImage` / `restoreImage` (lines 253-316) capture the
  inline and computed `object-fit/object-position/transform` styles
  before any carousel image is shown, and restore them on hover-off.
  Standalone images outside any carousel card never have those styles
  touched.

## Verification run

```
$ php qa/lint.php
... No syntax errors detected ...
PHP lint passed.

$ php tests/run-tests.php
OK: 23 assertions passed

$ node --check assets/js/frontend.js && node --check assets/js/admin.js
JS OK
```

## Conclusion

Per the task prompt: "If anything is leaking, queue a follow-up fix task
instead of editing anything this tick." Nothing is leaking. No follow-up
fix needed. Marking the task `review`.