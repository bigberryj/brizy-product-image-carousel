<?php
/**
 * Core plugin behaviour.
 *
 * @package Brizy_Product_Image_Carousel
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class BPIC_Plugin {
    private static ?BPIC_Plugin $instance = null;

    /** @var array<string,mixed> */
    private array $settings = array();

    public static function get_instance(): BPIC_Plugin {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function activate(): void {
        if ( false === get_option( BPIC_OPTION_KEY, false ) ) {
            add_option( BPIC_OPTION_KEY, self::default_settings(), '', 'no' );
        }
    }

    /** @return array<string,mixed> */
    public static function default_settings(): array {
        return array(
            'enabled'             => 1,
            'contexts'            => array( 'shop', 'product_cat', 'product_tag', 'search' ),
            'interval_ms'         => 1800,
            'transition_ms'       => 260,
            'animation'           => 'fade',
            'preload'             => 1,
            'loop'                => 1,
            'ajax_fallback'       => 1,
            'card_selector'       => '.brz-woo-product, .brz-woo-products .product, .brz-woo-products__product, .brz-woo-products__item, [class*="brz-woo"] li, [class*="brz-woo"] [class*="product"], ul.products li.product, .products .product, li.product',
            'image_selector'      => 'img.wp-post-image, img.attachment-woocommerce_thumbnail, img',
            'link_selector'       => 'a[href]',
            'arrow_color'         => '#ffffff',
            'arrow_background'    => 'rgba(17, 24, 39, 0.72)',
            'debug'               => 0,
        );
    }

    public function init(): void {
        if ( ! class_exists( 'WooCommerce' ) && ! function_exists( 'wc_get_product' ) ) {
            return;
        }

        $this->settings = self::sanitize_settings( get_option( BPIC_OPTION_KEY, array() ) );

        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_product_meta_box' ) );
        add_action( 'save_post_product', array( $this, 'save_product_meta' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'wp_ajax_bpic_resolve_products', array( $this, 'ajax_resolve_products' ) );
        add_action( 'wp_ajax_nopriv_bpic_resolve_products', array( $this, 'ajax_resolve_products' ) );
    }

    public function register_settings(): void {
        register_setting(
            'bpic_settings_group',
            BPIC_OPTION_KEY,
            array(
                'type'              => 'array',
                'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
                'default'           => self::default_settings(),
            )
        );
    }

    /** @param mixed $input @return array<string,mixed> */
    public static function sanitize_settings( $input ): array {
        $defaults = self::default_settings();
        $input    = is_array( $input ) ? $input : array();

        $contexts = array();
        $allowed_contexts = array( 'shop', 'product_cat', 'product_tag', 'search', 'shortcode' );
        foreach ( (array) ( $input['contexts'] ?? $defaults['contexts'] ) as $context ) {
            $context = sanitize_key( (string) $context );
            if ( in_array( $context, $allowed_contexts, true ) ) {
                $contexts[] = $context;
            }
        }
        $contexts = array_values( array_unique( $contexts ) );
        if ( empty( $contexts ) ) {
            $contexts = $defaults['contexts'];
        }

        $animation = sanitize_key( (string) ( $input['animation'] ?? $defaults['animation'] ) );
        if ( ! in_array( $animation, array( 'fade', 'slide', 'none' ), true ) ) {
            $animation = $defaults['animation'];
        }

        return array(
            'enabled'             => self::sanitize_bool( $input, 'enabled', (int) $defaults['enabled'] ),
            'contexts'            => $contexts,
            'interval_ms'         => self::clamp_int( $input['interval_ms'] ?? $defaults['interval_ms'], 600, 10000, $defaults['interval_ms'] ),
            'transition_ms'       => self::clamp_int( $input['transition_ms'] ?? $defaults['transition_ms'], 0, 2000, $defaults['transition_ms'] ),
            'animation'           => $animation,
            'preload'             => self::sanitize_bool( $input, 'preload', (int) $defaults['preload'] ),
            'loop'                => self::sanitize_bool( $input, 'loop', (int) $defaults['loop'] ),
            'ajax_fallback'       => self::sanitize_bool( $input, 'ajax_fallback', (int) $defaults['ajax_fallback'] ),
            'card_selector'       => self::sanitize_selector( $input['card_selector'] ?? $defaults['card_selector'], $defaults['card_selector'] ),
            'image_selector'      => self::sanitize_selector( $input['image_selector'] ?? $defaults['image_selector'], $defaults['image_selector'] ),
            'link_selector'       => self::sanitize_selector( $input['link_selector'] ?? $defaults['link_selector'], $defaults['link_selector'] ),
            'arrow_color'         => self::sanitize_css_color( $input['arrow_color'] ?? $defaults['arrow_color'], $defaults['arrow_color'] ),
            'arrow_background'    => self::sanitize_css_color( $input['arrow_background'] ?? $defaults['arrow_background'], $defaults['arrow_background'] ),
            'debug'               => self::sanitize_bool( $input, 'debug', (int) $defaults['debug'] ),
        );
    }

    /** @param array<string,mixed> $input */
    private static function sanitize_bool( array $input, string $key, int $fallback ): int {
        if ( ! array_key_exists( $key, $input ) ) {
            return 1 === $fallback ? 1 : 0;
        }

        return 1 === (int) $input[ $key ] ? 1 : 0;
    }

    /** @param mixed $value */
    private static function clamp_int( $value, int $min, int $max, int $fallback ): int {
        $value = (int) $value;
        if ( $value < $min || $value > $max ) {
            return $fallback;
        }
        return $value;
    }

    /** @param mixed $value */
    private static function sanitize_selector( $value, string $fallback ): string {
        $value = trim( wp_strip_all_tags( (string) $value ) );
        if ( '' === $value || strlen( $value ) > 500 ) {
            return $fallback;
        }
        return $value;
    }

    /** @param mixed $value */
    private static function sanitize_css_color( $value, string $fallback ): string {
        $value = trim( wp_strip_all_tags( (string) $value ) );
        if ( preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9\s,.%]+\))$/', $value ) ) {
            return $value;
        }
        return $fallback;
    }

    public function add_product_meta_box(): void {
        add_meta_box(
            'bpic-carousel-images',
            __( 'Brizy Carousel Images', 'brizy-product-image-carousel' ),
            array( $this, 'render_product_meta_box' ),
            'product',
            'side',
            'default'
        );
    }

    /** @param WP_Post|object $post */
    public function render_product_meta_box( $post ): void {
        $post_id = isset( $post->ID ) ? (int) $post->ID : 0;
        $items   = self::sanitize_carousel_items( get_post_meta( $post_id, BPIC_META_KEY, true ) );
        $ids     = array_map(
            static function ( array $item ): int {
                return (int) $item['id'];
            },
            $items
        );

        wp_nonce_field( 'bpic_save_carousel_images', 'bpic_carousel_nonce' );
        ?>
        <p><?php esc_html_e( 'Choose the images that rotate on hover in Brizy/WooCommerce product grids. The product featured image remains the default display image.', 'brizy-product-image-carousel' ); ?></p>
        <input type="hidden" id="bpic-carousel-image-ids" name="bpic_carousel_image_ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
        <div class="bpic-admin-gallery" id="bpic-admin-gallery">
            <?php foreach ( $items as $item ) : ?>
                <?php echo self::admin_thumbnail_html( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endforeach; ?>
        </div>
        <p class="bpic-admin-actions">
            <button type="button" class="button" id="bpic-select-images"><?php esc_html_e( 'Select Images', 'brizy-product-image-carousel' ); ?></button>
            <button type="button" class="button-link-delete" id="bpic-clear-images"><?php esc_html_e( 'Clear', 'brizy-product-image-carousel' ); ?></button>
        </p>
        <p class="description"><?php esc_html_e( 'Tip: drag carousel images by the handle to reorder them. Drag or click inside each preview to move the focal point. Use Zoom to crop tighter while preserving aspect ratio. Leave empty to disable the hover carousel for this product.', 'brizy-product-image-carousel' ); ?></p>
        <?php
    }

    /** @param array{id:int,x:int,y:int,zoom:int} $item */
    private static function admin_thumbnail_html( array $item ): string {
        $image_id = (int) $item['id'];
        $src = wp_get_attachment_image_url( $image_id, 'medium' );
        if ( ! $src ) {
            $src = wp_get_attachment_image_url( $image_id, 'thumbnail' );
        }
        if ( ! $src ) {
            return '';
        }
        return sprintf(
            '<span class="bpic-admin-thumb" data-id="%1$d" data-focal-x="%4$d" data-focal-y="%5$d" data-zoom="%6$d"><span class="bpic-admin-thumb-toolbar"><button type="button" class="button-link bpic-sort-handle" aria-label="%11$s" title="%11$s">↕</button><button type="button" class="button-link bpic-move-image" data-direction="up" aria-label="%12$s" title="%12$s">↑</button><button type="button" class="button-link bpic-move-image" data-direction="down" aria-label="%13$s" title="%13$s">↓</button></span><span class="bpic-admin-thumb-preview" role="button" tabindex="0" aria-label="%10$s"><img src="%2$s" alt="" /><span class="bpic-focal-dot" aria-hidden="true"></span></span><button type="button" class="bpic-remove-image" aria-label="%3$s">&times;</button><span class="bpic-frame-controls"><label>%7$s <input type="number" min="0" max="100" step="1" class="bpic-frame-input bpic-frame-input-number" data-frame="x" name="bpic_carousel_frames[%1$d][x]" value="%4$d" /></label><label>%8$s <input type="number" min="0" max="100" step="1" class="bpic-frame-input bpic-frame-input-number" data-frame="y" name="bpic_carousel_frames[%1$d][y]" value="%5$d" /></label><label class="bpic-zoom-row">%9$s <input type="range" min="100" max="300" step="5" class="bpic-frame-input bpic-frame-input-range" data-frame="zoom" value="%6$d" /><input type="number" min="100" max="300" step="5" class="bpic-frame-input bpic-frame-input-number" data-frame="zoom" name="bpic_carousel_frames[%1$d][zoom]" value="%6$d" /></label></span></span>',
            $image_id,
            esc_url( $src ),
            esc_attr__( 'Remove image', 'brizy-product-image-carousel' ),
            (int) $item['x'],
            (int) $item['y'],
            (int) $item['zoom'],
            esc_html__( 'X', 'brizy-product-image-carousel' ),
            esc_html__( 'Y', 'brizy-product-image-carousel' ),
            esc_html__( 'Zoom', 'brizy-product-image-carousel' ),
            esc_attr__( 'Drag to choose carousel image focal point', 'brizy-product-image-carousel' ),
            esc_attr__( 'Drag to reorder carousel image', 'brizy-product-image-carousel' ),
            esc_attr__( 'Move carousel image up', 'brizy-product-image-carousel' ),
            esc_attr__( 'Move carousel image down', 'brizy-product-image-carousel' )
        );
    }

    /** @param WP_Post|object $post */
    public function save_product_meta( int $post_id, $post ): void {
        if ( ! isset( $_POST['bpic_carousel_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bpic_carousel_nonce'] ) ), 'bpic_save_carousel_images' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_product', $post_id ) ) {
            return;
        }

        $raw = isset( $_POST['bpic_carousel_image_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['bpic_carousel_image_ids'] ) ) : '';
        $ids    = self::sanitize_image_ids( $raw );
        $frames = isset( $_POST['bpic_carousel_frames'] ) && is_array( $_POST['bpic_carousel_frames'] ) ? wp_unslash( $_POST['bpic_carousel_frames'] ) : array();
        $items  = self::sanitize_carousel_items_from_ids( $ids, is_array( $frames ) ? $frames : array() );

        if ( empty( $items ) ) {
            delete_post_meta( $post_id, BPIC_META_KEY );
            return;
        }

        update_post_meta( $post_id, BPIC_META_KEY, $items );
    }

    /** @param mixed $raw @return array<int,array{id:int,x:int,y:int,zoom:int}> */
    public static function sanitize_carousel_items( $raw ): array {
        if ( is_string( $raw ) ) {
            return self::sanitize_carousel_items_from_ids( self::sanitize_image_ids( $raw ), array() );
        }
        if ( ! is_array( $raw ) ) {
            return array();
        }

        $items = array();
        foreach ( $raw as $key => $value ) {
            if ( is_array( $value ) ) {
                $id = isset( $value['id'] ) ? (int) $value['id'] : (int) $key;
                if ( $id <= 0 || isset( $items[ $id ] ) ) {
                    continue;
                }
                $items[ $id ] = array(
                    'id'   => $id,
                    'x'    => self::sanitize_frame_number( $value['x'] ?? 50, 0, 100, 50 ),
                    'y'    => self::sanitize_frame_number( $value['y'] ?? 50, 0, 100, 50 ),
                    'zoom' => self::sanitize_frame_number( $value['zoom'] ?? 100, 100, 300, 100 ),
                );
                continue;
            }

            $id = (int) $value;
            if ( $id > 0 && ! isset( $items[ $id ] ) ) {
                $items[ $id ] = array( 'id' => $id, 'x' => 50, 'y' => 50, 'zoom' => 100 );
            }
        }

        return array_values( $items );
    }

    /** @param int[] $ids @param array<mixed> $frames @return array<int,array{id:int,x:int,y:int,zoom:int}> */
    public static function sanitize_carousel_items_from_ids( array $ids, array $frames ): array {
        $items = array();
        foreach ( $ids as $id ) {
            $id    = (int) $id;
            $frame = isset( $frames[ $id ] ) && is_array( $frames[ $id ] ) ? $frames[ $id ] : array();
            if ( $id <= 0 || isset( $items[ $id ] ) ) {
                continue;
            }
            $items[ $id ] = array(
                'id'   => $id,
                'x'    => self::sanitize_frame_number( $frame['x'] ?? 50, 0, 100, 50 ),
                'y'    => self::sanitize_frame_number( $frame['y'] ?? 50, 0, 100, 50 ),
                'zoom' => self::sanitize_frame_number( $frame['zoom'] ?? 100, 100, 300, 100 ),
            );
        }

        return array_values( $items );
    }

    /** @param mixed $value */
    private static function sanitize_frame_number( $value, int $min, int $max, int $fallback ): int {
        $value = (int) $value;
        if ( $value < $min || $value > $max ) {
            return $fallback;
        }
        return $value;
    }

    /** @param mixed $raw @return int[] */
    public static function sanitize_image_ids( $raw ): array {
        if ( is_string( $raw ) ) {
            $raw = preg_split( '/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
        }
        if ( ! is_array( $raw ) ) {
            return array();
        }
        $ids = array_map( 'intval', $raw );
        $ids = array_values(
            array_filter(
                array_unique( $ids ),
                static function ( int $id ): bool {
                    return $id > 0;
                }
            )
        );
        return $ids;
    }

    public function enqueue_admin_assets( string $hook ): void {
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'product' !== $screen->post_type ) {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style( 'bpic-admin', BPIC_PLUGIN_URL . 'assets/css/admin.css', array(), BPIC_VERSION );
        wp_enqueue_script( 'bpic-admin', BPIC_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), BPIC_VERSION, true );
        wp_localize_script(
            'bpic-admin',
            'BPIC_ADMIN',
            array(
                'title'       => __( 'Select carousel images', 'brizy-product-image-carousel' ),
                'button'      => __( 'Use selected images', 'brizy-product-image-carousel' ),
                'removeLabel' => __( 'Remove image', 'brizy-product-image-carousel' ),
                'focalXLabel' => __( 'X', 'brizy-product-image-carousel' ),
                'focalYLabel' => __( 'Y', 'brizy-product-image-carousel' ),
                'zoomLabel'   => __( 'Zoom', 'brizy-product-image-carousel' ),
                'dragLabel'   => __( 'Drag to choose carousel image focal point', 'brizy-product-image-carousel' ),
                'sortLabel'   => __( 'Drag to reorder carousel image', 'brizy-product-image-carousel' ),
                'moveUpLabel' => __( 'Move carousel image up', 'brizy-product-image-carousel' ),
                'moveDownLabel' => __( 'Move carousel image down', 'brizy-product-image-carousel' ),
            )
        );
    }

    public function enqueue_frontend_assets(): void {
        if ( empty( $this->settings['enabled'] ) ) {
            return;
        }

        if ( ! $this->is_supported_context() && empty( $this->settings['ajax_fallback'] ) ) {
            return;
        }

        $data = $this->collect_frontend_data();
        if ( empty( $data['products'] ) && empty( $this->settings['ajax_fallback'] ) ) {
            return;
        }

        wp_enqueue_style( 'bpic-frontend', BPIC_PLUGIN_URL . 'assets/css/frontend.css', array(), BPIC_VERSION );
        wp_add_inline_style( 'bpic-frontend', $this->frontend_css_variables() );
        wp_enqueue_script( 'bpic-frontend', BPIC_PLUGIN_URL . 'assets/js/frontend.js', array(), BPIC_VERSION, true );
        wp_localize_script( 'bpic-frontend', 'BPIC_DATA', $data );
    }

    private function is_supported_context(): bool {
        $contexts = (array) ( $this->settings['contexts'] ?? array() );
        if ( in_array( 'shop', $contexts, true ) && function_exists( 'is_shop' ) && is_shop() ) {
            return true;
        }
        if ( in_array( 'product_cat', $contexts, true ) && function_exists( 'is_product_category' ) && is_product_category() ) {
            return true;
        }
        if ( in_array( 'product_tag', $contexts, true ) && function_exists( 'is_product_tag' ) && is_product_tag() ) {
            return true;
        }
        if ( in_array( 'search', $contexts, true ) && function_exists( 'is_search' ) && is_search() ) {
            return true;
        }
        if ( in_array( 'shortcode', $contexts, true ) && is_singular() ) {
            return true;
        }
        return false;
    }

    /** @return array<string,mixed> */
    public function collect_frontend_data(): array {
        global $wp_query;

        $products = array();
        $posts    = isset( $wp_query->posts ) && is_array( $wp_query->posts ) ? $wp_query->posts : array();

        foreach ( $posts as $post ) {
            $post_id = isset( $post->ID ) ? (int) $post->ID : 0;
            if ( $post_id <= 0 || 'product' !== get_post_type( $post_id ) ) {
                continue;
            }

            $entry = $this->build_product_entry( $post_id );
            if ( null !== $entry ) {
                $products[ (string) $post_id ] = $entry;
            }
        }

        return array(
            'settings' => array(
                'intervalMs'      => (int) $this->settings['interval_ms'],
                'transitionMs'    => (int) $this->settings['transition_ms'],
                'animation'       => (string) $this->settings['animation'],
                'preload'         => (bool) $this->settings['preload'],
                'loop'            => (bool) $this->settings['loop'],
                'cardSelector'    => (string) $this->settings['card_selector'],
                'imageSelector'   => (string) $this->settings['image_selector'],
                'linkSelector'    => (string) $this->settings['link_selector'],
                'debug'           => (bool) $this->settings['debug'],
            ),
            'ajax'     => array(
                'url'    => admin_url( 'admin-ajax.php' ),
                'action' => 'bpic_resolve_products',
                'nonce'  => wp_create_nonce( 'bpic_resolve_products' ),
            ),
            'products' => $products,
        );
    }

    public function ajax_resolve_products(): void {
        check_ajax_referer( 'bpic_resolve_products', 'nonce' );

        $urls = isset( $_POST['urls'] ) && is_array( $_POST['urls'] ) ? wp_unslash( $_POST['urls'] ) : array();
        $urls = array_slice( array_unique( array_map( 'esc_url_raw', $urls ) ), 0, 60 );

        $products = array();
        foreach ( $urls as $url ) {
            $post_id = url_to_postid( (string) $url );
            if ( $post_id <= 0 || 'product' !== get_post_type( $post_id ) ) {
                continue;
            }

            $entry = $this->build_product_entry( $post_id );
            if ( null !== $entry ) {
                $products[ (string) $post_id ] = $entry;
            }
        }

        wp_send_json_success( array( 'products' => $products ) );
    }

    /** @return array<string,mixed>|null */
    public function build_product_entry( int $product_id ): ?array {
        $carousel_items = self::sanitize_carousel_items( get_post_meta( $product_id, BPIC_META_KEY, true ) );
        if ( empty( $carousel_items ) ) {
            return null;
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return null;
        }

        $default_id  = method_exists( $product, 'get_image_id' ) ? (int) $product->get_image_id() : 0;
        $default_url = $default_id > 0 ? wp_get_attachment_image_url( $default_id, 'woocommerce_thumbnail' ) : '';
        $images      = array();

        foreach ( $carousel_items as $item ) {
            $image_id = (int) $item['id'];
            $url = wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );
            if ( ! $url ) {
                continue;
            }
            $full = wp_get_attachment_image_url( $image_id, 'full' );
            $images[] = array(
                'id'  => $image_id,
                'src' => esc_url_raw( $url ),
                'full' => esc_url_raw( $full ? $full : $url ),
                'alt' => sanitize_text_field( get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ),
                'x'   => (int) $item['x'],
                'y'   => (int) $item['y'],
                'zoom' => (int) $item['zoom'],
            );
        }

        if ( empty( $images ) ) {
            return null;
        }

        return array(
            'id'         => $product_id,
            'url'        => esc_url_raw( get_permalink( $product_id ) ),
            'defaultSrc' => esc_url_raw( $default_url ? $default_url : '' ),
            'images'     => $images,
        );
    }

    private function frontend_css_variables(): string {
        return sprintf(
            ':root{--bpic-arrow-color:%s;--bpic-arrow-bg:%s;--bpic-transition-ms:%dms;}',
            esc_html( (string) $this->settings['arrow_color'] ),
            esc_html( (string) $this->settings['arrow_background'] ),
            (int) $this->settings['transition_ms']
        );
    }
}
