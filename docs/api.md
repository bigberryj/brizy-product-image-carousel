# API / Hooks

This plugin does not expose HTTP API endpoints.

## Stored option

`bpic_settings` stores global plugin settings. Use the WordPress Settings API; do not update directly without passing values through `BPIC_Plugin::sanitize_settings()`.

## Product meta

`_bpic_carousel_image_ids` stores an ordered array of attachment IDs on WooCommerce products.

## Public PHP methods useful for tests/integrations

- `BPIC_Plugin::sanitize_settings( mixed $input ): array`
- `BPIC_Plugin::sanitize_image_ids( mixed $raw ): array`
- `BPIC_Plugin::build_product_entry( int $product_id ): ?array`
