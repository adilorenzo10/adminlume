<?php
/** Run via WP-CLI on an isolated local WordPress installation. */

use Adminlume\Assets;
use Adminlume\Login;
use Adminlume\Settings;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() ||
	! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) {
	throw new RuntimeException( 'Local WP-CLI only.' );
}

require_once ABSPATH . 'wp-admin/includes/screen.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';

$previous_user = get_current_user_id();
$previous_screen = $GLOBALS['current_screen'] ?? null;
$previous_admin_bar = $GLOBALS['show_admin_bar'] ?? null;
$front_bar_filter = null;
$previous_query = $GLOBALS['wp_query'] ?? null;
$previous_post = $GLOBALS['post'] ?? null;
$front_page_option = static fn() => 'posts';
$previous_method = $_SERVER['REQUEST_METHOD'] ?? null;
$previous_request = $_REQUEST;
$previous_site = get_option( Login::OPTION, null );
$die_handler = static fn() => static function ( $message, $title, $args ): void {
	throw new RuntimeException( 'Expected blocked settings request.', (int) ( $args['response'] ?? 0 ) );
};
$user_id = wp_insert_user( array( 'user_login' => 'rounded-test-' . wp_generate_uuid4(), 'user_pass' => wp_generate_password( 40 ), 'role' => 'subscriber' ) );
if ( is_wp_error( $user_id ) ) {
	throw new RuntimeException( 'Cannot create isolated test user.' );
}

$checks = 0;
$check = static function ( bool $condition, string $message ) use ( &$checks ): void {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $message );
	}
	++$checks;
};

try {
	wp_set_current_user( $user_id );
	$settings = new Settings();
	$headers = get_plugin_data( WP_PLUGIN_DIR . '/adminlume/adminlume.php', false, false );
	$check( '' === $headers['UpdateURI'] && ! class_exists( 'Adminlume\\Updater' ), 'directory edition has no external updater or Update URI' );
	foreach ( array( 'update_plugins_github.com', 'plugins_api', 'upgrader_pre_download' ) as $hook ) {
		$own_callback = false;
		foreach ( $GLOBALS['wp_filter'][ $hook ]->callbacks ?? array() as $callbacks ) {
			foreach ( $callbacks as $entry ) {
				$callback = $entry['function'];
				if ( is_array( $callback ) && is_object( $callback[0] ) && str_starts_with( get_class( $callback[0] ), 'Adminlume\\' ) ) $own_callback = true;
			}
		}
		$check( ! $own_callback, 'directory edition does not override ' . $hook );
	}
	add_filter( 'wp_die_handler', $die_handler, PHP_INT_MAX );
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$blocked = false;
	try {
		$settings->save();
	} catch ( RuntimeException $error ) {
		$blocked = 405 === $error->getCode();
	}
	$check( $blocked, 'state-changing settings requests require POST' );
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_REQUEST['_wpnonce'] = 'invalid-test-nonce';
	$blocked = false;
	try {
		$settings->save();
	} catch ( RuntimeException $error ) {
		$blocked = 403 === $error->getCode();
	}
	$check( $blocked && ! metadata_exists( 'user', $user_id, Settings::META_KEY ), 'invalid nonce cannot save preferences' );
	remove_filter( 'wp_die_handler', $die_handler, PHP_INT_MAX );
	$_REQUEST = $previous_request;
	$assets = new Assets( WP_PLUGIN_DIR . '/adminlume/adminlume.php' );
	set_current_screen( 'dashboard' );
	$check( $settings->preferences()['enabled'], 'accounts without saved preferences get Adminlume by default' );
	$default_off = static fn() => array( 'default_off_roles' => array( 'subscriber' ) );
	add_filter( 'pre_option_' . Login::OPTION, $default_off );
	$check( ! $settings->preferences()['enabled'], 'an administrator can turn the default off for a role' );
	$check( Settings::default_enabled( array( 'subscriber', 'editor' ) ) && Settings::default_enabled( array( 'new-role' ) ) && Settings::default_enabled( array() ), 'the default stays on for other, new, and mixed roles' );
	update_user_meta( $user_id, Settings::META_KEY, array( 'enabled' => true ) );
	$check( $settings->preferences()['enabled'], 'a saved personal choice wins over the role default' );
	delete_user_meta( $user_id, Settings::META_KEY );
	remove_filter( 'pre_option_' . Login::OPTION, $default_off );
	update_user_meta( $user_id, Settings::LEGACY_META_KEY, array( 'enabled' => true, 'accent' => '#123456', 'radius' => 12 ) );
	$check( $settings->preferences()['enabled'] && '#123456' === $settings->preferences()['accent'], 'legacy Rounded Admin preferences survive renaming' );
	update_user_meta( $user_id, Settings::META_KEY, array( 'enabled' => false ) );
	$check( ! $settings->preferences()['enabled'], 'explicit Adminlume opt-out overrides legacy opt-in' );
	$check( get_user_meta( $user_id, Settings::LEGACY_META_KEY, true )['enabled'], 'migration never deletes legacy preferences' );
	delete_user_meta( $user_id, Settings::LEGACY_META_KEY );
	$check( 'native' === $assets->body_class( 'native' ), 'opt-out does not add skin class' );
	$assets->enqueue();
	$check( ! wp_style_is( 'rounded-admin', 'enqueued' ), 'opt-out loads no stylesheet' );
	$check( ! wp_script_is( 'rounded-admin-sidebar', 'enqueued' ), 'opt-out loads no sidebar script' );
	$clean = $settings->sanitize( array( 'enabled' => 1, 'accent' => 'red;}body{display:none}', 'radius' => 999 ) );
	$check( '#303030' === $clean['accent'] && 16 === $clean['radius'], 'invalid CSS values rejected' );
	$check( '#000000' === $settings->preferences()['chrome_background'], 'chrome background defaults to black' );
	$check( '#000000' === $settings->sanitize( array( 'chrome_background' => 'red;}body{display:none}' ) )['chrome_background'], 'invalid chrome background rejected' );
	$check( '#123456' === $settings->sanitize( array( 'chrome_background' => '#123456' ) )['chrome_background'], 'custom chrome background accepted independently of accent' );
	$check( '#abc' === $settings->sanitize( array( 'accent' => '#abc', 'radius' => 12 ) )['accent'], 'valid short hex accepted' );
	$check( 12 === $settings->sanitize( array( 'radius' => '12' ) )['radius'], 'allowed radius normalized' );
	$check( '#ffffff' === Assets::foreground( '#000000' ) && '#000000' === Assets::foreground( '#ffffff' ), 'contrast foreground chooses correct extreme' );
	$check( '#000000' === Assets::foreground( '#fff' ), 'short hex contrast supported' );
	update_user_meta( $user_id, Settings::META_KEY, array( 'enabled' => true, 'accent' => '#303030', 'radius' => 16 ) );
	$check( str_contains( $assets->body_class( 'native' ), ' rounded-admin' ), 'opt-in adds namespaced class' );
	$check( false === $settings->sanitize( array() )['woocommerce_app_banner'] && true === $settings->sanitize( array( 'woocommerce_app_banner' => '1' ) )['woocommerce_app_banner'], 'WooCommerce app banner preference defaults to hidden' );
	if ( class_exists( 'WooCommerce' ) ) {
		$check( array( 'yes' ) === $assets->dismiss_woocommerce_app_banner( null, $user_id, 'woocommerce_admin_android_app_banner_dismissed' ) && null === $assets->dismiss_woocommerce_app_banner( null, $user_id, 'other_meta' ) && null === $assets->dismiss_woocommerce_app_banner( null, $user_id + 1, 'woocommerce_admin_android_app_banner_dismissed' ), 'WooCommerce app banner reads as dismissed only for the current user' );
		update_user_meta( $user_id, Settings::META_KEY, array( 'enabled' => true, 'accent' => '#303030', 'radius' => 16, 'woocommerce_app_banner' => true ) );
		$check( null === $assets->dismiss_woocommerce_app_banner( null, $user_id, 'woocommerce_admin_android_app_banner_dismissed' ), 'opting in shows the WooCommerce app banner again' );
		update_user_meta( $user_id, Settings::META_KEY, array( 'enabled' => true, 'accent' => '#303030', 'radius' => 16 ) );
	}
	$chrome = new \Adminlume\Chrome();
	$bar = new WP_Admin_Bar();
	$bar->add_node( array( 'id' => 'wp-logo', 'title' => 'WordPress' ) );
	$bar->add_node( array( 'id' => 'site-name', 'title' => 'Site' ) );
	$bar->add_node( array( 'id' => 'comments', 'title' => 'Comments' ) );
	$chrome->toolbar( $bar );
	$check( ! $bar->get_node( 'wp-logo' ) && ! $bar->get_node( 'site-name' ) && (bool) $bar->get_node( 'comments' ), 'personal toolbar removes only requested nodes' );
	ob_start(); $chrome->site_link(); $site_html = ob_get_clean();
	$check( str_contains( $site_html, 'id="ra-site-link"' ) && str_contains( $site_html, esc_url( home_url( '/' ) ) ), 'sidebar contains escaped clickable site name' );
	$workspace_bar = new WP_Admin_Bar();
	$workspace_bar->add_node( array( 'id' => 'command-palette', 'title' => 'Commands' ) );
	$workspace_bar->add_node( array( 'id' => 'updates', 'title' => 'Updates', 'href' => '/native-updates' ) );
	$workspace_bar->add_node( array( 'id' => 'third-party', 'title' => 'Tool', 'href' => '/tool', 'meta' => array( 'class' => 'plugin-node' ) ) );
	$workspace_bar->add_node( array( 'parent' => 'top-secondary', 'id' => 'my-account', 'title' => 'Account' ) );
	$workspace_bar->add_group( array( 'parent' => 'my-account', 'id' => 'user-actions' ) );
	$workspace_bar->add_node( array( 'parent' => 'user-actions', 'id' => 'logout', 'title' => 'Log Out', 'href' => '/native-logout' ) );
	$chrome->leading_nodes( $workspace_bar );
	$chrome->toolbar( $workspace_bar );
	$check( home_url( '/' ) === $workspace_bar->get_node( 'adminlume-site' )->href, 'workspace toolbar links the site name to the public site' );
	$check( str_contains( $workspace_bar->get_node( 'adminlume-search' )->title, '<button type="button" class="ra-search-trigger"' ) && ! $workspace_bar->get_node( 'command-palette' ), 'workspace toolbar replaces the core palette node with the Adminlume command field' );
	$check( (bool) $workspace_bar->get_node( 'adminlume-notifications' ) && 'adminlume-notifications' === $workspace_bar->get_node( 'adminlume-notifications-footer' )->parent, 'notification menu exists with a native destination' );
	$check( 'adminlume-more' === $workspace_bar->get_node( 'adminlume-more-heading' )->parent, 'overflow menu exists for third-party nodes' );
	$check( '/native-updates' === $workspace_bar->get_node( 'updates' )->href && 'plugin-node' === $workspace_bar->get_node( 'third-party' )->meta['class'], 'native and third-party nodes keep their markup for client-side regrouping' );
	$check( 'user-actions' === $workspace_bar->get_node( 'adminlume-preferences' )->parent && $settings->url() === $workspace_bar->get_node( 'adminlume-preferences' )->href, 'account menu links to personal Adminlume preferences' );
	$account_ids = array_keys( array_filter( $workspace_bar->get_nodes(), static fn( $node ) => 'user-actions' === $node->parent ) );
	$check( array( 'adminlume-preferences', 'logout' ) === array_values( $account_ids ) && '/native-logout' === $workspace_bar->get_node( 'logout' )->href, 'native logout stays last and unchanged in the account menu' );
	$check( (bool) $workspace_bar->get_node( 'adminlume-environment' ) && '' === \Adminlume\Chrome::environment_label( 'production' ) && '' !== \Adminlume\Chrome::environment_label( 'staging' ), 'environment badge appears outside production only' );
	$crumbs = \Adminlume\Chrome::breadcrumb_markup(
		array(
			array( 'label' => '<script>alert(1)</script>', 'url' => 'javascript:alert(1)' ),
			array( 'label' => 'Edit "A" & B', 'url' => '' ),
		)
	);
	$check( ! str_contains( $crumbs, '<script' ) && ! str_contains( $crumbs, 'javascript:' ) && str_contains( $crumbs, '&amp;' ) && str_contains( $crumbs, 'aria-current="page"' ), 'breadcrumb labels and URLs are escaped' );
	$check( '' === \Adminlume\Chrome::breadcrumb_markup( array() ), 'empty breadcrumb renders nothing' );
	$check( 'Comments' === \Adminlume\Chrome::menu_label( 'Comments <span class="awaiting-mod count-2"><span class="pending-count">2</span></span>' ), 'menu labels drop native count badges' );
	$check( str_ends_with( \Adminlume\Chrome::menu_url( 'woocommerce' ), 'admin.php?page=woocommerce' ) && str_ends_with( \Adminlume\Chrome::menu_url( 'edit.php?post_type=product' ), 'edit.php?post_type=product' ), 'menu slugs resolve to admin URLs' );
	$assets->enqueue();
	$check( wp_script_is( 'rounded-admin-topbar', 'enqueued' ) && array( 'adminlume-palette' ) === wp_scripts()->registered['rounded-admin-topbar']->deps && array() === wp_scripts()->registered['adminlume-palette']->deps, 'workspace toolbar depends only on the local palette module' );
	$check( wp_style_is( 'adminlume-palette', 'enqueued' ), 'admin palette stylesheet is enqueued' );
	$check( wp_script_is( 'adminlume-mobile', 'enqueued' ) && array( 'rounded-admin-topbar' ) === wp_scripts()->registered['adminlume-mobile']->deps && wp_style_is( 'adminlume-mobile', 'enqueued' ), 'phone layout script and stylesheet load with the workspace toolbar' );
	$check( ! wp_style_is( 'adminlume-editor', 'enqueued' ), 'classic screens do not load the block editor stylesheet' );
	$mobile_strings = \Adminlume\Assets::mobile_strings();
	$summary = \Adminlume\Assets::mobile_summary();
	$check( array() === array_filter( $summary, static fn( $entry ) => $entry['count'] < 1 || ! str_starts_with( $entry['url'], admin_url() ) || '' === $entry['label'] ), 'phone Dashboard summary lists only non-zero counts with admin links' );
	$check( admin_url() === $mobile_strings['dashboardUrl'] && str_contains( $mobile_strings['notices'], '%d' ) && '' !== $mobile_strings['noticesOne'], 'phone layout receives a local Dashboard URL and notice labels' );
	$check( wp_script_is( 'adminlume-mobile-early', 'enqueued' ) && ! wp_scripts()->get_data( 'adminlume-mobile-early', 'group' ) && str_contains( implode( '', (array) wp_scripts()->get_data( 'adminlume-mobile-early', 'after' ) ), "classList.add('ra-mobile')" ) && str_contains( Assets::mobile_early_script(), "contains('ra-mobile-ready')||c.remove('ra-mobile')" ), 'phone layout scope is set by an inline head script before first paint' );
	$mobile_js = dirname( __DIR__ ) . '/assets/js/mobile.js';
	$check( substr( (string) md5_file( $mobile_js ), 0, 12 ) === \Adminlume\Assets::version( $mobile_js ) && wp_scripts()->registered['adminlume-mobile']->ver === \Adminlume\Assets::version( $mobile_js ), 'asset versions follow file contents, not timestamps' );
	$check( '' !== \Adminlume\Assets::palette_strings()['cancel'], 'palette receives a visible Cancel label for touch screens' );
	$check( '' !== $mobile_strings['site'] && '' !== $mobile_strings['visitSite'] && '' !== $mobile_strings['otherTools'] && '' !== $mobile_strings['account'], 'phone menu panel receives its group labels' );
	$check( str_contains( $mobile_strings['rowActions'], '%s' ) && '' !== $mobile_strings['select'] && '' !== $mobile_strings['selectAll'] && '' !== $mobile_strings['done'] && '' !== $mobile_strings['filters'], 'phone card lists receive row-action, selection, and filter labels' );
	$check( wp_style_is( 'rounded-admin', 'enqueued' ), 'opt-in enqueues base stylesheet' );
	$css_preferences = get_user_meta( $user_id, Settings::META_KEY, true );
	$css_after = wp_styles()->get_data( 'rounded-admin', 'after' );
	foreach ( array(
		array( 'accent' => '#123456', 'chrome_background' => '#000000', 'radius' => 8, 'expected_accent' => '#123456', 'expected_background' => '#000000', 'expected_radius' => 8, 'expected_text' => '#dedede' ),
		array( 'accent' => '#abc', 'chrome_background' => '#fff', 'radius' => 12, 'expected_accent' => '#abc', 'expected_background' => '#fff', 'expected_radius' => 12, 'expected_text' => '#303030' ),
		array( 'accent' => '</style><script>alert(1)</script>', 'chrome_background' => '#000;}body{display:none}', 'radius' => '16;}</style>', 'expected_accent' => '#303030', 'expected_background' => '#000000', 'expected_radius' => 16, 'expected_text' => '#dedede' ),
		array( 'accent' => array( 'invalid' ), 'chrome_background' => array( 'invalid' ), 'radius' => array( 8 ), 'expected_accent' => '#303030', 'expected_background' => '#000000', 'expected_radius' => 16, 'expected_text' => '#dedede' ),
	) as $fixture ) {
		update_user_meta( $user_id, Settings::META_KEY, array( 'enabled' => true, 'accent' => $fixture['accent'], 'chrome_background' => $fixture['chrome_background'], 'radius' => $fixture['radius'] ) );
		wp_styles()->add_data( 'rounded-admin', 'after', array() );
		$assets->enqueue();
		$inline = implode( '', wp_styles()->get_data( 'rounded-admin', 'after' ) );
		$check( str_starts_with( $inline, 'body.rounded-admin{' ) && 1 === substr_count( $inline, '{' ) && 1 === substr_count( $inline, '}' ), 'dynamic CSS has a literal selector and one declaration block' );
		$check( str_contains( $inline, '--ra-accent:' . $fixture['expected_accent'] . ';' ) && str_contains( $inline, '--ra-chrome-bg:' . $fixture['expected_background'] . ';' ) && str_contains( $inline, '--ra-radius:' . $fixture['expected_radius'] . 'px;' ), 'late CSS filtering preserves valid preferences and defaults invalid data' );
		$check( str_contains( $inline, '--ra-chrome-text:' . $fixture['expected_text'] . ';' ) && str_contains( $inline, '--ra-chrome-focus:' ), 'late CSS filtering retains the full light or dark custom-property palette' );
		$check( ! preg_match( '/[<>]|display|alert/i', $inline ), 'stored malformed values cannot inject CSS rules or HTML into inline styles' );
	}
	update_user_meta( $user_id, Settings::META_KEY, $css_preferences );
	wp_styles()->add_data( 'rounded-admin', 'after', $css_after );
	$check( ! wp_style_is( 'rounded-admin-woocommerce', 'enqueued' ), 'dashboard does not load WooCommerce stylesheet' );
	$check( wp_script_is( 'rounded-admin-sidebar', 'enqueued' ) && array() === wp_scripts()->registered['rounded-admin-sidebar']->deps, 'sidebar script has no library dependencies' );
	$check( ! wp_style_is( 'rounded-admin-media', 'enqueued' ), 'dashboard without media has no media skin' );
	$assets->enqueue_media();
	$check( wp_style_is( 'rounded-admin-media', 'enqueued' ), 'native media activation loads media skin' );
	wp_dequeue_style( 'rounded-admin-media' );
	if ( post_type_exists( 'product' ) ) {
		set_current_screen( 'edit-product' );
		$assets->enqueue();
		$check( wp_style_is( 'rounded-admin-woocommerce', 'enqueued' ), 'product screen loads WooCommerce integration' );
	} else {
		$check( ! wp_style_is( 'rounded-admin-woocommerce', 'enqueued' ), 'clean WordPress without WooCommerce does not load commerce assets' );
	}
	wp_dequeue_style( 'rounded-admin-woocommerce' );
	set_current_screen( 'post' );
	get_current_screen()->is_block_editor( true );
	wp_dequeue_script( 'rounded-admin-sidebar' );
	// Each request registers the header once; start fresh as an editor request would.
	wp_deregister_script( 'rounded-admin-topbar' );
	wp_dequeue_script( 'adminlume-mobile' );
	wp_dequeue_style( 'adminlume-mobile' );
	$assets->enqueue();
	$check( ! wp_script_is( 'rounded-admin-sidebar', 'enqueued' ) && wp_script_is( 'rounded-admin-topbar', 'enqueued' ) && array() === wp_scripts()->registered['rounded-admin-topbar']->deps, 'block editor gets the workspace header without the sidebar script or Adminlume palette' );
	$check( wp_script_is( 'adminlume-mobile', 'enqueued' ) && wp_style_is( 'adminlume-mobile', 'enqueued' ), 'block editor gets the floating phone bar' );
	$editor_css  = implode( '', (array) wp_styles()->get_data( 'adminlume-editor', 'after' ) );
	$editor_dark = '#ffffff' === Assets::foreground( $settings->preferences()['chrome_background'] );
	$check( wp_style_is( 'adminlume-editor', 'enqueued' ) && str_starts_with( $editor_css, 'body.rounded-admin{' ) && 1 === preg_match( '/--ra-editor-accent-rgb:\d{1,3},\d{1,3},\d{1,3};.*--ra-editor-accent-20:#[0-9a-f]{6};.*--ra-editor-tint-45:#[0-9a-f]{6};/', $editor_css ), 'block editor loads the editor stylesheet with accent shades from the preferences' );
	$check( $editor_dark === str_contains( $editor_css, '--ra-editor-hub-bg:' ), 'Site Editor uses the personal sidebar background only when it is dark' );
	wp_dequeue_style( 'adminlume-editor' );
	wp_dequeue_script( 'rounded-admin-topbar' );
	wp_dequeue_script( 'adminlume-mobile' );
	wp_dequeue_script( 'adminlume-mobile-early' );
	wp_dequeue_style( 'adminlume-mobile' );
	$editor_bar = new WP_Admin_Bar();
	$editor_bar->add_node( array( 'id' => 'command-palette', 'title' => 'Commands' ) );
	$chrome->leading_nodes( $editor_bar );
	$chrome->toolbar( $editor_bar );
	$check( (bool) $editor_bar->get_node( 'adminlume-site' ) && (bool) $editor_bar->get_node( 'adminlume-search' ) && ! $editor_bar->get_node( 'command-palette' ), 'block editor uses the same workspace header as other screens' );
	$check( ! wp_style_is( 'rounded-admin-woocommerce', 'enqueued' ), 'block editor avoids classic WooCommerce overrides' );
	wp_dequeue_style( 'rounded-admin' );
	wp_set_current_user( 0 );
	$check( ! $settings->preferences()['enabled'], 'personal preferences do not leak between users' );
	$bar->add_node( array( 'id' => 'wp-logo', 'title' => 'WordPress' ) );
	$chrome->toolbar( $bar );
	$check( (bool) $bar->get_node( 'wp-logo' ), 'toolbar unchanged for opted-out users' );
	ob_start(); $chrome->site_link(); $site_html = ob_get_clean();
	$check( '' === $site_html, 'no sidebar branding for opted-out users' );
	$assets->enqueue_media();
	$check( ! wp_style_is( 'rounded-admin-media', 'enqueued' ), 'opt-out does not load media skin' );
	ob_start(); $settings->render(); $html = ob_get_clean();
	$check( '' === $html, 'anonymous user cannot render settings' );
	wp_set_current_user( $user_id );
	ob_start(); $settings->render(); $html = ob_get_clean();
	$check( str_contains( $html, 'name="_wpnonce"' ) && ! str_contains( $html, 'name="user_id"' ), 'personal form has nonce and no client-controlled user ID' );
	$check( str_contains( $html, 'admin-post.php' ), 'form posts to WordPress authenticated handler' );
	$GLOBALS['current_screen'] = null;
	$GLOBALS['show_admin_bar'] = true;
	// WP-CLI hides the toolbar by filter: emulate HTTP visibility for these checks.
	$front_bar_visible = true;
	$front_bar_filter = static function () use ( &$front_bar_visible ): bool { return $front_bar_visible; };
	add_filter( 'show_admin_bar', $front_bar_filter, PHP_INT_MAX );
	wp_dequeue_style( 'rounded-admin' );
	wp_dequeue_style( 'rounded-admin-toolbar' );
	$frontend = new \Adminlume\FrontendToolbar( WP_PLUGIN_DIR . '/adminlume/adminlume.php' );
	$frontend->enqueue();
	$check( wp_style_is( 'rounded-admin-frontend-toolbar', 'enqueued' ) && ! wp_style_is( 'rounded-admin', 'enqueued' ), 'frontend loads standalone dock only, not admin skin' );
	$check( in_array( 'nzm-frontend-toolbar', $frontend->body_class( array() ), true ), 'frontend toolbar scope enabled for opted-in user' );
	$check( str_contains( wp_styles()->registered['rounded-admin-frontend-toolbar']->src, '/plugins/adminlume/' ) && str_contains( wp_scripts()->registered['rounded-admin-frontend-toolbar']->src, '/plugins/adminlume/' ), 'frontend assets belong to plugin, not theme' );
	$front_bar = new WP_Admin_Bar();
	$front_bar->add_node( array( 'id' => 'wp-logo', 'title' => 'WordPress' ) );
	$front_bar->add_node( array( 'id' => 'site-name', 'title' => 'Site' ) );
	$chrome->toolbar( $front_bar );
	$frontend->nodes( $front_bar );
	$check( (bool) $front_bar->get_node( 'wp-logo' ) && (bool) $front_bar->get_node( 'site-name' ) && (bool) $front_bar->get_node( 'nzm-toolbar-dashboard' ), 'frontend preserves native branding and adds permitted Dashboard' );
	$check( wp_script_is( 'adminlume-palette', 'enqueued' ) && in_array( 'adminlume-palette', wp_scripts()->registered['rounded-admin-frontend-toolbar']->deps, true ) && wp_style_is( 'adminlume-palette', 'enqueued' ), 'frontend dock loads the shared palette' );
	$flag = implode( '', (array) wp_scripts()->get_data( 'adminlume-frontend-flag', 'after' ) );
	$check( wp_script_is( 'adminlume-frontend-flag', 'enqueued' ) && empty( wp_scripts()->registered['adminlume-frontend-flag']->extra['group'] ) && str_contains( $flag, 'classList.add("ra-front")' ), 'frontend bar marks the page in the head so the native toolbar does not flash' );
	$front_css = implode( '', (array) wp_styles()->get_data( 'rounded-admin-frontend-toolbar', 'after' ) );
	$check( str_contains( $front_css, 'body.nzm-frontend-toolbar{' ) && str_contains( $front_css, '--ra-chrome-bg:' ), 'frontend bar uses the personal chrome colours' );
	$dock_data = (string) wp_scripts()->get_data( 'rounded-admin-frontend-toolbar', 'data' );
	$check( str_contains( $dock_data, '"edit"' ) && str_contains( $dock_data, '"adminMenu"' ) && str_contains( $dock_data, '"storageKey"' ), 'frontend bar receives its labels, admin menu and storage key' );
	$check( str_contains( (string) $front_bar->get_node( 'adminlume-dock-search' )->title, '<button type="button" class="ra-dock-search"' ), 'frontend dock exposes a palette button' );
	$dock_bar = new WP_Admin_Bar();
	$dock_bar->add_node( array( 'id' => 'search', 'title' => 'Search form' ) );
	$dock_bar->add_node( array( 'id' => 'comments', 'title' => 'Comments', 'href' => '/native-comments' ) );
	$dock_bar->add_node( array( 'id' => 'my-account', 'title' => 'Account' ) );
	$dock_bar->add_group( array( 'parent' => 'my-account', 'id' => 'user-actions' ) );
	$dock_bar->add_node( array( 'parent' => 'user-actions', 'id' => 'logout', 'title' => 'Log Out', 'href' => '/native-logout' ) );
	$frontend->nodes( $dock_bar );
	$check( ! $dock_bar->get_node( 'search' ) && false === has_action( 'admin_bar_menu', 'wp_admin_bar_search_menu' ), 'frontend replaces the native search form with palette site search' );
	$check( ( 0 === (int) wp_count_comments()->moderated ) === ! $dock_bar->get_node( 'comments' ), 'frontend hides Comments only when nothing awaits moderation' );
	$dock_account = array_values( array_keys( array_filter( $dock_bar->get_nodes(), static fn( $node ) => 'user-actions' === $node->parent ) ) );
	$check( array( 'adminlume-preferences', 'logout' ) === $dock_account && '/native-logout' === $dock_bar->get_node( 'logout' )->href, 'frontend account menu adds preferences before an unchanged logout' );
	add_action( 'admin_bar_menu', 'wp_admin_bar_search_menu', 9999 );
	$menu_entries = \Adminlume\Chrome::menu_entries(
		array(
			array( 'Dashboard', 'read', 'index.php' ),
			array( '', 'read', 'separator1', '', 'wp-menu-separator' ),
			array( 'Comments <span class="awaiting-mod">3</span>', 'edit_posts', 'edit-comments.php' ),
		),
		array(
			'index.php' => array( array( 'Home', 'read', 'index.php' ), array( 'Updates', 'update_core', 'update-core.php' ) ),
		)
	);
	$check( array( 'Dashboard', 'Home', 'Updates', 'Comments' ) === array_column( $menu_entries, 'label' ) && 'Dashboard' === $menu_entries[1]['parent'] && admin_url( 'update-core.php' ) === $menu_entries[2]['url'], 'menu snapshot keeps labels, parents and admin URLs without separators or counts' );
	$customize = static fn( string $from ): string => \Adminlume\Chrome::submenu_url( esc_url( add_query_arg( array( 'autofocus' => array( 'control' => 'header_image' ) ), add_query_arg( 'return', rawurlencode( $from ), 'customize.php' ) ) ), 'themes.php' );
	$check( $customize( '/wp-admin/' ) === $customize( '/wp-admin/edit.php?post_type=page' ) && admin_url( 'customize.php?autofocus[control]=header_image' ) === rawurldecode( $customize( '/wp-admin/' ) ), 'menu snapshot does not change with the current screen' );
	add_menu_page( 'File slug', 'File slug', 'read', 'my-plugin/settings.php', '__return_null' );
	$check( admin_url( 'admin.php?page=my-plugin/settings.php' ) === \Adminlume\Chrome::menu_url( 'my-plugin/settings.php' ), 'breadcrumb links to plugin pages registered with a file slug' );
	remove_menu_page( 'my-plugin/settings.php' );
	$check( admin_url( 'admin.php?page=wc-admin&path=/analytics' ) === \Adminlume\Chrome::submenu_url( 'wc-admin&path=/analytics', 'woocommerce' ), 'menu snapshot keeps plugin page query strings unencoded like core' );
	$script_menu = \Adminlume\FrontendToolbar::menu_for_script(
		array(
			array( 'label' => 'Orders <b>x</b>', 'url' => admin_url( 'edit.php?post_type=shop_order' ), 'parent' => 'Shop' ),
			array( 'label' => 'Evil', 'url' => 'https://example.com/admin', 'parent' => '' ),
			array( 'label' => 'Script', 'url' => 'javascript:alert(1)', 'parent' => '' ),
			'invalid',
		)
	);
	$check( 1 === count( $script_menu ) && 'Orders x' === $script_menu[0]['label'], 'front-end palette receives only same-site admin URLs with plain-text labels' );
	$snapshot_key = \Adminlume\Chrome::menu_cache_key( $user_id );
	set_transient( $snapshot_key, array( array( 'label' => 'Cached', 'url' => admin_url(), 'parent' => '' ) ), 60 );
	\Adminlume\Chrome::forget_menu( $user_id );
	$check( false === get_transient( $snapshot_key ), 'logout removes the cached menu snapshot' );
	// Reuse existing query fixtures without creating or modifying site content.
	$query = new WP_Query();
	$query->is_singular = true;
	$GLOBALS['wp_query'] = $query;
	foreach ( array( 'page', 'post', 'product' ) as $type ) {
		if ( ! post_type_exists( $type ) ) continue;
		$objects = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => 1 ) );
		if ( ! $objects ) continue;
		$GLOBALS['post'] = $objects[0];
		$query->queried_object = $GLOBALS['post'];
		$query->queried_object_id = $GLOBALS['post']->ID;
		$context_bar = new WP_Admin_Bar();
		$context_bar->add_node( array( 'id' => 'edit', 'title' => 'Original edit', 'href' => '/native-editor', 'meta' => array( 'class' => 'plugin-edit', 'target' => '_blank' ) ) );
		$frontend->nodes( $context_bar );
		$edit = $context_bar->get_node( 'edit' );
		$check( 'Original edit' === $edit->title, $type . ' preserves the native edit label' );
		$check( '/native-editor' === $edit->href && 'plugin-edit' === $edit->meta['class'] && '_blank' === $edit->meta['target'], $type . ' preserves native edit URL and third-party metadata' );
	}
	$query->is_singular = false;
	$query->is_home = true;
	add_filter( 'pre_option_show_on_front', $front_page_option );
	$home_bar = new WP_Admin_Bar();
	$home_bar->add_node( array( 'id' => 'customize', 'title' => 'Native Customize', 'href' => '/native-customizer', 'meta' => array( 'class' => 'hide-if-no-customize', 'target' => '_blank' ) ) );
	$home_bar->add_node( array( 'id' => 'my-account', 'href' => '/native-profile' ) );
	$frontend->nodes( $home_bar );
	$customize = $home_bar->get_node( 'customize' );
	$check( 'Native Customize' === $customize->title && 'hide-if-no-customize' === $customize->meta['class'], 'homepage preserves native customizer presentation' );
	$check( '/native-customizer' === $customize->href && '_blank' === $customize->meta['target'], 'homepage customizer keeps original destination and metadata' );
	$check( '/native-profile' === $home_bar->get_node( 'my-account' )->href && ! $home_bar->get_node( 'nzm-toolbar-preferences' ), 'native account link is preserved without extra profile actions' );
	$empty_bar = new WP_Admin_Bar();
	$frontend->nodes( $empty_bar );
	$check( ! $empty_bar->get_node( 'edit' ) && ! $empty_bar->get_node( 'customize' ), 'no edit or customize action is invented when WordPress provides none' );
	remove_filter( 'pre_option_show_on_front', $front_page_option );
	$GLOBALS['wp_query'] = $previous_query;
	$GLOBALS['post'] = $previous_post;
	wp_dequeue_style( 'rounded-admin-frontend-toolbar' );
	wp_dequeue_script( 'rounded-admin-frontend-toolbar' );
	$preferences = get_user_meta( $user_id, Settings::META_KEY, true );
	update_user_meta( $user_id, Settings::META_KEY, array( 'enabled' => false ) );
	$frontend->enqueue();
	$check( ! wp_style_is( 'rounded-admin-frontend-toolbar', 'enqueued' ) && array() === $frontend->body_class( array() ), 'opted-out users retain native frontend toolbar' );
	update_user_meta( $user_id, Settings::META_KEY, $preferences );
	$GLOBALS['show_admin_bar'] = false;
	$front_bar_visible = false;
	$frontend->enqueue();
	$check( ! wp_style_is( 'rounded-admin-frontend-toolbar', 'enqueued' ) && array() === $frontend->body_class( array() ), 'hidden frontend bar does not load skin' );
	$GLOBALS['show_admin_bar'] = true;
	$front_bar_visible = true;
	wp_set_current_user( 0 );
	$frontend->enqueue();
	$check( ! wp_style_is( 'rounded-admin-frontend-toolbar', 'enqueued' ) && array() === $frontend->body_class( array() ), 'guests receive no frontend toolbar assets or class' );
	delete_option( Login::OPTION );
	$check( array( 'login_style' => true, 'login_slug' => '' ) === Login::options(), 'login design is on and wp-login.php stays in use by default' );
	$login = new Login( WP_PLUGIN_DIR . '/adminlume/adminlume.php' );
	$check( in_array( 'adminlume-login', $login->body_class( array() ), true ) && home_url( '/' ) === $login->header_url(), 'login screen gets the scoped class and links to the site' );
	$check( 'area-riservata' === Login::normalize_slug( ' Area Riservata/ ' ), 'login address input is normalized to a slug' );
	$check( 'format' === Login::slug_error( 'admin' ) && 'format' === Login::slug_error( 'wp-admin' ) && 'format' === Login::slug_error( 'ab' ) && 'format' === Login::slug_error( '-abc' ), 'reserved, short, and malformed login addresses are rejected' );
	$check( '' === Login::slug_error( 'area-riservata-' . wp_rand( 1000, 9999 ) ), 'a free slug is accepted as login address' );
	$taken = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1 ) );
	if ( $taken && strlen( $taken[0]->post_name ) >= 3 && ! str_contains( $taken[0]->post_name, '/' ) ) {
		$check( 'taken' === Login::slug_error( $taken[0]->post_name ), 'an existing page slug cannot become the login address' );
	}
	update_option( Login::OPTION, array( 'login_style' => false, 'login_slug' => 'Not Valid!' ) );
	$check( array( 'login_style' => false, 'login_slug' => '' ) === Login::options(), 'stored settings are validated on read' );
	update_option( Login::OPTION, array( 'login_style' => true, 'login_slug' => 'area-riservata' ) );
	$check( 'area-riservata' === Login::slug(), 'a valid stored slug activates the custom login address' );
	add_filter( 'wp_unique_post_slug_is_bad_hierarchical_slug', array( $login, 'reserve_page_slug' ), 10, 4 );
	add_filter( 'wp_unique_post_slug_is_bad_flat_slug', array( $login, 'reserve_slug' ), 10, 2 );
	$unique = static fn( string $slug, string $type, int $parent = 0 ): string => wp_unique_post_slug( $slug, 0, 'publish', $type, $parent );
	$check( 'area-riservata-2' === $unique( 'area-riservata', 'page' ) && 'area-riservata-2' === $unique( 'area-riservata', 'post' ), 'new pages and posts cannot take the login address' );
	$check( 'area-riservata' === $unique( 'area-riservata', 'page', 999999 ) && 'area-riservata-news' === $unique( 'area-riservata-news', 'page' ), 'child pages and similar slugs are not changed' );
	remove_filter( 'wp_unique_post_slug_is_bad_hierarchical_slug', array( $login, 'reserve_page_slug' ), 10 );
	remove_filter( 'wp_unique_post_slug_is_bad_flat_slug', array( $login, 'reserve_slug' ), 10 );
	$new_login = Login::url( 'area-riservata' );
	$check( str_starts_with( $new_login, home_url() ) && str_contains( $new_login, 'area-riservata' ), 'custom login URL lives under the home URL' );
	$check( $new_login === $login->filter_url( site_url( 'wp-login.php' ) ), 'site_url() for wp-login.php points at the custom address' );
	$lost = $login->filter_url( site_url( 'wp-login.php?action=lostpassword&redirect_to=' . rawurlencode( admin_url() ) ) );
	$check( str_starts_with( $lost, $new_login ) && 'lostpassword' === wp_parse_args( (string) wp_parse_url( $lost, PHP_URL_QUERY ) )['action'] && str_contains( $lost, rawurlencode( admin_url() ) ), 'login URLs keep their query arguments, still encoded' );
	$check( str_starts_with( $login->filter_redirect( 'wp-login.php?checkemail=confirm' ), $new_login ), 'relative redirects to wp-login.php use the custom address' );
	$postpass_url = site_url( 'wp-login.php?action=postpass', 'login_post' );
	$check( $postpass_url === $login->filter_url( $postpass_url ), 'the form of a protected post does not reveal the custom address' );
	$is_postpass = new ReflectionMethod( Login::class, 'is_postpass' );
	$check( $is_postpass->invoke( null, array( 'action' => 'postpass' ), array( 'post_password' => 'x' ) ), 'a post password submission may reach wp-login.php' );
	foreach ( array(
		'without a password'       => array( array( 'action' => 'postpass' ), array() ),
		'with a login body action' => array( array( 'action' => 'postpass' ), array( 'action' => 'login', 'post_password' => 'x' ) ),
		'with an array action'     => array( array( 'action' => 'postpass' ), array( 'action' => array( 'x' ), 'post_password' => 'x' ) ),
		'with a reset key'         => array( array( 'action' => 'postpass', 'key' => 'x' ), array( 'post_password' => 'x' ) ),
		'with checkemail'          => array( array( 'action' => 'postpass', 'checkemail' => 'x' ), array( 'post_password' => 'x' ) ),
	) as $case => $request ) {
		$check( ! $is_postpass->invoke( null, ...$request ), "postpass $case cannot reach wp-login.php" );
	}
	$check( home_url( '/?next=wp-login.php' ) === $login->filter_redirect( home_url( '/?next=wp-login.php' ) ) && admin_url() === $login->filter_url( admin_url() ), 'other URLs are left unchanged' );
	delete_option( Login::OPTION );
	// MailPoet joins its allowlist into one '!'-delimited regex and dequeues admin assets that do not match.
	foreach ( array( 'style' => 'assets/css/admin.css', 'script' => 'assets/js/sidebar.js' ) as $type => $asset ) {
		$allowed = apply_filters( 'mailpoet_conflict_resolver_whitelist_' . $type, array( 'mailpoet', '^/wp-admin' ) );
		$pattern = '!' . implode( '|', $allowed ) . '!i';
		$check( 1 === preg_match( $pattern, plugins_url( $asset, WP_PLUGIN_DIR . '/adminlume/adminlume.php' ) ) && 0 === preg_match( $pattern, plugins_url( 'other-plugin/style.css' ) ), 'MailPoet screens keep Adminlume ' . $type . 's and still filter other plugins' );
	}
	WP_CLI::success( $checks . ' Adminlume integration checks passed.' );
} finally {
	if ( null === $previous_site ) delete_option( Login::OPTION );
	else update_option( Login::OPTION, $previous_site );
	remove_filter( 'wp_die_handler', $die_handler, PHP_INT_MAX );
	$_REQUEST = $previous_request;
	if ( null === $previous_method ) unset( $_SERVER['REQUEST_METHOD'] );
	else $_SERVER['REQUEST_METHOD'] = $previous_method;
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_set_current_user( $previous_user );
	wp_delete_user( $user_id );
	$GLOBALS['current_screen'] = $previous_screen;
	$GLOBALS['show_admin_bar'] = $previous_admin_bar;
	$GLOBALS['wp_query'] = $previous_query;
	$GLOBALS['post'] = $previous_post;
	remove_filter( 'pre_option_show_on_front', $front_page_option );
	if ( null !== $front_bar_filter ) remove_filter( 'show_admin_bar', $front_bar_filter, PHP_INT_MAX );
	wp_dequeue_style( 'rounded-admin' );
	wp_dequeue_style( 'rounded-admin-woocommerce' );
	wp_dequeue_style( 'rounded-admin-media' );
	wp_dequeue_style( 'rounded-admin-toolbar' );
	wp_dequeue_script( 'rounded-admin-sidebar' );
	wp_dequeue_style( 'rounded-admin-frontend-toolbar' );
	wp_dequeue_script( 'rounded-admin-frontend-toolbar' );
}
