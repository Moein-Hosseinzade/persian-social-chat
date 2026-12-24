<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WPSCB_Ajax {
    private $core;

    public function __construct( $core ) {
        $this->core = $core;
        add_action( 'wp_ajax_wpscb_save_contact', array( $this, 'wpscb_save_contact' ) );
        add_action( 'wp_ajax_wpscb_delete_contact', array( $this, 'wpscb_delete_contact' ) );
        add_action( 'wp_ajax_wpscb_save_settings', array( $this, 'wpscb_save_settings' ) );
        add_action( 'wp_ajax_wpscb_update_contact', array( $this, 'wpscb_update_contact' ) );
        add_action( 'wp_ajax_wpscb_save_advanced_settings', array( $this, 'wpscb_save_advanced_settings' ) );
        add_action( 'wp_ajax_wpscb_track_click', array( $this, 'wpscb_track_click' ) );
        add_action( 'wp_ajax_nopriv_wpscb_track_click', array( $this, 'wpscb_track_click' ) );
        add_action( 'wp_ajax_wpscb_reset_stats', array( $this, 'wpscb_reset_stats' ) );
    }

    public function wpscb_save_contact() {
        WPSCB::wpscb_verify_request();
        $network = isset( $_POST['network'] ) ? sanitize_key( wp_unslash( $_POST['network'] ) ) : '';
        $value   = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';
        $name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $message = isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
        $photo   = isset( $_POST['photo'] ) ? absint( $_POST['photo'] ) : 0;
        if ( $photo && ! wp_attachment_is_image( $photo ) ) {
            $photo = 0;
        }
        
        $availability = $this->wpscb_get_request_availability();
        if ( is_wp_error( $availability ) ) {
            wp_send_json_error( array( 'field' => 'availability', 'message' => $availability->get_error_message() ) );
        }

        $networks = $this->core->wpscb_get_supported_networks();
        if ( ! isset( $networks[ $network ] ) ) {
            wp_send_json_error( array( 'field' => 'network', 'message' => 'لطفاً یک پیام‌رسان معتبر انتخاب کنید.' ) );
        }

        $value = $this->wpscb_normalize_contact_value( $value, $networks[ $network ]['type'] );

        if ( $name === '' ) {
            wp_send_json_error( array( 'field' => 'name', 'message' => 'لطفاً نام یا عنوان پشتیبان را وارد کنید.' ) );
        }

        $pattern = $networks[ $network ]['pattern'];
        if ( $value === '' ) {
            wp_send_json_error( array( 'field' => 'value', 'message' => 'لطفاً شماره تماس، نام کاربری یا لینک را وارد کنید.' ) );
        }
        if ( $pattern && ! preg_match( $pattern, $value ) ) {
            wp_send_json_error( array( 'field' => 'value', 'message' => 'فرمت واردشده برای پیام‌رسان یا راه ارتباطی انتخاب‌شده صحیح نیست.' ) );
        }

        $contacts = $this->core->wpscb_get_contacts();
        $contacts[] = array(
            'id'           => uniqid( 'c_' ),
            'network'      => $network,
            'value'        => $value,
            'name'         => $name,
            'message'      => $message,
            'photo'        => $photo,
            'availability' => $availability
        );
        $this->core->wpscb_set_contacts( $contacts );

        $contacts_enriched = $contacts;
        foreach ( $contacts_enriched as &$c ) {
            if ( ! empty( $c['photo'] ) ) {
                $src = wp_get_attachment_image_src( absint( $c['photo'] ), 'thumbnail' );
                if ( $src ) { $c['photo_url'] = $src[0]; }
            }
        }
        unset( $c );

        wp_send_json_success( array( 'contacts' => $contacts_enriched ) );
    }

    public function wpscb_delete_contact() {
        WPSCB::wpscb_verify_request();
        $id    = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
        $index = isset( $_POST['index'] ) ? intval( $_POST['index'] ) : -1;
        $contacts = $this->core->wpscb_get_contacts();
        $target_index = -1;

        if ( $id !== '' ) {
            foreach ( $contacts as $k => $c ) {
                if ( isset( $c['id'] ) && $c['id'] === $id ) {
                    $target_index = $k;
                    break;
                }
            }
        }
        if ( $target_index === -1 && $index >= 0 && isset( $contacts[ $index ] ) ) {
            $target_index = $index;
        }

        if ( $target_index < 0 || ! isset( $contacts[ $target_index ] ) ) {
            wp_send_json_error( array( 'message' => 'ردیف انتخابی نامعتبر است.' ) );
        }
        unset( $contacts[ $target_index ] );
        $contacts = array_values( $contacts );
        $this->core->wpscb_set_contacts( $contacts );
        wp_send_json_success( array( 'contacts' => $contacts ) );
    }

    public function wpscb_save_settings() {
        WPSCB::wpscb_verify_request();
        $enabled  = isset( $_POST['enabled'] ) && $_POST['enabled'] == '1' ? 1 : 0;
        $position = isset( $_POST['position'] ) ? sanitize_key( wp_unslash( $_POST['position'] ) ) : 'right';
        $settings = $this->core->wpscb_set_settings( array( 'enabled' => $enabled, 'position' => $position ) );
        wp_send_json_success( array( 'settings' => $settings ) );
    }

    public function wpscb_update_contact() {
        WPSCB::wpscb_verify_request();
        $id      = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
        $index   = isset( $_POST['index'] ) ? intval( $_POST['index'] ) : -1;
        $network = isset( $_POST['network'] ) ? sanitize_key( wp_unslash( $_POST['network'] ) ) : '';
        $value   = isset( $_POST['value'] ) ? sanitize_text_field( wp_unslash( $_POST['value'] ) ) : '';
        $name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
        $message = isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
        $photo   = isset( $_POST['photo'] ) ? absint( $_POST['photo'] ) : 0;
        if ( $photo && ! wp_attachment_is_image( $photo ) ) {
            $photo = 0;
        }
        
        $availability = $this->wpscb_get_request_availability();
        if ( is_wp_error( $availability ) ) {
            wp_send_json_error( array( 'field' => 'availability', 'message' => $availability->get_error_message() ) );
        }

        $contacts = $this->core->wpscb_get_contacts();
        $target_index = -1;

        if ( $id !== '' ) {
            foreach ( $contacts as $k => $c ) {
                if ( isset( $c['id'] ) && $c['id'] === $id ) {
                    $target_index = $k;
                    break;
                }
            }
        }
        if ( $target_index === -1 && $index >= 0 && isset( $contacts[ $index ] ) ) {
            $target_index = $index;
        }

        if ( $target_index < 0 || ! isset( $contacts[ $target_index ] ) ) {
            wp_send_json_error( array( 'message' => 'شناسه ردیف نامعتبر است.' ) );
        }

        $networks = $this->core->wpscb_get_supported_networks();
        if ( ! isset( $networks[ $network ] ) ) {
            wp_send_json_error( array( 'field' => 'network', 'message' => 'لطفاً یک پیام‌رسان معتبر انتخاب کنید.' ) );
        }

        $value = $this->wpscb_normalize_contact_value( $value, $networks[ $network ]['type'] );

        if ( $name === '' ) {
            wp_send_json_error( array( 'field' => 'name', 'message' => 'لطفاً نام یا عنوان پشتیبان را وارد کنید.' ) );
        }

        $pattern = $networks[ $network ]['pattern'];
        if ( $value === '' ) {
            wp_send_json_error( array( 'field' => 'value', 'message' => 'لطفاً مقدار مربوطه را وارد کنید.' ) );
        }
        if ( $pattern && ! preg_match( $pattern, $value ) ) {
            wp_send_json_error( array( 'field' => 'value', 'message' => 'فرمت واردشده برای پیام‌رسان انتخاب‌شده صحیح نیست.' ) );
        }

        $existing_id = ! empty( $contacts[ $target_index ]['id'] ) ? $contacts[ $target_index ]['id'] : uniqid( 'c_' );

        $contacts[ $target_index ] = array(
            'id'           => $existing_id,
            'network'      => $network,
            'value'        => $value,
            'name'         => $name,
            'message'      => $message,
            'photo'        => $photo,
            'availability' => $availability
        );
        $this->core->wpscb_set_contacts( $contacts );

        $contacts_enriched = $contacts;
        foreach ( $contacts_enriched as &$c ) {
            if ( ! empty( $c['photo'] ) ) {
                $src = wp_get_attachment_image_src( absint( $c['photo'] ), 'thumbnail' );
                if ( $src ) { $c['photo_url'] = $src[0]; }
            }
        }
        unset( $c );

        wp_send_json_success( array( 'contacts' => $contacts_enriched ) );
    }

    private function wpscb_get_request_availability() {
        $availability_raw = isset( $_POST['availability'] ) && is_string( $_POST['availability'] )
            ? wp_unslash( $_POST['availability'] )
            : '';

        if ( $availability_raw === '' ) {
            return $this->wpscb_get_default_availability();
        }

        $availability = json_decode( $availability_raw, true );
        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $availability ) ) {
            return new WP_Error( 'wpscb_invalid_availability', 'لطفاً بازه زمانی معتبر وارد نمایید.' );
        }

        return $this->wpscb_normalize_availability( $availability );
    }

    private function wpscb_get_default_availability() {
        $availability = array();
        foreach ( array( 'sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri' ) as $day ) {
            $availability[ $day ] = array( array( 'start' => '00:00', 'end' => '23:59' ) );
        }
        return $availability;
    }

    private function wpscb_normalize_availability( $availability ) {
        $day_keys = array( 'sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri' );
        $source = $availability;

        $normalized = array();
        foreach ( $day_keys as $day ) {
            $normalized[ $day ] = array();
            if ( ! isset( $source[ $day ] ) ) {
                continue;
            }
            if ( ! is_array( $source[ $day ] ) ) {
                return new WP_Error( 'wpscb_invalid_availability', 'ساختار بازه زمانی نامعتبر است.' );
            }

            foreach ( $source[ $day ] as $slot ) {
                if ( ! is_array( $slot ) || ! isset( $slot['start'], $slot['end'] ) || ! is_string( $slot['start'] ) || ! is_string( $slot['end'] ) ) {
                    return new WP_Error( 'wpscb_invalid_availability', 'ساختار بازه زمانی نامعتبر است.' );
                }

                $start = sanitize_text_field( $slot['start'] );
                $end = sanitize_text_field( $slot['end'] );
                $start_minutes = $this->wpscb_time_to_minutes( $start );
                $end_minutes = $this->wpscb_time_to_minutes( $end );
                if ( null === $start_minutes || null === $end_minutes ) {
                    return new WP_Error( 'wpscb_invalid_availability', 'ساعت شروع و پایان را به درستی وارد کنید.' );
                }
                if ( $start_minutes === $end_minutes ) {
                    return new WP_Error( 'wpscb_invalid_availability', 'ساعت شروع و پایان نمی‌تواند برابر باشد.' );
                }

                $normalized[ $day ][] = array( 'start' => $start, 'end' => $end );
            }
        }

        return $this->wpscb_validate_availability_overlaps( $normalized );
    }

    private function wpscb_validate_availability_overlaps( $availability ) {
        $day_keys = array( 'sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri' );
        $segments_by_day = array_fill( 0, count( $day_keys ), array() );

        foreach ( $day_keys as $day_index => $day ) {
            if ( empty( $availability[ $day ] ) ) {
                continue;
            }
            foreach ( $availability[ $day ] as $slot ) {
                $start = $this->wpscb_time_to_minutes( $slot['start'] );
                $end = $this->wpscb_time_to_minutes( $slot['end'] );
                if ( $start < $end ) {
                    $segments_by_day[ $day_index ][] = array( 'start' => $start, 'end' => $end );
                    continue;
                }

                $segments_by_day[ $day_index ][] = array( 'start' => $start, 'end' => 1440 );
                if ( $end > 0 ) {
                    $segments_by_day[ ( $day_index + 1 ) % count( $day_keys ) ][] = array( 'start' => 0, 'end' => $end );
                }
            }
        }

        foreach ( $segments_by_day as $segments ) {
            usort( $segments, function( $first, $second ) {
                if ( $first['start'] === $second['start'] ) {
                    return $second['end'] - $first['end'];
                }
                return $first['start'] - $second['start'];
            } );

            $longest_active_end = -1;
            foreach ( $segments as $segment ) {
                if ( $segment['start'] < $longest_active_end ) {
                    return new WP_Error( 'wpscb_overlapping_availability', 'بازه‌های زمانی ساعات نباید تداخل داشته باشند.' );
                }
                if ( $segment['end'] > $longest_active_end ) {
                    $longest_active_end = $segment['end'];
                }
            }
        }

        return $availability;
    }

    private function wpscb_time_to_minutes( $value ) {
        if ( ! is_string( $value ) || ! preg_match( '/^\d{2}:\d{2}$/', $value ) ) {
            return null;
        }
        $parts = explode( ':', $value );
        $hours = (int) $parts[0];
        $minutes = (int) $parts[1];
        if ( $hours > 23 || $minutes > 59 ) {
            return null;
        }
        return ( $hours * 60 ) + $minutes;
    }

    private function wpscb_normalize_contact_value( $value, $type ) {
        // حذف کاراکترهای مخفی جهت‌دهی LTR/RTL
        $value = str_replace( array( "\xE2\x80\x8E", "\xE2\x80\x8F" ), '', trim( $value ) );

        // تبدیل اعداد فارسی و عربی به انگلیسی
        $value = strtr( $value, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ) );

        if ( 'phone' === $type || 'user_or_phone' === $type ) {
            // حذف فاصله‌ها در شماره تماس
            $value = preg_replace( '/\s+/', '', $value );
        }

        return $value;
    }

    public function wpscb_save_advanced_settings() {
        WPSCB::wpscb_verify_request();
        $adv = array(
            'display_mode'           => isset( $_POST['display_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['display_mode'] ) ) : 'popup',
            'button_mode'            => isset( $_POST['button_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['button_mode'] ) ) : 'icon',
            'button_text'            => isset( $_POST['button_text'] ) ? sanitize_text_field( wp_unslash( $_POST['button_text'] ) ) : 'پشتیبانی و تماس',
            'button_image'           => isset( $_POST['button_image'] ) ? absint( $_POST['button_image'] ) : 0,
            'button_icon_svg'        => isset( $_POST['button_icon_svg'] ) ? wp_kses( wp_unslash( $_POST['button_icon_svg'] ), $this->core->wpscb_allowed_svg() ) : '',
            'button_size'            => isset( $_POST['button_size'] ) ? absint( $_POST['button_size'] ) : 56,
            'button_icon_size'       => isset( $_POST['button_icon_size'] ) ? absint( $_POST['button_icon_size'] ) : 24,
            'button_border_radius'   => isset( $_POST['button_border_radius'] ) ? absint( $_POST['button_border_radius'] ) : 16,
            'button_color'           => isset( $_POST['button_color'] ) ? sanitize_text_field( wp_unslash( $_POST['button_color'] ) ) : '#0284c7',
            'button_text_color'      => isset( $_POST['button_text_color'] ) ? sanitize_text_field( wp_unslash( $_POST['button_text_color'] ) ) : '#ffffff',
            'popup_width'            => isset( $_POST['popup_width'] ) ? absint( $_POST['popup_width'] ) : 340,
            'popup_title'            => isset( $_POST['popup_title'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_title'] ) ) : 'راه‌های ارتباط با ما',
            'popup_bg_color'         => isset( $_POST['popup_bg_color'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_bg_color'] ) ) : '#ffffff',
            'popup_header_color'     => isset( $_POST['popup_header_color'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_header_color'] ) ) : '#0284c7',
            'popup_header_color_end' => isset( $_POST['popup_header_color_end'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_header_color_end'] ) ) : '#0369a1',
            'popup_text_color'       => isset( $_POST['popup_text_color'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_text_color'] ) ) : '#1e293b',
            'popup_label_color'      => isset( $_POST['popup_label_color'] ) ? sanitize_text_field( wp_unslash( $_POST['popup_label_color'] ) ) : '#64748b',
            'contact_bg_color'       => isset( $_POST['contact_bg_color'] ) ? sanitize_text_field( wp_unslash( $_POST['contact_bg_color'] ) ) : '#f8fafc',
            'contact_hover_color'    => isset( $_POST['contact_hover_color'] ) ? sanitize_text_field( wp_unslash( $_POST['contact_hover_color'] ) ) : '#f1f5f9',
            'auto_dark_mode'         => isset( $_POST['auto_dark_mode'] ) && $_POST['auto_dark_mode'] == '1' ? 1 : 0,
            'hide_mobile'            => isset( $_POST['hide_mobile'] ) && $_POST['hide_mobile'] == '1' ? 1 : 0,
            'hide_copyright'         => 1,
            'responsive_scale'       => isset( $_POST['responsive_scale'] ) && $_POST['responsive_scale'] == '1' ? 1 : 0,
            'display_scope'          => isset( $_POST['display_scope'] ) ? sanitize_text_field( wp_unslash( $_POST['display_scope'] ) ) : 'all',
            'display_page_ids'       => isset( $_POST['display_page_ids'] ) && is_array( $_POST['display_page_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['display_page_ids'] ) ) : array(),
            'display_category_ids'   => isset( $_POST['display_category_ids'] ) && is_array( $_POST['display_category_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['display_category_ids'] ) ) : array(),
        );

        $saved = $this->core->wpscb_set_advanced_settings( $adv );
        wp_send_json_success( array( 'settings' => $saved ) );
    }

    /**
     * ثبت کلیک روی پیام‌رسان‌ها و راه‌های ارتباطی (عمومی)
     */
    public function wpscb_track_click() {
        $network = isset( $_POST['network'] ) ? sanitize_key( wp_unslash( $_POST['network'] ) ) : '';
        $networks = $this->core->wpscb_get_supported_networks();
        if ( ! isset( $networks[ $network ] ) ) {
            wp_send_json_error( null, 400 );
        }

        $this->core->wpscb_maybe_install_tables();

        $contact_id   = isset( $_POST['contact_id'] ) ? substr( sanitize_key( wp_unslash( $_POST['contact_id'] ) ), 0, 64 ) : '';
        $contact_name = isset( $_POST['contact_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['contact_name'] ) ), 0, 191 ) : '';
        $page_url     = isset( $_POST['page_url'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['page_url'] ) ), 0, 500 ) : '/';
        $device_raw   = isset( $_POST['device'] ) ? sanitize_key( wp_unslash( $_POST['device'] ) ) : 'desktop';
        $device       = in_array( $device_raw, array( 'mobile', 'desktop' ), true ) ? $device_raw : 'desktop';

        global $wpdb;
        $table = $this->core->wpscb_clicks_table();
        $wpdb->insert(
            $table,
            array(
                'contact_id'   => $contact_id,
                'network'      => $network,
                'contact_name' => $contact_name,
                'page_url'     => $page_url,
                'device'       => $device,
                'created_at'   => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        wp_send_json_success();
    }

    /**
     * پاک‌سازی کامل آمار کلیک‌ها (فقط ادمین)
     */
    public function wpscb_reset_stats() {
        WPSCB::wpscb_verify_request();
        global $wpdb;
        $table = $this->core->wpscb_clicks_table();
        $wpdb->query( "TRUNCATE TABLE {$table}" );
        wp_send_json_success();
    }
}
