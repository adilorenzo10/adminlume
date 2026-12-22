# WordPress.org directory publication and plugin branding

## Current status: published on WordPress.org

Adminlume is published in the WordPress.org Plugin Directory under the `adminlume` slug. The `dilorsoft` account committed SVN revision 3809784 on 2026-11-18, which created `/tags/0.4.2` from `/trunk` and added the listing icons to top-level `/assets`. Version 0.5.0 followed in SVN revision 3829337 on 2026-11-27 (`/tags/0.5.0`, Git tag `v0.5.0` on `6784854`); its runtime files match the GitHub Release ZIP, SHA-256 `b34d755fde04722c15d245326dced086389f70b3fce0493206ebf70962cd946e`. Version 0.5.1 followed in SVN revision 3829428 on 2026-11-27 (`/tags/0.5.1`, Git tag `v0.5.1` on `5652953`); its runtime files match the GitHub Release ZIP, SHA-256 `692674f2f52641f30558f96d48e5f1947c0475a1e31901126c71b6794147a970`. Version 0.6.0 followed in SVN revision 3852197 on 2026-12-08 (`/tags/0.6.0`, Git tag `v0.6.0` on `332fafa`); its runtime files match the GitHub Release ZIP, SHA-256 `50b0ed000bcf9ac016d70b8b8c90ca0bc5d6cdd60c0901018813d9043f612d52`. Version 0.7.0 followed in SVN revision 3852278 on 2026-12-08 (`/tags/0.7.0`, Git tag `v0.7.0` on `db54176`); its runtime files match the GitHub Release ZIP, SHA-256 `5ff7ccd20809fabef53e60b8453c3ac5b197f6965bae005fd5d045bb099c6748`. Six screenshots (from `.wordpress-org/`) and their readme captions were added in SVN revision 3852341 as a readme-only change to `/trunk` and `/tags/0.7.0`. Version 0.7.1 followed in SVN revision 3852378 on 2026-12-08 (`/tags/0.7.1`, Git tag `v0.7.1` on `c105105`); its runtime files match the GitHub Release ZIP, SHA-256 `ece31a50f8f36b9087abaaa247eb102d7058bcd1749e9a7a92026a1a4f616595`. Version 0.8.0 followed in SVN revision 3852476 on 2026-12-08 (`/tags/0.8.0`, Git tag `v0.8.0` on `2423b8b`); its runtime files match the GitHub Release ZIP, SHA-256 `391a9f6899fe66eec79da0a113d041107434d48a75857dddd61bb96945e712d0`. SVN revision 3855079 on 2026-12-09 replaced screenshots 5 and 6 and added 7 to 10 (phone card list, row-action sheet, preferences, site settings, desktop and phone login), as a readme-only change to `/trunk` and `/tags/0.8.0`. Version 0.9.0 followed in SVN revision 3856063 on 2026-12-09 (`/tags/0.9.0`, Git tag `v0.9.0` on `0c084f9`); its runtime files match the GitHub Release ZIP, SHA-256 `4ee292d46394cc74bbc4f94560a824eb4937ac2cb4480d92a151a4beeded40bb`. SVN revision 3856090 on 2026-12-09 added screenshots 11 to 13 (front-end bar on desktop and on a phone, and the phone Menu sheet), as a readme-only change to `/trunk` and `/tags/0.9.0`. Version 0.9.1 followed in SVN revision 3856278 on 2026-12-09 (`/tags/0.9.1`, Git tag `v0.9.1` on `bac5895`); its runtime files match the GitHub Release ZIP, SHA-256 `fef7b80248aff4a9f9c085e79e0d82154ea8588910b137db0b05ca4d6b30f67a`. Version 0.10.0 was tagged in Git (`v0.10.0` on `63795ca`) but never committed to SVN; its changes ship in 0.10.1. Version 0.10.1 followed in SVN revision 3856379 on 2026-12-09 (`/tags/0.10.1`, Git tag `v0.10.1` on `b788a24`); its runtime files match the GitHub Release ZIP, SHA-256 `81acbb5baf562f1b94d254a3bef835d394ed6fb4a4af8d76a00aafeaf6de5eab`. SVN revision 3856397 on 2026-12-09 added screenshots 14 and 15 (the block editor on desktop and on a phone), as a readme-only change to `/trunk` and `/tags/0.10.1`. Version 0.10.2 followed in SVN revision 3856411 on 2026-12-09 (`/tags/0.10.2`, Git tag `v0.10.2` on `106cd94`); its runtime files match the GitHub Release ZIP, SHA-256 `afe3a32a006430b61474f02def183f4ad1b4ecd073dfbd25433b343e92cdf80a`. Version 0.10.3 followed in SVN revision 3856597 on 2026-12-09 (`/tags/0.10.3`, Git tag `v0.10.3` on `a75beac`); its runtime files match the GitHub Release ZIP, SHA-256 `3f47505836da741dede79625dcc524ae0f525e799370f8b71b7d1075b6c541d9`. Version 0.10.4 followed in SVN revision 3885381 on 2026-12-22 (`/tags/0.10.4`, Git tag `v0.10.4` on `bb891cd`); its runtime files match the GitHub Release ZIP, SHA-256 `9b76570ec951db651087385017812f641cf9317c7f0defbbe49a34b44acc34fa`. Version 0.10.5 followed in SVN revision 3885525 on 2026-12-22 (`/tags/0.10.5`, Git tag `v0.10.5` on `afe0e39`); its runtime files match the GitHub Release ZIP, SHA-256 `18ccaf675bb831dd72cfe5966771f3bae9e543d6ba801ea14385f86b875d862e`. 0.10.5 is the current stable tag.

- Public listing: `https://wordpress.org/plugins/adminlume/`
- SVN repository: `https://plugins.svn.wordpress.org/adminlume`
- Current stable release: 0.10.5 (first SVN release 0.4.2: [verification report](review-0.4.2.md))

Installations of 0.4.2 or later receive updates through WordPress's native directory update channel when a newer stable tag is published in SVN. GitHub remains the development/source archive, not an installed update provider; a GitHub tag or release does not publish anything to WordPress.org.

The initial review of 0.4.0 requested removal of bundled translation catalogs and late escaping of generated inline CSS; version 0.4.1 addressed these requests and the plugin was approved. Version 0.4.2 additionally fixed the frontend favicon layout and was the first release published to SVN. The [0.4.0 review report](review-0.4.0.md) and [0.4.1 correction report](review-0.4.1.md) describe historical review stages.

[Directory guideline 8](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/#8-plugins-may-not-send-executable-code-via-third-party-systems) prohibits delivering plugin updates from third-party servers in directory-hosted plugins. The directory edition must keep using WordPress.org's own update channel.

This guide does not publish to SVN by itself. Every SVN commit is a separate, explicitly authorized step.

## SVN working copy

The local working copy is `dist/wordpress-org/svn/`, ignored by Git. It is a checkout of the plugin's SVN root, not of the entire WordPress.org directory. Run `svn update` before preparing a new release; a working copy that predates r3809784 does not yet contain `tags/0.4.2` or the listing assets.

```text
dist/wordpress-org/svn/
  trunk/adminlume.php
  trunk/readme.txt          # Stable tag: latest published version
  trunk/...                 # All other packaged runtime files and notices
  tags/0.4.2/...            # Immutable runtime snapshot of 0.4.2
  tags/0.5.0/...            # Immutable runtime snapshot of 0.5.0
  tags/0.5.1/...            # Immutable runtime snapshot of 0.5.1
  tags/0.6.0/...            # Immutable runtime snapshot of 0.6.0
  tags/0.7.0/...            # Immutable runtime snapshot of 0.7.0
  tags/0.7.1/...            # Immutable runtime snapshot of 0.7.1
  tags/0.10.5/...           # Immutable runtime snapshot of 0.10.5
  assets/icon.svg
  assets/icon-128x128.png
  assets/icon-256x256.png
  assets/screenshot-1.png   # ... screenshot-13.png, from .wordpress-org/
```

Listing icons belong in the top-level SVN `assets/` directory. Runtime icons under `trunk/assets/images/` and `tags/X.Y.Z/assets/images/` are a separate part of the installable plugin. Do not copy Git metadata, development catalogs, Composer tools, tests, ZIPs, checksums, or preparation reports into SVN.

## Publish a new version to SVN

1. Prepare, verify, commit, and tag the release in Git as described in [the release guide](releases.md).
2. Run `svn update` in `dist/wordpress-org/svn/`.
3. Replace the contents of `trunk/` with the verified installable ZIP, removing only the archive's outer `adminlume/` prefix. Schedule new files with `svn add` and removed files with `svn delete`; do not leave files in `trunk/` that the ZIP no longer contains. The ZIP is reproducible and uses fixed file timestamps, so copy by content (for example `rsync --checksum`) and `touch` the copied files: otherwise rsync and SVN can treat a same-size changed file, such as the plugin header after a version bump, as unchanged. Before committing, `diff -r` the extracted ZIP against `trunk/` and the new tag.
4. Create the release tag from the working copy with `svn copy trunk tags/X.Y.Z`. The `Stable tag` in `trunk/readme.txt` must name an existing `tags/X.Y.Z` directory.
5. Review `svn status`, `svn diff --summarize`, and `svn diff`, then commit in a separate, explicitly authorized step.
6. Verify the public listing version, the download ZIP, and update delivery on a staging site still running the previous version.

Local `svn add`, `svn delete`, `svn propset`, and working-copy `svn copy` operations only schedule changes. Use the case-sensitive username `dilorsoft` when committing and enter the SVN password through the client's secure prompt or credential manager, never in repository files or shell arguments. Never modify an existing release tag; publish a new version instead.

Readme-only corrections that do not change runtime code may be committed to `trunk/readme.txt` and to the readme of the current stable tag without a version bump. Keep the Git `readme.txt` identical to what is published.

## Icon files

Original Adminlume artwork is included under the project's `GPL-2.0-or-later` license:

- `assets/images/icon.svg`: editable vector source, dark background, light A monogram, orange crossbar and spark.
- `assets/images/icon-128x128.png`: standard raster fallback.
- `assets/images/icon-256x256.png`: high-DPI raster fallback.

These assets remain bundled, but no custom updater supplies icon metadata. Directory listing artwork comes from SVN `/assets/`, where these three icons were published in r3809784. Core's installed Plugins table does not have a general custom-icon header. No unsupported `Icon URI` header is added, and the public toolbar's native WordPress logo is not replaced.

After editing the SVG, regenerate both PNG files with the same development-only Playwright setup used for browser tests:

```bash
node scripts/render_icon.cjs
```

`PLAYWRIGHT_MODULE` and `PLAYWRIGHT_BROWSERS_PATH` may point to an external development installation. The export is local and makes no HTTP requests. Node.js and Playwright are not runtime dependencies. Review the PNG files before committing them.

For WordPress.org, copy these three files into the **top-level SVN `/assets/` directory**, alongside `/trunk` and `/tags`, not into `/trunk/assets/`. The `assets/images/` directory in the GitHub checkout serves a different purpose: those files are bundled with the installed plugin.

Optional listing artwork:

- `banner-772x250.png` and optionally `banner-1544x500.png`.
- Real `screenshot-1.png`, `screenshot-2.png`, etc., with matching numbered captions under `== Screenshots ==` in `readme.txt`. The sources live in `.wordpress-org/` in Git (outside the release ZIP) and are copied to the top-level SVN `/assets/`. They were captured from a local test site with the admin language set to English, the site name replaced by "Demo Store" in the page, and unrelated third-party notices hidden: desktop at 1280×800 rendered at 2× and saved at 1600×1000, phones at 375×812 saved at 750×1624. Page titles in lists were shown in English, and on the login screens the site icon was replaced by the Adminlume icon and the browser's saved username cleared. The site settings shot hides the personal preferences form above it and shows `my-login` as an example address. The front-end bar shots use the Sample Page under the default Twenty Twenty-Three theme (activated only for the capture), the English version of the page, and show only a few navigation links. The block editor shots edit the default Sample Page; on desktop TranslatePress's "Translate Page" button and the Yoast SEO panel were hidden.

SVG icons need a PNG fallback. File dimensions must match their names. See the official [plugin assets guide](https://developer.wordpress.org/plugins/wordpress-org/plugin-assets/). Do not add fake screenshots or declare an icon to be a registered trademark without a basis for that claim.

## Maintain the directory edition

1. Keep WordPress.org as the sole installed update source. Do not reintroduce an external `Update URI`, updater class, update/download hooks, or a generated manifest; the packaging guards reject the old updater files.
2. Keep the `adminlume` slug and text domain unchanged. They match the published directory slug.
3. `Contributors` in `readme.txt` contains `dilorsoft`, the WordPress.org account that owns the plugin and commits to SVN.
4. Retain GPL-compatible licensing and all required notices. Audit any new bundled code and artwork for provenance.
5. Review security, output escaping, capability/nonce checks, accessibility, per-user opt-in, WooCommerce compatibility, and internationalization for every release. Keep English source strings and the `adminlume` text domain; runtime language packs come from translate.wordpress.org.
6. Set matching plugin `Version`, readme `Stable tag`, and changelog with the release-preparation workflow. Set `Tested up to` only after actually testing that WordPress version. Never reuse a published version number.

## Validate before each release

Use an isolated local/staging WordPress site, not production. Run the official [Plugin Check](https://wordpress.org/plugins/plugin-check/) against the installed release ZIP and address errors. Its WordPress CLI command is:

```bash
wp plugin check adminlume --require=./wp-content/plugins/plugin-check/cli.php --format=json
```

The Plugin Check tool must first be installed in that test environment. Also run the project's tests and review new PHP with WordPress Coding Standards. Validate `readme.txt` with the [readme validator](https://wordpress.org/plugins/developers/readme-validator/). Automated checks help but do not replace review.

Build with `python3 scripts/build_release.py --version X.Y.Z`. The clean ZIP is `dist/wordpress-org/adminlume-X.Y.Z.zip`, rooted at `adminlume/`, including runtime files, local assets, readme, and license notices only. Development translation catalogs are excluded; WordPress.org supplies approved language packs separately. Verify installation, activation, deactivation, preference retention, and supported PHP/WordPress combinations, then upgrade a staging site from the previously published version.

## Publication history

1. Version 0.4.0 was submitted through [Add Your Plugin](https://wordpress.org/plugins/developers/add/) without the GitHub updater ([review report](review-0.4.0.md)).
2. Version 0.4.1 addressed the Plugins Team's review requests ([correction report](review-0.4.1.md)); the `adminlume` slug and `dilorsoft` SVN access were approved.
3. Version 0.4.2 added the frontend favicon fix and became the first SVN release in r3809784 on 2026-11-18 ([verification report](review-0.4.2.md)).

Maintain SVN as a release repository rather than mirroring every development commit. Follow the official [SVN guide](https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/). SVN credentials and any future deployment automation must be configured separately and never committed.

Existing installations of the older GitHub-updater edition (0.3.x) need a one-time manual replacement with the directory edition; see [updates and migration](updates.md).
