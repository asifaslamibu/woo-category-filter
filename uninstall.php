<?php
/**
 * Uninstall handler — runs only when the plugin is deleted via the WP admin.
 *
 * @package WooCategoryFilter
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Wipe the settings option.
delete_option( 'wcf_settings' );

// Multisite: clean per-site options too.
if ( is_multisite() ) {
	global $wpdb;
	$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
	foreach ( $blog_ids as $blog_id ) {
		switch_to_blog( (int) $blog_id );
		delete_option( 'wcf_settings' );
		restore_current_blog();
	}
}
