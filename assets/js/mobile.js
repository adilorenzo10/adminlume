/*
 * Adminlume phone layout (≤782px). It only rearranges native controls:
 * - a bottom navigation bar whose buttons open the shared command palette,
 *   sheets built from the toolbar's own links, and a full-screen menu built
 *   from the native admin menu and toolbar (the top bar is hidden on phones);
 * - admin notices folded behind one disclosure button;
 * - card lists for post types, list-row summaries and a Dashboard summary.
 * In the block editor only the bar, its sheets and the menu apply.
 * Everything is undone when the viewport returns to the desktop layout.
 */
(() => {
  const start = () => {
    const body = document.body;
    if (!body.classList.contains('rounded-admin')) return;
    // The block editor gets the bar, sheets and menu; its Search opens WordPress's command palette.
    const editor = body.classList.contains('block-editor-page');
    const toolbar = document.getElementById('wpadminbar');
    if (!toolbar) return;

    const strings = Object.assign({
      nav: 'Quick navigation',
      dashboard: 'Dashboard',
      dashboardUrl: '',
      create: 'Create',
      search: 'Search',
      notifications: 'Notifications',
      noNotifications: 'No notifications',
      menu: 'Menu',
      close: 'Close',
      site: 'Site',
      visitSite: 'Visit site',
      otherTools: 'From other plugins',
      account: 'Account',
      notices: '%d notices',
      noticesOne: '1 notice',
      showNotices: 'Show',
      hideNotices: 'Hide',
      rowActions: 'Actions for %s',
      select: 'Select',
      selectAll: 'Select all',
      done: 'Done',
      filters: 'Filters'
    }, window.roundedAdminMobile || {});
    const phone = matchMedia('(max-width: 782px)');
    const byId = id => document.getElementById(`wp-admin-bar-${id}`);

    const element = (tag, attributes = {}, text = '') => {
      const node = document.createElement(tag);
      for (const [name, value] of Object.entries(attributes)) node.setAttribute(name, value);
      if (text) node.textContent = text;
      return node;
    };
    const plainText = node => {
      if (!node) return '';
      const copy = node.cloneNode(true);
      copy.querySelectorAll('.ab-label[aria-hidden="true"], .count, .awaiting-mod, .update-count, .wp-admin-bar-arrow').forEach(child => child.remove());
      return copy.textContent.replace(/\s+/g, ' ').trim();
    };

    /* Sheets: a modal list of links anchored above the bottom bar. */
    let openSheet = null;
    const sheet = (key, title) => {
      const root = element('div', { class: 'ra-sheet', hidden: '' });
      const backdrop = element('div', { class: 'ra-sheet-backdrop' });
      const panel = element('div', { class: 'ra-sheet-panel', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': `ra-sheet-${key}-title`, id: `ra-sheet-${key}` });
      const header = element('div', { class: 'ra-sheet-header' });
      const heading = element('h2', { id: `ra-sheet-${key}-title`, class: 'ra-sheet-title' }, title);
      const close = element('button', { type: 'button', class: 'ra-sheet-close', 'aria-label': strings.close });
      const list = element('ul', { class: 'ra-sheet-list' });
      header.append(heading, close);
      panel.append(header, list);
      root.append(backdrop, panel);
      body.append(root);
      let opener = null;
      const api = {
        list,
        root,
        open(button) {
          if (openSheet && openSheet !== api) openSheet.close(false);
          opener = button;
          root.hidden = false;
          button?.setAttribute('aria-expanded', 'true');
          openSheet = api;
          (list.querySelector('a, button') || close).focus();
        },
        close(restore = true) {
          if (root.hidden) return;
          root.hidden = true;
          opener?.setAttribute('aria-expanded', 'false');
          if (openSheet === api) openSheet = null;
          if (restore) opener?.focus();
        }
      };
      backdrop.addEventListener('click', () => api.close());
      close.addEventListener('click', () => api.close());
      panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          event.preventDefault();
          api.close();
        } else if (event.key === 'Tab') {
          // Keep focus inside the modal sheet.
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
    const sheetLink = (href, label, detail = '') => {
      const item = element('li');
      const link = element('a', { href, class: 'ra-sheet-link' });
      link.append(element('span', { class: 'ra-sheet-label' }, label));
      if (detail) link.append(element('span', { class: 'ra-sheet-detail' }, detail));
      item.append(link);
      return item;
    };

    /* Bottom bar. */
    const bar = element('nav', { class: 'ra-mobile-bar', 'aria-label': strings.nav });
    const list = element('ul', { class: 'ra-mobile-list' });
    const item = (kind, label, attributes = {}, tag = 'button') => {
      const li = element('li');
      const control = element(tag, Object.assign(tag === 'button' ? { type: 'button' } : {}, attributes, { class: `ra-mobile-item ra-mobile-${kind}` }));
      control.append(element('span', { class: 'ra-mobile-icon', 'aria-hidden': 'true' }), element('span', { class: 'ra-mobile-label' }, label));
      li.append(control);
      list.append(li);
      return control;
    };

    if (strings.dashboardUrl) {
      const home = item('dashboard', strings.dashboard, { href: strings.dashboardUrl }, 'a');
      if (body.classList.contains('index-php')) home.setAttribute('aria-current', 'page');
    }

    // Create: the native "New" submenu.
    const createLinks = [...document.querySelectorAll('#wp-admin-bar-new-content .ab-submenu a.ab-item')].filter(link => link.getAttribute('href'));
    if (createLinks.length) {
      const createSheet = sheet('create', strings.create);
      for (const link of createLinks) createSheet.list.append(sheetLink(link.href, plainText(link)));
      const button = item('create', strings.create, { 'aria-haspopup': 'dialog', 'aria-expanded': 'false', 'aria-controls': 'ra-sheet-create' });
      button.addEventListener('click', () => createSheet.open(button));
    }

    // Search: the shared command palette, which topbar.js may create after this
    // script has built the bar, so it is looked up on click.
    if (document.getElementById('wp-admin-bar-adminlume-search') || window.adminlumeAdminPalette) {
      const button = item('search', strings.search, { 'aria-haspopup': 'dialog' });
      button.addEventListener('click', () => {
        // iOS does not focus tapped buttons; focus it so closing the palette returns here.
        button.focus({ preventScroll: true });
        if (editor) window.wp?.data?.dispatch?.('core/commands')?.open?.();
        else window.adminlumeAdminPalette?.open();
      });
    }

    // Notifications: native update and comment nodes.
    const notificationLinks = ['updates', 'comments']
      .map(id => byId(id)?.querySelector(':scope > a.ab-item'))
      .filter(link => link?.getAttribute('href'));
    const total = Number.parseInt(byId('adminlume-notifications')?.querySelector('.ra-count')?.textContent.replace(/\D/g, '') || '0', 10);
    const footer = byId('adminlume-notifications-footer')?.querySelector('a.ab-item');
    if (notificationLinks.length || footer) {
      const noticeSheet = sheet('notifications', strings.notifications);
      let listed = 0;
      for (const link of notificationLinks) {
        // Native nodes pair a visible count with a screen-reader sentence ("2 updates available").
        const count = Number.parseInt(link.querySelector('.ab-label')?.textContent.replace(/\D/g, '') || '0', 10);
        if (!count) continue;
        const sentence = link.querySelector('.screen-reader-text')?.textContent.trim() || plainText(link);
        const label = sentence.replace(/^\s*[\d.,]+\s*:?\s*/, '');
        noticeSheet.list.append(sheetLink(link.href, label.charAt(0).toLocaleUpperCase() + label.slice(1), String(count)));
        listed++;
      }
      if (!listed) noticeSheet.list.append(element('li', { class: 'ra-sheet-empty' }, strings.noNotifications));
      if (footer && !notificationLinks.some(link => link.href === footer.href)) noticeSheet.list.append(sheetLink(footer.href, plainText(footer)));
      const button = item('notifications', strings.notifications, { 'aria-haspopup': 'dialog', 'aria-expanded': 'false', 'aria-controls': 'ra-sheet-notifications' });
      if (total > 0) {
        button.append(element('span', { class: 'ra-mobile-badge', 'aria-hidden': 'true' }, total > 99 ? '99+' : String(total)));
        const label = byId('adminlume-notifications')?.querySelector('.screen-reader-text')?.textContent.trim();
        if (label) button.setAttribute('aria-label', label);
      }
      button.addEventListener('click', () => noticeSheet.open(button));
    }

    /*
     * Menu: a full-screen navigation panel built from the native admin menu
     * (same order, labels, counts and permissions), followed by site links,
     * toolbar nodes from other plugins and the account links. The native top
     * bar is hidden on phones, so everything it offered is reachable here.
     */
    const menuPanel = buildMenu();
    if (menuPanel) {
      const menuButton = item('menu', strings.menu, { 'aria-haspopup': 'dialog', 'aria-expanded': 'false', 'aria-controls': 'ra-menu' });
      menuButton.addEventListener('click', () => (menuPanel.root.hidden ? menuPanel.open(menuButton) : menuPanel.close()));
    }

    bar.append(list);
    body.append(bar);

    function buildMenu() {
      const adminMenu = document.getElementById('adminmenu');
      if (!adminMenu) return null;
      const countOf = node => {
        const badge = node?.querySelector('.awaiting-mod, .update-plugins, .menu-counter');
        if (!badge || /\bcount-0\b/.test(badge.className)) return '';
        const copy = badge.cloneNode(true);
        copy.querySelectorAll('.screen-reader-text').forEach(child => child.remove());
        const value = copy.textContent.match(/\d[\d.,]*\+?/)?.[0] || '';
        return value && value !== '0' ? value : '';
      };
      // Toolbar labels often pair text with an icon and a numeric badge.
      const toolbarLabel = node => {
        const copy = node.cloneNode(true);
        copy.querySelectorAll('.screen-reader-text, .ab-icon, img, svg').forEach(child => child.remove());
        copy.querySelectorAll('*').forEach(child => {
          if (/^\s*\d+\+?\s*$/.test(child.textContent)) child.remove();
        });
        const text = copy.textContent.replace(/\s+/g, ' ').trim();
        return text && !/^\d+\+?$/.test(text) ? text : (node.querySelector('.screen-reader-text')?.textContent.trim() || node.getAttribute('title') || '');
      };
      const labelOf = node => {
        const copy = node.cloneNode(true);
        copy.querySelectorAll('.awaiting-mod, .update-plugins, .menu-counter, .screen-reader-text, .ab-icon, .ab-label[aria-hidden="true"], .count, .wp-admin-bar-arrow').forEach(child => child.remove());
        return copy.textContent.replace(/\s+/g, ' ').trim();
      };

      const root = element('div', { class: 'ra-menu', hidden: '' });
      const panel = element('div', { class: 'ra-menu-panel', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'ra-menu-title', id: 'ra-menu' });
      const header = element('div', { class: 'ra-menu-header' });
      const siteNode = byId('adminlume-site')?.querySelector(':scope > a') || byId('site-name')?.querySelector(':scope > a');
      const titleWrap = element('div', { class: 'ra-menu-heading' });
      titleWrap.append(element('h2', { id: 'ra-menu-title', class: 'ra-menu-title' }, siteNode ? labelOf(siteNode) : strings.menu));
      const environment = byId('adminlume-environment');
      if (environment && labelOf(environment)) titleWrap.append(element('span', { class: 'ra-menu-env' }, labelOf(environment)));
      const close = element('button', { type: 'button', class: 'ra-menu-close', 'aria-label': strings.close });
      header.append(titleWrap, close);
      const scroller = element('div', { class: 'ra-menu-body' });
      panel.append(header, scroller);
      root.append(panel);

      const group = (heading = '') => {
        const section = element('section', { class: 'ra-menu-group' });
        if (heading) section.append(element('h3', { class: 'ra-menu-group-title' }, heading));
        const ul = element('ul', { class: 'ra-menu-list' });
        section.append(ul);
        scroller.append(section);
        return ul;
      };
      const row = (tag, attributes, label, { icon = null, count = '', current = false } = {}) => {
        const control = element(tag, Object.assign(tag === 'button' ? { type: 'button' } : {}, attributes));
        control.classList.add('ra-menu-row');
        if (icon) control.append(icon);
        control.append(element('span', { class: 'ra-menu-label' }, label));
        if (count) control.append(element('span', { class: 'ra-menu-count' }, count));
        if (current) control.setAttribute('aria-current', 'page');
        return control;
      };
      // Links without a real address rely on their own click handlers, so the row clicks the original instead.
      const scripted = link => /^\s*(#|javascript:)/i.test(link.getAttribute('href') || '');
      const linkRow = (link, label, options = {}) => {
        if (link.source && scripted(link.source)) {
          const button = row('button', { class: 'ra-menu-link' }, label, options);
          button.addEventListener('click', () => { menuApi.close(false); link.source.click(); });
          return button;
        }
        const anchor = row('a', { href: link.href, class: 'ra-menu-link' }, label, options);
        if (link.source?.target) anchor.target = link.source.target;
        if (link.source?.rel) anchor.rel = link.source.rel;
        return anchor;
      };
      let sectionId = 0;
      // A row that expands a list of links in place (one level, like the native menu).
      const section = (target, label, links, { icon = null, count = '', open = false } = {}) => {
        const li = element('li', { class: 'ra-menu-item' });
        const id = `ra-menu-section-${++sectionId}`;
        const button = row('button', { class: 'ra-menu-toggle', 'aria-expanded': open ? 'true' : 'false', 'aria-controls': id }, label, { icon, count });
        button.append(element('span', { class: 'ra-menu-chevron', 'aria-hidden': 'true' }));
        const sub = element('ul', { class: 'ra-menu-sub', id });
        sub.hidden = !open;
        for (const link of links) {
          const subItem = element('li');
          subItem.append(linkRow(link, link.label, { count: link.count, current: link.current }));
          sub.append(subItem);
        }
        button.addEventListener('click', () => {
          const expanded = button.getAttribute('aria-expanded') !== 'true';
          button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
          sub.hidden = !expanded;
        });
        li.append(button, sub);
        target.append(li);
        if (open) li.classList.add('ra-menu-current');
        return li;
      };
      const linkItem = (target, link, label, options = {}) => {
        const li = element('li', { class: 'ra-menu-item' });
        li.append(linkRow(link, label, options));
        target.append(li);
        return li;
      };
      const iconFor = menuItem => {
        const source = menuItem.querySelector(':scope > a .wp-menu-image');
        const icon = element('span', { class: 'ra-menu-icon', 'aria-hidden': 'true' });
        if (!source) return icon;
        const copy = source.cloneNode(true);
        copy.removeAttribute('aria-hidden');
        copy.querySelectorAll('[id]').forEach(node => node.removeAttribute('id'));
        icon.append(copy);
        if (source.classList.contains('svg')) icon.classList.add('ra-menu-icon-svg');
        return icon;
      };

      // Native admin menu.
      const nav = group();
      for (const menuItem of adminMenu.querySelectorAll(':scope > li.menu-top')) {
        const anchor = menuItem.querySelector(':scope > a');
        if (!anchor || menuItem.matches('.hidden, [hidden]')) continue;
        const name = menuItem.querySelector('.wp-menu-name');
        const label = name ? labelOf(name) : labelOf(anchor);
        if (!label) continue;
        const current = menuItem.matches('.wp-has-current-submenu, .current, .wp-menu-open') || anchor.classList.contains('current');
        const subLinks = [...menuItem.querySelectorAll(':scope > .wp-submenu > li:not(.wp-submenu-head) > a')]
          .filter(link => link.getAttribute('href'))
          .map(link => ({ href: link.href, label: labelOf(link), count: countOf(link), current: link.parentElement.classList.contains('current') || link.classList.contains('current') }))
          .filter(link => link.label);
        if (subLinks.length) {
          section(nav, label, subLinks, { icon: iconFor(menuItem), count: countOf(name || anchor), open: current });
        } else {
          linkItem(nav, anchor, label, { icon: iconFor(menuItem), count: countOf(name || anchor), current });
        }
      }

      // Site: the public site and the page's own "View" link, if any.
      const siteLinks = [];
      if (siteNode?.getAttribute('href')) siteLinks.push({ href: siteNode.href, label: strings.visitSite });
      for (const id of ['view', 'archive', 'preview']) {
        const link = byId(id)?.querySelector(':scope > a.ab-item');
        if (link?.getAttribute('href') && labelOf(link)) siteLinks.push({ href: link.href, label: labelOf(link) });
      }
      if (siteLinks.length) {
        const siteList = group(strings.site);
        for (const link of siteLinks) linkItem(siteList, link, link.label, { icon: element('span', { class: 'ra-menu-icon ra-menu-glyph ra-menu-glyph-site', 'aria-hidden': 'true' }) });
      }

      // Toolbar nodes added by other plugins (hidden with the top bar on phones).
      const ownNodes = /^wp-admin-bar-(menu-toggle|wp-logo|site-name|updates|comments|new-content|my-account|search|view|archive|preview|edit|customize|adminlume-.*)$/;
      const pluginNodes = [...toolbar.querySelectorAll('.ab-top-menu > li')].filter(node => !ownNodes.test(node.id));
      const pluginList = pluginNodes.length ? group(strings.otherTools) : null;
      for (const node of pluginNodes) {
        const top = node.querySelector(':scope > .ab-item');
        const label = top ? toolbarLabel(top) : '';
        if (!label) continue;
        const links = [...node.querySelectorAll('.ab-submenu a.ab-item')]
          .filter(link => link.getAttribute('href') && toolbarLabel(link))
          .map(link => ({ href: link.href, label: toolbarLabel(link), count: '', source: link }));
        // A parent that only opens its submenu ("#") is not an action of its own.
        const ownAction = top.getAttribute('href') && (scripted(top) ? !links.length || top.hasAttribute('onclick') : !links.some(link => link.href === top.href));
        if (ownAction) links.unshift({ href: top.href, label, count: '', source: top });
        const icon = element('span', { class: 'ra-menu-icon ra-menu-glyph ra-menu-glyph-plugin', 'aria-hidden': 'true' });
        if (links.length > 1) section(pluginList, label, links, { icon });
        else if (links.length) linkItem(pluginList, links[0], label, { icon });
      }
      if (pluginList && !pluginList.childElementCount) pluginList.parentElement.remove();

      // Account: the profile row (avatar, name, "Edit Profile"), then the other user actions.
      const accountLinks = [...document.querySelectorAll('#wp-admin-bar-user-actions > li > a.ab-item')].filter(link => link.getAttribute('href'));
      if (accountLinks.length) {
        const accountList = group(strings.account);
        for (const link of accountLinks) {
          const id = link.closest('li')?.id;
          if (id === 'wp-admin-bar-user-info') {
            const li = element('li', { class: 'ra-menu-item ra-menu-user' });
            const profile = element('a', { href: link.href, class: 'ra-menu-row ra-menu-link' });
            const avatar = link.querySelector('img.avatar');
            if (avatar) {
              const image = avatar.cloneNode(false);
              image.removeAttribute('srcset');
              image.alt = '';
              image.className = 'ra-menu-avatar';
              profile.append(image);
            }
            const text = element('span', { class: 'ra-menu-label' });
            const name = link.querySelector('.display-name:not(.edit-profile)')?.textContent.trim();
            const action = link.querySelector('.edit-profile')?.textContent.trim();
            if (name) text.append(element('span', { class: 'ra-menu-user-name' }, name));
            if (action) text.append(element('span', { class: 'ra-menu-user-action' }, action));
            if (!text.childElementCount) text.textContent = labelOf(link);
            profile.append(text);
            li.append(profile);
            accountList.append(li);
            continue;
          }
          const label = labelOf(link);
          if (!label) continue;
          const li = linkItem(accountList, { href: link.href, source: link }, label);
          if (id === 'wp-admin-bar-logout') li.classList.add('ra-menu-logout');
        }
      }

      body.append(root);
      let opener = null;
      const menuApi = {
        root,
        open(button) {
          openSheet?.close(false);
          opener = button;
          root.hidden = false;
          body.classList.add('ra-menu-open');
          button?.setAttribute('aria-expanded', 'true');
          const currentRow = scroller.querySelector('.ra-menu-current, [aria-current="page"]');
          scroller.scrollTop = 0;
          if (currentRow) scroller.scrollTop = Math.max(0, currentRow.offsetTop - 72);
          close.focus();
        },
        close(restore = true) {
          if (root.hidden) return;
          root.hidden = true;
          body.classList.remove('ra-menu-open');
          opener?.setAttribute('aria-expanded', 'false');
          if (restore) opener?.focus();
        }
      };
      close.addEventListener('click', () => menuApi.close());
      panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          event.preventDefault();
          menuApi.close();
        } else if (event.key === 'Tab') {
          const stops = [...panel.querySelectorAll('a[href], button:not([disabled])')].filter(node => node.offsetParent !== null);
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
      return menuApi;
    }

    /* Notices: fold page-level notices behind one button; success messages stay visible. */
    const noticeSelector = ':scope > :is(.notice, div.updated, div.error, .update-nag)';
    const foldable = () => [...document.querySelectorAll('#wpbody-content > .wrap, #wpbody-content')]
      .flatMap(container => [...container.querySelectorAll(noticeSelector)])
      .filter(notice => !notice.matches('.notice-success, div.updated, .inline, .hidden, [hidden]') && notice.offsetParent !== null);
    let folded = [];
    let disclosure = null;
    const fold = () => {
      if (disclosure || !phone.matches) return;
      folded = foldable();
      if (!folded.length) return;
      const count = folded.length === 1 ? strings.noticesOne : strings.notices.replace('%d', String(folded.length));
      disclosure = element('div', { class: 'ra-notice-fold' });
      const button = element('button', { type: 'button', class: 'ra-notice-toggle', 'aria-expanded': 'false' });
      const action = element('span', { class: 'ra-notice-action' }, strings.showNotices);
      button.append(element('span', { class: 'ra-notice-icon', 'aria-hidden': 'true' }), element('span', { class: 'ra-notice-count' }, count), action);
      disclosure.append(button);
      folded[0].before(disclosure);
      folded.forEach(notice => notice.classList.add('ra-notice-folded'));
      button.addEventListener('click', () => {
        const expanded = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        action.textContent = expanded ? strings.hideNotices : strings.showNotices;
        folded.forEach(notice => notice.classList.toggle('ra-notice-folded', !expanded));
      });
    };
    const unfold = () => {
      folded.forEach(notice => notice.classList.remove('ra-notice-folded'));
      folded = [];
      disclosure?.remove();
      disclosure = null;
    };

    /*
     * List tables: on phones WordPress shows only the primary column until a row
     * is expanded. Copy a few key columns (read-only) under each title so price,
     * stock, total or date are visible at a glance. Copies are hidden on wider
     * viewports and in expanded rows, where the real cells are shown.
     */
    const rowColumns = [
      { name: 'thumb', thumb: true },
      { name: 'price', clone: true },
      { name: 'is_in_stock', clone: true },
      { name: 'sku' },
      { name: 'order_total', clone: true },
      { name: 'date' },
      { name: 'role' }
    ];
    const summarizeRow = row => {
      const primary = row.querySelector(':scope > .column-primary');
      if (!primary || row.dataset.raSummarized) return;
      row.dataset.raSummarized = '1';
      const meta = element('div', { class: 'ra-row-meta' });
      for (const column of rowColumns) {
        const cell = row.querySelector(`:scope > td.column-${column.name}:not(.hidden)`);
        if (!cell) continue;
        // Products show price and stock; their publish date adds little.
        if (column.name === 'date' && row.querySelector(':scope > td.column-price')) continue;
        if (column.thumb) {
          const image = cell.querySelector('img');
          if (image) {
            const thumb = element('span', { class: 'ra-row-thumb', 'aria-hidden': 'true' });
            const copy = image.cloneNode(false);
            copy.removeAttribute('srcset');
            copy.removeAttribute('sizes');
            copy.alt = '';
            thumb.append(copy);
            primary.prepend(thumb);
            row.classList.add('ra-has-thumb');
          }
          continue;
        }
        const chip = element('span', { class: `ra-row-chip ra-row-${column.name}` });
        if (column.clone) {
          const copy = cell.cloneNode(true);
          copy.querySelectorAll('.screen-reader-text, .row-actions, button, input, script').forEach(node => node.remove());
          copy.querySelectorAll('[id]').forEach(node => node.removeAttribute('id'));
          chip.append(...copy.childNodes);
        } else if (column.name === 'date' && cell.querySelector('br')) {
          // "Published<br>date": keep only the date; drafts and scheduled posts get a state pill instead.
          const copy = cell.cloneNode(true);
          copy.querySelectorAll('.screen-reader-text, .row-actions, button').forEach(node => node.remove());
          const parts = copy.innerHTML.split(/<br\s*\/?>/i);
          const holder = element('span');
          holder.innerHTML = parts.slice(1).join(' ');
          chip.textContent = holder.textContent.replace(/\s+/g, ' ').trim();
        } else {
          // Hidden cells have no layout, so innerText would drop line breaks.
          const copy = cell.cloneNode(true);
          copy.querySelectorAll('.screen-reader-text, .row-actions, button').forEach(node => node.remove());
          copy.querySelectorAll('br').forEach(node => node.replaceWith(' · '));
          chip.textContent = copy.textContent.replace(/\s+/g, ' ').trim();
        }
        if (chip.textContent.trim() && chip.textContent.trim() !== '–') meta.append(chip);
      }
      if (!meta.childElementCount) return;
      const anchor = primary.querySelector(':scope > .row-actions, :scope > .toggle-row');
      primary.insertBefore(meta, anchor);
    };
    const listRows = table => table.querySelectorAll(':scope > tbody > tr:not(.inline-edit-row):not(.no-items)');
    let rowsSummarized = false;
    const summarizeRows = () => {
      if (rowsSummarized) return;
      rowsSummarized = true;
      for (const table of document.querySelectorAll('.wp-list-table')) listRows(table).forEach(summarizeRow);
    };

    /*
     * Post-type lists (Posts, Pages, Products, custom types) become a list of
     * cards on phones: the title link covers the whole card, a "More" button
     * opens the native row actions in a sheet, filters open on demand, and
     * checkboxes appear only in selection mode. Everything stays the native
     * form, links and buttons; wider viewports never see these classes' styles.
     */
    const cardTable = document.querySelector('body.edit-php:not(.post-type-shop_order) table.wp-list-table:is(.posts, .pages)');
    let cardsReady = false;
    let actionSheet = null;
    const actionLabel = action => {
      const copy = action.cloneNode(true);
      copy.querySelectorAll('.screen-reader-text').forEach(node => node.remove());
      return copy.textContent.replace(/\s+/g, ' ').trim();
    };
    const openActions = (row, button) => {
      const title = row.querySelector('a.row-title');
      actionSheet.root.querySelector('.ra-sheet-title').textContent = title ? title.textContent.trim() : '';
      actionSheet.list.replaceChildren();
      for (const action of row.querySelectorAll(':scope > .column-primary > .row-actions > span > :is(a, button)')) {
        const label = actionLabel(action);
        if (!label) continue;
        const item = element('li');
        // Links stay links; activating either one runs the original control, so core and plugin handlers still apply.
        const control = action.tagName === 'A' && action.getAttribute('href')
          ? element('a', { href: action.href, class: 'ra-sheet-link' })
          : element('button', { type: 'button', class: 'ra-sheet-link' });
        control.append(element('span', { class: 'ra-sheet-label' }, label));
        if (action.closest('.trash, .delete') || action.matches('.submitdelete')) control.classList.add('ra-sheet-danger');
        control.addEventListener('click', event => {
          event.preventDefault();
          actionSheet.close(false);
          action.click();
        });
        item.append(control);
        actionSheet.list.append(item);
      }
      // Destructive actions (Trash, Delete permanently) go last.
      actionSheet.list.append(...actionSheet.list.querySelectorAll(':scope > li:has(.ra-sheet-danger)'));
      actionSheet.open(button);
    };
    const prepareCard = row => {
      const primary = row.querySelector(':scope > .column-primary');
      if (!primary || primary.querySelector(':scope > .ra-row-more')) return;
      summarizeRow(row);
      const title = primary.querySelector('a.row-title');
      const strong = title?.closest('strong');
      // Post states (" — Draft", " — Front Page") move from the title into the meta line as pills.
      const states = [...primary.querySelectorAll('.post-state')].map(state => state.textContent.replace(/[\s,]+$/, '').trim()).filter(Boolean);
      if (strong && title && title.parentNode === strong) {
        const extra = element('span', { class: 'ra-title-extra' });
        while (title.nextSibling) extra.append(title.nextSibling);
        if (extra.childNodes.length) strong.append(extra);
      }
      if (states.length) {
        let meta = primary.querySelector(':scope > .ra-row-meta');
        if (!meta) {
          meta = element('div', { class: 'ra-row-meta' });
          primary.insertBefore(meta, primary.querySelector(':scope > .row-actions, :scope > .toggle-row'));
        }
        meta.prepend(...states.map(state => element('span', { class: 'ra-row-state' }, state)));
      }
      if (!primary.querySelector(':scope > .row-actions > span > :is(a, button)')) return;
      const name = title ? title.textContent.trim() : '';
      const more = element('button', {
        type: 'button',
        class: 'ra-row-more',
        'aria-haspopup': 'dialog',
        'aria-expanded': 'false',
        'aria-label': strings.rowActions.replace('%s', name)
      });
      more.addEventListener('click', () => openActions(row, more));
      primary.append(more);
    };
    const buildCards = () => {
      if (cardsReady || !cardTable) return;
      cardsReady = true;
      cardTable.classList.add('ra-cards');
      actionSheet = sheet('row', '');
      listRows(cardTable).forEach(prepareCard);
      // Quick Edit replaces a row after saving; prepare the new one too.
      const tbody = cardTable.tBodies[0];
      if (tbody) {
        new MutationObserver(records => {
          for (const record of records) {
            for (const node of record.addedNodes) {
              if (node.nodeType === 1 && node.matches('tr:not(.inline-edit-row):not(.no-items)')) prepareCard(node);
            }
          }
        }).observe(tbody, { childList: true });
      }

      const form = cardTable.closest('form');
      const search = form?.querySelector('p.search-box input[type="search"]');
      search?.setAttribute('enterkeyhint', 'search');
      const top = form?.querySelector('.tablenav.top');
      if (!top) return;
      const tools = element('div', { class: 'ra-list-tools' });

      // Filters (dates, categories, product type...) are hidden by core on phones; open them on demand.
      const filters = [...top.querySelectorAll(':scope > .actions:not(.bulkactions)')].filter(group => group.querySelector('select, input:not([type="hidden"])'));
      if (filters.length) {
        const id = 'ra-list-filters';
        filters[0].id ||= id;
        const toggle = element('button', { type: 'button', class: 'button ra-list-filter', 'aria-expanded': 'false', 'aria-controls': filters[0].id }, strings.filters);
        toggle.addEventListener('click', () => {
          const open = !top.classList.contains('ra-filters-open');
          top.classList.toggle('ra-filters-open', open);
          toggle.setAttribute('aria-expanded', String(open));
          if (open) filters[0].querySelector('select, input:not([type="hidden"])')?.focus();
        });
        tools.append(toggle);
      }

      // Selection mode: checkboxes, "Select all", and the bulk-action bar.
      const boxes = () => [...cardTable.querySelectorAll(':scope > tbody > tr > .check-column input[type="checkbox"]')];
      if (boxes().length) {
        const selectButton = element('button', { type: 'button', class: 'button ra-list-select', 'aria-pressed': 'false' }, strings.select);
        const allButton = element('button', { type: 'button', class: 'button ra-list-select-all' }, strings.selectAll);
        const setSelecting = on => {
          cardTable.classList.toggle('ra-selecting', on);
          body.classList.toggle('ra-list-selecting', on);
          selectButton.textContent = on ? strings.done : strings.select;
          selectButton.setAttribute('aria-pressed', String(on));
          if (!on) {
            for (const box of boxes()) {
              if (box.checked) box.click();
            }
          }
        };
        selectButton.addEventListener('click', () => setSelecting(!cardTable.classList.contains('ra-selecting')));
        allButton.addEventListener('click', () => {
          const all = boxes();
          const target = all.some(box => !box.checked);
          for (const box of all) {
            if (box.checked !== target) box.click();
          }
        });
        // While selecting, tapping a card toggles its checkbox instead of opening it.
        cardTable.addEventListener('click', event => {
          if (!cardTable.classList.contains('ra-selecting')) return;
          const row = event.target.closest('tbody > tr');
          if (!row || event.target.closest('input, label, .ra-row-more') || row.matches('.inline-edit-row')) return;
          const box = row.querySelector(':scope > .check-column input[type="checkbox"]');
          if (!box) return;
          event.preventDefault();
          box.click();
        });
        tools.append(allButton, selectButton);
      }
      if (tools.childElementCount) top.prepend(tools);
    };

    /* Dashboard: a short list of pending work above the widgets (phones only, via CSS). */
    const summary = Array.isArray(strings.summary) ? strings.summary : [];
    const dashboardTitle = body.classList.contains('index-php') ? document.querySelector('#wpbody-content > .wrap > h1') : null;
    if (summary.length && dashboardTitle) {
      const section = element('section', { class: 'ra-summary', 'aria-labelledby': 'ra-summary-title' });
      section.append(element('h2', { id: 'ra-summary-title', class: 'ra-summary-title' }, strings.summaryTitle || ''));
      const items = element('ul', { class: 'ra-summary-list' });
      for (const entry of summary) {
        if (!entry || typeof entry.url !== 'string' || !/^https?:/i.test(entry.url)) continue;
        const li = element('li');
        const link = element('a', { href: entry.url, class: 'ra-summary-link' });
        link.append(element('span', { class: 'ra-summary-count' }, String(Number(entry.count) || 0)), element('span', { class: 'ra-summary-label' }, String(entry.label || '')));
        li.append(link);
        items.append(li);
      }
      if (items.childElementCount) {
        section.append(items);
        dashboardTitle.after(section);
      }
    }

    /*
     * html.ra-mobile scopes the phone stylesheet. An inline script in <head>
     * sets it before first paint, so the native layout never flashes; this
     * keeps it in sync when the viewport changes. Notices stay hidden until
     * they are folded (html.ra-notices-ready).
     */
    const root = document.documentElement;
    let noticesReady = false;
    const sync = () => {
      root.classList.toggle('ra-mobile', phone.matches);
      if (phone.matches) {
        buildCards();
        summarizeRows();
        if (noticesReady) fold();
      } else {
        unfold();
        openSheet?.close(false);
        menuPanel?.close(false);
      }
    };
    const foldNotices = () => {
      noticesReady = true;
      // Reveal first: fold() measures which notices are visible. No paint
      // happens between these synchronous steps.
      root.classList.add('ra-notices-ready');
      if (phone.matches) fold();
    };
    phone.addEventListener('change', sync);
    sync();
    // Tells the head script that the bar is in place, so the native toolbar may stay hidden.
    root.classList.add('ra-mobile-ready');
    // Core's common.js relocates notices on jQuery ready; fold after it.
    if (window.jQuery) window.jQuery(() => setTimeout(foldNotices));
    else foldNotices();
  };
  // Footer script: the page above is already parsed, so build the bar now
  // instead of waiting for DOMContentLoaded.
  if (document.body && document.getElementById('wpwrap')) start();
  else if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
  else start();
})();
