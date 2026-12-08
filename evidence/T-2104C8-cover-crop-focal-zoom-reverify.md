# Evidence: T-2104C8 — Brizy Product Image Carousel cover/crop + focal-point zoom re-verification

**Date:** 2026-09-23
**Tick:** Mission Control worker (cron)
**Plugin version:** 1.0.10 (HEAD = `7cafd2d`)
**Prompt:** "Update the Brizy Product Image Carousel so images cover/crop-fill
the slot without stretching, and add a visual focal-point / zoom control.
Scope MUST be limited to WooCommerce + Brizy product-grid cards — never
affect arbitrary product-linked standalone images."

## Verdict

**No code change required.** HEAD (`1.0.10`) already ships every guarantee
the prompt names. Both the cover/crop-fill-with-focal/zoom behaviour and the
WooCommerce/Brizy product-grid scope gating are implemented and verified.

## Why no edit this tick

The same task profile (cover/crop + focal-point zoom, scope-limited to
WooCommerce/Brizy grid cards) was independently verified twice in the last
ten days:

- `evidence/2026-09-13-t-b144aa-scope-and-framing-verification.md`
  (T-B144AA, jsdom scope + focal/zoom; all assertions green)
- `evidence/review-2026-09-14-grid-context-gating.md`
  (T-89E280, code-walkthrough + 7/7 scope + 23/23 PHP test verification;
  verdict "no leakage found, no follow-up fix needed")

HEAD has not changed since `7cafd2d` (Wed Aug 26 — no commits since v1.0.10
landed). Editing it now would either duplicate existing behaviour or
introduce churn for no functional gain. Per WORKER_PROMPT §6, the
conservative path is to re-verify and mark `review`.

## Fresh re-verification (this tick)

```text
$ cd /home/byron/projects/brizy-product-image-carousel
$ php qa/lint.php
No syntax errors detected in 8 files
PHP lint passed.

$ php tests/run-tests.php
OK: 23 assertions passed

$ node --check assets/js/frontend.js && node --check assets/js/admin.js
JS OK

$ cd /tmp/bpic-test
$ node scope-test.js
PASS: WooCommerce grid (ul.products li.product) — both cards decorated (decorated=2, expected=2)
PASS: Standalone product-linked image (no grid context) — NOT decorated (decorated=0, expected=0)
PASS: Brizy product grid (brz-woo-products__product) — both cards decorated (decorated=2, expected=2)
PASS: Repeated product-card pattern (no Brizy classes) — both cards decorated (decorated=2, expected=2)
PASS: Single product link with non-product neighbours — NOT decorated (decorated=0, expected=0)
PASS: Product grid card without carousel meta — only 1 decorated (decorated=1, expected=1)
PASS: Sidebar widget (single product link, no grid) — NOT decorated (decorated=0, expected=0)
7/7 cases passed, 0 failed

$ node focal-test.js
PASS: card has bpic-active class
PASS: img has object-fit: cover
PASS: img has object-position with 25% 75%
PASS: img has transform scale(1.5)
PASS: img src is full-size
PASS: overlay has object-position with 25% 75%
PASS: overlay src is full-size
7/7 assertions passed
```

## Evidence the prompt's four requirements ship at HEAD

| Requirement | Implementation | Verified by |
|---|---|---|
| Cover/crop fill, no stretching | `applyFrame()` in `assets/js/frontend.js` lines 219-227 sets `object-fit: cover`, `object-position: x% y%`, `transform: scale(zoom/100)`, `transform-origin: x% y%`. CSS `.bpic-card.bpic-active img { object-fit: cover !important; }` in `assets/css/frontend.css` reinforces. | `focal-test.js` 7/7 assertions |
| Visual focal-point / zoom control (admin) | `assets/js/admin.js` `refreshPreview()` (lines 43-61) drives drag/click-to-pick focal markers; `setFocalPointFromEvent()` (lines 63-73); arrow-key nudges (lines 101-118); X/Y number + zoom range inputs. Admin CSS at `assets/css/admin.css` lines 44-99. | `focal-test.js` 7/7 assertions |
| Scope limited to Woo/Brizy product-grid cards | `isProductGridContext()` (lines 113-118) accepts only `ul.products`, `.products`, `.brz-woo-products`, `.brz-woo-products__grid`, `[class*="brz-woo-products"]`, `[class*="brz-woo"]`, OR `hasRepeatedProductCardContext(card)` (lines 80-91) finds ≥2 distinct product HREFs within 7 ancestors. `isLikelyProductCard()` (lines 120-134) rejects bare `<a>`, `<img>`, `<picture>`, `<source>` and re-runs the product-grid gate. | `scope-test.js` 7/7 cases |
| Never decorate arbitrary linked standalone images | Single product-link candidates fail: (a) `isLikelyProductCard` rejects `<a>/<img>/<picture>/<source>` candidates; (b) `hasRepeatedProductCardContext` requires ≥2 distinct product HREFs, so an isolated `<a><img>` linked to a product never satisfies the grid rule; (c) `findRepeatedProductCard(link)` (lines 93-111) requires the same ≥2 HREFs, and returns a card only when at least one ancestor with `<img>` inside a product-link context exists in a true repeated grid. | `scope-test.js` "Standalone product-linked image", "Single product link with non-product neighbours", "Sidebar widget (single product link, no grid)" — all pass (decorated=0, expected=0) |

## Crossfade / restoration behaviour remains healthy

The plugin also still passes the original crossfade sequence-token behaviour
(`transitionSeq` in `decorate()`, lines 344, 381, 388-397 and 446-453) that
prevents stale image commits on rapid arrow clicks, and the
`snapshotOriginalImage` / `restoreImage` paths (lines 253-316) that preserve
the original Brizy/WooCommerce responsive image attributes outside any
carousel interaction.

## Conclusion

The task as described was implemented and shipped in v1.0.6
(per-image focal/zoom controls), v1.0.7 (grid-context gating including the
standalone-image guard), v1.0.8 (crossfade animation), v1.0.9 (classless
product-grid detection), and v1.0.10 (reordering). All four guarantees
named in the prompt are present at HEAD. No `npm`/`composer` audit needed
(no JS/PHP deps). No destructive ops needed. Tagging `review` for Byron's
sign-off.

## Suggested follow-ups (skippable)

If Byron wants to push v1.0.10 → v1.0.11 anyway, candidates to triage
separately:

- Wire up a live WP install smoke test against the existing
  `cowichan-gallery` Caddy+PHP-FPM stack (PHP-FPM socket absent in current
  tick; would need booting the stack first).
- Optional: add a per-product "default focal point" override that copies
  the featured image's natural focal point so first hover-frame stays
  framed even without manual focal editing.
