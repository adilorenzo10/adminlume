<?php
/**
 * Checks around plugin deletion. Run only by run-wordpress.sh on a disposable
 * site: "seed" stores data, "check" fails if any of it is left.
 *
 * @package Adminlume
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || 'Adminlume tests' !== get_option( 'blogname' ) ) {
	throw new RuntimeException( 'Disposable test site only.' );
}

$sites = is_multisite() ? get_sites( array( 'fields' => 'ids' ) ) : array( get_current_blog_id() );
$left  = array();
foreach ( $sites as $site ) {
	if ( is_multisite() ) switch_to_blog( $site );
	if ( 'seed' === $args[0] ) {
		update_option( 'adminlume_site', array( 'login_style' => true, 'login_slug' => '' ) );
		set_transient( 'adminlume_menu_' . $site . '_1', array( 'x' ), DAY_IN_SECONDS );
		update_option( 'adminlumex_other', 'kept' );
	} else {
		global $wpdb;
		$left = array_merge( $left, $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE '%adminlume\\_%'" ) );
		if ( 'kept' !== get_option( 'adminlumex_other' ) ) $left[] = 'other plugin option was deleted';
	}
	if ( is_multisite() ) restore_current_blog();
}
foreach ( array( 'adminlume_preferences', 'rounded_admin_preferences' ) as $key ) {
	if ( 'seed' === $args[0] ) update_user_meta( 1, $key, array( 'enabled' => true ) );
	elseif ( metadata_exists( 'user', 1, $key ) ) $left[] = $key;
}
if ( 'seed' !== $args[0] ) {
	if ( $left ) throw new RuntimeException( 'FAIL: left after deletion: ' . implode( ', ', $left ) );
	WP_CLI::success( 'Deleting the plugin removes its data on ' . count( $sites ) . ' site(s).' );
}
