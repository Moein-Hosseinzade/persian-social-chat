<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$wpscb_cleanup_site = function() {
    global $wpdb;
    $options = array(
        'wpscb_contacts',
        'wpscb_settings',
        'wpscb_advanced_settings',
        'wpscb_db_version',
    );
    foreach ( $options as $option ) {
        delete_option( $option );
    }
    $table = $wpdb->prefix . 'wpscb_clicks';
    $wpdb->query( "DROP TABLE IF EXISTS {$table}" );
};

if ( is_multisite() ) {
    $sites = get_sites( array( 'number' => 0 ) );
    foreach ( $sites as $site ) {
        switch_to_blog( (int) $site->blog_id );
        $wpscb_cleanup_site();
        restore_current_blog();
    }
} else {
    $wpscb_cleanup_site();
}
