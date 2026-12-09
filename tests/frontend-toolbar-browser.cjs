/* Local WordPress only. No content or preference writes; temporary session cleanup. */
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const root = process.env.ADMINLUME_WP_ROOT || path.resolve(__dirname, '../../../../..');
const wp = code => execFileSync('docker', ['compose', 'run', '--rm', 'wpcli', 'wp', 'eval', code], {
  cwd: root, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'],
}).trim();
const auth = JSON.parse(wp(`
  if (!in_array(wp_parse_url(home_url(), PHP_URL_HOST), array('localhost', '127.0.0.1'), true)) WP_CLI::error('Local only.');
  $ids = get_users(array('role' => 'administrator', 'number' => 1, 'fields' => 'ID'));
  if (!$ids) WP_CLI::error('No local administrator.');
  $id = (int) $ids[0]; $token = WP_Session_Tokens::get_instance($id)->create(time() + 900);
  echo wp_json_encode(array('id' => $id, 'url' => home_url(), 'token' => $token, 'cookies' => array(
    array('name' => AUTH_COOKIE, 'value' => wp_generate_auth_cookie($id, time()+900, 'auth', $token)),
    array('name' => LOGGED_IN_COOKIE, 'value' => wp_generate_auth_cookie($id, time()+900, 'logged_in', $token))
  )));
`));
let browser;
let checks = 0;
const check = (value, message) => { if (!value) throw new Error(message); checks++; };
const screenshot = async (page, name) => {
  if (process.env.TOOLBAR_SCREENSHOT_DIR) await page.screenshot({ path: path.join(process.env.TOOLBAR_SCREENSHOT_DIR, name + '.png') });
};
const routes = async context => context.route('**/*', route => {
  const url = new URL(route.request().url());
  if (url.origin !== new URL(auth.url).origin) return route.abort();
  // Explicit opt-in: test checkout CSS/JS without modifying an installed plugin.
  if (process.env.ADMINLUME_ASSET_OVERRIDE === '1') {
    const asset = url.pathname.match(/\/plugins\/adminlume\/(assets\/(?:css|js)\/frontend-toolbar\.(?:css|js))$/);
    if (asset) return route.fulfill({
      body: fs.readFileSync(path.resolve(__dirname, '..', asset[1])),
      contentType: asset[1].endsWith('.css') ? 'text/css' : 'application/javascript',
    });
  }
  return route.continue();
});
const cookies = auth.cookies.map(cookie => ({ ...cookie, url: auth.url, httpOnly: true, sameSite: 'Lax' }));
const nativeLinks = page => page.locator('#wpadminbar [id^="wp-admin-bar-"] > a.ab-item[href]').evaluateAll(elements =>
  Object.fromEntries(elements.map(element => [element.parentElement.id, element.getAttribute('href')])));
const fits = page => page.locator('#ra-front-bar').evaluate(element => {
  const rect = element.getBoundingClientRect();
  return rect.left >= 0 && rect.right <= innerWidth && rect.bottom <= innerHeight && element.scrollWidth <= element.clientWidth + 1;
});
(async () => {
  try {
    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 960 } });
    await context.addCookies(cookies);
    await routes(context);
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(auth.url + '/wp-admin/', { waitUntil: 'domcontentloaded' });
    const adminMetrics = () => page.locator('#wpadminbar').evaluate(element => {
      const rect = element.getBoundingClientRect();
      return { top: rect.top, height: rect.height, position: getComputedStyle(element).position };
    });
    const before = await adminMetrics();
    check(await page.locator('#rounded-admin-frontend-toolbar-css, #rounded-admin-frontend-toolbar-js, #ra-front-bar').count() === 0, 'No front-end bar or assets in the backend');

    await page.goto(auth.url, { waitUntil: 'domcontentloaded' });
    await page.locator('html.ra-front-ready #ra-front-bar').waitFor();
    const links = await nativeLinks(page);
    check(await page.locator('#wpadminbar').count() === 1 && await page.locator('#wpadminbar').isHidden(), 'The native toolbar stays in the page, hidden');
    check(await page.evaluate(() => parseFloat(getComputedStyle(document.documentElement).marginTop) === 0), 'The page is not pushed down by the native toolbar');
    check(await page.locator('.ra-front-dashboard').getAttribute('href') === links['wp-admin-bar-nzm-toolbar-dashboard'], 'Dashboard follows the native Dashboard link');
    check(await page.locator('.ra-front-create, .ra-front-search, .ra-front-menu').count() === 3, 'Create, Search and Menu are in the bar');
    check(await fits(page), 'Bar fits on desktop');
    check(await page.locator('#ra-front-bar').evaluate(element => Math.abs(element.getBoundingClientRect().left + element.getBoundingClientRect().width / 2 - innerWidth / 2) < 2), 'Bar is centred on desktop');
    await screenshot(page, 'bar-desktop');

    // Create sheet mirrors the native New submenu.
    await page.locator('.ra-front-create').click();
    const created = await page.locator('#ra-front-sheet-create a.ra-front-sheet-link').evaluateAll(elements => elements.map(element => element.getAttribute('href')));
    const nativeCreate = await page.locator('#wp-admin-bar-new-content .ab-submenu a.ab-item[href]').evaluateAll(elements => elements.map(element => element.href));
    check(created.length === nativeCreate.length && created.every((href, index) => new URL(href, auth.url).href === nativeCreate[index]), 'Create sheet lists every native New link');
    check(await page.locator('.ra-front-create').getAttribute('aria-expanded') === 'true', 'Create reports its open sheet');
    await page.keyboard.press('Escape');
    check(await page.locator('.ra-front-create').evaluate(element => element === document.activeElement && element.getAttribute('aria-expanded') === 'false'), 'Escape closes the sheet and restores focus');

    // Search and the keyboard shortcut open the shared palette.
    await page.locator('.ra-front-search').click();
    const input = page.locator('#ra-dock-palette-input');
    check(await input.evaluate(element => element === document.activeElement), 'Search opens the palette');
    await page.keyboard.press('Escape');
    await page.keyboard.press(process.platform === 'darwin' ? 'Meta+K' : 'Control+K');
    check(await input.evaluate(element => element === document.activeElement), 'Cmd/Ctrl+K opens the palette');
    await page.keyboard.press('Escape');

    // A third-party node with a badge and a nested action that only has a click handler.
    await page.addInitScript(() => document.addEventListener('DOMContentLoaded', () => {
      const item = document.createElement('li');
      item.id = 'wp-admin-bar-adminlume-test-plugin';
      item.className = 'menupop';
      item.innerHTML = '<a class="ab-item" href="#plugin">Plugin action<span class="plugin-badge">3</span></a><div class="ab-sub-wrapper"><ul class="ab-submenu"><li id="wp-admin-bar-adminlume-test-child"><a class="ab-item" href="#" onclick="return false">Nested action</a></li></ul></div>';
      item.querySelector('#wp-admin-bar-adminlume-test-child a').addEventListener('click', () => { window.adminlumePluginClicks = (window.adminlumePluginClicks || 0) + 1; });
      document.querySelector('#wp-admin-bar-root-default')?.append(item);
    }, { once: true }));
    await page.reload({ waitUntil: 'domcontentloaded' });
    await page.locator('#ra-front-bar').waitFor();
    await page.locator('.ra-front-menu').click();
    const sheet = page.locator('#ra-front-sheet-menu');
    check(await sheet.isVisible(), 'Menu opens its sheet');
    check(await sheet.locator('.ra-front-sheet-danger').evaluate(element => element.href === document.querySelector('#wp-admin-bar-logout > a').href), 'Log Out keeps its native URL');
    check(await sheet.locator('a.ra-front-sheet-link[href*="page=adminlume"]').count() === 1, 'Menu links to Adminlume preferences');
    check(await page.locator('#ra-front-sheet-menu').evaluate(panel => {
      const rect = panel.getBoundingClientRect();
      return rect.top >= 0 && rect.bottom <= innerHeight;
    }), 'Menu sheet stays in the viewport');
    const toggle = sheet.locator('.ra-front-sheet-toggle', { hasText: 'Plugin action' });
    check(await toggle.evaluate(element => element.textContent.trim() === 'Plugin action' && element.getAttribute('aria-expanded') === 'false'), 'Plugin badges are dropped from labels and submenus start folded');
    await toggle.click();
    await sheet.locator('button.ra-front-sheet-link', { hasText: 'Nested action' }).click();
    check(await page.evaluate(() => window.adminlumePluginClicks === 1), 'A nested plugin action runs its own click handler');
    await page.locator('.ra-front-menu').click();
    await screenshot(page, 'menu-desktop');
    await page.keyboard.press('Escape');

    // Hide, persist, show.
    await page.locator('.ra-front-menu').click();
    await sheet.locator('.ra-front-sheet-hide').click();
    check(await page.locator('#ra-front-bar').isHidden(), 'Hide removes the bar');
    check(await page.locator('#ra-front-show').evaluate(element => element === document.activeElement && element.getBoundingClientRect().width === 44), 'Hide focuses the 44px show control');
    await page.reload({ waitUntil: 'domcontentloaded' });
    await page.locator('#ra-front-show').waitFor({ state: 'visible' });
    check(await page.locator('#ra-front-bar').isHidden(), 'Hidden state survives navigation');
    await page.locator('#ra-front-show').click();
    check(await page.locator('#ra-front-bar').isVisible() && await page.locator('.ra-front-menu').evaluate(element => element === document.activeElement), 'Show restores the bar and focuses Menu');

    for (const width of [1024, 782, 600, 390, 320]) {
      await page.setViewportSize({ width, height: 844 });
      check(await fits(page), `Bar fits at ${width}px`);
    }
    check(await page.locator('#ra-front-bar').evaluate(element => element.getBoundingClientRect().width >= innerWidth - 32), 'Bar spans the phone width like the wp-admin bar');
    await page.setViewportSize({ width: 1440, height: 960 });
    await page.evaluate(() => { document.documentElement.dir = 'rtl'; });
    check(await fits(page), 'RTL bar fits');
    await page.evaluate(() => { document.documentElement.dir = 'ltr'; });

    const product = wp('$ids = get_posts(array("post_type" => "product", "post_status" => "publish", "numberposts" => 1, "fields" => "ids")); echo $ids ? get_permalink($ids[0]) : "";');
    if (product) {
      await page.goto(product, { waitUntil: 'domcontentloaded' });
      await page.locator('.ra-front-edit').waitFor();
      check(await page.locator('.ra-front-edit').evaluate(element => element.href === document.querySelector('#wp-admin-bar-edit > a').href && !!element.getAttribute('aria-label')), 'Edit follows the native edit link with its full label');
      await page.setViewportSize({ width: 320, height: 640 });
      check(await fits(page), 'Product bar fits a small phone');
      await screenshot(page, 'bar-product-mobile');
      await page.setViewportSize({ width: 1440, height: 960 });
    }
    await page.goto(auth.url + '/wp-admin/', { waitUntil: 'domcontentloaded' });
    check(JSON.stringify(before) === JSON.stringify(await adminMetrics()), 'Backend toolbar unchanged');
    check(errors.length === 0, 'No uncaught frontend errors: ' + errors.join(', '));

    const touch = await browser.newContext({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
    await touch.addCookies(cookies); await routes(touch);
    const touchPage = await touch.newPage();
    await touchPage.goto(auth.url, { waitUntil: 'domcontentloaded' });
    await touchPage.locator('.ra-front-menu').tap();
    check(await touchPage.locator('#ra-front-sheet-menu').evaluate(panel => Math.abs(panel.getBoundingClientRect().bottom - innerHeight) < 2), 'On phones the sheet rises from the bottom edge');
    await touchPage.locator('.ra-front-sheet-close').last().tap();
    check(await touchPage.locator('.ra-front-menu').getAttribute('aria-expanded') === 'false', 'Close button closes the sheet');
    await screenshot(touchPage, 'bar-mobile');
    await touch.close();

    const guest = await browser.newContext(); await routes(guest);
    const guestPage = await guest.newPage();
    await guestPage.goto(auth.url, { waitUntil: 'domcontentloaded' });
    check(await guestPage.locator('#wpadminbar, #ra-front-bar, #rounded-admin-frontend-toolbar-css, #rounded-admin-frontend-toolbar-js').count() === 0, 'Guests receive no bar or assets');
    await guest.close();

    const blockedStorage = await browser.newContext(); await blockedStorage.addCookies(cookies); await routes(blockedStorage);
    await blockedStorage.addInitScript(() => Object.defineProperty(window, 'localStorage', { get() { throw new DOMException('Storage blocked', 'SecurityError'); } }));
    const blockedPage = await blockedStorage.newPage();
    await blockedPage.goto(auth.url, { waitUntil: 'domcontentloaded' });
    await blockedPage.locator('.ra-front-menu').click();
    await blockedPage.locator('.ra-front-sheet-hide').click();
    await blockedPage.locator('#ra-front-show').click();
    check(await blockedPage.locator('#ra-front-bar').isVisible(), 'Controls work when local storage is blocked');
    await blockedStorage.close();

    const noScript = await browser.newContext({ javaScriptEnabled: false }); await noScript.addCookies(cookies); await routes(noScript);
    const noScriptPage = await noScript.newPage();
    await noScriptPage.goto(auth.url, { waitUntil: 'domcontentloaded' });
    check(await noScriptPage.locator('#wpadminbar').isVisible() && await noScriptPage.locator('#ra-front-bar').count() === 0, 'Without JavaScript the native toolbar is shown unchanged');
    await noScript.close();
    console.log(`Success: ${checks} frontend toolbar browser checks passed.${process.env.ADMINLUME_ASSET_OVERRIDE === '1' ? ' Checkout CSS/JS override enabled; installed PHP is not replaced.' : ''}`);
  } finally {
    if (browser) await browser.close();
    wp(`WP_Session_Tokens::get_instance(${auth.id})->destroy('${auth.token}');`);
  }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
