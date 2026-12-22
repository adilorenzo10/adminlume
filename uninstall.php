<?php
/**
 * Remove everything Adminlume stored when an administrator deletes the plugin.
 *
 * Deactivating keeps the data; only deletion runs this file.
 *
 * @package Adminlume
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/** Delete the current site's settings and the menu copies saved for its users. */
$adminlume_clean_site = static function (): void {
	global $wpdb;

	delete_option( 'adminlume_site' );

	// With a persistent object cache the copies are not in this table; they expire within a day.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Transients cannot be listed by prefix through the API.
	$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_adminlume_menu_' ) . '%' ) );
	foreach ( $names as $name ) {
		delete_transient( substr( (string) $name, strlen( '_transient_' ) ) );
	}
};

if ( is_multisite() ) {
	$adminlume_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $adminlume_sites as $adminlume_site_id ) {
		switch_to_blog( (int) $adminlume_site_id );
		$adminlume_clean_site();
		restore_current_blog();
	}
} else {
	$adminlume_clean_site();
}

delete_metadata( 'user', 0, 'adminlume_preferences', '', true );

// Preferences from before the plugin was renamed, unless that edition is still installed.
if ( ! is_dir( WP_PLUGIN_DIR . '/rounded-admin' ) ) {
	delete_metadata( 'user', 0, 'rounded_admin_preferences', '', true );
}
