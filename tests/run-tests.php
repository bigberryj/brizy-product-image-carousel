<?php
/** CLI tests for Brizy Product Image Carousel. */

declare(strict_types=1);

require_once __DIR__ . '/../qa/phpstan-wordpress-stubs.php';
require_once __DIR__ . '/../includes/class-bpic-plugin.php';

$assertions = 0;

function bpic_reset_state(): void {
    $GLOBALS['__wp_options'] = array();
    $GLOBALS['__wp_post_meta'] = array();
    $GLOBALS['__wp_images'] = array();
    $GLOBALS['__wp_posts'] = array();
    $GLOBALS['__wc_products'] = array();
    $GLOBALS['__wp_can_manage'] = true;
    $_POST = array();
}

function assert_same( $expected, $actual, string $message ): void {
    global $assertions;
    $assertions++;
    if ( $expected !== $actual ) {
        fwrite( STDERR, "FAIL: {$message}
Expected: " . var_export( $expected, true ) . "
Actual:   " . var_export( $actual, true ) . "
" );
        exit( 1 );
    }
}

bpic_reset_state();
$settings = BPIC_Plugin::sanitize_settings(
    array(
        'enabled' => 'garbage',
        'contexts' => array( 'shop', 'evil<script>', 'product_cat', 'shop' ),
        'interval_ms' => 50,
        'transition_ms' => 99999,
        'animation' => 'spin',
        'preload' => 'yes',
        'loop' => 1,
        'card_selector' => '<b>.product</b>',
        'arrow_color' => 'javascript:bad',
        'arrow_background' => 'rgba(1, 2, 3, 0.4)',
    )
);
assert_same( 0, $settings['enabled'], 'enabled must require literal 1' );
assert_same( array( 'shop', 'product_cat' ), $settings['contexts'], 'contexts are whitelisted and deduped' );
assert_same( 1800, $settings['interval_ms'], 'interval clamps to default when out of range' );
assert_same( 260, $settings['transition_ms'], 'transition clamps to default when out of range' );
assert_same( 'fade', $settings['animation'], 'animation falls back on unknown values' );
assert_same( 0, $settings['preload'], 'preload must require literal 1' );
assert_same( '.product', $settings['card_selector'], 'selectors are stripped of tags' );
assert_same( '#ffffff', $settings['arrow_color'], 'invalid arrow color falls back' );
assert_same( 'rgba(1, 2, 3, 0.4)', $settings['arrow_background'], 'rgba arrow background is allowed' );

assert_same( array( 4, 7, 9 ), BPIC_Plugin::sanitize_image_ids( '4, -3, 0, 7, 7 9 nope' ), 'image IDs are positive, numeric and unique' );
assert_same( array(), BPIC_Plugin::sanitize_image_ids( (object) array( 'id' => 1 ) ), 'non-array/non-string image IDs return empty array' );
assert_same(
    array(
        array( 'id' => 4, 'x' => 50, 'y' => 50, 'zoom' => 100 ),
        array( 'id' => 7, 'x' => 25, 'y' => 75, 'zoom' => 150 ),
    ),
    BPIC_Plugin::sanitize_carousel_items(
        array(
            4,
            array( 'id' => 7, 'x' => 25, 'y' => 75, 'zoom' => 150 ),
            array( 'id' => 7, 'x' => 90, 'y' => 90, 'zoom' => 300 ),
            array( 'id' => -2, 'x' => 50 ),
        )
    ),
    'carousel item sanitizer supports legacy IDs and per-image crop data'
);
assert_same(
    array(
        array( 'id' => 5, 'x' => 10, 'y' => 90, 'zoom' => 125 ),
        array( 'id' => 6, 'x' => 50, 'y' => 50, 'zoom' => 100 ),
    ),
    BPIC_Plugin::sanitize_carousel_items_from_ids(
        array( 5, 6 ),
        array(
            5 => array( 'x' => 10, 'y' => 90, 'zoom' => 125 ),
            6 => array( 'x' => -10, 'y' => 999, 'zoom' => 20 ),
        )
    ),
    'carousel frame inputs are bounded with safe defaults'
);

bpic_reset_state();
$GLOBALS['__wp_post_meta'][12][BPIC_META_KEY] = array(
    array( 'id' => 22, 'x' => 30, 'y' => 70, 'zoom' => 140 ),
    23,
    0,
    22,
);
$GLOBALS['__wp_post_meta'][22]['_wp_attachment_image_alt'] = 'Back view';
$GLOBALS['__wp_post_meta'][23]['_wp_attachment_image_alt'] = 'Side view';
$GLOBALS['__wp_images'][90]['woocommerce_thumbnail'] = 'https://example.test/uploads/default.jpg';
$GLOBALS['__wp_images'][22]['woocommerce_thumbnail'] = 'https://example.test/uploads/back.jpg';
$GLOBALS['__wp_images'][22]['full'] = 'https://example.test/uploads/back-full.jpg';
$GLOBALS['__wp_images'][23]['woocommerce_thumbnail'] = 'https://example.test/uploads/side.jpg';
$GLOBALS['__wp_posts'][12]['type'] = 'product';
$GLOBALS['__wc_products'][12] = new WC_Product( 12, 90 );
$entry = BPIC_Plugin::get_instance()->build_product_entry( 12 );
assert_same( 12, $entry['id'], 'product entry keeps product ID' );
assert_same( 'https://example.test/uploads/default.jpg', $entry['defaultSrc'], 'featured image is default display image' );
assert_same( 2, count( $entry['images'] ), 'only designated valid images are used for carousel' );
assert_same( 'Back view', $entry['images'][0]['alt'], 'attachment alt text is included' );
assert_same( 30, $entry['images'][0]['x'], 'per-image focal x is included' );
assert_same( 70, $entry['images'][0]['y'], 'per-image focal y is included' );
assert_same( 140, $entry['images'][0]['zoom'], 'per-image zoom is included' );

bpic_reset_state();
$GLOBALS['__wp_post_meta'][12][BPIC_META_KEY] = array();
$GLOBALS['__wc_products'][12] = new WC_Product( 12, 90 );
assert_same( null, BPIC_Plugin::get_instance()->build_product_entry( 12 ), 'products without designated images do not receive carousel data' );

bpic_reset_state();
$_POST['bpic_carousel_nonce'] = 'valid';
$_POST['bpic_carousel_image_ids'] = '5,5,6,-9,0';
$_POST['bpic_carousel_frames'] = array(
    5 => array( 'x' => '20', 'y' => '80', 'zoom' => '175' ),
    6 => array( 'x' => '999', 'y' => '-1', 'zoom' => '20' ),
);
$post = (object) array( 'ID' => 44 );
BPIC_Plugin::get_instance()->save_product_meta( 44, $post );
assert_same(
    array(
        array( 'id' => 5, 'x' => 20, 'y' => 80, 'zoom' => 175 ),
        array( 'id' => 6, 'x' => 50, 'y' => 50, 'zoom' => 100 ),
    ),
    $GLOBALS['__wp_post_meta'][44][BPIC_META_KEY],
    'save sanitizes designated IDs and frame settings'
);

bpic_reset_state();
$_POST['bpic_carousel_nonce'] = 'invalid';
$_POST['bpic_carousel_image_ids'] = '5,6';
BPIC_Plugin::get_instance()->save_product_meta( 44, (object) array( 'ID' => 44 ) );
assert_same( array(), $GLOBALS['__wp_post_meta'], 'invalid nonce prevents save' );

printf( "OK: %d assertions passed
", $assertions );
