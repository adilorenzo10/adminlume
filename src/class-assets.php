<?php
/**
 * Conditional admin assets and validated personal appearance variables.
 *
 * @package Adminlume
 */

declare(strict_types=1);

namespace Adminlume;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Loads only the native admin surfaces needed by opted-in users. */
final class Assets {

	/**
	 * Store the plugin entry path used to resolve local assets.
	 *
	 * @param string $plugin_file Absolute path to the main plugin file.
	 */
	public function __construct( private readonly string $plugin_file ) {}

	/** Register opt-in body classes and conditional asset hooks. */
	public function register(): void {
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 100 );
		add_action( 'wp_enqueue_media', array( $this, 'enqueue_media' ) );
		add_action( 'admin_head', array( $this, 'remove_woocommerce_smart_banner' ), 1 );
		add_filter( 'get_user_metadata', array( $this, 'dismiss_woocommerce_app_banner' ), 10, 3 );
		add_filter( 'mailpoet_conflict_resolver_whitelist_style', array( $this, 'allow_in_mailpoet' ) );
		add_filter( 'mailpoet_conflict_resolver_whitelist_script', array( $this, 'allow_in_mailpoet' ) );
	}

	/**
	 * Keep Adminlume's assets on MailPoet screens. MailPoet dequeues every admin
	 * style and script whose URL does not match its allowlist of regex patterns.
	 *
	 * @param mixed $patterns Allowed asset URL patterns.
	 * @return mixed The patterns plus this plugin's assets folder.
	 */
	public function allow_in_mailpoet( mixed $patterns ): mixed {
		$path = wp_parse_url( plugins_url( 'assets/', $this->plugin_file ), PHP_URL_PATH );
		if ( is_array( $patterns ) && is_string( $path ) && '' !== $path ) {
			$patterns[] = preg_quote( $path, '!' );
		}
		return $patterns;
	}

	/**
	 * Whether WooCommerce's invitations to install its mobile app are hidden for
	 * the current user: on by default, opt-out in personal preferences.
	 *
	 * @return bool True when the app banners should be hidden.
	 */
	private function hide_woocommerce_app_banner(): bool {
		if ( ! class_exists( 'WooCommerce' ) || is_network_admin() || is_user_admin() ) {
			return false;
		}
		$preferences = ( new Settings() )->preferences();
		return $preferences['enabled'] && ! $preferences['woocommerce_app_banner'];
	}

	/** Skip WooCommerce's iOS Smart App Banner meta tag on its admin pages. */
	public function remove_woocommerce_smart_banner(): void {
		$loader = 'Automattic\\WooCommerce\\Internal\\Admin\\Loader';
		if ( class_exists( $loader ) && $this->hide_woocommerce_app_banner() ) {
			remove_action( 'admin_head', array( $loader, 'smart_app_banner' ) );
		}
	}

	/**
	 * Report WooCommerce's Android app banner as dismissed for the current user,
	 * without writing anything: turning the preference off shows it again.
	 *
	 * @param mixed  $value     Short-circuit value from earlier filters.
	 * @param int    $object_id User ID.
	 * @param string $meta_key  Requested meta key.
	 * @return mixed The original value, or "yes" for the banner's dismissal flag.
	 */
	public function dismiss_woocommerce_app_banner( mixed $value, int $object_id, string $meta_key ): mixed {
		if ( 'woocommerce_admin_android_app_banner_dismissed' !== $meta_key || get_current_user_id() !== $object_id || null !== $value ) {
			return $value;
		}
		if ( ! $this->hide_woocommerce_app_banner() ) {
			return $value;
		}
		// get_metadata() unwraps the first element for single-value reads.
		return array( 'yes' );
	}

	/**
	 * Check whether the current admin context may use the personal skin.
	 *
	 * @return bool Whether the skin is enabled.
	 */
	private function enabled(): bool {
		return ! is_network_admin() && ! is_user_admin() && ( new Settings() )->preferences()['enabled'];
	}

	/**
	 * Append the skin's scope without replacing native body classes.
	 *
	 * @param string $classes Existing body classes.
	 * @return string Updated classes.
	 */
	public function body_class( string $classes ): string {
		return $this->enabled() ? $classes . ' rounded-admin' : $classes;
	}

	/** Enqueue relevant admin, sidebar, media, and optional WooCommerce assets. */
	public function enqueue(): void {
		if ( ! $this->enabled() ) {
			return;
		}

		$screen = get_current_screen();
		$editor = $screen && $screen->is_block_editor();
		if ( $screen ) {
			$topbar_deps = array();
			if ( ! $editor ) {
				// Classic screens: independent sidebar scrolling and Adminlume's own palette.
				// The block editor keeps WordPress's command palette for its search field.
				wp_enqueue_script(
					'rounded-admin-sidebar',
					plugins_url( 'assets/js/sidebar.js', $this->plugin_file ),
					array(),
					self::version( dirname( $this->plugin_file ) . '/assets/js/sidebar.js' ),
					true
				);
				self::register_palette( $this->plugin_file );
				wp_enqueue_style( 'adminlume-palette' );
				$topbar_deps = array( 'adminlume-palette' );
			}
			wp_enqueue_script(
				'rounded-admin-topbar',
				plugins_url( 'assets/js/topbar.js', $this->plugin_file ),
				$topbar_deps,
				self::version( dirname( $this->plugin_file ) . '/assets/js/topbar.js' ),
				true
			);
			wp_enqueue_script(
				'adminlume-mobile',
				plugins_url( 'assets/js/mobile.js', $this->plugin_file ),
				array( 'rounded-admin-topbar' ),
				self::version( dirname( $this->plugin_file ) . '/assets/js/mobile.js' ),
				true
			);
			// Apply the phone layout scope before first paint (mobile.js runs in the footer).
			wp_register_script( 'adminlume-mobile-early', false, array(), self::version( dirname( $this->plugin_file ) . '/assets/js/mobile.js' ), false );
			wp_enqueue_script( 'adminlume-mobile-early' );
			wp_add_inline_script( 'adminlume-mobile-early', self::mobile_early_script() );
			$mobile = self::mobile_strings();
			if ( 'dashboard' === $screen->id ) {
				$mobile['summary']      = self::mobile_summary();
				$mobile['summaryTitle'] = __( 'Needs attention', 'adminlume' );
			}
			wp_localize_script( 'adminlume-mobile', 'roundedAdminMobile', $mobile );
			wp_localize_script(
				'rounded-admin-topbar',
				'roundedAdminTopbar',
				array_merge(
					self::palette_strings(),
					array(
						'commands'     => __( 'WordPress', 'adminlume' ),
						'openCommands' => __( 'Open WordPress commands', 'adminlume' ),
					)
				)
			);
		}
		$this->style( 'rounded-admin-toolbar', 'toolbar.css', array( 'admin-bar' ) );
		$this->style( 'rounded-admin', 'admin.css', array( 'rounded-admin-toolbar' ) );
		$this->add_preferences_styles( 'rounded-admin' );
		if ( $screen ) {
			$this->style( 'adminlume-mobile', 'mobile.css', array( 'rounded-admin' ) );
		}
		if ( $editor ) {
			$this->style( 'adminlume-editor', 'editor.css', array( 'rounded-admin', 'adminlume-mobile' ) );
			wp_add_inline_style( 'adminlume-editor', 'body.rounded-admin{' . esc_html( safecss_filter_attr( self::editor_variables() ) ) . '}' );
		}
		if ( wp_style_is( 'media-views', 'enqueued' ) ) {
			$this->enqueue_media();
		}

		if ( $screen && ! $screen->is_block_editor() && (
			in_array( $screen->post_type, array( 'product', 'shop_order' ), true ) ||
			str_starts_with( $screen->id, 'woocommerce_page_' ) ||
			'edit-product_cat' === $screen->id
		) ) {
			$this->style( 'rounded-admin-woocommerce', 'woocommerce.css', array( 'rounded-admin' ) );
		}
	}

	/**
	 * Register the shared command palette script and stylesheet.
	 *
	 * @param string $plugin_file Absolute path to the main plugin file.
	 */
	public static function register_palette( string $plugin_file ): void {
		$base = dirname( $plugin_file ) . '/assets/';
		wp_register_script( 'adminlume-palette', plugins_url( 'assets/js/palette.js', $plugin_file ), array(), self::version( $base . 'js/palette.js' ), true );
		wp_register_style( 'adminlume-palette', plugins_url( 'assets/css/palette.css', $plugin_file ), array(), self::version( $base . 'css/palette.css' ) );
	}

	/**
	 * Interface labels shared by the admin and front-end command palettes.
	 *
	 * @return array<string, string> Localized plain-text labels.
	 */
	public static function palette_strings(): array {
		return array(
			'title'       => __( 'Command palette', 'adminlume' ),
			'placeholder' => __( 'Search screens, actions and tools…', 'adminlume' ),
			'results'     => __( 'Results', 'adminlume' ),
			/* translators: %s: Text typed into the command palette. */
			'empty'       => __( 'No results for “%s”', 'adminlume' ),
			/* translators: %d: Number of command palette results. */
			'count'       => __( '%d results', 'adminlume' ),
			'countOne'    => __( '1 result', 'adminlume' ),
			'create'      => __( 'Create', 'adminlume' ),
			'navigate'    => __( 'Go to', 'adminlume' ),
			'tools'       => __( 'Notifications and tools', 'adminlume' ),
			'site'        => __( 'Site', 'adminlume' ),
			'account'     => __( 'Account', 'adminlume' ),
			'cancel'      => __( 'Cancel', 'adminlume' ),
			'move'        => __( 'to navigate', 'adminlume' ),
			'open'        => __( 'to open', 'adminlume' ),
			'close'       => __( 'to close', 'adminlume' ),
		);
	}

	/**
	 * Cache-busting version for a bundled asset, derived from its contents.
	 * Release ZIPs use fixed file timestamps, so filemtime() would give every
	 * release the same value and browsers would keep stale files after updates.
	 *
	 * @param string $path Absolute path to the asset.
	 * @return string Short content hash.
	 */
	public static function version( string $path ): string {
		static $versions = array();
		if ( ! isset( $versions[ $path ] ) ) {
			$hash              = is_readable( $path ) ? md5_file( $path ) : false;
			$versions[ $path ] = $hash ? substr( $hash, 0, 12 ) : '0';
		}
		return $versions[ $path ];
	}

	/**
	 * Inline <head> script that marks phone-sized viewports so mobile.css applies
	 * before first paint instead of after the footer scripts run. If mobile.js has
	 * not built the bar once the page is parsed (blocked, delayed or broken), the
	 * native toolbar and notices come back.
	 *
	 * @return string JavaScript source.
	 */
	public static function mobile_early_script(): string {
		return "window.matchMedia&&window.matchMedia('(max-width: 782px)').matches&&document.documentElement.classList.add('ra-mobile');" . self::fallback_script( 'ra-mobile', 'ra-mobile-ready' );
	}

	/**
	 * Inline JavaScript that removes a layout class when the script that should
	 * replace the native toolbar did not finish by the time the page is parsed.
	 *
	 * @param string $scope Class on the root element that hides the native toolbar.
	 * @param string $ready Class the script adds when its own bar is in place.
	 * @return string JavaScript source.
	 */
	public static function fallback_script( string $scope, string $ready ): string {
		return "document.addEventListener('DOMContentLoaded',function(){setTimeout(function(){var c=document.documentElement.classList;c.contains('" . $ready . "')||c.remove('" . $scope . "');});});";
	}

	/**
	 * Labels and links for the phone layout's bottom bar, menu panel and notice disclosure.
	 *
	 * @return array<string, string> Localized plain-text labels and the Dashboard URL.
	 */
	public static function mobile_strings(): array {
		return array(
			'nav'             => __( 'Quick navigation', 'adminlume' ),
			'dashboard'       => __( 'Dashboard', 'adminlume' ),
			'dashboardUrl'    => admin_url(),
			'create'          => __( 'Create', 'adminlume' ),
			'search'          => __( 'Search', 'adminlume' ),
			'notifications'   => __( 'Notifications', 'adminlume' ),
			'noNotifications' => __( 'No notifications', 'adminlume' ),
			'menu'            => __( 'Menu', 'adminlume' ),
			'close'           => __( 'Close', 'adminlume' ),
			'site'            => __( 'Site', 'adminlume' ),
			'visitSite'       => __( 'Visit site', 'adminlume' ),
			'otherTools'      => __( 'From other plugins', 'adminlume' ),
			'account'         => __( 'Account', 'adminlume' ),
			/* translators: %d: Number of folded admin notices (two or more). */
			'notices'         => __( '%d notices', 'adminlume' ),
			'noticesOne'      => __( '1 notice', 'adminlume' ),
			'showNotices'     => _x( 'Show', 'admin notices', 'adminlume' ),
			'hideNotices'     => _x( 'Hide', 'admin notices', 'adminlume' ),
			/* translators: %s: Title of a post, page, or product in a list. */
			'rowActions'      => __( 'Actions for %s', 'adminlume' ),
			'select'          => _x( 'Select', 'list selection mode', 'adminlume' ),
			'selectAll'       => __( 'Select all', 'adminlume' ),
			'done'            => _x( 'Done', 'list selection mode', 'adminlume' ),
			'filters'         => __( 'Filters', 'adminlume' ),
		);
	}

	/**
	 * Pending work shown at the top of the phone Dashboard, limited to what the
	 * current user may act on. Only non-zero counts are returned.
	 *
	 * @return array<int, array{label: string, count: int, url: string}> Summary entries.
	 */
	public static function mobile_summary(): array {
		$entries = array();
		$add     = static function ( int $count, string $label, string $url ) use ( &$entries ): void {
			if ( 0 < $count ) {
				$entries[] = array(
					'label' => $label,
					'count' => $count,
					'url'   => $url,
				);
			}
		};

		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\OrderUtil' ) && function_exists( 'wc_orders_count' ) && current_user_can( 'edit_shop_orders' ) ) {
			$orders = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
				? admin_url( 'admin.php?page=wc-orders&status=wc-processing' )
				: admin_url( 'edit.php?post_status=wc-processing&post_type=shop_order' );
			$add( (int) wc_orders_count( 'processing' ), __( 'Orders to fulfil', 'adminlume' ), $orders );
		}
		if ( current_user_can( 'moderate_comments' ) ) {
			$add( (int) wp_count_comments()->moderated, __( 'Comments awaiting moderation', 'adminlume' ), admin_url( 'edit-comments.php?comment_status=moderated' ) );
		}
		if ( current_user_can( 'edit_posts' ) ) {
			$add( (int) ( wp_count_posts( 'post' )->draft ?? 0 ), __( 'Draft posts', 'adminlume' ), admin_url( 'edit.php?post_status=draft&post_type=post' ) );
		}
		if ( current_user_can( 'update_core' ) || current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) {
			$add( (int) ( wp_get_update_data()['counts']['total'] ?? 0 ), __( 'Updates available', 'adminlume' ), admin_url( 'update-core.php' ) );
		}
		return $entries;
	}

	/**
	 * Build CSS variables exclusively from validated personal preferences.
	 *
	 * @param string $handle Registered stylesheet handle.
	 */
	private function add_preferences_styles( string $handle ): void {
		// Keep the selector literal, filter CSS declarations, and escape at the
		// output boundary so generated text cannot close the HTML style element.
		wp_add_inline_style( $handle, 'body.rounded-admin{' . esc_html( safecss_filter_attr( self::preference_variables() ) ) . '}' );
	}

	/**
	 * CSS custom properties for the accent, radius and chrome colours, built
	 * only from validated personal preferences. Shared with the front-end bar.
	 *
	 * @return string Declarations without a selector.
	 */
	public static function preference_variables(): string {
		$preferences = ( new Settings() )->preferences();
		$accent      = $preferences['accent'];
		$foreground  = self::foreground( $accent );
		$background  = $preferences['chrome_background'];
		$light       = '#000000' === self::foreground( $background );
		$variables   = sprintf(
			'--ra-accent:%s;--ra-accent-text:%s;--ra-radius:%dpx;--ra-chrome-bg:%s;',
			$accent,
			$foreground,
			$preferences['radius'],
			$background
		);
		$palette     = $light ? array(
			'text'            => '#303030',
			'strong'          => '#000000',
			'muted'           => '#616161',
			'hover'           => '#e3e3e3',
			'submenu'         => '#f5f5f5',
			'selected'        => '#e8e8e8',
			'selected-top'    => '#e5e5e5',
			'selected-bottom' => '#dddddd',
			'search-top'      => '#efefef',
			'search-bottom'   => '#e8e8e8',
			'focus'           => '#555555',
		) : array(
			'text'            => '#dedede',
			'strong'          => '#ffffff',
			'muted'           => '#aaaaaa',
			'hover'           => '#353535',
			'submenu'         => '#222222',
			'selected'        => '#252525',
			'selected-top'    => '#333333',
			'selected-bottom' => '#292929',
			'search-top'      => '#3b3b3b',
			'search-bottom'   => '#333333',
			'focus'           => '#aaaaaa',
		);
		foreach ( $palette as $key => $value ) {
			$variables .= '--ra-chrome-' . $key . ':' . $value . ';';
		}
		return $variables;
	}

	/**
	 * Editor color variables from the validated accent: the block editor's
	 * components need RGB triplets and darker shades, which CSS cannot derive.
	 *
	 * @return string Declarations without a selector.
	 */
	public static function editor_variables(): string {
		$preferences = ( new Settings() )->preferences();
		$accent      = self::rgb( $preferences['accent'] );
		$variables   = '--ra-editor-accent-text:' . self::foreground( $preferences['accent'] ) . ';';
		// Darker shades for hover/active states, with the RGB triplets components use for focus rings.
		$shades = array(
			''    => 0,
			'-10' => 0.1,
			'-20' => 0.2,
		);
		foreach ( $shades as $suffix => $darken ) {
			$rgb        = array_map( static fn ( int $channel ): int => (int) round( $channel * ( 1 - $darken ) ), $accent );
			$variables .= sprintf( '--ra-editor-accent%1$s:#%2$02x%3$02x%4$02x;--ra-editor-accent%1$s-rgb:%2$d,%3$d,%4$d;', $suffix, ...$rgb );
		}
		// Light tints for selected rows, brand surfaces and their borders.
		foreach ( array( 10, 14, 45 ) as $amount ) {
			$rgb        = array_map( static fn ( int $channel ): int => (int) round( 255 - ( 255 - $channel ) * $amount / 100 ), $accent );
			$variables .= vsprintf( '--ra-editor-tint-' . $amount . ':#%02x%02x%02x;', $rgb );
		}
		if ( '#ffffff' === self::foreground( $preferences['chrome_background'] ) ) {
			$variables .= '--ra-editor-hub-bg:' . $preferences['chrome_background'] . ';';
		}
		return $variables;
	}

	/**
	 * Red, green and blue channels of a validated three- or six-digit hex color.
	 *
	 * @param string $color Hex color with a leading #.
	 * @return int[] Three channels from 0 to 255.
	 */
	private static function rgb( string $color ): array {
		$hex = ltrim( $color, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array_map( 'hexdec', str_split( str_pad( substr( $hex, 0, 6 ), 6, '0' ), 2 ) );
	}

	/** Restyle media surfaces only after WordPress loads its native media UI. */
	public function enqueue_media(): void {
		if ( ! is_admin() || ! $this->enabled() ) {
			return;
		}

		$this->style( 'rounded-admin-media', 'media.css', array( 'rounded-admin', 'media-views' ) );
	}

	/**
	 * Enqueue a local stylesheet with explicit dependencies and cache version.
	 *
	 * @param string   $handle       Stylesheet handle.
	 * @param string   $file         Internal CSS filename.
	 * @param string[] $dependencies Required stylesheet handles.
	 */
	private function style( string $handle, string $file, array $dependencies = array() ): void {
		$path = dirname( $this->plugin_file ) . '/assets/css/' . $file;
		wp_enqueue_style( $handle, plugins_url( 'assets/css/' . $file, $this->plugin_file ), $dependencies, self::version( $path ) );
	}

	/**
	 * Choose the higher-contrast black/white foreground using WCAG luminance.
	 *
	 * @param string $color Valid three- or six-digit hexadecimal color.
	 * @return string Hexadecimal black or white.
	 */
	public static function foreground( string $color ): string {
		$hex = ltrim( $color, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$channels = array();
		foreach ( array( 0, 2, 4 ) as $offset ) {
			$value      = hexdec( substr( $hex, $offset, 2 ) ) / 255;
			$channels[] = $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		}
		$luminance = $channels[0] * 0.2126 + $channels[1] * 0.7152 + $channels[2] * 0.0722;
		return ( $luminance + 0.05 ) / 0.05 >= 1.05 / ( $luminance + 0.05 ) ? '#000000' : '#ffffff';
	}
}
