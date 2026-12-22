/*
 * Adminlume front-end bar: a floating bottom bar with the same look and
 * behaviour as the phone bar in wp-admin. It reads links from the native
 * toolbar (which stays in the page, hidden) instead of restyling its markup,
 * so changes to core toolbar markup cannot break the layout. Without
 * JavaScript the native toolbar is shown unchanged.
 */
(() => {
  const init = () => {
    const body = document.body;
    const native = document.getElementById('wpadminbar');
    if (!native || !body.classList.contains('nzm-frontend-toolbar') || document.getElementById('ra-front-bar')) return;

    const strings = Object.assign({
      nav: 'Admin toolbar',
      dashboard: 'Dashboard',
      edit: 'Edit',
      create: 'Create',
      search: 'Search',
      menu: 'Menu',
      close: 'Close',
      site: 'Site',
      notifications: 'Notifications',
      otherTools: 'From other plugins',
      account: 'Account',
      hide: 'Hide admin toolbar',
      show: 'Show admin toolbar'
    }, window.roundedAdminDock || {});
    const dock = window.roundedAdminDock || {};
    const byId = id => document.getElementById(`wp-admin-bar-${id}`);
    const topLink = node => node?.querySelector(':scope > a.ab-item[href]') || null;
    const subLinks = node => (node ? [...node.querySelectorAll('.ab-submenu a.ab-item[href]')] : []);
    const shared = window.adminlumePalette;
    const usable = shared?.usable || (link => Boolean(link?.getAttribute('href')));
    const cleanText = shared?.cleanText || (node => (node?.textContent || '').replace(/\s+/g, ' ').trim());
    /*
     * Plugin nodes put counters and badges inside their labels and sometimes
     * keep the only words in screen-reader text: drop the counters, then fall
     * back to that text or the title.
     */
    const label = link => {
      if (!link) return '';
      const copy = link.cloneNode(true);
      copy.querySelectorAll('[class*="count"], [class*="badge"], [class*="notification"], .awaiting-mod, .update-plugins, .ab-label[aria-hidden="true"], .wp-admin-bar-arrow, svg').forEach(child => child.remove());
      const hidden = [...copy.querySelectorAll('.screen-reader-text')].map(child => child.textContent.trim()).filter(Boolean);
      copy.querySelectorAll('.screen-reader-text').forEach(child => child.remove());
      return copy.textContent.replace(/\s+/g, ' ').trim() || hidden[0] || link.getAttribute('title') || link.getAttribute('aria-label') || '';
    };
    const count = node => Number.parseInt(node?.querySelector('.ab-label')?.textContent.replace(/\D/g, '') || '0', 10);

    const element = (tag, attributes = {}, text = '') => {
      const node = document.createElement(tag);
      for (const [name, value] of Object.entries(attributes)) node.setAttribute(name, value);
      if (text) node.textContent = text;
      return node;
    };

    /* Sheets: modal lists anchored above the bar, as in wp-admin on phones. */
    let openSheet = null;
    const sheet = (key, title) => {
      const root = element('div', { class: 'ra-front-sheet', hidden: '' });
      const backdrop = element('div', { class: 'ra-front-sheet-backdrop' });
      const panel = element('div', { class: 'ra-front-sheet-panel', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': `ra-front-sheet-${key}-title`, id: `ra-front-sheet-${key}` });
      const header = element('div', { class: 'ra-front-sheet-header' });
      const heading = element('h2', { id: `ra-front-sheet-${key}-title`, class: 'ra-front-sheet-title' }, title);
      const close = element('button', { type: 'button', class: 'ra-front-sheet-close', 'aria-label': strings.close });
      const content = element('div', { class: 'ra-front-sheet-content' });
      header.append(heading, close);
      panel.append(header, content);
      root.append(backdrop, panel);
      body.append(root);
      let opener = null;
      const api = {
        content,
        list(label = '') {
          if (label) content.append(element('h3', { class: 'ra-front-sheet-section' }, label));
          const list = element('ul', { class: 'ra-front-sheet-list' });
          content.append(list);
          return list;
        },
        open(button) {
          if (openSheet && openSheet !== api) openSheet.close(false);
          opener = button;
          root.hidden = false;
          button?.setAttribute('aria-expanded', 'true');
          openSheet = api;
          body.classList.add('ra-front-sheet-open');
          (content.querySelector('a, button') || close).focus({ preventScroll: true });
        },
        close(restore = true) {
          if (root.hidden) return;
          root.hidden = true;
          opener?.setAttribute('aria-expanded', 'false');
          if (openSheet === api) openSheet = null;
          body.classList.remove('ra-front-sheet-open');
          if (restore) opener?.focus({ preventScroll: true });
        }
      };
      backdrop.addEventListener('click', () => api.close());
      close.addEventListener('click', () => api.close());
      panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          event.preventDefault();
          api.close();
        } else if (event.key === 'Tab') {
          const stops = [...panel.querySelectorAll('a[href], button:not([disabled])')];
          const first = stops[0];
          const last = stops[stops.length - 1];
          if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
          } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
          }
        }
      });
      return api;
    };

    /*
     * A row that follows a native link. Links without a real address rely on
     * their own click handlers, so the row clicks the original instead.
     */
    const row = (list, link, label, options = {}) => {
      if (!label) return null;
      const li = element('li');
      const real = link.getAttribute('href') && !/^\s*(#|javascript:)/i.test(link.getAttribute('href'));
      const control = real
        ? element('a', { href: link.href, class: 'ra-front-sheet-link' })
        : element('button', { type: 'button', class: 'ra-front-sheet-link' });
      if (real && link.target) control.target = link.target;
      if (options.sub) control.classList.add('ra-front-sheet-sub');
      if (options.danger) control.classList.add('ra-front-sheet-danger');
      control.append(element('span', { class: 'ra-front-sheet-label' }, label));
      if (options.detail) control.append(element('span', { class: 'ra-front-sheet-detail' }, options.detail));
      if (!real) control.addEventListener('click', () => { openSheet?.close(false); link.click(); });
      li.append(control);
      list.append(li);
      return control;
    };

    /* The bar. */
    const bar = element('nav', { id: 'ra-front-bar', class: 'ra-front-bar', 'aria-label': strings.nav });
    const list = element('ul', { class: 'ra-front-list' });
    const item = (kind, label, attributes = {}, tag = 'button') => {
      const li = element('li');
      const control = element(tag, Object.assign(tag === 'button' ? { type: 'button' } : {}, attributes, { class: `ra-front-item ra-front-${kind}` }));
      control.append(element('span', { class: 'ra-front-icon', 'aria-hidden': 'true' }), element('span', { class: 'ra-front-label' }, label));
      li.append(control);
      list.append(li);
      return control;
    };

    const dashboard = topLink(byId('nzm-toolbar-dashboard')) || topLink(byId('site-name'));
    if (dashboard && dashboard.href.includes('/wp-admin')) item('dashboard', strings.dashboard, { href: dashboard.href }, 'a');

    // Edit: the native edit link of the current page, with its full label for assistive technology.
    const edit = topLink(byId('edit'));
    if (edit) {
      const control = item('edit', strings.edit, { href: edit.href }, 'a');
      const full = cleanText(edit);
      if (full && full !== strings.edit) {
        control.setAttribute('aria-label', full);
        control.title = full;
      }
      if (edit.target) control.target = edit.target;
    }

    const createLinks = subLinks(byId('new-content')).filter(usable);
    if (createLinks.length) {
      const createSheet = sheet('create', strings.create);
      const target = createSheet.list();
      for (const link of createLinks) row(target, link, cleanText(link));
      const button = item('create', strings.create, { 'aria-haspopup': 'dialog', 'aria-expanded': 'false', 'aria-controls': 'ra-front-sheet-create' });
      button.addEventListener('click', () => createSheet.open(button));
    }

    let searchButton = null;
    if (shared) searchButton = item('search', strings.search, { 'aria-haspopup': 'dialog', 'aria-keyshortcuts': 'Meta+K Control+K' });

    /*
     * Menu: everything else the native toolbar offers, grouped like the phone
     * menu in wp-admin, then the account links and the hide control.
     */
    const handled = new Set(['wp-logo', 'site-name', 'search', 'edit', 'new-content', 'my-account', 'nzm-toolbar-dashboard', 'adminlume-dock-search', 'updates', 'comments', 'customize', 'woocommerce-site-visibility-badge'].map(id => `wp-admin-bar-${id}`));
    const menuSheet = sheet('menu', strings.menu);
    const siteNode = byId('site-name');
    const siteLinks = [...subLinks(siteNode), topLink(byId('customize'))].filter(link => link && usable(link));
    if (siteLinks.length) {
      const target = menuSheet.list(cleanText(topLink(siteNode)) || strings.site);
      for (const link of siteLinks) row(target, link, cleanText(link));
    }
    let total = 0;
    const alerts = ['updates', 'comments'].map(byId).filter(node => node && count(node) > 0 && usable(topLink(node)));
    if (alerts.length) {
      const target = menuSheet.list(strings.notifications);
      for (const node of alerts) {
        const link = topLink(node);
        const amount = count(node);
        total += amount;
        // Native nodes pair a visible count with a sentence for screen readers ("2 updates available").
        const sentence = link.querySelector('.screen-reader-text')?.textContent.trim() || cleanText(link) || node.id;
        const text = sentence.replace(/^\s*[\d.,]+\s*:?\s*/, '');
        row(target, link, text.charAt(0).toLocaleUpperCase() + text.slice(1), { detail: String(amount) });
      }
    }
    const others = [...native.querySelectorAll('#wp-toolbar > .ab-top-menu > li')].filter(node => !handled.has(node.id));
    let otherList = null;
    for (const node of others) {
      const top = topLink(node);
      const title = label(top) || label(node.querySelector(':scope > .ab-item'));
      const children = subLinks(node).filter(usable);
      if (!title || (!usable(top) && !children.length)) continue;
      otherList ||= menuSheet.list(strings.otherTools);
      if (!children.length) {
        row(otherList, top, title);
        continue;
      }
      // A plugin with a submenu folds it behind a disclosure, so long menus stay short.
      const li = element('li');
      const toggle = element('button', { type: 'button', class: 'ra-front-sheet-link ra-front-sheet-toggle', 'aria-expanded': 'false', 'aria-controls': `ra-front-sub-${node.id}` });
      toggle.append(element('span', { class: 'ra-front-sheet-label' }, title), element('span', { class: 'ra-front-sheet-chevron', 'aria-hidden': 'true' }));
      const nested = element('ul', { class: 'ra-front-sheet-list ra-front-sheet-nested', id: `ra-front-sub-${node.id}`, hidden: '' });
      if (usable(top) && !children.some(link => link.href === top.href)) row(nested, top, title, { sub: true });
      for (const link of children) row(nested, link, label(link), { sub: true });
      toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(expanded));
        nested.hidden = !expanded;
      });
      li.append(toggle, nested);
      otherList.append(li);
    }
    const account = byId('my-account');
    const accountLinks = [...native.querySelectorAll('#wp-admin-bar-user-actions > li:not(#wp-admin-bar-user-info) > a.ab-item[href]')];
    const info = byId('user-info');
    const name = (account || info)?.querySelector('.user-display-name')?.textContent.trim();
    const target = menuSheet.list(name || strings.account);
    const profile = topLink(info) || topLink(account);
    if (profile && !accountLinks.some(link => link.href === profile.href)) row(target, profile, info?.querySelector('.edit-profile')?.textContent.trim() || strings.account);
    for (const link of accountLinks) row(target, link, cleanText(link), { danger: link.closest('#wp-admin-bar-logout') !== null });
    const hideRow = element('li');
    const hide = element('button', { type: 'button', class: 'ra-front-sheet-link ra-front-sheet-hide' });
    hide.append(element('span', { class: 'ra-front-sheet-label' }, strings.hide));
    hideRow.append(hide);
    target.append(hideRow);

    const menuButton = item('menu', strings.menu, { 'aria-haspopup': 'dialog', 'aria-expanded': 'false', 'aria-controls': 'ra-front-sheet-menu' });
    const avatar = account?.querySelector(':scope > .ab-item img.avatar');
    if (avatar?.src) {
      // The account picture replaces the generic icon, as many apps do.
      const picture = element('img', { class: 'ra-front-avatar', src: avatar.src, alt: '', 'aria-hidden': 'true' });
      if (avatar.srcset) picture.srcset = avatar.srcset;
      menuButton.querySelector('.ra-front-icon').replaceWith(picture);
    }
    if (total > 0) menuButton.append(element('span', { class: 'ra-front-badge', 'aria-hidden': 'true' }, total > 99 ? '99+' : String(total)));
    menuButton.addEventListener('click', () => menuSheet.open(menuButton));

    bar.append(list);
    let startHidden = false;
    try {
      startHidden = Boolean(dock.storageKey) && localStorage.getItem(dock.storageKey) === 'hidden';
    } catch (_) { /* Keep the bar visible. */ }
    bar.hidden = startHidden;
    body.append(bar);

    /* Hide and show, remembered per site and user. */
    const show = element('button', { type: 'button', id: 'ra-front-show', class: 'ra-front-show', 'aria-label': strings.show, title: strings.show, 'aria-controls': 'ra-front-bar', 'aria-expanded': String(!startHidden) });
    show.hidden = !startHidden;
    body.append(show);
    const setHidden = (hidden, focus = true) => {
      openSheet?.close(false);
      bar.hidden = hidden;
      show.hidden = !hidden;
      show.setAttribute('aria-expanded', String(!hidden));
      if (focus) (hidden ? show : menuButton).focus({ preventScroll: true });
      try {
        if (dock.storageKey) localStorage.setItem(dock.storageKey, hidden ? 'hidden' : 'visible');
      } catch (_) { /* Storage may be disabled; the controls still work. */ }
    };
    hide.addEventListener('click', () => setHidden(true));
    show.addEventListener('click', () => setHidden(false));

    /* Command palette: toolbar links, the cached admin menu, and site search. */
    if (shared && searchButton) {
      const palette = Object.assign({
        title: 'Command palette',
        placeholder: 'Search screens, actions and tools…',
        results: 'Results',
        empty: 'No results for “%s”',
        count: '%d results',
        countOne: '1 result',
        create: 'Create',
        navigate: 'Go to',
        tools: 'Tools',
        site: 'Site',
        account: 'Account',
        move: 'to navigate',
        open: 'to open',
        close: 'to close',
        searchSite: 'Search the site for “%s”'
      }, dock.palette || {});
      const menu = Array.isArray(dock.adminMenu) ? dock.adminMenu : [];
      const core = new Set(['site-name', 'edit', 'customize', 'comments', 'nzm-toolbar-dashboard'].map(id => `wp-admin-bar-${id}`));
      const skip = new Set(['wp-logo', 'my-account', 'new-content', 'adminlume-dock-search', 'search', 'woocommerce-site-visibility-badge'].map(id => `wp-admin-bar-${id}`));
      const go = url => () => window.location.assign(url);
      shared.create({
        id: 'ra-dock-palette',
        strings: palette,
        order: ['create', 'site', 'navigate', 'tools', 'account'],
        trigger: searchButton,
        enabled: () => !bar.hidden,
        index: add => {
          const newLabel = cleanText(topLink(byId('new-content')));
          for (const link of createLinks) add('create', cleanText(link), newLabel, 'action', () => link.click());
          for (const node of native.querySelectorAll('#wp-toolbar > .ab-top-menu > li')) {
            if (skip.has(node.id)) continue;
            if (menu.length && node.id === 'wp-admin-bar-nzm-toolbar-dashboard') continue;
            const isCore = core.has(node.id);
            const top = topLink(node);
            const topLabel = label(top);
            if (usable(top)) add(isCore ? 'site' : 'tools', topLabel, '', node.id === 'wp-admin-bar-edit' ? 'action' : (isCore ? 'site' : 'tool'), () => top.click());
            for (const link of subLinks(node)) {
              if (usable(link)) add(isCore ? 'site' : 'tools', label(link), topLabel, isCore ? 'site' : 'tool', () => link.click(), !isCore);
            }
          }
          for (const entry of menu) {
            if (entry && entry.label && entry.url) add('navigate', entry.label, entry.parent || '', 'navigate', go(entry.url), Boolean(entry.parent));
          }
          for (const link of accountLinks) {
            if (usable(link)) add('account', cleanText(link), '', 'navigate', () => link.click());
          }
        },
        dynamic: raw => {
          if (!dock.searchUrl) return [];
          const url = new URL(dock.searchUrl, window.location.href);
          url.searchParams.set('s', raw);
          return [{ group: 'site', label: palette.searchSite.replace('%s', raw), context: '', kind: 'site', run: go(url.href), deep: false, haystack: '' }];
        }
      });
      searchButton.addEventListener('click', () => {
        // iOS does not focus tapped buttons; focus it so closing the palette returns here.
        searchButton.focus({ preventScroll: true });
        openSheet?.close(false);
      });
    }

    /*
     * At the very end of the page the bar would cover the last content (often
     * the footer). Slide it away there; scrolling up or focusing it brings it back.
     */
    let away = false;
    let frame = 0;
    const update = () => {
      frame = 0;
      const doc = document.documentElement;
      const scrollable = doc.scrollHeight - innerHeight > 120;
      const atEnd = scrollable && innerHeight + scrollY >= doc.scrollHeight - 4;
      const next = atEnd && !bar.contains(document.activeElement) && !openSheet;
      if (next !== away) {
        away = next;
        bar.classList.toggle('ra-front-away', away);
      }
    };
    window.addEventListener('scroll', () => { if (!frame) frame = requestAnimationFrame(update); }, { passive: true });
    bar.addEventListener('focusin', () => { away = false; bar.classList.remove('ra-front-away'); });

    // An optimizer may run this script after the head script gave the native toolbar back.
    document.documentElement.classList.add('ra-front', 'ra-front-ready');
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
  else init();
})();
