<?php
/**
 * Plugin Name: Brizy Product Image Carousel
 * Plugin URI: https://github.com/bigberryj/brizy-product-image-carousel
 * Update URI: https://github.com/bigberryj/brizy-product-image-carousel
 * Description: Adds hover carousel behaviour to WooCommerce product thumbnails in Brizy/WooCommerce product grids using product-specific designated images.
 * Version: 1.0.10
 * Author: J5 Agent for GeekShop
 * Author URI: https://geekshop.ca
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: brizy-product-image-carousel
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * Requires Plugins: woocommerce
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'BPIC_VERSION' ) ) {
    define( 'BPIC_VERSION', '1.0.10' );
}
if ( ! defined( 'BPIC_PLUGIN_FILE' ) ) {
    define( 'BPIC_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'BPIC_PLUGIN_DIR' ) ) {
    define( 'BPIC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'BPIC_PLUGIN_URL' ) ) {
    define( 'BPIC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'BPIC_OPTION_KEY' ) ) {
    define( 'BPIC_OPTION_KEY', 'bpic_settings' );
}
if ( ! defined( 'BPIC_META_KEY' ) ) {
    define( 'BPIC_META_KEY', '_bpic_carousel_image_ids' );
}

require_once BPIC_PLUGIN_DIR . 'includes/class-bpic-plugin.php';
require_once BPIC_PLUGIN_DIR . 'includes/class-bpic-settings.php';
require_once BPIC_PLUGIN_DIR . 'includes/class-bpic-updater.php';

register_activation_hook( __FILE__, array( 'BPIC_Plugin', 'activate' ) );

add_action(
    'plugins_loaded',
    static function (): void {
        BPIC_Plugin::get_instance()->init();
    }
);
