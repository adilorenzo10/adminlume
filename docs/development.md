# Development and testing

## Architecture

| File | Responsibility |
| --- | --- |
| `adminlume.php` | Plugin metadata, text domain loading, and hook registration. |
| `src/class-settings.php` | Personal preferences (on by default for accounts that never saved them), sanitization, settings page, authenticated POST-only save handlers, and the administrator-only Site settings form. |
| `src/class-login.php` | Site-wide login settings (`adminlume_site`): the login screen stylesheet hooks and the optional custom login address (request routing on `plugins_loaded`, dispatch on `wp_loaded`, `site_url`/`network_site_url`/`wp_redirect` filters, 404 for `wp-login.php` and logged-out `wp-admin`). |
| `src/class-assets.php` | Conditional admin assets, appearance variables, and luminance-based foreground selection. |
| `src/class-chrome.php` | Workspace header nodes (site, breadcrumb, environment, command field, notifications, overflow, preferences link), the sidebar site link used on mobile, and the per-user admin menu snapshot for the front-end palette. |
| `src/class-frontendtoolbar.php` | Native toolbar integration on authenticated public-site requests. |
| `assets/css/admin.css` | Scoped admin layout and native controls. |
| `assets/css/toolbar.css` | Backend toolbar and 48px workspace header. |
| `assets/js/palette.js`, `assets/css/palette.css` | Shared accessible command palette used by the admin header and the front-end bar; DOM APIs only, theme-independent styles. |
| `assets/css/media.css` | Native media surfaces, loaded when WordPress enqueues media. |
| `assets/css/woocommerce.css` | Relevant classic WooCommerce surfaces. |
| `assets/js/sidebar.js` | Independent sidebar scrolling, flyout positioning, and moving the collapse control into the workspace header. |
| `assets/js/topbar.js` | Desktop node regrouping (restored on mobile) and the admin palette index. |
| `assets/js/mobile.js`, `assets/css/mobile.css` | Phone layout (≤782px, classic screens), scoped to `html.ra-mobile`, which an inline head script (`Assets::mobile_early_script()`) sets before first paint: floating bottom navigation bar, Create and Notifications sheets, a full-screen menu panel built from `#adminmenu` and the toolbar (which is hidden on phones), folded admin notices, sticky save bar, overflow fixes, list-row summaries (read-only copies of key columns), card lists on post-type screens (`body.edit-php` tables with `.posts` or `.pages`, except legacy WooCommerce orders: the title link covers the card, post states become pills, a ⋯ button opens the native row actions in a sheet, Filters reveals the filter controls core hides on phones, and Select turns on round checkboxes, Select all, and the floating bulk-action bar), pill status filters, an icon search field, a floating bulk-action form, and the Dashboard summary (`Assets::mobile_summary()`). Built from native controls and undone on wider viewports. |
| `assets/css/login.css` | Login screen design on native `wp-login.php` markup, scoped to `body.adminlume-login`; full-width form at ≤480px. |
| `assets/css/frontend-toolbar.css`, `assets/js/frontend-toolbar.js` | Public-site bottom bar and sheets, built from the native toolbar's links (the native toolbar stays hidden in the page; an inline head script from `Assets::fallback_script()` shows it again if the bar was not built, here and in the phone layout); same look as the admin phone bar; no theme build dependency. |
| Asset versions | `Assets::version()` derives each CSS/JS `ver` from the file's contents; release ZIPs use fixed timestamps, so `filemtime()` would repeat across releases and keep stale browser caches. |
| `languages/` | Development-only gettext POT and Italian PO/MO catalogs, excluded from release ZIPs; WordPress.org distributes runtime language packs. |

The plugin has no compilation step. PHP uses WordPress hooks and user metadata; JavaScript uses browser APIs without a framework. Network admin and user admin are excluded from the admin skin.

The desktop sidebar header is outside the `#ra-sidebar-navigation` scroll container. Scripts move the original nodes and restore native structure on mobile. Flyouts remain in the WordPress menu and are positioned within the viewport without scrolling the document. Do not replace native state management or duplicate WordPress event handlers.

Keep public-site assets isolated: do not enqueue the admin layout or sidebar script on the front end. Preserve native toolbar links, capabilities, IDs, and notifications when grouping or positioning nodes.

## Stored data and compatibility

- `adminlume_preferences`: current user metadata containing `enabled`, `accent`, `chrome_background`, `radius`, and `woocommerce_app_banner`. When neither this key nor the legacy key exists, the user gets Adminlume enabled.
- `adminlume_site`: site option containing `login_style` (default true) and `login_slug` (default empty, validated on read).
- `rounded_admin_preferences`: legacy fallback, read only if the current key is absent. Saving writes the current key without deleting legacy data.
- Browser local storage: front-end bar visibility state when storage is available; controls must still work if storage is blocked.
- No custom update cache is read by the directory edition. An old `adminlume_release_manifest_v1` transient can expire naturally. No custom cron job is added.

Internal `rounded-admin`, `ra-*`, and `nzm-*` identifiers and asset handles are compatibility details. Do not rename them as part of cosmetic or documentation work. Deactivation keeps all data; `uninstall.php` deletes it when the plugin is deleted. Add any new option, metadata key, or transient there. Preferences under the legacy `rounded_admin_preferences` key are kept while a `rounded-admin` plugin folder exists.

## Local test environment

The repository does not bundle WordPress, a Docker Compose configuration, Node.js dependencies, or a Playwright installation. Provide these separately:

1. An isolated Docker Compose WordPress installation with a `wpcli` service and WP-CLI available as `wp`.
2. The same plugin revision installed and activated at `/var/www/html/wp-content/plugins/adminlume` inside WordPress.
3. A site URL with hostname `localhost` or `127.0.0.1`, reachable from the host browser runner.
4. `WP_ENVIRONMENT_TYPE` set to `local` for the PHP integration test.
5. Node.js, Playwright, and its Chromium browser installed in your development environment for browser tests.

Do not use a production database. The integration test creates a temporary subscriber, writes test preferences, and deletes that user in its cleanup block. Browser tests create a temporary administrator session and attempt to destroy it during cleanup; they do not change content or saved preferences. Interrupted processes may require manual cleanup on the local test site.

### PHP integration test

Run from the directory containing the local site's Compose file, not from this standalone plugin repository:

```bash
docker compose run --rm wpcli wp eval-file /var/www/html/wp-content/plugins/adminlume/tests/integration.php
```

Coverage includes opt-in defaults, sanitization, contrast selection, metadata isolation, legacy fallback, authenticated form markup, conditional admin/front-end asset loading, and preservation of native action labels, destinations, and metadata. Edit-action checks reuse existing page, post, and product fixtures when available; missing fixtures are skipped. These checks are not a complete security audit or a substitute for request-level authorization testing.

The main integration suite also verifies that no external update URI, updater class, or Adminlume hooks override WordPress's update/details/download APIs. It checks that GET cannot save settings and an invalid POST nonce cannot write preferences. The retired GitHub updater integration suite has been removed.

For English/Italian runtime checks, run `tests/i18n-integration.php` through the same local WP-CLI setup. It requires the Italian core language pack and creates/deletes a temporary user. See [translations.md](translations.md) for catalog generation, locale behavior, and the standalone translation tests included in release CI.

### Private login address over HTTP

With a custom login address active on the local site, check that visitors cannot reach or discover the login screen through `wp-login.php`:

```bash
python3 tests/login_routes.py http://localhost:8080 my-login
```

The script sends requests as a visitor, including one login attempt with a user that does not exist. It refuses hosts other than localhost and changes no content.

### Everything on a disposable site

```bash
bash tests/run-wordpress.sh wordpress:6.5-php8.1-apache
```

Creates a temporary WordPress and database in Docker, runs the integration and login route tests (with and without pretty permalinks), checks that deleting the plugin removes its data on a single site and on a network, and removes both. Without an argument it uses the current WordPress on PHP 8.3; set `ADMINLUME_TEST_PORT` if port 8099 is taken. CI runs it on every push to `main` and every pull request, for the oldest supported and the current versions.

### Browser regression tests

Before running, enable Adminlume for the first administrator returned by WordPress. The tests expect specific fixtures beyond the plugin's minimum runtime requirements:

- `tests/topbar-browser.cjs` expects the WooCommerce site-visibility badge, at least one product menu entry for palette search, and the native comments node. It checks the 48px workspace header, regrouping, palette keyboard behavior, the untouched block editor, and the native mobile toolbar.
- `tests/frontend-toolbar-browser.cjs` expects the native site, account, logout, and New actions. It optionally checks an existing published product. It does not require a theme-specific header selector or a fixed accent color. It also injects a temporary in-browser plugin menu to verify preservation of nested actions and event handlers; no site content is saved.

These are fixture-dependent regression tests, not a general-purpose compatibility suite for arbitrary WordPress installations. Match the fixtures or adjust tests deliberately when testing other themes or configurations; do not change plugin behavior merely to satisfy site-specific assumptions.

From the root of this repository, point `ADMINLUME_WP_ROOT` at the local directory containing the Compose file:

```bash
ADMINLUME_WP_ROOT=/path/to/local-site node tests/topbar-browser.cjs
ADMINLUME_WP_ROOT=/path/to/local-site node tests/frontend-toolbar-browser.cjs
ADMINLUME_WP_ROOT=/path/to/local-site node tests/settings-browser.cjs
```

Optional environment variables:

| Variable | Purpose |
| --- | --- |
| `PLAYWRIGHT_MODULE` | Module name or absolute path used to load an external Playwright installation. |
| `PLAYWRIGHT_BROWSERS_PATH` | Browser installation location recognized by Playwright. |
| `PLAYWRIGHT_CHANNEL` | Optional installed browser channel for the top-bar test, such as `chrome`, instead of a downloaded Playwright browser. |
| `ROUNDED_ADMIN_SCREENSHOT` | Screenshot output file for the top-bar test. |
| `TOOLBAR_SCREENSHOT_DIR` | Existing screenshot output directory for the front-end test. |
| `ADMINLUME_ASSET_OVERRIDE` | Set to `1` to serve this checkout's front-end CSS/JS through Playwright routes without modifying the local site's installed plugin. This does not replace or test the installed PHP implementation. |
| `AXE_MODULE` | Optional module name/path for development-only `axe-core`; scans the settings panel for WCAG A/AA findings. |
| `ADMINLUME_SETTINGS_SCREENSHOT` | Optional screenshot output path for the settings test. |

Set `ADMINLUME_WP_ROOT` explicitly for a standalone checkout; the scripts' default path assumes a nested WordPress layout. Node.js and Playwright are development tools only and are not plugin runtime dependencies.

The settings test requires the explicit Compose root and a local environment. It creates a temporary administrator, verifies opt-in, labels, keyboard save, preference persistence, focus styling, mobile layout, and opt-out, then removes that test account in cleanup. It does not modify existing users. Optional axe coverage is limited to `.ra-preferences`, not a complete accessibility audit. Set `COMPOSE_PROJECT_NAME` if the fixture uses a named Compose project.

For PHP checks without replacing the local site's installed plugin files, use a read-only mount for the one-off CLI container (replace the host path):

```bash
docker compose run --rm --volume /absolute/path/to/adminlume:/var/www/html/wp-content/plugins/adminlume:ro wpcli wp eval-file /var/www/html/wp-content/plugins/adminlume/tests/integration.php
```

Run that command from the site's Compose directory. The HTTP server remains unchanged; combine this with the explicit browser asset override when you need to test checkout PHP and browser assets separately. Full end-to-end validation still requires the same revision installed in the HTTP test environment.

### Syntax and standards checks

With PHP and Node.js installed, run from the repository root:

```bash
find . -path './.git' -prune -o -name '*.php' -exec php -l {} \;
node --check assets/js/sidebar.js
node --check assets/js/topbar.js
node --check assets/js/mobile.js
node --check assets/js/palette.js
node --check assets/js/frontend-toolbar.js
node --check tests/topbar-browser.cjs
node --check tests/frontend-toolbar-browser.cjs
git diff --check
```

Syntax checks do not execute WordPress or establish WordPress Coding Standards compliance. See [CONTRIBUTING.md](../CONTRIBUTING.md) for standards and review expectations.

Run the full runtime PHP standard with:

```bash
composer install
composer lint
```

Composer tools are development-only and are never packaged. Run official Plugin Check against the **installed ZIP**, not the repository (which includes tests and development files). Include runtime checks with its bootstrap:

```bash
wp plugin check adminlume --require=./wp-content/plugins/plugin-check/cli.php --format=json
```

The Plugin Check plugin must be installed in that isolated test site. Record the tool and WordPress/PHP versions, results, and any remaining findings. See the [directory submission guide](wordpress-org.md).

## Manual regression checklist

- Confirm that accounts without saved preferences get Adminlume, and that opted-out users retain the native interface and receive no skin assets.
- Check the login screen at 1280px and 375px (site icon or name only, error message, lost password, reset password, language switcher, Show password). With a custom login address: the login, logout, and lost-password links use it; `wp-login.php` returns 404; logged-out `wp-admin` redirects to `/404/`; `/login` does not redirect; a password-protected post still accepts its password; `ADMINLUME_DISABLE_CUSTOM_LOGIN` restores `wp-login.php`.
- Verify preference isolation between accounts, invalid input handling, and legacy preference fallback.
- Test the dashboard, classic editor, block editor, media library and dialogs, and any supported custom plugin screens.
- In the block editor and Site Editor, check that buttons, selections, focus rings and toggles use the personal accent (WordPress 7.2+ sets the scheme inline on `[data-wpds-root-provider]`, overridden by `editor.css`), that menus and controls are rounded, that the workspace header replaces the native toolbar (its search opens WordPress's command palette; `⌘K` stays with WordPress) with full screen on and off at 1280px, and that at 375px the floating bar, its sheets and the Menu panel work while the editor ends above the bar. With a light sidebar background, the Site Editor keeps its native dark navigation.
- With WooCommerce installed, test products, categories, orders including HPOS, and other relevant WooCommerce screens. On a phone-sized WooCommerce page, confirm that the mobile app banner and the `apple-itunes-app` meta tag are absent by default and return when the personal WooCommerce preference is checked.
- Check expanded/collapsed navigation, sidebar scrolling, flyouts near viewport edges, and the collapse control in the workspace header.
- Check the workspace header at 1440px, 1180px and 900px, the breadcrumb, environment badge, notifications and overflow menus, and the command palette (results, arrow keys, Enter, Escape, empty state).
- At 375px, check the bottom bar (Dashboard, Create and Notifications sheets, full-screen Search, and the Menu panel: current section open, sections expand in place, counts, site links, other plugins' toolbar items, account links and Log Out, Escape and focus return; the native top bar is hidden), folded notices (show/hide; success messages stay visible), the sticky save bar on Settings and WooCommerce settings, and that no screen scrolls sideways. On Products, Posts and Pages, check the cards (thumbnail, two-line title, price, stock and SKU or date, state pills such as Draft), that tapping a card opens the editor, the ⋯ sheet (Edit, Quick Edit, View, Trash last and in red; Escape and focus return), Quick Edit saving a row (the new row becomes a card), Filters, Select (tapping cards toggles them, Select all, Done clears the selection, bulk actions apply), the status pills, and the search field; on Orders, check the row summaries; on the Dashboard, check the summary links. Widen past 782px and confirm everything returns to the desktop layout.
- Check keyboard focus, `Cmd+K` / `Ctrl+K`, Escape, toolbar menus, hide/reopen focus restoration, touch input, and reduced motion.
- Check desktop, tablet, narrow mobile, RTL, light/dark personal backgrounds, and blocked JavaScript or browser storage.
- Verify front-end bar placement (desktop and phone), the Menu sheet with plugin submenus, guest pages, a hidden native toolbar, theme switching, and absence of admin assets on public pages.
- Deactivate and reactivate the plugin; confirm native appearance is restored while preferences remain available.

Record the actual WordPress, PHP, browser, theme, and plugin versions tested. Do not claim compatibility with untested releases or full accessibility conformance based only on these checks.
