<?php
/**
 * Plugin Name: دکمه‌های تماس و چت شناور (Persian Social Chat)
 * Plugin URI:  https://winnerterminals.com
 * Description: ابزار حرفه‌ای و سبک چت و تماس شناور برای وردپرس با پشتیبانی اختصاصی از پیام‌رسان‌های ایرانی، تلگرام و واتساپ: ایتا، بله، روبیکا، سروش پلاس، گپ، آی‌گپ، واتساپ، تلگرام، تماس مستقیم و پیامک.
 * Version:     1.3.1
 * Update URI:  false
 * Requires at least: 5.3
 * Requires PHP: 7.4
 * Author:      توسعه اختصاصی
 * Author URI:  https://winnerterminals.com
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: persian-social-chat
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'WPSCB_VERSION', '1.3.1' );
define( 'WPSCB_PLUGIN_FILE', __FILE__ );
define( 'WPSCB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPSCB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPSCB_OPTION_CONTACTS', 'wpscb_contacts' );
define( 'WPSCB_OPTION_SETTINGS', 'wpscb_settings' );

// بارگذاری کلاس‌های هسته افزونه
require_once WPSCB_PLUGIN_DIR . 'includes/class-wpscb.php';

// راه‌اندازی سینگلتون اصلی
WPSCB::instance();

function wpscb_activate() {
	if ( get_option( WPSCB_OPTION_SETTINGS ) === false ) {
		update_option( WPSCB_OPTION_SETTINGS, array( 'enabled' => 1, 'position' => 'right' ) );
	}
	if ( get_option( WPSCB_OPTION_CONTACTS ) === false ) {
		update_option( WPSCB_OPTION_CONTACTS, array() );
	}
	WPSCB::instance()->wpscb_install_tables();
}
register_activation_hook( __FILE__, 'wpscb_activate' );

function wpscb_deactivate() {
	// حفظ داده‌ها در هنگام غیرفعال‌سازی
}
register_deactivation_hook( __FILE__, 'wpscb_deactivate' );
