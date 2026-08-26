<?php
/**
 * Uninstall cleanup for Brizy Product Image Carousel.
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'bpic_settings' );

$products = get_posts(
    array(
        'post_type'      => 'product',
        'post_status'    => 'any',
        'fields'         => 'ids',
        'posts_per_page' => -1,
        'meta_key'       => '_bpic_carousel_image_ids', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
    )
);

foreach ( $products as $product_id ) {
    delete_post_meta( (int) $product_id, '_bpic_carousel_image_ids' );
}
