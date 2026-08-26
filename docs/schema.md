# Stored Data Schema

No custom database tables are created.

## WordPress option: `bpic_settings`

| Key | Type | Default | Notes |
|---|---:|---|---|
| enabled | int | `1` | Literal `1` enables frontend enhancement. |
| contexts | string[] | `shop`, `product_cat`, `product_tag`, `search` | Whitelisted page contexts. |
| interval_ms | int | `1800` | Clamped 600–10000. |
| transition_ms | int | `260` | Clamped 0–2000. |
| animation | string | `fade` | `fade`, `slide`, or `none`. |
| preload | int | `1` | Literal `1` preloads carousel images. |
| loop | int | `1` | Literal `1` loops carousel images. |
| ajax_fallback | int | `1` | Literal `1` enables same-origin AJAX URL resolution for Brizy-rendered grids outside the main query. |
| card_selector | string | see settings page | CSS selector used to find product cards. |
| image_selector | string | see settings page | CSS selector used to find the product image within a card. |
| link_selector | string | `a[href]` | CSS selector used to find product links for matching. |
| arrow_color | string | `#ffffff` | Strict hex/rgb/rgba CSS color. |
| arrow_background | string | `rgba(17, 24, 39, 0.72)` | Strict hex/rgb/rgba CSS color. |
| debug | int | `0` | Literal `1` logs frontend details to console. |

## Product post meta: `_bpic_carousel_image_ids`

| Stored on | Type | Notes |
|---|---|---|
| WooCommerce `product` posts | `int[]` | Ordered list of designated attachment IDs for hover carousel. Positive integers only; duplicates removed. |

## Relationships

```mermaid
erDiagram
    WP_POSTS_PRODUCT ||--o{ BPIC_PRODUCT_META : stores
    WP_POSTS_ATTACHMENT ||--o{ BPIC_PRODUCT_META : referenced_by

    WP_POSTS_PRODUCT {
        bigint ID PK
        string post_type "product"
    }

    WP_POSTS_ATTACHMENT {
        bigint ID PK
        string post_type "attachment"
    }

    BPIC_PRODUCT_META {
        bigint post_id FK
        string meta_key "_bpic_carousel_image_ids"
        int_array meta_value "ordered attachment IDs"
    }
```

Uninstall removes the option and product meta values.
