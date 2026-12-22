<?php
/**
 * Site-wide login screen design and optional private login address.
 *
 * @package Adminlume
 */

declare(strict_types=1);

namespace Adminlume;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Restyles wp-login.php and can move it to a custom address chosen by an administrator. */
final class Login {

	public const OPTION = 'adminlume_site';

	/** Slugs that would clash with WordPress routes or reveal the purpose of the address. */
	private const RESERVED = array( 'admin', 'login', 'dashboard', 'wp-admin', 'wp-login', 'wp-login-php', 'wp-content', 'wp-includes', 'wp-json', 'wp-register', 'wp-signup', 'wp-activate', 'wp-cron', 'xmlrpc', 'feed', 'rss', 'rss2', 'atom', 'rdf', 'embed', 'trackback', 'comments', 'page', 'search', 'author', 'category', 'tag', 'type', 'attachment', 'sitemap', 'robots-txt' );

	/**
	 * Whether this request is for the custom login address.
	 *
	 * @var bool
	 */
	private bool $custom_request = false;

	/**
	 * Whether this request targets wp-login.php directly while a custom address is active.
	 *
	 * @var bool
	 */
	private bool $blocked_request = false;

	/**
	 * Whether this request submits the password of a protected post to wp-login.php.
	 *
	 * @var bool
	 */
	private bool $postpass_request = false;

	/**
	 * Store the plugin entry path used to resolve local assets.
	 *
	 * @param string $plugin_file Absolute path to the main plugin file.
	 */
	public function __construct( private readonly string $plugin_file ) {}

	/**
	 * Read validated site settings.
	 *
	 * @return array{login_style: bool, login_slug: string} Site settings.
	 */
	public static function options(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$slug   = is_string( $stored['login_slug'] ?? null ) ? $stored['login_slug'] : '';
		return array(
			// On by default: the login screen matches the admin skin until an administrator turns it off.
			'login_style' => ! array_key_exists( 'login_style', $stored ) || ! empty( $stored['login_style'] ),
			'login_slug'  => self::valid_slug( $slug ) ? $slug : '',
		);
	}

	/**
	 * Whether the custom login address can be used on this installation.
	 *
	 * @return bool False on multisite or when disabled from wp-config.php.
	 */
	public static function custom_url_supported(): bool {
		return ! is_multisite() && ! ( defined( 'ADMINLUME_DISABLE_CUSTOM_LOGIN' ) && ADMINLUME_DISABLE_CUSTOM_LOGIN );
	}

	/**
	 * Active custom login slug, or an empty string when wp-login.php is in use.
	 *
	 * @return string Slug.
	 */
	public static function slug(): string {
		return self::custom_url_supported() ? self::options()['login_slug'] : '';
	}

	/**
	 * Normalize administrator input into a slug candidate.
	 *
	 * @param string $input Raw text from the settings form.
	 * @return string Lowercase slug, possibly invalid.
	 */
	public static function normalize_slug( string $input ): string {
		return sanitize_title( trim( $input, " /\t\n\r\0\x0B" ) );
	}

	/**
	 * Check the slug format, reserved words and existing content.
	 *
	 * @param string $slug Normalized slug.
	 * @return string Empty when valid, otherwise an error code.
	 */
	public static function slug_error( string $slug ): string {
		if ( ! self::valid_slug( $slug ) ) {
			return 'format';
		}
		if ( get_page_by_path( $slug, OBJECT, get_post_types( array( 'public' => true ) ) ) ) {
			return 'taken';
		}
		return '';
	}

	/**
	 * Whether a slug has an allowed shape and is not reserved.
	 *
	 * @param string $slug Candidate slug.
	 * @return bool Validity.
	 */
	private static function valid_slug( string $slug ): bool {
		return 1 === preg_match( '/^[a-z0-9](?:[a-z0-9-]{1,48})[a-z0-9]$/', $slug ) && ! in_array( $slug, self::RESERVED, true );
	}

	/**
	 * Public URL of the login screen for a slug.
	 *
	 * @param string      $slug   Custom slug.
	 * @param string|null $scheme URL scheme passed to home_url().
	 * @return string Login URL.
	 */
	public static function url( string $slug, ?string $scheme = null ): string {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( user_trailingslashit( '/' . $slug ), $scheme );
		}
		return home_url( '/', $scheme ) . '?' . $slug;
	}

	/** Register login design hooks and, when configured, the custom address. */
	public function register(): void {
		if ( self::options()['login_style'] ) {
			add_action( 'login_enqueue_scripts', array( $this, 'enqueue' ) );
			add_filter( 'login_headerurl', array( $this, 'header_url' ) );
			add_filter( 'login_headertext', array( $this, 'header_text' ) );
			add_filter( 'login_body_class', array( $this, 'body_class' ) );
		}

		$slug = self::slug();
		if ( '' === $slug ) {
			return;
		}
		$this->route( $slug );
		add_action( 'wp_loaded', array( $this, 'dispatch' ), 1000 );
		add_filter( 'site_url', array( $this, 'filter_url' ), 10, 3 );
		add_filter( 'network_site_url', array( $this, 'filter_url' ), 10, 3 );
		add_filter( 'wp_redirect', array( $this, 'filter_redirect' ) );
		// A page saved later with the same address would never open: WordPress gives it a numbered slug.
		add_filter( 'wp_unique_post_slug_is_bad_hierarchical_slug', array( $this, 'reserve_page_slug' ), 10, 4 );
		add_filter( 'wp_unique_post_slug_is_bad_flat_slug', array( $this, 'reserve_slug' ), 10, 2 );
		add_filter( 'wp_unique_post_slug_is_bad_attachment_slug', array( $this, 'reserve_slug' ), 10, 2 );
		// Core sends /login, /admin and /dashboard to the login screen, which would reveal the address.
		add_action( 'init', array( $this, 'remove_admin_shortcuts' ) );
	}

	/**
	 * Keep posts and attachments off the custom login address.
	 *
	 * @param mixed  $bad  Whether WordPress or another plugin already rejects the slug.
	 * @param string $slug Slug about to be saved.
	 * @return bool True to make WordPress add a number to the slug.
	 */
	public function reserve_slug( mixed $bad, string $slug ): bool {
		return $bad || self::slug() === $slug;
	}

	/**
	 * Keep top-level pages off the custom login address; child pages have a longer URL.
	 *
	 * @param mixed  $bad         Whether WordPress or another plugin already rejects the slug.
	 * @param string $slug        Slug about to be saved.
	 * @param string $post_type   Post type, unused.
	 * @param int    $post_parent Parent post ID.
	 * @return bool True to make WordPress add a number to the slug.
	 */
	public function reserve_page_slug( mixed $bad, string $slug, string $post_type = '', int $post_parent = 0 ): bool {
		unset( $post_type );
		return $bad || ( 0 === $post_parent && self::slug() === $slug );
	}

	/** Enqueue the login stylesheet and the site icon used as logo. */
	public function enqueue(): void {
		$path = dirname( $this->plugin_file ) . '/assets/css/login.css';
		wp_enqueue_style( 'adminlume-login', plugins_url( 'assets/css/login.css', $this->plugin_file ), array( 'login' ), Assets::version( $path ) );
		$icon = get_site_icon_url( 128 );
		if ( $icon ) {
			wp_add_inline_style( 'adminlume-login', 'body.adminlume-login{--al-logo:url("' . esc_url_raw( $icon ) . '")}' );
		}
	}

	/**
	 * Link the logo to the site instead of WordPress.org.
	 *
	 * @return string Home URL.
	 */
	public function header_url(): string {
		return home_url( '/' );
	}

	/**
	 * Show the site name under the logo.
	 *
	 * @return string Site name.
	 */
	public function header_text(): string {
		return get_bloginfo( 'name', 'display' );
	}

	/**
	 * Scope the login stylesheet.
	 *
	 * @param string[] $classes Existing body classes.
	 * @return string[] Updated classes.
	 */
	public function body_class( array $classes ): array {
		$classes[] = 'adminlume-login';
		if ( has_site_icon() ) {
			$classes[] = 'adminlume-login-has-icon';
		}
		return $classes;
	}

	/**
	 * Classify the request before WordPress decides what to load.
	 *
	 * @param string $slug Custom slug.
	 */
	private function route( string $slug ): void {
		global $pagenow;

		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only parsed and compared, never output.
		$path = rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) );
		$home = trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Routing only checks which screen was requested.
		$plain = untrailingslashit( $path ) === untrailingslashit( $home ) && isset( $_GET[ $slug ] );
		if ( $plain || untrailingslashit( $path ) === untrailingslashit( $home . $slug ) ) {
			$this->custom_request = true;
			$pagenow              = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Plugins expect the login screen's page name.
			// is_login() looks for the script name inside the login URL; security plugins rely on it to load here.
			$_SERVER['SCRIPT_NAME'] = (string) wp_parse_url( self::url( $slug ), PHP_URL_PATH );
			return;
		}

		/*
		 * The running script decides, because the URL can be written in ways that hide it
		 * (/wp-login.php/x, //wp-login.php). The URL check covers files that no longer exist.
		 */
		$is_login = self::is_running( 'wp-login.php' );
		$by_url   = in_array( strtolower( basename( untrailingslashit( $path ) ) ), array( 'wp-login.php', 'wp-register.php' ), true );
		if ( ! $is_login && ! $by_url && ! self::is_running( 'wp-signup.php' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Only decides whether core may handle the post password form.
		if ( $is_login && self::is_postpass( $_GET, $_POST ) ) {
			$this->postpass_request = true;
			return;
		}
		$this->blocked_request = true;
		$pagenow               = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The request is answered as a front-end 404.
	}

	/**
	 * Whether a WordPress root script is the one being executed.
	 *
	 * @param string $script File name in the WordPress root.
	 * @return bool True when PHP has loaded the file.
	 */
	private static function is_running( string $script ): bool {
		$file = realpath( ABSPATH . $script );
		// Case-insensitive file systems also serve /WP-LOGIN.PHP.
		return false !== $file && in_array( strtolower( $file ), array_map( 'strtolower', get_included_files() ), true );
	}

	/**
	 * Whether wp-login.php would handle the request as a protected post's password form.
	 *
	 * Mirrors how core picks the action: the body wins over the URL, and "key" or "checkemail" win over both.
	 *
	 * @param array<mixed> $get  Query arguments.
	 * @param array<mixed> $post Body arguments.
	 * @return bool True only for a real post password submission.
	 */
	private static function is_postpass( array $get, array $post ): bool {
		return 'postpass' === ( $post['action'] ?? $get['action'] ?? '' )
			&& is_string( $post['post_password'] ?? null )
			&& ! isset( $get['key'] )
			&& ! isset( $get['checkemail'] );
	}

	/** Serve the login screen at the custom address and hide the default entry points. */
	public function dispatch(): void {
		global $pagenow;

		if ( $this->blocked_request ) {
			$this->not_found();
		}

		$open_admin = array( 'admin-ajax.php', 'admin-post.php' );
		if ( is_admin() && ! is_user_logged_in() && ! wp_doing_ajax() && ! wp_doing_cron() && ! in_array( $pagenow, $open_admin, true ) ) {
			// Themes cannot render inside the admin context, so the 404 page is served from the front end.
			wp_safe_redirect( home_url( user_trailingslashit( '404' ) ) );
			exit;
		}

		if ( ! $this->custom_request ) {
			return;
		}

		$slug = self::slug();
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only parsed and compared, never output.
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		if ( get_option( 'permalink_structure' ) && user_trailingslashit( $path ) !== $path ) {
			$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );
			wp_safe_redirect( self::url( $slug ) . ( '' !== $query ? '?' . $query : '' ) );
			exit;
		}

		// wp-login.php reads these as globals; declaring them keeps its file-level variables global.
		global $error, $interim_login, $action, $user_login;
		require_once ABSPATH . 'wp-login.php';
		exit;
	}

	/** Answer with the theme's 404 page. */
	private function not_found(): void {
		global $pagenow, $wp_query;

		$pagenow = 'index.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The request is answered as a front-end 404.
		if ( ! defined( 'WP_USE_THEMES' ) ) {
			define( 'WP_USE_THEMES', true );
		}
		// Parse a path that matches nothing, so the query never resolves to real content.
		$_SERVER['REQUEST_URI'] = user_trailingslashit( '/' . str_repeat( '-/', 10 ) );
		$_GET                   = array();
		$_POST                  = array();
		$_REQUEST               = array();
		unset( $_SERVER['PATH_INFO'] );
		wp();
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		require ABSPATH . WPINC . '/template-loader.php';
		exit;
	}

	/**
	 * Point URLs that target wp-login.php at the custom address.
	 *
	 * @param string      $url    URL built by WordPress.
	 * @param string      $path   Requested path, unused.
	 * @param string|null $scheme Requested scheme.
	 * @return string URL.
	 */
	public function filter_url( string $url, string $path = '', ?string $scheme = null ): string {
		unset( $path );
		return $this->rewrite( $url, $scheme );
	}

	/**
	 * Point redirects to wp-login.php, including relative ones, at the custom address.
	 *
	 * @param string $location Redirect target.
	 * @return string Redirect target.
	 */
	public function filter_redirect( string $location ): string {
		return $this->rewrite( $location );
	}

	/**
	 * Replace a wp-login.php URL while keeping its query arguments.
	 *
	 * Protected posts keep the default URL in their form, and the redirect after it is left alone,
	 * because visitors would otherwise read the custom address there.
	 *
	 * @param string      $url    URL to inspect.
	 * @param string|null $scheme Scheme for the new URL.
	 * @return string URL.
	 */
	private function rewrite( string $url, ?string $scheme = null ): string {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( $this->postpass_request || 'wp-login.php' !== basename( $path ) ) {
			return $url;
		}
		$new   = self::url( self::slug(), $scheme );
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		if ( '' === $query ) {
			return $new;
		}
		parse_str( $query, $args );
		if ( 'postpass' === ( $args['action'] ?? '' ) ) {
			return $url;
		}
		return add_query_arg( urlencode_deep( $args ), $new );
	}

	/** Stop core from redirecting /login, /admin and /dashboard. */
	public function remove_admin_shortcuts(): void {
		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
	}
}
