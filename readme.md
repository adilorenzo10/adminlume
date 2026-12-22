# Adminlume

A lightweight WordPress admin interface and front-end toolbar by **Dilorsoft**, formerly known as Rounded Admin.

Adminlume adds a dark sidebar, rounded panels, and compact controls without requiring WooCommerce, a particular theme, or site-specific code. It changes presentation, not roles, capabilities, menu order, or store data.

## Requirements

- WordPress 6.5 or later.
- PHP 8.1 or later.
- No build step, JavaScript framework, or Node.js dependency at runtime.

Minimum requirements are not a claim of testing against every later release. Validate your WordPress, theme, and plugin combination on a local or staging site before deployment.

## Installation

Adminlume is published in the [WordPress.org Plugin Directory](https://wordpress.org/plugins/adminlume/). The recommended installation path is **Plugins → Add New Plugin**, searching for "Adminlume", or downloading the ZIP from the directory listing.

Alternatively, upload an installable `adminlume-X.Y.Z.zip` asset from [GitHub Releases](https://github.com/adilorenzo10/adminlume/releases) through **Plugins → Add New Plugin → Upload Plugin**, or install manually. Either way, later updates come from WordPress.org:

1. Copy the `adminlume` directory to `wp-content/plugins/`.
2. Activate **Adminlume** on the **Plugins** screen.
3. Open **Users → Adminlume**, or **Profile → Adminlume** if you cannot list users.
4. Adjust your preferences and save them.

Adminlume is on by default for every account that has not saved preferences. Each user can clear **Enable Adminlume for me** and select **Save preferences** to return to the default appearance; that explicit choice is kept.

The interface uses English source strings and supports community translations through translate.wordpress.org. Starting with 0.4.1, development Italian catalogs remain in this repository but are not bundled in the plugin ZIP. WordPress delivers available, approved language packs separately; without one, labels remain in English. The admin area respects the user's language preference, while the public site follows WordPress's front-end locale. See [translation maintenance](docs/translations.md).

## Personal preferences

| Preference | Default | Behavior |
| --- | --- | --- |
| Enable Adminlume | Enabled | Applies the skin only to the current user. Accounts that never saved preferences get it on, unless an administrator turned the default off for their role. |
| Sidebar and top bar background | `#000000` | Adjusts the admin header, sidebar, scrollbar track, and workspace corners. Text, icons, search, and interaction states adapt to a light or dark palette. |
| Accent color | `#303030` | Controls the admin accent independently of the sidebar background. Black or white button text is selected using relative luminance. |
| Panel corner radius | `16px` | Accepts `8px`, `12px`, or `16px`. |

The front-end bar follows the personal sidebar color. Disabling the personal preference or deactivating the plugin restores the native interface. Deactivation retains user preferences for later reactivation. Deleting the plugin runs `uninstall.php`, which removes the preferences of every user, the site settings, and the saved menu copies (on every site of a network).

## Site settings

Administrators (`manage_options`) see a **Site settings** form under the personal preferences. These values are stored in the `adminlume_site` option and apply to everyone.

| Setting | Default | Behavior |
| --- | --- | --- |
| On by default for | Every role | Roles whose accounts start with Adminlume on until they save their own preferences. Only roles that are turned off are stored, so roles added later start on. An account with several roles starts on if any of them is on. |
| Login screen design | Enabled | Restyles the native `wp-login.php` markup with `assets/css/login.css`: site icon and name, a rounded card on desktop, a full-width form on phones, 48px fields and button, and 16px text so iOS does not zoom. |
| Login address | Empty | A slug such as `my-login` serves the login screen at `/my-login/` (or `/?my-login` without pretty permalinks). Visitors who are not signed in get the theme's 404 page on `wp-login.php` and are sent to `/404/` from `wp-admin`; `admin-ajax.php`, `admin-post.php`, and the password form of protected posts (`wp-login.php?action=postpass`) keep working, and that form keeps its default URL so it does not reveal the address. `wp-signup.php` also returns 404. `site_url`, `network_site_url`, and `wp_redirect` are filtered, so email links and redirects use the new address. Core's `/login`, `/admin`, and `/dashboard` shortcuts are removed, and `is_login()` is true at the custom address. A public "Log in" link added by a theme or plugin still shows the address. |

The slug must be 3 to 50 lowercase letters, numbers, or hyphens, cannot be a reserved WordPress name, and cannot match an existing public post or page. Posts and top-level pages saved later with the same slug get a numbered one. The custom address is not offered on multisite. Define `ADMINLUME_DISABLE_CUSTOM_LOGIN` as `true` in `wp-config.php` to turn it off without signing in.

## Plugin updates

Since the **0.4.0 directory edition**, the plugin contains no GitHub updater or external `Update URI`. Version 0.5.1 is published on WordPress.org under the `adminlume` slug, and installations receive later releases through WordPress's native update channel when a newer version is published in the directory.

**One-time migration:** users of the older GitHub edition (0.3.x) must manually replace it with the directory edition once. Keep the same `adminlume/` folder and do not uninstall first; personal preferences are retained. Old GitHub-edition installations are not migrated automatically, and GitHub tags or releases do not publish anything to WordPress.org.

Automatic installation remains controlled by WordPress and site policies. GitHub remains the development repository and source/archive host only, not an updater inside the installed plugin. See [updates and migration](docs/updates.md).

## Features

### Admin navigation

- Fixed desktop/tablet sidebar with independent scrolling and a thin native scrollbar. Persistent scrollbar visibility also depends on operating-system preferences.
- Compact 32px desktop menu rows, system typography, local outline SVG icons for standard menu items, and unchanged icons for unknown plugins.
- A 52px collapsed desktop sidebar, with 180ms layout transitions disabled when reduced motion is requested.
- Individually rounded submenu rows with a 1px gap. A selected submenu item receives the highlight; its parent remains a neutral heading. The collapsed section icon remains highlighted for orientation.
- Native menu order, capabilities, collapse state, and responsive controls remain WordPress-owned. The native collapse control moves to the workspace header on desktop and returns to the menu in the mobile layout.

### Admin surfaces and toolbar

- Rounded native panels, Help and Screen Options panels, tabs, pagination, and media dialogs. Mobile full-screen media dialogs remain edge-to-edge.
- Separate WooCommerce styles loaded only on relevant screens, without making WooCommerce a required dependency.
- A 48px desktop workspace header on classic admin screens: site name aligned with the sidebar, a breadcrumb for the current screen, a non-production environment badge (`local`, `development`, `staging`), a centered command field, a primary New button, a notifications menu, and the account avatar.
- Native update and comment counts are grouped under one notifications bell. Root-level toolbar nodes added by other plugins move into a "From other plugins" overflow menu. Original nodes are moved, never cloned, and return to the native toolbar on mobile.
- The command palette (`Cmd+K` / `Ctrl+K`, or a click on the command field) searches admin screens, submenu items, New actions, notification and plugin tools, site links, and account links that are already in the page. It does not query posts, products, orders, or the database. It follows the ARIA combobox pattern, traps focus, restores focus on close, and can hand off to the WordPress command palette when one is available.
- On phones (782px and narrower), classic admin screens gain a floating bottom navigation bar, applied before the page first renders so the desktop layout never flashes: Dashboard, Create (the native New links in a sheet), Search (the command palette, full screen), Notifications (pending updates and comments in a sheet), and Menu (a full-screen panel built from the native admin menu: sections expand in place, the current one is open, and counts stay visible; it also lists the site links, toolbar items from other plugins, and the account links). The native top bar is hidden on phones, since everything it offered is in the bar or the menu. WooCommerce's invitations to install its mobile app (the Android banner and the iOS Smart App Banner) are hidden by default; a personal preference shows them again. Page-level notices fold behind one "N notices" button, while success messages stay visible. Screen Options and Help move into the palette, the primary save button on settings pages stays above the bar, and tab rows and enhanced selects no longer make screens scroll sideways. Posts, Pages, Products and other content types become a list of cards: thumbnail, a two-line title, key details (price, stock and SKU, or the date) and state pills such as Draft. Tapping a card opens the editor; a ⋯ button opens the native row actions (Edit, Quick Edit, View, Trash last and in red) in a sheet. Status filters are a scrollable row of pills, search is a single field with an icon, Filters reveals the filter controls WordPress hides on phones, and Select turns on round checkboxes, Select all, and a floating bulk-action bar. Other list tables (orders, users) show key details under each title without expanding the row. On the Dashboard, a short "Needs attention" list links to orders to fulfil, comments awaiting moderation, draft posts and available updates, limited to what the user may act on. Everything is built from native controls and returns to the desktop layout above 782px.
- The block editor and the native mobile toolbar keep WordPress's own geometry and command palette. Native mobile toolbar dimensions and primary touch targets of at least 44px are preserved where styled.
- The WordPress logo and site-name nodes are removed from the admin toolbar only for opted-in users. Both remain available in the front-end bar's Menu. The account menu adds a link to personal Adminlume preferences before Log Out.
- Native menu separators are visually hidden without changing item order or permissions.

### Front-end bar

- A floating bottom bar with the same look as the phone bar in the admin, on every screen size: centered on desktop, full width on phones. It uses the personal sidebar color.
- Dashboard, Edit (only when WordPress offers an edit link for the page; the full native label is kept for assistive technology), Create (the native New submenu in a sheet), Search, and Menu.
- Menu opens a sheet with the site links, Customize, pending updates and comments, actions from other plugins (each submenu folded behind its own button), the account links with Adminlume preferences and Log Out, and Hide admin toolbar. The account picture replaces the Menu icon, with a badge for pending updates and comments.
- The bar is built from the links of the native toolbar, which stays in the page, hidden. Changes to core toolbar markup, such as the SVG icons in WordPress 7.2, do not affect its layout. Plugin actions without a real address click the original link, so their own handlers run.
- Hide and the 44px show button keep focus and the saved preference. The bar slides away at the very end of a page so the footer stays visible, and returns when scrolling up or focusing it.
- A Search button and `Cmd+K` / `Ctrl+K` open the same command palette as the admin: New actions, toolbar links, admin screens from the user's last admin visit, plugin tools, account links, and site search.
- The page is marked in the document head, so the native top toolbar never flashes and no space is reserved at the top. Without JavaScript the native toolbar is shown unchanged.
- No assets for anonymous visitors, opted-out users, or users whose native toolbar is hidden.

## Compatibility and accessibility

Admin CSS is scoped to `body.rounded-admin` and native controls. The block editor retains its canvas and controls; the sidebar enhancement is not loaded in the block editor. Network admin and user admin screens are excluded from the admin skin.

Keyboard focus indicators, native WordPress breakpoints, and native collapsed-menu behavior are preserved. RTL layouts retain the native menu width. Panels are not clipped, so contextual menus and Select2 controls can extend beyond them. Sidebar enhancements fall back to native behavior on mobile, in the block editor, or without JavaScript.

Adminlume does not attempt to restyle arbitrary React application internals or completely custom plugin pages. A CSS skin cannot guarantee universal visual compatibility or complete accessibility conformance. Test third-party screens and assistive-technology workflows before release.

## Privacy and security

- Preferences are stored in WordPress user metadata and apply only to the current account.
- For the front-end palette, the admin menu labels and admin URLs WordPress showed the user are cached in a per-site, per-user transient that expires after a day and is deleted on logout. It is shown only to that same user.
- Saving uses the authenticated WordPress POST handler, the `read` capability, and a nonce tied to the current user. No client-supplied user ID is accepted.
- Colors are validated as hexadecimal values, panel radii use an allowlist, and rendered settings values are escaped.
- The plugin adds no tracking, remote fonts, custom scheduled tasks, or custom database tables. Preferences should not contain secrets.
- Adminlume makes no plugin-initiated external update requests. WordPress's own directory update services retain their normal behavior; no custom GitHub update/download hooks are registered.
- Existing WordPress or third-party toolbar features may retain their own external links or resources; Adminlume does not replace their privacy policies.

## Developer documentation

- [Development, architecture, and testing](docs/development.md)
- [Front-end toolbar behavior and compatibility](docs/frontend-toolbar.md)
- [Automated releases and installable ZIPs](docs/releases.md)
- [Native WordPress updates](docs/updates.md)
- [Translations and WordPress internationalization](docs/translations.md)
- [WordPress.org publication, SVN, and plugin icon](docs/wordpress-org.md)
- [Contributing and commit conventions](CONTRIBUTING.md)
- [WordPress plugin readme](readme.txt)

## Rounded Admin compatibility

The PHP namespace is `Adminlume` and the text domain is `adminlume`. New preferences use `adminlume_preferences`. If that key does not exist, `rounded_admin_preferences` is read as a fallback. Saving writes the new key without deleting the legacy one; an explicit new opt-out takes precedence over legacy opt-in.

Internal `rounded-admin`, `ra-*`, and `nzm-*` identifiers, asset handles, and dock storage keys are intentionally retained for compatibility. They do not require Rounded Admin, the Nerd Zone theme, or any other theme.

## License

Copyright (c) 2026 Dilorsoft. Adminlume is free and open-source software licensed under **GPL-2.0-or-later**: GNU GPL version 2 or, at your option, any later version. See [LICENSE](LICENSE) for the full terms and [COPYRIGHT.md](COPYRIGHT.md) for attribution and redistribution guidance.

You may use, modify, fork, redistribute, and sell the software under the GPL. Preserve required notices and comply with the license's source-code and derivative-work obligations. The software is provided without warranty.

The software license does not grant a separate trademark license. See [TRADEMARKS.md](TRADEMARKS.md) for guidance on distinguishing independent forks from official Adminlume releases. This does not restrict the freedoms granted by the GPL or claim that a trademark is registered.
