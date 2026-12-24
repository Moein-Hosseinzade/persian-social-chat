<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WPSCB {
    const DB_VERSION = '1.0';
    private static $instance = null;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'wpscb_maybe_install_tables' ), 5 );

        // راه‌اندازی ماژول‌ها
        if ( is_admin() ) {
            require_once WPSCB_PLUGIN_DIR . 'includes/class-wpscb-admin.php';
            new WPSCB_Admin( $this );
        }

        require_once WPSCB_PLUGIN_DIR . 'includes/class-wpscb-frontend.php';
        new WPSCB_Frontend( $this );

        require_once WPSCB_PLUGIN_DIR . 'includes/class-wpscb-ajax.php';
        new WPSCB_Ajax( $this );
    }

    public function wpscb_clicks_table() {
        global $wpdb;
        return $wpdb->prefix . 'wpscb_clicks';
    }

    public function wpscb_maybe_install_tables() {
        if ( get_option( 'wpscb_db_version' ) !== self::DB_VERSION ) {
            $this->wpscb_install_tables();
        }
    }

    public function wpscb_install_tables() {
        global $wpdb;
        $table = $this->wpscb_clicks_table();
        $charset = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            contact_id VARCHAR(64) NOT NULL DEFAULT '',
            network VARCHAR(32) NOT NULL DEFAULT '',
            contact_name VARCHAR(191) NOT NULL DEFAULT '',
            page_url VARCHAR(500) NOT NULL DEFAULT '',
            device VARCHAR(16) NOT NULL DEFAULT 'desktop',
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY network_idx (network),
            KEY created_at_idx (created_at)
        ) {$charset};";
        dbDelta( $sql );
        update_option( 'wpscb_db_version', self::DB_VERSION );
    }

    /**
     * فهرست شبکه‌ها و پیام‌رسان‌های پشتیبانی‌شده:
     * فقط پیام‌رسان‌های ایرانی + تلگرام و واتساپ
     */
    public function wpscb_get_supported_networks() {
        $usernameOrPhonePattern = '/^(https?:\/\/[^\s]+|@?[A-Za-z0-9_.\/\-]{3,64}|(\+98|0098|98|0)?9\d{9}|\+?[0-9]{8,16})$/';
        $usernamePattern = '/^(?!^\+?[0-9]{7,16}$)(?!(?:\+98|0098|98|0)?9\d{9}$)(?:https?:\/\/[^\s]+|@?[A-Za-z0-9_\.\/\-]{3,64})$/';
        $phonePattern = '/^(\+?[0-9]{6,18}|0[0-9]{9,11})$/';

        $networks = array(
            'phone' => array(
                'label'   => 'تماس تلفنی مستقیم',
                'type'    => 'phone',
                'pattern' => $phonePattern,
            ),
            'sms' => array(
                'label'   => 'ارسال پیامک (SMS)',
                'type'    => 'phone',
                'pattern' => $phonePattern,
            ),
            'whatsapp' => array(
                'label'   => 'واتساپ (WhatsApp)',
                'type'    => 'phone',
                'pattern' => '/^(\+?[0-9]{8,18}|09[0-9]{9})$/',
            ),
            'telegram' => array(
                'label'   => 'تلگرام (Telegram)',
                'type'    => 'user_or_phone',
                'pattern' => $usernameOrPhonePattern,
            ),
            'eitaa' => array(
                'label'   => 'ایتا (Eitaa)',
                'type'    => 'username',
                'pattern' => $usernamePattern,
            ),
            'bale' => array(
                'label'   => 'بله (Bale)',
                'type'    => 'username',
                'pattern' => $usernamePattern,
            ),
            'rubika' => array(
                'label'   => 'روبیکا (Rubika)',
                'type'    => 'username',
                'pattern' => $usernamePattern,
            ),
            'soroush' => array(
                'label'   => 'سروش پلاس (Soroush+)',
                'type'    => 'username',
                'pattern' => $usernamePattern,
            ),
            'gap' => array(
                'label'   => 'گپ (Gap)',
                'type'    => 'username',
                'pattern' => $usernamePattern,
            ),
            'igap' => array(
                'label'   => 'آی‌گپ (iGap)',
                'type'    => 'username',
                'pattern' => $usernamePattern,
            ),
        );

        return apply_filters( 'wpscb_supported_networks', $networks );
    }

    /**
     * کدهای SVG استاندارد و تمیز برای پیام‌رسان‌ها
     */
    public function wpscb_networkIconSvg( $network, $size = 24 ) {
        $s = absint( $size ) ?: 24;
        switch ( $network ) {
            case 'phone':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="Phone">'
                    . '<rect width="24" height="24" rx="5" fill="#10B981"/>'
                    . '<path fill="#fff" d="M6.6 10.8c1.4 2.8 3.7 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1-9.4 0-17-7.6-17-17 0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1L6.6 10.8z"/>'
                    . '</svg>';

            case 'sms':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="SMS">'
                    . '<rect width="24" height="24" rx="5" fill="#3B82F6"/>'
                    . '<path fill="#fff" d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/>'
                    . '</svg>';

            case 'whatsapp':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="WhatsApp">'
                    . '<rect width="24" height="24" rx="5" fill="#25D366"/>'
                    . '<path fill="#fff" d="M12.04 4.5A7.5 7.5 0 0 0 5.5 15.77l-.96 3.52 3.6-.94A7.5 7.5 0 1 0 12.04 4.5zm0 13.68c-1.22 0-2.42-.33-3.46-.95l-.25-.15-2.57.67.69-2.5-.16-.26a6.18 6.18 0 1 1 5.75 3.19zm3.38-4.63c-.19-.09-1.1-.54-1.27-.6-.17-.06-.3-.09-.43.1-.12.18-.48.6-.59.72-.11.12-.22.14-.4.05-.19-.09-.79-.29-1.5-.93-.56-.5-.94-1.11-1.05-1.3-.11-.19-.01-.29.08-.38.08-.08.19-.22.28-.33.09-.11.12-.19.18-.31.06-.12.03-.23-.01-.32-.05-.09-.43-1.04-.59-1.42-.16-.37-.32-.32-.44-.33h-.37c-.13 0-.34.05-.51.24s-.68.66-.68 1.62.7 1.88.79 2.01c.1.13 1.37 2.09 3.32 2.93.46.2.83.32 1.11.41.47.15.89.13 1.23.08.38-.06 1.1-.45 1.25-.88.16-.44.16-.81.11-.88-.05-.08-.18-.12-.37-.21z"/>'
                    . '</svg>';

            case 'telegram':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="Telegram">'
                    . '<rect width="24" height="24" rx="5" fill="#229ED9"/>'
                    . '<path fill="#fff" d="M18.8 6.2 4.3 11.8c-.8.3-.8 1.4.1 1.6l3.7 1.1 1.4 4.3c.2.7 1.2.8.7-.1l1.9-3.2 4.1 3c.6.5 1.4.1 1.6-.7l2.5-11.7c.2-.8-.8-1.4-1.5-.9z"/>'
                    . '</svg>';

            case 'eitaa':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="Eitaa">'
                    . '<rect width="24" height="24" rx="5" fill="#E37600"/>'
                    . '<path d="M6.1 21.5c-.8-.3-1.5-1-1.9-1.8-.2-.7-.2-1.5-.1-6.8.1-5.7.1-5.4.3-6.3.1-.5.5-1.3.8-1.7 1-1.5 2.5-2.4 4.3-2.8.4-.1.9-.1 5.7-.1 5.9 0 5.7 0 6.7.3 1.7.5 3.1 1.5 4.1 2.9.3.9.3 1 .3 3.4v2.1l-.4.3c-.5.4-1.2 1-2.2 2-1.1 1.2-2.3 2.3-2.8 2.7-1.2 1-2.4 1.6-3.5 1.8-.6.1-1.6.1-2.2-.1-.5-.1-.5-.2-.7.4-.2.5-.3 1-.3 1.5v.4l-.1 0c-1.1-.2-2.3-1.2-2.7-2.4-.1-.5-.2-.9-.2-1.2v-.3l-.3-.3c-.6-.6-1-1.2-1.1-2-.2-1.1.3-2.4 1.4-3.5 1.2-1.2 3-2.2 4.7-2.5.6-.1 1.7-.2 2.3-.1 1.1.2 2 .7 2.5 1.5.2.3.2.3.2.5 0 .2-.1.4-.2.5-.4.6-1.7 1.3-3.2 1.6-2.5.6-4.1-.1-3.8-1.7 0-.2.1-.3.1-.3 0 0-.3.1-.5.3-.5.3-.9.9-1 1.5-.1.1-.1.4 0 .6 0 .3.1.4.2.7.1.2.3.4.4.5l.2.2-.1.1c-.2.3-.6.8-.6 1.1-.2.5-.2.8-.1 1.7.1.4.4 1 .7 1.4.2.3.8.7.8.7 0 0 .1-.1.1-.1 0-.2.2-.9.3-1.3.4-1 1.3-1.9 2.7-2.6.2-.1.9-.4 1.5-.7 1.3-.6 2-.9 2.4-1.2 1.1-.8 1.8-2 2-3.4.1-.5.1-1.5 0-2.1-.3-2.3-2.1-3.9-4.6-4.1-2.8-.3-6.3 1.8-8.5 5.1-1.1 1.6-1.8 3.4-2.1 5.1-.1.7-.2 2 0 2.6.2 1.6.8 2.9 1.8 3.9.6.7 1.2 1.1 1.8 1.2 2.3 1.1 4.8 1.1 7 .1.9-.4 1.9-1.1 2.9-2.1.9-1 1.6-1.8 3.4-4.2.9-1.3 1.8-2.2 2.1-2.5l.1-.1v2.9c0 2.8 0 2.9-.1 3.4-.6 2.5-2.4 4.4-4.9 4.9l-.4.1h-5.5c-4.5.1-5.6 0-5.9-.1z" fill="#FFF"/>'
                    . '</svg>';

            case 'bale':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="Bale">'
                    . '<rect width="24" height="24" rx="5" fill="#18C477"/>'
                    . '<path fill="#fff" d="M12 4C7.58 4 4 7.58 4 12c0 1.62.48 3.13 1.3 4.4L4.2 20.2c-.15.45.25.85.7.7l3.8-1.1C10.03 20.42 10.98 20.7 12 20.7c4.42 0 8-3.58 8-8s-3.58-8-8-8zm-1.8 11.5c-1.3 0-2.3-1-2.3-2.3s1-2.3 2.3-2.3 2.3 1 2.3 2.3-1 2.3-2.3 2.3zm4.5-4c-.7 0-1.3-.6-1.3-1.3s.6-1.3 1.3-1.3 1.3.6 1.3 1.3-.6 1.3-1.3 1.3z"/>'
                    . '</svg>';

            case 'rubika':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="Rubika">'
                    . '<rect width="24" height="24" rx="5" fill="#5E2590"/>'
                    . '<path fill="#FFC107" d="M12 4c-2 0-3.6 1.6-3.6 3.6 0 1.2.6 2.3 1.6 2.9L12 12l2-1.5c1-.6 1.6-1.7 1.6-2.9C15.6 5.6 14 4 12 4z"/>'
                    . '<path fill="#E91E63" d="M20 12c0-2-1.6-3.6-3.6-3.6-1.2 0-2.3.6-2.9 1.6L12 12l1.5 2c.6 1 1.7 1.6 2.9 1.6 2 0 3.6-1.6 3.6-3.6z"/>'
                    . '<path fill="#00BCD4" d="M12 20c2 0 3.6-1.6 3.6-3.6 0-1.2-.6-2.3-1.6-2.9L12 12l-2 1.5c-1 .6-1.6 1.7-1.6 2.9 0 2 1.6 3.6 3.6 3.6z"/>'
                    . '<path fill="#4CAF50" d="M4 12c0 2 1.6 3.6 3.6 3.6 1.2 0 2.3-.6 2.9-1.6L12 12l-1.5-2C9.9 9 8.8 8.4 7.6 8.4 5.6 8.4 4 10 4 12z"/>'
                    . '</svg>';

            case 'soroush':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="Soroush">'
                    . '<rect width="24" height="24" rx="5" fill="#0099CC"/>'
                    . '<path d="M5.97 23.94c-.41-.07-.82-.23-1.33-.46-.9-.52-1.58-1.45-1.8-2.47-.09-.4-.1-.9-.08-4.02.02-3.33.01-3.22.16-3.77.08-.27.3-.75.46-.99.5-.75 1.12-1.33 1.8-1.68.22-.1.52-.15 3.38-.15 3.49 0 3.37 0 3.94.18 1.05.24 1.97.82 2.41 1.67.18.52.19.6.21 1.98l.01 1.24-.22.15c-.31.21-.72.59-1.29 1.2-.66.7-1.32 1.35-1.66 1.62-.73.59-1.4.92-2.08 1.04-.35.06-.94.04-1.28-.05-.31-.08-.29-.09-.41.26-.11.23-.18.49-.18.86l-.02.23-.08-.02c-.68-.13-1.35-.72-1.61-1.39-.06-.18-.14-.41-.14-.68l-.01-.19-.17-.16c-.36-.33-.59-.73-.67-1.15-.12-.67.19-1.42.86-2.1.71-.72 1.75-1.28 2.77-1.5.37-.08 1.02-.1 1.34-.04.64.11 1.15.43 1.48.91.1.15.11.17.1.31 0 .11-.05.21-.1.28-.26.36-1.03.75-1.86.94-1.47.33-2.4-.08-2.25-.98.01-.09.02-.17.02-.17-.02-.02-.16.06-.32.17-.27.19-.5.55-.59.9-.02.09-.03.23-.02.36.01.18.03.25.11.41.05.1.15.25.23.33l.13.14-.05.07c-.09.13-.21.34-.38.68-.11.28-.11.46-.06 1.01.06.26.23.61.41.82.13.16.44.43.49.43.01 0 .02-.03.02-.06 0-.13.1-.54.18-.74.24-.59.75-1.09 1.57-1.53.14-.07.53-.26.88-.42.76-.35 1.17-.57 1.4-.73.66-.46 1.06-1.15 1.19-2.02.05-.32.05-.91 0-1.23-.21-1.36-1.22-2.29-2.69-2.44-1.63-.17-3.71 1.09-4.99 2.86-.62.94-1.04 1.99-1.22 3.04-.07.41-.09 1.16-.05 1.53.11.95.46 1.72 1.06 2.32.23.22.48.4.64.52 1.32.63 2.78.64 4.07.04.56-.26 1.1-.67 1.69-1.26.57-.57.95-1.05 2.01-2.49.58-.79 1.04-1.32 1.27-1.45l.08-.05-.01 1.72c-.01 1.67-.01 1.73-.07 1.99-.33 1.49-1.42 2.59-2.9 2.93l-.26.06-3.22.01c-2.64 0-3.26-.01-3.46-.03z" fill="#FFF"/>'
                    . '</svg>';

            case 'gap':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="Gap">'
                    . '<rect width="24" height="24" rx="5" fill="#6B3FA0"/>'
                    . '<path fill="#fff" d="M12 4C7.58 4 4 7.58 4 12c0 4.42 3.58 8 8 8 1.4 0 2.7-.36 3.84-1l3.46 1c.42.12.82-.28.7-.7l-1-3.46C19.64 14.7 20 13.4 20 12c0-4.42-3.58-8-8-8zm1.5 12h-3c-1.93 0-3.5-1.57-3.5-3.5S8.57 9 10.5 9h3c.83 0 1.5.67 1.5 1.5s-.67 1.5-1.5 1.5h-3c-.28 0-.5.22-.5.5s.22.5.5.5h3c1.93 0 3.5 1.57 3.5 3.5s-1.57 3.5-3.5 3.5z"/>'
                    . '</svg>';

            case 'igap':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img" aria-label="iGap">'
                    . '<rect width="24" height="24" rx="5" fill="#0288D1"/>'
                    . '<path fill="#fff" d="M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm-1 4h2v2h-2V8zm0 4h2v5h-2v-5z"/>'
                    . '</svg>';

            default:
                return '<svg xmlns="http://www.w3.org/2000/svg" width="' . esc_attr( $s ) . '" height="' . esc_attr( $s ) . '" viewBox="0 0 24 24" fill="none" role="img">'
                    . '<rect width="24" height="24" rx="5" fill="#64748b"/>'
                    . '<path fill="#fff" d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/>'
                    . '</svg>';
        }
    }

    public function wpscb_getNetworkIcon( $network, $size = 24 ) {
        $svg = $this->wpscb_networkIconSvg( $network, $size );
        if ( ! $svg ) {
            return '';
        }
        return '<span class="wpscb-network-icon" aria-hidden="true" style="width:' . esc_attr( $size ) . 'px;height:' . esc_attr( $size ) . 'px;display:inline-block;line-height:0;">' . $svg . '</span>';
    }

    public function wpscb_get_contacts() {
        $contacts = get_option( WPSCB_OPTION_CONTACTS, array() );
        $contacts = is_array( $contacts ) ? $contacts : array();
        return apply_filters( 'wpscb_contacts', $contacts );
    }

    public function wpscb_allowed_svg() {
        return array(
            'svg' => array(
                'viewbox'     => true,
                'width'       => true,
                'height'      => true,
                'fill'        => true,
                'stroke'      => true,
                'stroke-width'=> true,
                'xmlns'       => true,
                'class'       => true,
                'aria-hidden' => true,
                'role'        => true,
            ),
            'path' => array(
                'd'               => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linecap'  => true,
                'stroke-linejoin' => true,
                'opacity'         => true,
                'fill-rule'       => true,
                'clip-rule'       => true,
            ),
            'circle' => array(
                'cx'           => true,
                'cy'           => true,
                'r'            => true,
                'fill'         => true,
                'stroke'       => true,
                'stroke-width' => true,
            ),
            'rect' => array(
                'x'            => true,
                'y'            => true,
                'width'        => true,
                'height'       => true,
                'rx'           => true,
                'ry'           => true,
                'fill'         => true,
                'stroke'       => true,
                'stroke-width' => true,
            ),
            'line' => array(
                'x1'           => true,
                'y1'           => true,
                'x2'           => true,
                'y2'           => true,
                'stroke'       => true,
                'stroke-width' => true,
            ),
            'polyline' => array(
                'points'          => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linecap'  => true,
                'stroke-linejoin' => true,
            ),
            'polygon' => array(
                'points'          => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
            ),
            'g' => array(
                'fill'         => true,
                'transform'    => true,
                'stroke'       => true,
                'stroke-width' => true,
                'opacity'      => true,
            ),
            'ellipse' => array(
                'cx'           => true,
                'cy'           => true,
                'rx'           => true,
                'ry'           => true,
                'fill'         => true,
                'stroke'       => true,
                'stroke-width' => true,
            ),
        );
    }

    public function wpscb_set_contacts( $contacts ) {
        if ( ! is_array( $contacts ) ) { $contacts = array(); }
        $sanitized = array();
        foreach ( $contacts as $c ) {
            if ( ! is_array( $c ) ) { continue; }
            $id = ! empty( $c['id'] ) ? sanitize_key( $c['id'] ) : uniqid( 'c_' );
            $photo = ! empty( $c['photo'] ) ? absint( $c['photo'] ) : 0;
            if ( $photo && ! wp_attachment_is_image( $photo ) ) {
                $photo = 0;
            }
            $sanitized[] = array(
                'id'           => $id,
                'network'      => isset( $c['network'] ) ? sanitize_key( $c['network'] ) : '',
                'value'        => isset( $c['value'] ) ? sanitize_text_field( $c['value'] ) : '',
                'name'         => isset( $c['name'] ) ? sanitize_text_field( $c['name'] ) : '',
                'message'      => isset( $c['message'] ) ? sanitize_text_field( $c['message'] ) : '',
                'photo'        => $photo,
                'availability' => isset( $c['availability'] ) && is_array( $c['availability'] ) ? $c['availability'] : array(),
            );
        }
        $sanitized = apply_filters( 'wpscb_set_contacts', $sanitized );
        update_option( WPSCB_OPTION_CONTACTS, $sanitized );
        $this->wpscb_purge_all_cache();
        return $sanitized;
    }

    public function wpscb_get_settings() {
        $defaults = array( 'enabled' => 1, 'position' => 'right' );
        $settings = get_option( WPSCB_OPTION_SETTINGS, $defaults );
        return wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults );
    }

    public function wpscb_set_settings( $settings ) {
        $settings = wp_parse_args( $settings, array( 'enabled' => 1, 'position' => 'right' ) );
        $settings['enabled'] = ! empty( $settings['enabled'] ) ? 1 : 0;
        $settings['position'] = in_array( $settings['position'], array( 'left', 'right' ), true ) ? $settings['position'] : 'right';
        update_option( WPSCB_OPTION_SETTINGS, $settings );
        $this->wpscb_purge_all_cache();
        return $settings;
    }

    public function wpscb_get_advanced_settings() {
        $defaults = array(
            'display_mode'           => 'popup',
            'button_mode'            => 'icon',
            'button_text'            => 'پشتیبانی و تماس',
            'button_image'           => 0,
            'button_icon_svg'        => '',
            'button_size'            => 56,
            'button_icon_size'       => 24,
            'button_border_radius'   => 16,
            'button_color'           => '#0284c7',
            'button_text_color'      => '#ffffff',
            'popup_width'            => 340,
            'popup_title'            => 'راه‌های ارتباط با ما',
            'popup_bg_color'         => '#ffffff',
            'popup_header_color'     => '#0284c7',
            'popup_header_color_end' => '#0369a1',
            'popup_text_color'       => '#1e293b',
            'popup_label_color'      => '#64748b',
            'contact_bg_color'       => '#f8fafc',
            'contact_hover_color'    => '#f1f5f9',
            'auto_dark_mode'         => 0,
            'hide_mobile'            => 0,
            'hide_copyright'         => 1,
            'responsive_scale'       => 1,
            'display_scope'          => 'all',
            'display_page_ids'       => array(),
            'display_category_ids'   => array(),
        );
        $settings = get_option( 'wpscb_advanced_settings', $defaults );
        return wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults );
    }

    public function wpscb_set_advanced_settings( $settings ) {
        $defaults = $this->wpscb_get_advanced_settings();
        $adv = wp_parse_args( $settings, $defaults );
        $adv['button_size']          = absint( $adv['button_size'] ) ?: 56;
        $adv['button_icon_size']     = absint( $adv['button_icon_size'] ) ?: 24;
        $adv['button_border_radius'] = absint( $adv['button_border_radius'] );
        $adv['popup_width']          = absint( $adv['popup_width'] ) ?: 340;
        $adv['auto_dark_mode']       = ! empty( $adv['auto_dark_mode'] ) ? 1 : 0;
        $adv['hide_mobile']          = ! empty( $adv['hide_mobile'] ) ? 1 : 0;
        $adv['hide_copyright']       = 1;
        $adv['responsive_scale']     = ! empty( $adv['responsive_scale'] ) ? 1 : 0;
        $adv['button_mode']          = in_array( $adv['button_mode'], array( 'icon', 'text', 'image' ), true ) ? $adv['button_mode'] : 'icon';
        $adv['display_mode']         = in_array( $adv['display_mode'], array( 'popup', 'direct' ), true ) ? $adv['display_mode'] : 'popup';
        $adv['display_scope']        = in_array( $adv['display_scope'], array( 'all', 'pages', 'categories' ), true ) ? $adv['display_scope'] : 'all';
        $adv['display_page_ids']     = ! empty( $adv['display_page_ids'] ) ? array_map( 'absint', (array) $adv['display_page_ids'] ) : array();
        $adv['display_category_ids'] = ! empty( $adv['display_category_ids'] ) ? array_map( 'absint', (array) $adv['display_category_ids'] ) : array();

        // بررسی و اعتبارسنجی تصویر دکمه (SEC-3)
        $btn_img = absint( $adv['button_image'] );
        $adv['button_image'] = ( $btn_img && wp_attachment_is_image( $btn_img ) ) ? $btn_img : 0;

        // پاک‌سازی امن SVG آیکون (SEC-1)
        if ( ! empty( $adv['button_icon_svg'] ) ) {
            $adv['button_icon_svg'] = wp_kses( $adv['button_icon_svg'], $this->wpscb_allowed_svg() );
        }

        // اعتبارسنجی رنگ‌ها (SEC-2)
        $color_keys = array(
            'button_color'           => '#0284c7',
            'button_text_color'      => '#ffffff',
            'popup_bg_color'         => '#ffffff',
            'popup_header_color'     => '#0284c7',
            'popup_header_color_end' => '#0369a1',
            'popup_text_color'       => '#1e293b',
            'popup_label_color'      => '#64748b',
            'contact_bg_color'       => '#f8fafc',
            'contact_hover_color'    => '#f1f5f9',
        );
        foreach ( $color_keys as $key => $default_color ) {
            $sanitized = isset( $adv[ $key ] ) ? sanitize_hex_color( $adv[ $key ] ) : null;
            $adv[ $key ] = $sanitized ? $sanitized : $default_color;
        }

        $adv = apply_filters( 'wpscb_set_advanced_settings', $adv );
        update_option( 'wpscb_advanced_settings', $adv );
        $this->wpscb_purge_all_cache();
        return $adv;
    }

    /**
     * پاک‌سازی انواع کش‌های رایج وردپرس هنگام تغییر تنظیمات
     */
    public function wpscb_purge_all_cache() {
        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
        }
        if ( has_action( 'litespeed_purge_all' ) ) {
            do_action( 'litespeed_purge_all' );
        }
        if ( function_exists( 'rocket_clean_domain' ) ) {
            rocket_clean_domain();
        }
        if ( function_exists( 'w3tc_flush_all' ) ) {
            w3tc_flush_all();
        }
        if ( function_exists( 'wp_cache_clear_cache' ) ) {
            wp_cache_clear_cache();
        }
        if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
            autoptimizeCache::clearall();
        }
    }

    /**
     * ساخت آدرس مستقیم باز کردن هر پیام‌رسان یا تماس
     */
    public function wpscb_normalize_phone( $val, $with_plus = true ) {
        $digits = preg_replace( '/[^0-9+]/', '', $val );
        if ( preg_match( '/^(?:\+98|0098|98|0)?(9\d{9})$/', $digits, $m ) ) {
            return $with_plus ? ( '+98' . $m[1] ) : ( '98' . $m[1] );
        }
        if ( $with_plus && substr( $digits, 0, 1 ) !== '+' && strlen( $digits ) >= 8 ) {
            return '+' . $digits;
        }
        return $digits;
    }

    public function wpscb_is_phone( $val ) {
        $clean = trim( $val );
        $digits = preg_replace( '/[^0-9+]/', '', $clean );
        return preg_match( '/^(\+98|0098|98|0)?9\d{9}$/', $digits ) || ( preg_match( '/^\+?[0-9]{8,15}$/', $digits ) && ! preg_match( '/^[a-zA-Z]/', $clean ) );
    }

    public function wpscb_build_network_url( $network, $value ) {
        $val = trim( $value );
        $val_clean = ltrim( $val, '@' );
        $is_phone = $this->wpscb_is_phone( $val );

        switch ( $network ) {
            case 'phone':
                $digits = preg_replace( '/[^0-9+]/', '', $val );
                $url = 'tel:' . $digits;
                break;

            case 'sms':
                $digits = preg_replace( '/[^0-9+]/', '', $val );
                $url = 'sms:' . $digits;
                break;

            case 'whatsapp':
                $digits = $this->wpscb_normalize_phone( $val, false );
                $url = 'https://wa.me/' . rawurlencode( $digits );
                break;

            case 'telegram':
                if ( preg_match( '/^https?:\/\//i', $val ) ) {
                    $url = $val;
                } elseif ( $is_phone ) {
                    $url = 'https://t.me/' . $this->wpscb_normalize_phone( $val, true );
                } else {
                    $url = 'https://t.me/' . rawurlencode( $val_clean );
                }
                break;

            case 'eitaa':
                if ( preg_match( '/^https?:\/\//i', $val ) ) {
                    $url = $val;
                } elseif ( strpos( $val_clean, 'joinchat/' ) === 0 ) {
                    $url = 'https://eitaa.com/' . $val_clean;
                } else {
                    $url = 'https://eitaa.com/' . rawurlencode( $val_clean );
                }
                break;

            case 'bale':
                if ( preg_match( '/^https?:\/\//i', $val ) ) {
                    $url = $val;
                } else {
                    $url = 'https://ble.ir/' . rawurlencode( $val_clean );
                }
                break;

            case 'rubika':
                if ( preg_match( '/^https?:\/\//i', $val ) ) {
                    $url = $val;
                } elseif ( strpos( $val_clean, 'joinc/' ) === 0 ) {
                    $url = 'https://rubika.ir/' . $val_clean;
                } else {
                    $url = 'https://rubika.ir/' . rawurlencode( $val_clean );
                }
                break;

            case 'soroush':
                if ( preg_match( '/^https?:\/\//i', $val ) ) {
                    $url = $val;
                } else {
                    $url = 'https://splus.ir/' . rawurlencode( $val_clean );
                }
                break;

            case 'gap':
                if ( preg_match( '/^https?:\/\//i', $val ) ) {
                    $url = $val;
                } else {
                    $url = 'https://gap.im/' . rawurlencode( $val_clean );
                }
                break;

            case 'igap':
                if ( preg_match( '/^https?:\/\//i', $val ) ) {
                    $url = $val;
                } else {
                    $url = 'https://igap.net/' . rawurlencode( $val_clean );
                }
                break;

            default:
                $url = '#';
                break;
        }

        return apply_filters( 'wpscb_network_url', $url, $network, $value );
    }

    public static function wpscb_verify_request() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'سطح دسترسی شما کافی نیست.' ), 403 );
        }
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'wpscb_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'اعتبارسنجی امنیتی نامعتبر است. لطفاً صفحه را تازه‌سازی کنید.' ), 400 );
        }
    }

    public static function wpscb_copyright_notice( $state ) {
        return '';
    }
}
