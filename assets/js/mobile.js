/*
 * Adminlume phone layout (≤782px). It only rearranges native controls:
 * - a bottom navigation bar whose buttons open the native menu, the shared
 *   command palette, and sheets built from the toolbar's own links;
 * - admin notices folded behind one disclosure button;
 * - the native responsive menu gains a backdrop and swallows the tap that closes it.
 * Everything is undone when the viewport returns to the desktop layout.
 */
(() => {
  const start = () => {
    const body = document.body;
    if (!body.classList.contains('rounded-admin') || body.classList.contains('block-editor-page')) return;
    const toolbar = document.getElementById('wpadminbar');
    const toggle = document.querySelector('#wp-admin-bar-menu-toggle > a');
    const wrap = document.getElementById('wpwrap');
    if (!toolbar || !toggle || !wrap) return;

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
      notices: '%d notices',
      noticesOne: '1 notice',
      showNotices: 'Show',
      hideNotices: 'Hide'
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

    // Search: the shared command palette created by topbar.js.
    const palette = window.adminlumeAdminPalette;
    if (palette) {
      const button = item('search', strings.search, { 'aria-haspopup': 'dialog' });
      button.addEventListener('click', () => palette.open());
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

    // Menu: the native responsive menu toggle (hidden in the top bar).
    const menuButton = item('menu', strings.menu, { 'aria-expanded': 'false', 'aria-controls': 'adminmenuwrap' });
    menuButton.addEventListener('click', event => {
      // Core closes the menu on any document click outside its own toggle.
      event.stopPropagation();
      openSheet?.close(false);
      toggle.click();
    });
    new MutationObserver(() => {
      menuButton.setAttribute('aria-expanded', wrap.classList.contains('wp-responsive-open') ? 'true' : 'false');
    }).observe(wrap, { attributes: true, attributeFilter: ['class'] });

    bar.append(list);
    body.append(bar);

    // Core returns focus to its toggle after Escape; that toggle is hidden here.
    document.addEventListener('keyup', event => {
      if (event.key === 'Escape' && phone.matches) {
        setTimeout(() => {
          if (document.activeElement === toggle) menuButton.focus();
        }, 20);
      }
    });

    // A tap on the dimmed page only closes the menu instead of also activating what is under it.
    document.addEventListener('click', event => {
      if (!phone.matches || !wrap.classList.contains('wp-responsive-open')) return;
      const target = event.target;
      if (!(target instanceof Element) || target.closest('#adminmenuwrap, #wpadminbar, .ra-mobile-bar')) return;
      event.preventDefault();
      event.stopPropagation();
      toggle.click();
    }, true);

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
    let rowsSummarized = false;
    const summarizeRows = () => {
      if (rowsSummarized) return;
      rowsSummarized = true;
      for (const row of document.querySelectorAll('.wp-list-table > tbody > tr:not(.inline-edit-row):not(.no-items)')) {
        const primary = row.querySelector(':scope > .column-primary');
        if (!primary || primary.querySelector('.ra-row-meta')) continue;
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
          } else {
            // Hidden cells have no layout, so innerText would drop line breaks.
            const copy = cell.cloneNode(true);
            copy.querySelectorAll('.screen-reader-text, .row-actions, button').forEach(node => node.remove());
            copy.querySelectorAll('br').forEach(node => node.replaceWith(' · '));
            chip.textContent = copy.textContent.replace(/\s+/g, ' ').trim();
          }
          if (chip.textContent.trim() && chip.textContent.trim() !== '–') meta.append(chip);
        }
        if (!meta.childElementCount) continue;
        const anchor = primary.querySelector(':scope > .row-actions, :scope > .toggle-row');
        primary.insertBefore(meta, anchor);
      }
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

    const sync = () => {
      body.classList.toggle('ra-mobile-ready', phone.matches);
      if (phone.matches) {
        fold();
        summarizeRows();
      } else {
        unfold();
        openSheet?.close(false);
      }
    };
    phone.addEventListener('change', sync);
    // Core's common.js relocates notices on jQuery ready; fold after it.
    if (window.jQuery) window.jQuery(() => setTimeout(sync));
    else sync();
    body.classList.toggle('ra-mobile-ready', phone.matches);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
  else start();
})();
