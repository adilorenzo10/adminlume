=== Adminlume ===
Contributors: dilorsoft
Tags: admin, dashboard, toolbar, customization
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.10.5
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

A lightweight WordPress admin interface, login screen, and front-end toolbar dock with personal appearance preferences.

== Description ==

Adminlume by Dilorsoft gives the WordPress admin area a compact sidebar, rounded panels, and personal colors. On the public site, logged-in users get a floating bottom bar that matches the phone bar in the admin.

Adminlume is on by default for every account; each user can turn it off in their personal preferences. It does not change roles, capabilities, menu order, store data, or the public pages anonymous visitors see. No particular theme or WooCommerce installation is required.

Features include:

* Personal accent color, sidebar background, and panel corner radius.
* Independently scrolling desktop navigation.
* A 48px workspace header with breadcrumb, environment badge, grouped notifications, and a keyboard command palette.
* The same command palette in the front-end bar, including site search.
* A phone layout for classic admin screens: a bottom navigation bar, a full-screen menu that replaces the top bar, a full-screen command palette, folded admin notices, a sticky save button, card lists for posts, pages, products, and other content types (tap a card to edit, a ⋯ button for its actions, filter pills, Filters and Select on demand), and a Dashboard summary of pending work. WooCommerce's "get the app" banners are hidden by default (a personal preference shows them).
* A redesigned login screen for desktop and phones, with the site icon and name (an administrator can turn it off).
* An optional private login address that replaces wp-login.php; visitors who are not signed in get a "page not found" error on wp-login.php and wp-admin.
* Native WordPress navigation, permissions, and responsive controls.
* Conditional styles for media dialogs and relevant WooCommerce screens.
* The block editor and Site Editor get the same workspace header on desktop and the same floating bar on phones as other screens, with your accent color, rounded controls and menus; WordPress keeps its own editor layout and command palette.
* A front-end bar with the look of the admin phone bar on every screen size: Dashboard, Edit (when the page can be edited), Create, Search, and a Menu with the site, notification, plugin, and account links from the native toolbar, plus a keyboard-accessible hide and show control.
* Updates delivered through the standard WordPress.org plugin directory.
* No runtime build step, remote fonts, or tracking.

Preferences are stored in user metadata; the login settings are stored in the `adminlume_site` option. Whether the front-end bar is hidden is kept in browser local storage when available. For the front-end command palette, the admin menu labels and URLs shown to a user are cached in a per-user transient for up to a day and deleted on logout. Existing WordPress and third-party toolbar links and resources remain subject to their own behavior and privacy policies.

Adminlume does not contact GitHub or another external update service. This directory edition relies on WordPress's own update system and does not override automatic-update preferences. Core WordPress and existing third-party features retain their normal network and privacy behavior.

The interface uses English source strings and supports community translations through translate.wordpress.org. WordPress distributes available, approved language packs separately from the plugin. The admin area follows the user's WordPress language preference; the public site uses the active front-end locale. Missing translations fall back to English.

Adminlume was previously known as Rounded Admin. Legacy preferences are read as a fallback; saving new preferences does not delete the old metadata.

== Installation ==

1. In the WordPress admin, go to Plugins > Add New Plugin and search for "Adminlume", or upload the adminlume folder to /wp-content/plugins/.
2. Activate Adminlume from the Plugins screen.
3. Open Users > Adminlume, or Profile > Adminlume if your account cannot list users.
4. Adminlume is already enabled for your account. Choose your appearance preferences and select "Save preferences", or clear "Enable Adminlume for me" to return to the default appearance.
5. Administrators also see Site settings on the same page: the login screen design and an optional custom login address.

WordPress 6.5 or later and PHP 8.1 or later are required. Test on a local or staging site before deployment.

== Frequently Asked Questions ==

= How do updates work? =

Adminlume uses the standard WordPress.org update channel, not a bundled external updater. New versions appear in Dashboard > Updates and on the Plugins screen when they are published in the directory. GitHub tags do not create WordPress.org updates. Automatic updates remain under the site's control.

Users of the older GitHub-updater edition (0.3.x) must manually replace it once with the directory edition, using the same plugin folder and retaining their preferences. Do not uninstall the plugin first.

= Does activation change the interface for everyone? =

Yes. Adminlume is on by default for every account that has not saved its preferences. Each user can turn it off for their own account; an explicit choice is kept. In Site settings, an administrator can choose the roles that start with it on, for example to leave out customers. The login screen design applies to the whole site, and an administrator can turn it off.

= How does the custom login address work? =

In Site settings, an administrator can choose an address such as example.com/my-login/. The login screen then answers only there: wp-login.php and wp-admin show a "page not found" error to visitors who are not signed in, and the /login, /admin, and /dashboard shortcuts stop redirecting. After signing in, the dashboard stays at wp-admin. Links in WordPress emails, such as password resets, use the new address. The option is not available on multisite networks.

If you lose the address, add `define( 'ADMINLUME_DISABLE_CUSTOM_LOGIN', true );` to wp-config.php, or deactivate Adminlume by renaming its folder; wp-login.php then works again.

= Does Adminlume require WooCommerce or a specific theme? =

No. WooCommerce styles load only on relevant screens. The front-end bar belongs to the plugin and does not require theme support or a theme build step.

= Does the command palette find posts, products, or orders? =

No. It searches admin screens, New actions, and toolbar links already present on the page. Cmd+K or Ctrl+K opens it on classic admin screens; Escape closes it. The block editor keeps the WordPress command palette.

= Does the front-end bar appear for visitors or when my toolbar is disabled? =

No. It is only enabled for logged-in users who have Adminlume enabled and whose native toolbar is visible.

= What happens when I deactivate or delete the plugin? =

Deactivation restores the native appearance and wp-login.php, and retains personal preferences and site settings. Deleting the plugin from the Plugins screen also deletes that data for every user.

= Is every third-party plugin screen supported? =

No. Native WordPress surfaces are the primary target. The block editor retains its own controls, and arbitrary React applications or fully custom plugin screens are not comprehensively restyled. Test your theme and plugin combination before deployment.

== Screenshots ==

1. The desktop workspace: independently scrolling sidebar, a 48px header with breadcrumb, environment badge, command field, New button, notifications, and account menu, and softer rounded panels.
2. The command palette (Cmd+K / Ctrl+K) searching admin screens, New actions, and tools that are already on the page.
3. On phones: a floating bottom bar, folded notices, and a "Needs attention" summary on the Dashboard.
4. The full-screen phone menu, built from the native admin menu with the current section open and counts visible.
5. On phones, Pages, Posts, and Products become a list of cards with key details and state pills; status filters, search, Filters, and Select sit above the list.
6. The ⋯ button on a card opens its actions in a sheet: Edit, Quick Edit, View, and Trash last.
7. Personal preferences: enable Adminlume for your account, pick sidebar and accent colors, panel radius, and the WooCommerce app banner.
8. Site settings for administrators: the login screen design and an optional custom login address that replaces wp-login.php.
9. The redesigned login screen on desktop, with the site icon and name.
10. The login screen on a phone: full-width fields and a large Log In button.
11. The front-end bar on the public site for logged-in users: Dashboard, Edit, Create, Search, and Menu, styled like the phone bar in the admin.
12. The same bar on a phone, full width at the bottom of the page.
13. The front-end Menu sheet: site links, other plugins' toolbar items (folded), account links, Log Out, and a control to hide the bar.
14. The block editor with the same workspace header as other admin screens, your accent color, and rounded controls; the search field opens WordPress's command palette.
15. The block editor on a phone: the editor ends above the Adminlume floating bar, which keeps Dashboard, Create, Search, Notifications, and Menu at hand.

== Copyright and License ==

Copyright (c) 2026 Dilorsoft.

Adminlume is free and open-source software licensed under the GNU General Public License, version 2 or (at your option) any later version. You may use, modify, fork, redistribute, and sell it under those terms. Preserve required notices and comply with the applicable source-code and derivative-work requirements.

The software is distributed without warranty. See LICENSE for the complete license and COPYRIGHT.txt in the release package for attribution guidance.

The software license grants no separate trademark license. Independent forks must not be misleadingly presented as official Dilorsoft releases. See TRADEMARKS.txt in the release package; that policy does not add restrictions to GPL rights or assert trademark registration.

== Changelog ==

= 0.10.5 =

* Deleting the plugin from the Plugins screen now removes its data: every user's preferences, the site settings (including the private login address), and saved menu copies. Deactivating or updating keeps everything.
* A page or post saved with the same address as the private login gets a numbered address, so it stays reachable.

= 0.10.4 =

* Security: the optional private login address can no longer be bypassed with variants of the wp-login.php URL or form requests, and signup requests, password-protected posts and their redirects no longer reveal it. If you use this option, update and then choose a new address.
* Security plugins that rely on WordPress's is_login() check now recognize the private login address.
* Administrators can choose which roles start with Adminlume on, for example to leave out customers. Existing sites keep every role on, and saved personal choices are not changed.
* The WordPress toolbar and notices come back if Adminlume's script is blocked or fails, on the site and on phones.
* In the phone menu, items from other plugins that run a script work again, and links keep opening in a new tab when they should.
* The admin menu copy used by the front-end search is saved only when the menu changes, instead of on almost every admin page.
* Breadcrumb links to some plugin pages no longer lead to an error.

= 0.10.3 =

* The plus icon in the desktop toolbar's New button is visible again on WordPress 7.2, instead of blending into the button.

= 0.10.2 =

* On narrow phones, buttons that other plugins add to the editor header (such as TranslatePress's "Translate Page") are hidden instead of sliding under the editor's controls.

= 0.10.1 =

* The block editor and Site Editor show the same workspace header as other admin screens on desktop; its search opens WordPress's command palette.
* On phones, the block editor and Site Editor show the Adminlume floating bar, its sheets and the menu panel, and the editor ends above the bar.
* Buttons in the editors, including those added by other plugins, use Adminlume's shape and colors.
* Sidebar menu icons are centered with their labels, and breadcrumb links line up with the current page.

= 0.10.0 =

* Style the block editor and Site Editor like the rest of the admin: your accent color for buttons, selections and focus rings, rounded controls and menus, and a dark back-to-admin button. WordPress keeps its own editor layout and the page content is not changed.
* On WordPress 7.2, the accent and corner radius are applied through the editor's design tokens.

= 0.9.1 =

* Keep Adminlume active on MailPoet screens: MailPoet removed the styles and scripts of other plugins there, so the admin returned to the native look.

= 0.9.0 =

* Rebuild the front-end admin bar to match the phone bar in the admin: Dashboard, Edit, Create, Search and a Menu sheet with site links, notifications, other plugins' tools and your account, on desktop and phones.
* Fix the front-end bar on WordPress 7.2, where the new toolbar icons showed twice and the site name overflowed.
* The native toolbar no longer flashes at the top of the page before the front-end bar appears; without JavaScript the native toolbar is shown unchanged.

= 0.8.0 =

* Adminlume is now enabled by default for accounts that have not saved their preferences; an explicit opt-out is kept.
* Redesign the login screen for desktop and phones, with the site icon and name. Administrators can turn it off in Site settings.
* Add an optional custom login address. Visitors who are not signed in get a "page not found" error on wp-login.php and wp-admin. Define ADMINLUME_DISABLE_CUSTOM_LOGIN to turn it off from wp-config.php. Not available on multisite.
* On phones, show Posts, Pages, Products and other content lists as cards: tap a card to edit, use the ⋯ button for its actions, and use the filter pills, search field, Filters, and Select (bulk actions) above the list.

= 0.7.1 =

* Version CSS and JavaScript by their contents, so browsers load the new files after an update instead of keeping cached ones from the previous release.
* Fit the phone bottom bar labels, so longer labels such as "Notifications" are no longer truncated.

= 0.7.0 =

* Replace the phone menu with a full-screen panel built from the native admin menu: sections expand in place with the current one open, counts stay visible, and site links, toolbar items from other plugins, and account links follow.
* Hide the native top bar on phones; everything it offered is in the bottom bar or the menu. The bottom bar is now a floating rounded bar.
* Apply the phone layout before the page first renders, so the desktop layout no longer flashes on load.
* Show key details under each list row on phones without expanding it: product image, price, stock, and SKU; order total and full status; post dates; user roles. Status filters, search, and pagination are compact, and bulk actions stay above the bar while rows are selected.
* Add a "Needs attention" summary to the phone Dashboard: orders to fulfil, comments awaiting moderation, draft posts, and available updates, limited to what the user may act on.
* Hide WooCommerce's invitations to install its mobile app by default; a personal preference shows them again.
* Add a Cancel button that closes the full-screen command palette on phones.

= 0.6.0 =

* Add a phone layout for classic admin screens: a bottom navigation bar with Dashboard, Create, Search, Notifications, and Menu.
* Show Create and Notifications in bottom sheets, open the command palette full screen, and dim the page behind the native menu (a tap outside only closes it).
* Fold page-level notices behind one button on phones; success messages stay visible. Screen Options and Help move into the palette.
* Keep the save button above the bar on settings pages, stop tab rows and enhanced selects from widening the page, and use 16px fields so iOS does not zoom.
* Align the workspace breadcrumb with the page content and the folded sidebar's expand button with the menu icons.

= 0.5.1 =

* Add the Adminlume command palette to the front-end dock: a Search button and Cmd+K / Ctrl+K open New actions, dock actions, admin screens from the user's last admin visit, plugin tools, account links, and site search.
* Share one palette module and stylesheet between the admin header and the dock, with a theme-independent baseline for public themes.
* Fix the account avatar collapsing to a 16px sliver in the mobile dock; touch screens now get 44px dock controls.
* Slide the dock away at the very end of a page so the footer is no longer covered; it returns when scrolling up or focusing it.
* Show Comments in the dock only when comments await moderation, replace the single-field More menu with palette site search, and move the WordPress logo and site name into More when a small phone has no room.
* Add an Adminlume preferences link before Log Out in the dock's account menu.
* Stop the site name and sidebar collapse button from briefly appearing twice in the admin while a page loads.

= 0.5.0 =

* Replace the admin toolbar with a 48px workspace header on classic admin screens: site name, breadcrumb, non-production environment badge, centered command field, primary New button, notifications menu, and account avatar.
* Add an accessible Adminlume command palette (Cmd+K / Ctrl+K) that searches admin screens, New actions, toolbar tools, site and account links already on the page.
* Group native update and comment counts under one notifications menu and move third-party toolbar nodes into a "From other plugins" overflow menu on desktop; original nodes are restored on mobile.
* Move the native sidebar collapse control into the header and replace the sidebar menu search with the command palette.
* Add an Adminlume preferences link to the account menu, before Log Out.
* Keep the block editor and the native mobile toolbar on WordPress's own geometry and command palette.

= 0.4.2 =

* Keep the native WordPress favicon beside the front-end toolbar site title instead of pushing the title below the visible control.
* Preserve single-line title truncation on desktop and mobile, including RTL layouts and themes with block-image styles.
* Add responsive browser regression checks for site titles with and without a favicon.

= 0.4.1 =

* Escape dynamically generated inline CSS at output and keep its selector literal.
* Exclude development translation catalogs from the plugin ZIP and rely on WordPress.org language packs.
* Verify CSS injection defenses and localization with and without an external language pack.

= 0.4.0 =

* Prepare a WordPress.org directory edition without an external Update URI or GitHub updater.
* Keep GitHub as a development/source archive only; future directory updates are handled by WordPress.
* Validate POST-only settings saves and align runtime PHP with WordPress Coding Standards.
* Keep existing appearance preferences, translations, and front-end toolbar behavior.

= 0.3.10 =

* Use English source strings and provide complete Italian PO/MO translations and a POT template.
* Localize settings, sidebar search, front-end toolbar labels, and tooltips through WordPress gettext.
* Add locale-switching, translation catalog, and packaging checks.
* Correct the documented WP-CLI commands for refreshing update caches.
* Allow release preparation after a manual version bump with missing changelog notes and improve build diagnostics.

= 0.3.7 =

* Add plugin icons and WordPress.org submission documentation.

= 0.3.5 =

* Keep the collapsed toolbar reopen control dark on hover, keyboard focus, and press, with a visible white icon.
* Add a release-preparation command to synchronize plugin version, Stable tag, and changelog before tagging.

= 0.3.3 =

* Restore the original translucent front-end dock, separate desktop actions, and hide/reopen controls.
* Preserve native action labels, destinations, and metadata while retaining the GitHub updater.
* Align the plugin and release metadata and improve version-mismatch diagnostics.

= 0.3.0 =

* Integrate stable GitHub releases with native WordPress plugin update checks and plugin details.
* Respect the site's automatic-update preferences and WordPress/PHP compatibility checks.
* Verify update ZIP checksums before installation and cache release metadata.

= 0.2.0 =

* Per-user admin appearance preferences and an independent front-end toolbar dock.
* Compatibility fallback for existing Rounded Admin preferences.

== Upgrade Notice ==

= 0.10.5 =

Deleting the plugin now also deletes its data; deactivating or updating keeps it. New pages can no longer take the private login address. Personal preferences are retained.

= 0.10.4 =

Security fix for the optional private login address, which could be bypassed or discovered. If you use it, update and then choose a new address. Personal preferences are retained.

= 0.10.3 =

Fixes the nearly invisible plus icon on the toolbar New button. Personal preferences are retained.

= 0.10.2 =

Fixes a plugin button showing as a dark sliver in the block editor header on phones. Personal preferences are retained.

= 0.10.1 =

The block editor gets the Adminlume header on desktop and the floating bar on phones, editor buttons match Adminlume, and sidebar icons are aligned. Personal preferences are retained.

= 0.10.0 =

The block editor and Site Editor now use your Adminlume accent color and rounded controls. Personal preferences are retained.

= 0.9.1 =

Keeps Adminlume active on MailPoet screens.

= 0.9.0 =

Rebuilds the front-end admin bar to match the phone bar in the admin and fixes it on WordPress 7.2. Personal preferences are retained.

= 0.8.0 =

Turns Adminlume on for accounts that never saved preferences, redesigns the login screen, adds an optional custom login address, and shows content lists as cards on phones. Personal preferences are retained.

= 0.7.1 =

Makes browsers load the updated styles and scripts after an update, so the new phone layout appears without clearing the cache.

= 0.7.0 =

Adds a full-screen phone menu, a floating bottom bar, list rows with key details, and a Dashboard summary on phones, and removes the layout flash on load. WooCommerce's app banners are hidden by default. Personal preferences are retained.

= 0.6.0 =

Makes classic admin screens usable on phones with a bottom navigation bar, a full-screen command palette, folded notices, and a sticky save button. Personal preferences are retained.

= 0.5.1 =

Brings the command palette to the front-end dock and fixes the mobile account avatar, the covered footer, and a brief duplicate site name in the admin. Personal preferences are retained.

= 0.5.0 =

Introduces a taller 48px workspace header and an Adminlume command palette on classic admin screens. The sidebar menu search is replaced by the palette (Cmd+K / Ctrl+K). The block editor and mobile toolbar are unchanged. Personal preferences are retained.

= 0.4.2 =

Fixes the front-end toolbar site title when a WordPress favicon is configured. Existing appearance preferences and update-channel behavior are unchanged.

= 0.4.1 =

Addresses the initial directory review. Translation catalogs are now delivered separately through WordPress.org when available; English remains the fallback. Personal appearance preferences are retained.

= 0.4.0 =

Changes the update source to WordPress.org. Install the directory edition manually over an older GitHub build once; later updates come from WordPress.org. Personal preferences are retained.

= 0.3.3 =

Restores the original front-end toolbar appearance without changing the backend or native updater. Sites still running 0.2.0 must install an updater-enabled release manually once.

= 0.3.0 =

Install this updater-enabled version manually over 0.2.0 once. Later stable GitHub releases can then appear in WordPress. Automatic installation remains opt-in through the native Plugins screen.

= 0.2.0 =

Existing Rounded Admin preferences remain available as a fallback. Test upgrades on a local or staging installation before deploying to production.
