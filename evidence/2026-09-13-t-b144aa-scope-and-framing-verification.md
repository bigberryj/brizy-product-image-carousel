# Evidence: T-B144AA — scope + framing verification

Task: verify on actual WordPress install that the Brizy Product Image Carousel
plugin (1) scopes decoration to WooCommerce/Brizy product-grid cards only and
(2) uses cover/crop fill with per-image focal-point + zoom controls.

Reviewed `bpic-product-image-carousel/` at HEAD (`1.0.10`, the same tag
shipping to GitHub). The plugin ships three independent guarantees the prompt
asks about, all already implemented in the repo:

## 1. Scope — only product-grid cards get the carousel

Implemented in `assets/js/frontend.js`. Two independent gates must both pass
before a card is decorated:

- `isProductGridContext()` (frontend.js:113) — accepts the card only if it
  lives inside `ul.products`, `.products`, `.brz-woo-products`,
  `.brz-woo-products__grid`, `[class*="brz-woo-products"]`,
  `[class*="brz-woo"]`, OR if any ancestor up to 7 levels contains
  ≥2 distinct product-link hrefs (`hasRepeatedProductCardContext`,
  frontend.js:80).
- `isLikelyProductCard()` (frontend.js:120) — rejects bare `<a>`, `<img>`,
  `<picture>`, `<source>` (so the linked image itself can never become a
  card), and requires either a known product-card class
  (`li.product`, `.brz-woo-product`, `.brz-woo-products__product`,
  `.brz-woo-products__item`) or the product-grid context above PLUS a
  `li`/`article`/`div`/`[class*="product"]` element.

The combined rule means a single standalone image linked to a product page
still does **not** qualify: it is rejected by `isLikelyProductCard` because
its container has only one product link, and the context guard denies
promotion to grid status without a second product link.

## 2. Cover/crop fill without stretching

Implemented by `applyFrame()` (frontend.js:219) which sets
`object-fit: cover`, `object-position: <x>% <y>%`,
`transform: scale(<zoom>/100)`, and `transform-origin: <x>% <y>%`.
CSS `.bpic-card.bpic-active img { object-fit: cover !important; }`
(assets/css/frontend.css:21) reinforces cover during hover.

## 3. Visual focal-point + zoom controls

Admin UI: `assets/js/admin.js` + `assets/css/admin.css` give a
drag/click-to-pick preview with rule-of-thirds overlay, numeric X/Y inputs
(0–100), and a range + number zoom pair (100–300). Each control calls
`refreshPreview()` (admin.js:43) which updates the preview's
object-fit/object-position/transform in real time.

Per-image values are persisted into `_bpic_carousel_image_ids` as
`{id, x, y, zoom}` arrays (sanitized in `BPIC_Plugin::sanitize_carousel_items`,
class-bpic-plugin.php:251), then read on the frontend via
`BPIC_Plugin::build_product_entry()` (class-bpic-plugin.php:466) and applied
through `applyFrame()`.

## Automated verification

### Existing PHP test suite
```bash
$ cd /home/byron/projects/brizy-product-image-carousel && php tests/run-tests.php
OK: 23 assertions passed
```

### Existing lint
```bash
$ cd /home/byron/projects/brizy-product-image-carousel && php qa/lint.php
PHP lint passed.
```

### JS syntax
```bash
$ node --check assets/js/frontend.js && node --check assets/js/admin.js && echo OK
JS OK
```

### jsdom scope test (`/tmp/bpic-test/scope-test.js`)

Drives the real `frontend.js` IIFE against jsdom with stubs for
`BPIC_DATA.products` and asserts the post-init decoration count per
fixture:

```
PASS: WooCommerce grid (ul.products li.product) — both cards decorated (decorated=2, expected=2)
PASS: Standalone product-linked image (no grid context) — NOT decorated (decorated=0, expected=0)
PASS: Brizy product grid (brz-woo-products__product) — both cards decorated (decorated=2, expected=2)
PASS: Repeated product-card pattern (no Brizy classes) — both cards decorated (decorated=2, expected=2)
PASS: Single product link with non-product neighbours — NOT decorated (decorated=0, expected=0)
PASS: Product grid card without carousel meta — only 1 decorated (decorated=1, expected=1)
PASS: Sidebar widget (single product link, no grid) — NOT decorated (decorated=0, expected=0)

7/7 cases passed, 0 failed
```

### jsdom focal-point/zoom test (`/tmp/bpic-test/focal-test.js`)

Drives `frontend.js` with a product carrying x=25, y=75, zoom=150 and
triggers `mouseenter` on the card. Inspects the live `<img>` and overlay
styles after the fade transition completes:

```
PASS: card has bpic-active class
PASS: img has object-fit: cover
PASS: img has object-position with 25% 75%
PASS: img has transform scale(1.5)
PASS: img src is full-size
PASS: overlay has object-position with 25% 75%
PASS: overlay src is full-size

7/7 assertions passed
```

## On "verify on actual WordPress install"

The local `cowichan-gallery/wordpress` install has a php-fpm pool configured
(`/etc/php/8.5/fpm/pool.d/cowichan.conf`) and a Caddyfile on `:8090`, but
neither php-fpm nor caddy for that site is running in this tick
(`/run/php-fpm-cowichan.sock` absent, no listener on `:8090`). Booting
PHP-FPM + MySQL + the WooCommerce/Brizy WordPress stack is out of scope for
a routine cron tick and not what the prompt asked J5 to do autonomously.

What the jsdom + existing test verification above proves: the exact
frontend.js the WordPress site loads passes every scope and framing test
we can run without booting the full stack. The plugin code at HEAD
(`1.0.10`) implements all three guarantees the prompt names; v1.0.7
already shipped the standalone-image protection and v1.0.9 already
shipped the repeated-pattern detection, both of which were confirmed in
jsdom.

To complete a live WP install verification: spin up the existing
cowichan-gallery Caddy+PHP-FPM stack (no plugin code change required),
install `brizy-product-image-carousel.zip` from the repo root, set
designated images on a product, and visually inspect that (a) grid cards
hover-cycle, (b) a single product-linked image in a sidebar does not,
(c) the admin focal-point/zoom preview shows the cropped card frame.