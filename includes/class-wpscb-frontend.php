<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WPSCB_Frontend {
    private $core;

    public function __construct( $core ) {
        $this->core = $core;
        add_action( 'wp_enqueue_scripts', array( $this, 'wpscb_enqueue_front_assets' ) );
        add_action( 'wp_footer', array( $this, 'wpscb_render_frontend_widget' ) );
    }

    public function wpscb_enqueue_front_assets() {
        $settings = $this->core->wpscb_get_settings();

        if ( empty( $settings['enabled'] ) ) {
            return;
        }

        $advanced = $this->core->wpscb_get_advanced_settings();
        if ( ! $this->wpscb_current_page_allowed( $advanced ) ) {
            return;
        }

        $css_file = WPSCB_PLUGIN_DIR . 'assets/css/front.css';
        $js_file  = WPSCB_PLUGIN_DIR . 'assets/js/front.js';
        $front_css_version = WPSCB_VERSION . ( file_exists( $css_file ) ? '.' . filemtime( $css_file ) : '' );
        $front_js_version  = WPSCB_VERSION . ( file_exists( $js_file ) ? '.' . filemtime( $js_file ) : '' );
        wp_enqueue_style( 'wpscb-front', WPSCB_PLUGIN_URL . 'assets/css/front.css', array(), $front_css_version );
        wp_enqueue_script( 'wpscb-front', WPSCB_PLUGIN_URL . 'assets/js/front.js', array(), $front_js_version, true );

        $contacts = $this->core->wpscb_get_contacts();
        foreach ( $contacts as &$c ) {
            if ( ! empty( $c['photo'] ) ) {
                $src = wp_get_attachment_image_src( absint( $c['photo'] ), 'thumbnail' );
                if ( $src ) {
                    $c['photo_url'] = $src[0];
                }
            }
        }
        unset( $c );

        if ( ! empty( $advanced['button_image'] ) ) {
            $img_src = wp_get_attachment_image_src( absint( $advanced['button_image'] ), 'thumbnail' );
            if ( $img_src ) {
                $advanced['button_image_url'] = $img_src[0];
            }
        }

        // پاک‌سازی امن SVG برای خروجی فرانت (SEC-1)
        if ( ! empty( $advanced['button_icon_svg'] ) ) {
            $advanced['button_icon_svg'] = wp_kses( $advanced['button_icon_svg'], $this->core->wpscb_allowed_svg() );
        }

        wp_localize_script( 'wpscb-front', 'WPSCB_FRONT', array(
            'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
            'contacts'  => $contacts,
            'settings'  => $settings,
            'advanced'  => $advanced,
            'timezone'  => array(
                'offset' => (float) get_option( 'gmt_offset', 3.5 ),
                'string' => function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'Asia/Tehran',
            ),
            'i18n' => array(
                'chat'      => 'گفتگو و تماس',
            ),
        ) );
    }

    public function wpscb_render_frontend_widget() {
        $settings = $this->core->wpscb_get_settings();

        if ( empty( $settings['enabled'] ) ) {
            return;
        }
        $contacts = $this->core->wpscb_get_contacts();
        if ( empty( $contacts ) ) {
            return;
        }
        if ( ! $this->wpscb_current_page_allowed( $this->core->wpscb_get_advanced_settings() ) ) {
            return;
        }

        $position_class = $settings['position'] === 'left' ? 'wpscb-left' : 'wpscb-right';

        echo '<div id="wpscb-widget-root" class="' . esc_attr( $position_class ) . '"></div>';
    }

    private function wpscb_current_page_allowed( $advanced ) {
        $scope = isset( $advanced['display_scope'] ) ? $advanced['display_scope'] : 'all';

        if ( 'pages' === $scope ) {
            $ids = ! empty( $advanced['display_page_ids'] ) ? array_map( 'absint', (array) $advanced['display_page_ids'] ) : array();
            if ( empty( $ids ) ) {
                return false;
            }
            if ( is_page( $ids ) ) {
                return true;
            }
            // پشتیبانی از برگه اصلی / صفحه نخست در صورت انتخاب در لیست
            if ( ( is_front_page() || is_home() ) && ( in_array( (int) get_option( 'page_on_front' ), $ids, true ) || in_array( (int) get_option( 'page_for_posts' ), $ids, true ) ) ) {
                return true;
            }
            // پشتیبانی از برگه فروشگاه ووکامرس (BUG-4)
            if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_id' ) && in_array( wc_get_page_id( 'shop' ), $ids, true ) ) {
                return true;
            }
            return false;
        }

        if ( 'categories' === $scope ) {
            $ids = ! empty( $advanced['display_category_ids'] ) ? array_map( 'absint', (array) $advanced['display_category_ids'] ) : array();
            if ( empty( $ids ) ) {
                return false;
            }
            // دسته‌بندی نوشته‌های عادی
            if ( is_category( $ids ) ) {
                return true;
            }
            if ( is_singular( 'post' ) && has_category( $ids, get_queried_object_id() ) ) {
                return true;
            }
            // پشتیبانی از دسته‌بندی محصولات ووکامرس (BUG-4)
            if ( function_exists( 'is_product_category' ) && is_product_category( $ids ) ) {
                return true;
            }
            if ( function_exists( 'is_product' ) && is_product() && has_term( $ids, 'product_cat', get_queried_object_id() ) ) {
                return true;
            }
            return false;
        }

        return true;
    }
}
