<?php
/**
 * Admin settings page.
 *
 * @package Brizy_Product_Image_Carousel
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class BPIC_Settings {
    public static function init(): void {
        add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
    }

    public static function add_menu(): void {
        add_options_page(
            __( 'Brizy Product Carousel', 'brizy-product-image-carousel' ),
            __( 'Brizy Product Carousel', 'brizy-product-image-carousel' ),
            'manage_woocommerce',
            'brizy-product-image-carousel',
            array( __CLASS__, 'render_page' )
        );
    }

    public static function render_page(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to manage these settings.', 'brizy-product-image-carousel' ) );
        }

        $settings = BPIC_Plugin::sanitize_settings( get_option( BPIC_OPTION_KEY, array() ) );
        $contexts = (array) $settings['contexts'];
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Brizy Product Image Carousel', 'brizy-product-image-carousel' ); ?></h1>
            <p><?php esc_html_e( 'Controls the hover carousel added to WooCommerce product thumbnails in Brizy/category product grids.', 'brizy-product-image-carousel' ); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields( 'bpic_settings_group' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Enable carousel', 'brizy-product-image-carousel' ); ?></th>
                        <td><input type="hidden" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[enabled]" value="0" /><label><input type="checkbox" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[enabled]" value="1" <?php checked( 1, (int) $settings['enabled'] ); ?> /> <?php esc_html_e( 'Enhance product grid thumbnails', 'brizy-product-image-carousel' ); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Active contexts', 'brizy-product-image-carousel' ); ?></th>
                        <td>
                            <?php self::context_checkbox( $contexts, 'shop', __( 'Shop archive', 'brizy-product-image-carousel' ) ); ?><br />
                            <?php self::context_checkbox( $contexts, 'product_cat', __( 'Product categories', 'brizy-product-image-carousel' ) ); ?><br />
                            <?php self::context_checkbox( $contexts, 'product_tag', __( 'Product tags', 'brizy-product-image-carousel' ) ); ?><br />
                            <?php self::context_checkbox( $contexts, 'search', __( 'Search results', 'brizy-product-image-carousel' ) ); ?><br />
                            <?php self::context_checkbox( $contexts, 'shortcode', __( 'Singular pages with embedded product grids/shortcodes', 'brizy-product-image-carousel' ) ); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bpic-interval-ms"><?php esc_html_e( 'Rotation timing', 'brizy-product-image-carousel' ); ?></label></th>
                        <td><input id="bpic-interval-ms" type="number" min="600" max="10000" step="100" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[interval_ms]" value="<?php echo esc_attr( (string) $settings['interval_ms'] ); ?>" /> ms<br /><span class="description"><?php esc_html_e( 'How long each designated image stays visible while hovering.', 'brizy-product-image-carousel' ); ?></span></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bpic-transition-ms"><?php esc_html_e( 'Transition duration', 'brizy-product-image-carousel' ); ?></label></th>
                        <td><input id="bpic-transition-ms" type="number" min="0" max="2000" step="20" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[transition_ms]" value="<?php echo esc_attr( (string) $settings['transition_ms'] ); ?>" /> ms</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="bpic-animation"><?php esc_html_e( 'Animation', 'brizy-product-image-carousel' ); ?></label></th>
                        <td>
                            <select id="bpic-animation" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[animation]">
                                <?php self::option( $settings['animation'], 'fade', __( 'Fade', 'brizy-product-image-carousel' ) ); ?>
                                <?php self::option( $settings['animation'], 'slide', __( 'Slide', 'brizy-product-image-carousel' ) ); ?>
                                <?php self::option( $settings['animation'], 'none', __( 'None', 'brizy-product-image-carousel' ) ); ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Behaviour', 'brizy-product-image-carousel' ); ?></th>
                        <td>
                            <input type="hidden" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[preload]" value="0" />
                            <label><input type="checkbox" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[preload]" value="1" <?php checked( 1, (int) $settings['preload'] ); ?> /> <?php esc_html_e( 'Preload designated images', 'brizy-product-image-carousel' ); ?></label><br />
                            <input type="hidden" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[loop]" value="0" />
                            <label><input type="checkbox" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[loop]" value="1" <?php checked( 1, (int) $settings['loop'] ); ?> /> <?php esc_html_e( 'Loop carousel images', 'brizy-product-image-carousel' ); ?></label><br />
                            <input type="hidden" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[ajax_fallback]" value="0" />
                            <label><input type="checkbox" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[ajax_fallback]" value="1" <?php checked( 1, (int) $settings['ajax_fallback'] ); ?> /> <?php esc_html_e( 'Resolve Brizy-rendered product cards by AJAX when they are not in the main WooCommerce query', 'brizy-product-image-carousel' ); ?></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Arrow styling', 'brizy-product-image-carousel' ); ?></th>
                        <td>
                            <label><?php esc_html_e( 'Icon color', 'brizy-product-image-carousel' ); ?> <input type="text" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[arrow_color]" value="<?php echo esc_attr( (string) $settings['arrow_color'] ); ?>" /></label><br />
                            <label><?php esc_html_e( 'Background', 'brizy-product-image-carousel' ); ?> <input type="text" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[arrow_background]" value="<?php echo esc_attr( (string) $settings['arrow_background'] ); ?>" /></label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e( 'Advanced selectors', 'brizy-product-image-carousel' ); ?></th>
                        <td>
                            <label><?php esc_html_e( 'Product card selector', 'brizy-product-image-carousel' ); ?><br /><input class="large-text" type="text" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[card_selector]" value="<?php echo esc_attr( (string) $settings['card_selector'] ); ?>" /></label><br />
                            <label><?php esc_html_e( 'Image selector', 'brizy-product-image-carousel' ); ?><br /><input class="large-text" type="text" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[image_selector]" value="<?php echo esc_attr( (string) $settings['image_selector'] ); ?>" /></label><br />
                            <label><?php esc_html_e( 'Link selector', 'brizy-product-image-carousel' ); ?><br /><input class="large-text" type="text" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[link_selector]" value="<?php echo esc_attr( (string) $settings['link_selector'] ); ?>" /></label><br />
                            <input type="hidden" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[debug]" value="0" />
                            <label><input type="checkbox" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[debug]" value="1" <?php checked( 1, (int) $settings['debug'] ); ?> /> <?php esc_html_e( 'Log debug details to the browser console', 'brizy-product-image-carousel' ); ?></label>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /** @param string[] $selected */
    private static function context_checkbox( array $selected, string $value, string $label ): void {
        ?>
        <label><input type="checkbox" name="<?php echo esc_attr( BPIC_OPTION_KEY ); ?>[contexts][]" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( $value, $selected, true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
        <?php
    }

    private static function option( string $selected, string $value, string $label ): void {
        printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( $selected, $value, false ), esc_html( $label ) );
    }
}

BPIC_Settings::init();
