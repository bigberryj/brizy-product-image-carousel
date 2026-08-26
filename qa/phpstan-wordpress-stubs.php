<?php
/** Minimal WordPress/WooCommerce stubs for CLI tests. */

declare(strict_types=1);

if ( ! function_exists( 'trailingslashit' ) ) { function trailingslashit( $s ) { return rtrim( (string) $s, '/\\' ) . '/'; } }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
if ( ! defined( 'BPIC_VERSION' ) ) { define( 'BPIC_VERSION', '1.0.10' ); }
if ( ! defined( 'BPIC_PLUGIN_FILE' ) ) { define( 'BPIC_PLUGIN_FILE', __DIR__ . '/../brizy-product-image-carousel.php' ); }
if ( ! defined( 'BPIC_PLUGIN_DIR' ) ) { define( 'BPIC_PLUGIN_DIR', trailingslashit( dirname( __DIR__ ) ) ); }
if ( ! defined( 'BPIC_PLUGIN_URL' ) ) { define( 'BPIC_PLUGIN_URL', 'https://example.test/wp-content/plugins/brizy-product-image-carousel/' ); }
if ( ! defined( 'BPIC_OPTION_KEY' ) ) { define( 'BPIC_OPTION_KEY', 'bpic_settings' ); }
if ( ! defined( 'BPIC_META_KEY' ) ) { define( 'BPIC_META_KEY', '_bpic_carousel_image_ids' ); }
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) { define( 'MINUTE_IN_SECONDS', 60 ); }

$GLOBALS['__wp_options'] = array();
$GLOBALS['__wp_post_meta'] = array();
$GLOBALS['__wp_images'] = array();
$GLOBALS['__wp_posts'] = array();
$GLOBALS['__wp_can_manage'] = true;
$GLOBALS['__wp_filter_registry'] = array();

if ( ! function_exists( 'plugin_dir_path' ) ) { function plugin_dir_path( $file ) { return trailingslashit( dirname( (string) $file ) ); } }
if ( ! function_exists( 'plugin_dir_url' ) ) { function plugin_dir_url( $file ) { return 'https://example.test/wp-content/plugins/brizy-product-image-carousel/'; } }
if ( ! function_exists( 'add_action' ) ) { function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): bool { return add_filter( $hook, $callback, $priority, $accepted_args ); } }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): bool { if ( ! is_callable( $callback ) ) { return false; } $GLOBALS['__wp_filter_registry'][$hook][] = compact( 'callback', 'priority', 'accepted_args' ); return true; } }
if ( ! function_exists( 'register_activation_hook' ) ) { function register_activation_hook( $file, $callback ): void {} }
if ( ! function_exists( 'register_setting' ) ) { function register_setting( $group, $name, $args = array() ): void {} }
if ( ! function_exists( 'add_meta_box' ) ) { function add_meta_box( $id, $title, $callback, $screen = null, $context = 'advanced', $priority = 'default' ): void {} }
if ( ! function_exists( 'add_options_page' ) ) { function add_options_page( $page_title, $menu_title, $capability, $menu_slug, $callback = '' ): string { return (string) $menu_slug; } }
if ( ! function_exists( 'add_option' ) ) { function add_option( $option, $value = '', $deprecated = '', $autoload = 'yes' ): bool { $GLOBALS['__wp_options'][$option] = $value; return true; } }
if ( ! function_exists( 'get_option' ) ) { function get_option( $option, $default = false ) { return array_key_exists( $option, $GLOBALS['__wp_options'] ) ? $GLOBALS['__wp_options'][$option] : $default; } }
if ( ! function_exists( 'delete_option' ) ) { function delete_option( $option ): bool { unset( $GLOBALS['__wp_options'][$option] ); return true; } }
if ( ! function_exists( 'get_post_meta' ) ) { function get_post_meta( $post_id, $key = '', $single = false ) { return $GLOBALS['__wp_post_meta'][(int) $post_id][$key] ?? ( $single ? '' : array() ); } }
if ( ! function_exists( 'update_post_meta' ) ) { function update_post_meta( $post_id, $key, $value ): bool { $GLOBALS['__wp_post_meta'][(int) $post_id][$key] = $value; return true; } }
if ( ! function_exists( 'delete_post_meta' ) ) { function delete_post_meta( $post_id, $key ): bool { unset( $GLOBALS['__wp_post_meta'][(int) $post_id][$key] ); return true; } }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $key ): string { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); } }
if ( ! function_exists( 'sanitize_text_field' ) ) { function sanitize_text_field( $str ): string { return trim( strip_tags( (string) $str ) ); } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $str ): string { return strip_tags( (string) $str ); } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $url ): string { return filter_var( (string) $url, FILTER_SANITIZE_URL ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $url ): string { return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); } }
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $text, $domain = '' ): string { return esc_attr( $text ); } }
if ( ! function_exists( 'esc_html__' ) ) { function esc_html__( $text, $domain = '' ): string { return esc_html( $text ); } }
if ( ! function_exists( 'esc_html_e' ) ) { function esc_html_e( $text, $domain = '' ): void { echo esc_html( $text ); } }
if ( ! function_exists( '__' ) ) { function __( $text, $domain = '' ): string { return (string) $text; } }
if ( ! function_exists( 'checked' ) ) { function checked( $checked, $current = true, $echo = true ): string { $out = (string) $checked === (string) $current ? ' checked="checked"' : ''; if ( $echo ) { echo $out; } return $out; } }
if ( ! function_exists( 'selected' ) ) { function selected( $selected, $current = true, $echo = true ): string { $out = (string) $selected === (string) $current ? ' selected="selected"' : ''; if ( $echo ) { echo $out; } return $out; } }
if ( ! function_exists( 'settings_fields' ) ) { function settings_fields( $option_group ): void {} }
if ( ! function_exists( 'submit_button' ) ) { function submit_button( $text = null, $type = 'primary', $wrap = true, $other_attributes = null ): void {} }
if ( ! function_exists( 'current_user_can' ) ) { function current_user_can( $capability, ...$args ): bool { return ! empty( $GLOBALS['__wp_can_manage'] ); } }
if ( ! function_exists( 'wp_die' ) ) { function wp_die( $message = '' ): void { throw new RuntimeException( (string) $message ); } }
if ( ! function_exists( 'wp_verify_nonce' ) ) { function wp_verify_nonce( $nonce, $action = -1 ): bool { return 'valid' === $nonce; } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $value ) { return $value; } }
if ( ! function_exists( 'wp_nonce_field' ) ) { function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $echo = true ): string { return ''; } }
if ( ! function_exists( 'wp_get_attachment_image_url' ) ) { function wp_get_attachment_image_url( $attachment_id, $size = 'thumbnail' ) { return $GLOBALS['__wp_images'][(int) $attachment_id][$size] ?? false; } }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $post_id = null ): string { return $GLOBALS['__wp_posts'][(int) $post_id]['type'] ?? 'post'; } }
if ( ! function_exists( 'get_permalink' ) ) { function get_permalink( $post_id ): string { return 'https://example.test/product/product-' . (int) $post_id . '/'; } }
if ( ! function_exists( 'wc_get_product' ) ) { function wc_get_product( $id ) { return $GLOBALS['__wc_products'][(int) $id] ?? null; } }
if ( ! function_exists( 'is_singular' ) ) { function is_singular(): bool { return false; } }
class WooCommerce {}
class WC_Product { private int $id; private int $image_id; public function __construct( int $id = 0, int $image_id = 0 ) { $this->id = $id; $this->image_id = $image_id; } public function get_id(): int { return $this->id; } public function get_image_id(): int { return $this->image_id; } }
