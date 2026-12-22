<?php
/**
 * Personal appearance settings and authenticated persistence.
 *
 * @package Adminlume
 */

declare(strict_types=1);

namespace Adminlume;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Owns per-user preferences and, for administrators, the site-wide login settings. */
final class Settings {

	public const META_KEY        = 'adminlume_preferences';
	public const LEGACY_META_KEY = 'rounded_admin_preferences';
	public const PAGE            = 'adminlume';

	/** Register settings UI and the authenticated save action. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_adminlume_save', array( $this, 'save' ) );
		add_action( 'admin_post_adminlume_save_site', array( $this, 'save_site' ) );
		add_filter( 'plugin_action_links_adminlume/adminlume.php', array( $this, 'links' ) );
	}

	/**
	 * Read current preferences, falling back to legacy metadata, then to
	 * Adminlume enabled for accounts that never saved a choice.
	 *
	 * @return array Validated preferences.
	 */
	public function preferences(): array {
		$id = get_current_user_id();
		if ( ! $id ) {
			return $this->sanitize( array() );
		}
		if ( metadata_exists( 'user', $id, self::META_KEY ) ) {
			return $this->sanitize( get_user_meta( $id, self::META_KEY, true ) );
		}
		if ( metadata_exists( 'user', $id, self::LEGACY_META_KEY ) ) {
			return $this->sanitize( get_user_meta( $id, self::LEGACY_META_KEY, true ) );
		}
		// Accounts that never saved preferences follow the site default; saving the form records an explicit choice.
		return $this->sanitize( array( 'enabled' => self::default_enabled( (array) wp_get_current_user()->roles ) ) );
	}

	/**
	 * Roles for which an administrator turned the default off. Roles that are
	 * not listed, including ones added later, start with Adminlume on.
	 *
	 * @return string[] Role slugs.
	 */
	public static function default_off_roles(): array {
		$stored = get_option( Login::OPTION, array() );
		$roles  = is_array( $stored ) && is_array( $stored['default_off_roles'] ?? null ) ? $stored['default_off_roles'] : array();
		return array_values( array_filter( $roles, 'is_string' ) );
	}

	/**
	 * Whether Adminlume starts on for an account with these roles.
	 *
	 * @param string[] $roles Role slugs of the account.
	 * @return bool False only when every role is turned off.
	 */
	public static function default_enabled( array $roles ): bool {
		return ! $roles || array() !== array_diff( $roles, self::default_off_roles() );
	}

	/**
	 * Validate every supported field and discard unknown input keys.
	 *
	 * @param mixed $input Untrusted preference data.
	 * @return array Boolean opt-in, validated colors, and an allowed radius.
	 */
	public function sanitize( mixed $input ): array {
		$input      = is_array( $input ) ? $input : array();
		$accent     = is_string( $input['accent'] ?? null ) ? sanitize_hex_color( $input['accent'] ) : null;
		$background = is_string( $input['chrome_background'] ?? null ) ? sanitize_hex_color( $input['chrome_background'] ) : null;
		$radius     = is_scalar( $input['radius'] ?? null ) ? (int) $input['radius'] : 16;

		return array(
			'enabled'                => ! empty( $input['enabled'] ),
			'accent'                 => $accent ? $accent : '#303030',
			'chrome_background'      => $background ? $background : '#000000',
			'radius'                 => in_array( $radius, array( 8, 12, 16 ), true ) ? $radius : 16,
			// Off by default: WooCommerce's "get the app" banners stay hidden unless the user opts in.
			'woocommerce_app_banner' => ! empty( $input['woocommerce_app_banner'] ),
		);
	}

	/** Add a personal settings page under Users or Profile as permitted. */
	public function menu(): void {
		add_submenu_page(
			current_user_can( 'list_users' ) ? 'users.php' : 'profile.php',
			__( 'Adminlume', 'adminlume' ),
			__( 'Adminlume', 'adminlume' ),
			'read',
			self::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Add a personal-preferences link to the plugin row.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[] Updated action links.
	 */
	public function links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( $this->url() ) . '">' . esc_html__( 'Personal preferences', 'adminlume' ) . '</a>' );
		return $links;
	}

	/**
	 * Resolve the current user's settings URL.
	 *
	 * @return string Settings URL.
	 */
	public function url(): string {
		return admin_url( ( current_user_can( 'list_users' ) ? 'users.php' : 'profile.php' ) . '?page=' . self::PAGE );
	}

	/** Persist only the authenticated account's validated preferences via POST. */
	public function save(): void {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'Access denied.', 'adminlume' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
			wp_die( esc_html__( 'Only POST requests are allowed.', 'adminlume' ), '', array( 'response' => 405 ) );
		}

		check_admin_referer( 'adminlume_save_' . get_current_user_id() );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize() validates each field against strict color, boolean, and radius rules.
		$preferences = $this->sanitize( wp_unslash( $_POST['preferences'] ?? array() ) );
		update_user_meta( get_current_user_id(), self::META_KEY, $preferences );
		wp_safe_redirect( add_query_arg( 'saved', '1', $this->url() ) );
		exit;
	}

	/**
	 * Whether the current user may change site-wide settings here.
	 *
	 * @return bool Capability check.
	 */
	private function manages_site(): bool {
		return current_user_can( 'manage_options' ) && ! is_network_admin();
	}

	/** Persist the site-wide login and default settings for administrators via POST. */
	public function save_site(): void {
		if ( ! $this->manages_site() ) {
			wp_die( esc_html__( 'Access denied.', 'adminlume' ), '', array( 'response' => 403 ) );
		}
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) {
			wp_die( esc_html__( 'Only POST requests are allowed.', 'adminlume' ), '', array( 'response' => 405 ) );
		}

		check_admin_referer( 'adminlume_save_site' );
		$current = Login::options();
		$slug    = $current['login_slug'];
		if ( Login::custom_url_supported() ) {
			$raw  = isset( $_POST['site']['login_slug'] ) && is_string( $_POST['site']['login_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['site']['login_slug'] ) ) : '';
			$slug = Login::normalize_slug( $raw );
			$code = '' === $slug ? '' : Login::slug_error( $slug );
			if ( '' !== $code ) {
				wp_safe_redirect( add_query_arg( 'site_error', $code, $this->url() ) . '#adminlume-site' );
				exit;
			}
		}
		$on    = isset( $_POST['site']['default_roles'] ) && is_array( $_POST['site']['default_roles'] ) ? array_map( 'sanitize_text_field', array_filter( wp_unslash( $_POST['site']['default_roles'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized here and only compared with registered roles.
		$known = array_map( 'strval', array_keys( wp_roles()->get_names() ) );
		// Roles of plugins that are inactive right now keep their stored choice.
		$off = array_merge( array_diff( $known, $on ), array_diff( self::default_off_roles(), $known ) );
		update_option(
			Login::OPTION,
			array(
				'login_style'       => ! empty( $_POST['site']['login_style'] ),
				'login_slug'        => $slug,
				'default_off_roles' => array_values( $off ),
			)
		);
		wp_safe_redirect( add_query_arg( 'site_saved', '1', $this->url() ) . '#adminlume-site' );
		exit;
	}

	/** Render escaped personal settings without accepting a client-selected user. */
	public function render(): void {
		if ( ! current_user_can( 'read' ) ) {
			return;
		}

		$preferences = $this->preferences();
		?>
		<div class="wrap ra-preferences">
			<h1><?php esc_html_e( 'Adminlume', 'adminlume' ); ?></h1>
			<p><?php esc_html_e( 'A softer interface without changing how you work. These preferences apply only to your account.', 'adminlume' ); ?></p>
			<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Cosmetic flag displays a static message and never changes preferences. ?>
			<?php if ( isset( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Preferences saved.', 'adminlume' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="adminlume_save">
				<?php wp_nonce_field( 'adminlume_save_' . get_current_user_id() ); ?>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Appearance', 'adminlume' ); ?></th><td>
						<label><input type="checkbox" name="preferences[enabled]" value="1" <?php checked( $preferences['enabled'] ); ?>> <?php esc_html_e( 'Enable Adminlume for me', 'adminlume' ); ?></label>
						<p class="description"><?php esc_html_e( 'You can return to the default WordPress appearance at any time.', 'adminlume' ); ?></p>
					</td></tr>
					<tr><th scope="row"><label for="ra-chrome-background"><?php esc_html_e( 'Sidebar and top bar background', 'adminlume' ); ?></label></th><td>
						<input type="color" id="ra-chrome-background" name="preferences[chrome_background]" value="<?php echo esc_attr( $preferences['chrome_background'] ); ?>">
						<p class="description"><?php esc_html_e( 'Default: black (#000000). Text and icons adapt to light or dark backgrounds. Button colors remain independent.', 'adminlume' ); ?></p>
					</td></tr>
					<tr><th scope="row"><label for="ra-accent"><?php esc_html_e( 'Accent color', 'adminlume' ); ?></label></th><td>
						<input type="color" id="ra-accent" name="preferences[accent]" value="<?php echo esc_attr( $preferences['accent'] ); ?>">
						<p class="description"><?php esc_html_e( 'Button text contrast adjusts automatically.', 'adminlume' ); ?></p>
					</td></tr>
					<tr><th scope="row"><label for="ra-radius"><?php esc_html_e( 'Panel corner radius', 'adminlume' ); ?></label></th><td>
						<select id="ra-radius" name="preferences[radius]">
							<?php
							$radii = array(
								8  => _x( 'Subtle', 'panel corner radius', 'adminlume' ),
								12 => _x( 'Medium', 'panel corner radius', 'adminlume' ),
								16 => _x( 'Soft', 'panel corner radius', 'adminlume' ),
							);
							foreach ( $radii as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( $preferences['radius'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td></tr>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<tr><th scope="row"><?php esc_html_e( 'WooCommerce', 'adminlume' ); ?></th><td>
							<label><input type="checkbox" name="preferences[woocommerce_app_banner]" value="1" <?php checked( $preferences['woocommerce_app_banner'] ); ?>> <?php esc_html_e( 'Show the invitation to install the WooCommerce mobile app', 'adminlume' ); ?></label>
							<p class="description"><?php esc_html_e( 'Hidden by default on phones and tablets while Adminlume is enabled.', 'adminlume' ); ?></p>
						</td></tr>
					<?php endif; ?>
				</table>
				<?php submit_button( __( 'Save preferences', 'adminlume' ) ); ?>
			</form>
			<?php if ( $this->manages_site() ) : ?>
				<?php $this->render_site(); ?>
			<?php endif; ?>
			<p><?php esc_html_e( 'On your site, only your own admin toolbar changes; visitors see the pages as before. The login screen design is a site setting. No remote fonts, tracking, or frameworks.', 'adminlume' ); ?></p>
		</div>
		<?php
	}

	/** Render the administrator-only site settings form. */
	private function render_site(): void {
		$site      = Login::options();
		$supported = Login::custom_url_supported();
		$active    = Login::slug();
		$messages  = array(
			'format' => __( 'Use 3 to 50 lowercase letters, numbers, or hyphens, and avoid WordPress names such as admin, login, or wp-admin.', 'adminlume' ),
			'taken'  => __( 'A page or post already uses that address. Choose another one.', 'adminlume' ),
		);
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Cosmetic flags only select static messages.
		$error = isset( $_GET['site_error'] ) ? sanitize_key( wp_unslash( $_GET['site_error'] ) ) : '';
		$saved = isset( $_GET['site_saved'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		?>
		<h2 id="adminlume-site"><?php esc_html_e( 'Site settings', 'adminlume' ); ?></h2>
		<p><?php esc_html_e( 'Only administrators see these settings. They apply to everyone who signs in to this site.', 'adminlume' ); ?></p>
		<?php if ( isset( $messages[ $error ] ) ) : ?>
			<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $messages[ $error ] ); ?></p></div>
		<?php elseif ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php esc_html_e( 'Site settings saved.', 'adminlume' ); ?>
				<?php if ( '' !== $active ) : ?>
					<?php
					/* translators: %s: login URL. */
					printf( esc_html__( 'Your login address is now %s. Bookmark it.', 'adminlume' ), '<a href="' . esc_url( Login::url( $active ) ) . '"><strong>' . esc_html( Login::url( $active ) ) . '</strong></a>' );
					?>
				<?php endif; ?>
			</p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="adminlume_save_site">
			<?php wp_nonce_field( 'adminlume_save_site' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'On by default for', 'adminlume' ); ?></th><td>
					<fieldset aria-describedby="ra-default-roles-help">
						<legend class="screen-reader-text"><?php esc_html_e( 'On by default for', 'adminlume' ); ?></legend>
						<?php foreach ( wp_roles()->get_names() as $role => $name ) : ?>
							<label><input type="checkbox" name="site[default_roles][]" value="<?php echo esc_attr( (string) $role ); ?>" <?php checked( self::default_enabled( array( (string) $role ) ) ); ?>> <?php echo esc_html( translate_user_role( $name ) ); ?></label><br>
						<?php endforeach; ?>
					</fieldset>
					<p class="description" id="ra-default-roles-help"><?php esc_html_e( 'Applies to accounts that have not saved their preferences. Everyone can still turn Adminlume on or off for themselves.', 'adminlume' ); ?></p>
				</td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Login screen', 'adminlume' ); ?></th><td>
					<label><input type="checkbox" name="site[login_style]" value="1" <?php checked( $site['login_style'] ); ?>> <?php esc_html_e( 'Use the Adminlume design on the login screen', 'adminlume' ); ?></label>
					<p class="description"><?php esc_html_e( 'Shows the site icon and name, with larger fields that fit phones. The site icon is set in Settings > General.', 'adminlume' ); ?></p>
				</td></tr>
				<tr><th scope="row"><label for="ra-login-slug"><?php esc_html_e( 'Login address', 'adminlume' ); ?></label></th><td>
					<?php if ( $supported ) : ?>
						<code><?php echo esc_html( get_option( 'permalink_structure' ) ? home_url( '/' ) : home_url( '/?' ) ); ?></code>
						<input type="text" id="ra-login-slug" name="site[login_slug]" value="<?php echo esc_attr( $site['login_slug'] ); ?>" class="regular-text code" maxlength="50" autocomplete="off" spellcheck="false" placeholder="<?php echo esc_attr_x( 'my-login', 'login address placeholder', 'adminlume' ); ?>" aria-describedby="ra-login-slug-help">
						<div id="ra-login-slug-help">
							<p class="description"><?php esc_html_e( 'Replaces wp-login.php with a private address. Visitors who are not signed in get a "page not found" error on wp-login.php and wp-admin. After you sign in, the dashboard stays at wp-admin. Leave empty to use wp-login.php.', 'adminlume' ); ?></p>
							<p class="description"><?php esc_html_e( 'Bookmark the new address. If you lose it, add define( \'ADMINLUME_DISABLE_CUSTOM_LOGIN\', true ); to wp-config.php, or deactivate Adminlume.', 'adminlume' ); ?></p>
						</div>
					<?php elseif ( is_multisite() ) : ?>
						<p class="description"><?php esc_html_e( 'Not available on multisite networks.', 'adminlume' ); ?></p>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'Disabled by ADMINLUME_DISABLE_CUSTOM_LOGIN in wp-config.php.', 'adminlume' ); ?></p>
					<?php endif; ?>
				</td></tr>
			</table>
			<?php submit_button( __( 'Save site settings', 'adminlume' ) ); ?>
		</form>
		<?php
	}
}
