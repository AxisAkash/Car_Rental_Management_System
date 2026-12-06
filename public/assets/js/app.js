/* =========================================================================
   Nordvale Drive: shared front-end behaviour.
   No inline handlers anywhere: pages describe behaviour with data- attributes
   and this file attaches the listeners, so a strict Content Security Policy works.
   ========================================================================= */
'use strict';

const Nordvale = (() => {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const baseUrl = (document.querySelector('link[rel="canonical"]')?.href || '').replace(/\/[^/]*$/, '');

  /* ----- Icons ------------------------------------------------------------ */
  const spriteUrl = document.querySelector('use[href*="icons.svg"]')?.getAttribute('href')?.split('#')[0] || '';
  function icon(name, extra = '') {
    return `<svg class="icon ${extra}" aria-hidden="true" focusable="false"><use href="${spriteUrl}#${name}"></use></svg>`;
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  /* ----- Toasts ----------------------------------------------------------- */
  function dismissToast(toast) {
    toast.classList.add('is-leaving');
    setTimeout(() => toast.remove(), 200);
  }

  /** toast('Saved', 'success') or toast('Session expired', 'error', { label: 'Log in', href: '/login' }) */
  function toast(message, type = 'success', action = null) {
    const region = document.getElementById('toast-region');
    if (!region) return;
    const el = document.createElement('div');
    el.className = `toast toast--${type}`;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    const link = action ? ` <a href="${escapeHtml(action.href)}">${escapeHtml(action.label)}</a>` : '';
    el.innerHTML = `${icon(type === 'error' ? 'alert' : type === 'info' ? 'info' : 'check-circle')}
      <div class="toast__body">${escapeHtml(message)}${link}</div>
      <button class="toast__close" type="button" data-toast-close aria-label="Dismiss">${icon('x', 'icon--sm')}</button>`;
    region.appendChild(el);
    if (!action) setTimeout(() => dismissToast(el), type === 'error' ? 8000 : 5000);
  }

  function initToasts() {
    document.addEventListener('click', (event) => {
      const close = event.target.closest('[data-toast-close]');
      if (close) dismissToast(close.closest('.toast'));
    });
    // Server-rendered flash messages: auto-dismiss successes, keep errors until closed.
    document.querySelectorAll('#toast-region .toast--success').forEach((el) => setTimeout(() => dismissToast(el), 6000));
  }

  /* ----- fetchJson -------------------------------------------------------- */
  class ApiError extends Error {
    constructor(message, status, errors = {}) {
      super(message);
      this.status = status;
      this.errors = errors;
    }
  }

  const statusMessages = {
    0: 'Network problem. Check your connection and try again.',
    401: 'Your session has expired. Please log in again.',
    403: "You don't have permission to do that.",
    404: 'That item no longer exists.',
    409: 'This was changed by someone else. Reload the page to see the latest version.',
    419: 'Your session expired. Refresh the page and try again.',
    422: 'Please check the highlighted fields.',
    429: 'Too many requests. Please wait a moment.',
    500: 'Something went wrong on our side. Please try again.',
  };

  /**
   * One way to call the JSON API: sends the CSRF token, never parses HTML as JSON
   * ("Unexpected token <"), and turns every failure into an ApiError with a readable message.
   */
  async function fetchJson(url, { method = 'POST', data = null } = {}) {
    const options = {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken },
    };
    if (data) {
      const body = data instanceof FormData ? data : new FormData();
      if (!(data instanceof FormData)) Object.entries(data).forEach(([k, v]) => body.append(k, v));
      if (!body.has('csrf_token')) body.append('csrf_token', csrfToken);
      options.body = body;
    }

    let response;
    try {
      response = await fetch(url, options);
    } catch (networkError) {
      throw new ApiError(statusMessages[0], 0);
    }

    const isJson = (response.headers.get('Content-Type') || '').includes('application/json');
    const payload = isJson ? await response.json().catch(() => null) : null;

    if (response.ok && payload) return payload;

    const status = response.ok ? 500 : response.status;
    const error = new ApiError(payload?.message || statusMessages[status] || statusMessages[500], status, payload?.errors || {});
    if (status === 401) {
      toast(error.message, 'error', { label: 'Log in', href: `${baseUrl}/login` });
      error.handled = true;
    } else if (status === 419) {
      toast(error.message, 'error', { label: 'Refresh', href: window.location.href });
      error.handled = true;
    }
    throw error;
  }

  /** Show an error toast unless fetchJson already did (401/419). */
  function reportError(error) {
    if (!error.handled) toast(error.message || statusMessages[500], 'error');
  }

  /* ----- Buttons: loading state ------------------------------------------- */
  function setBusy(button, busy) {
    if (!button) return;
    button.disabled = busy;
    button.toggleAttribute('aria-busy', busy);
    if (busy) button.setAttribute('aria-busy', 'true');
  }

  /* ----- Form errors (422) ------------------------------------------------ */
  function showFieldErrors(form, errors = {}) {
    form.querySelectorAll('[data-error-for]').forEach((slot) => {
      const name = slot.dataset.errorFor;
      const control = form.querySelector(`[name="${CSS.escape(name)}"]`);
      const message = errors[name];
      slot.innerHTML = message ? `${icon('alert', 'icon--sm')}${escapeHtml(message)}` : '';
      if (control) control.toggleAttribute('aria-invalid', Boolean(message));
      if (control && message) control.setAttribute('aria-invalid', 'true');
    });
    const first = form.querySelector('[aria-invalid="true"]');
    first?.focus();
  }

  /* ----- Confirmation dialog ---------------------------------------------- */
  /** Resolves true when the person confirms. Falls back to window.confirm without <dialog> support. */
  function confirmAction({ title = 'Are you sure?', message = '', confirmLabel = 'Confirm', danger = true } = {}) {
    const dialog = document.getElementById('confirm-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
      return Promise.resolve(window.confirm(`${title}\n\n${message}`));
    }
    dialog.querySelector('[data-dialog-title]').textContent = title;
    dialog.querySelector('[data-dialog-message]').textContent = message;
    const confirmButton = dialog.querySelector('[data-dialog-confirm]');
    confirmButton.textContent = confirmLabel;
    confirmButton.className = `btn ${danger ? 'btn--danger' : 'btn--primary'}`;
    dialog.returnValue = '';
    dialog.showModal();
    dialog.querySelector('[data-dialog-cancel]').focus();
    return new Promise((resolve) => {
      dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
    });
  }

  function confirmOptions(el) {
    return {
      title: el.dataset.confirmTitle || 'Are you sure?',
      message: el.dataset.confirm,
      confirmLabel: el.dataset.confirmLabel || 'Confirm',
      danger: el.dataset.confirmTone !== 'neutral',
    };
  }

  /** <form data-confirm="..."> asks before submitting. */
  function initConfirmForms() {
    document.addEventListener('submit', async (event) => {
      const form = event.target;
      if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === 'yes') return;
      event.preventDefault();
      if (await confirmAction(confirmOptions(form))) {
        form.dataset.confirmed = 'yes';
        form.requestSubmit(event.submitter || undefined);
      }
    }, true);
  }

  /** Every normal form submit shows a loading state, which also stops double submits. */
  function initSubmitLoading() {
    document.addEventListener('submit', (event) => {
      const form = event.target;
      if (event.defaultPrevented || form.hasAttribute('data-ajax') || form.method === 'dialog') return;
      const button = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
      if (form.dataset.submitting === 'yes') { event.preventDefault(); return; }
      form.dataset.submitting = 'yes';
      // Wait a tick so the clicked button's name/value is still sent with the form.
      setTimeout(() => setBusy(button, true), 0);
    });
    // Coming back with the browser's back button must not leave buttons spinning.
    window.addEventListener('pageshow', () => {
      document.querySelectorAll('form[data-submitting]').forEach((f) => delete f.dataset.submitting);
      document.querySelectorAll('[aria-busy="true"]').forEach((b) => setBusy(b, false));
    });
  }

  /* ----- Theme ------------------------------------------------------------ */
  function initTheme() {
    const root = document.documentElement;
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const update = () => {
      const theme = root.dataset.theme;
      const next = theme === 'dark' ? 'light' : 'dark';
      document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-label', `Colour theme: ${theme}. Switch to ${next}`);
        const label = button.querySelector('[data-theme-label]');
        if (label) label.textContent = theme === 'dark' ? 'Dark' : 'Light';
      });
    };
    const apply = (theme, save) => {
      root.dataset.theme = theme;
      if (save) {
        try { localStorage.setItem('nordvale-theme', theme); } catch (e) { /* ignore */ }
      }
      update();
      document.dispatchEvent(new CustomEvent('themechange', { detail: { theme } }));
    };
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
      button.addEventListener('click', () => apply(root.dataset.theme === 'dark' ? 'light' : 'dark', true));
    });
    // Follow the system setting until the person picks a theme themselves.
    media.addEventListener?.('change', (e) => {
      let saved = null;
      try { saved = localStorage.getItem('nordvale-theme'); } catch (err) { /* ignore */ }
      if (!saved) apply(e.matches ? 'dark' : 'light', false);
    });
    update();
  }

  /* ----- Disclosure menus (mobile nav, user menu, admin drawer) ----------- */
  function disclosure({ button, panel, openClass = null, onToggle = null }) {
    if (!button || !panel) return null;
    const isOpen = () => button.getAttribute('aria-expanded') === 'true';
    const set = (open) => {
      button.setAttribute('aria-expanded', String(open));
      if (openClass) panel.classList.toggle(openClass, open);
      else panel.hidden = !open;
      onToggle?.(open);
    };
    button.addEventListener('click', (event) => { event.stopPropagation(); set(!isOpen()); });
    document.addEventListener('click', (event) => {
      if (isOpen() && !panel.contains(event.target) && !button.contains(event.target)) set(false);
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && isOpen()) { set(false); button.focus(); }
    });
    return { set, isOpen };
  }

  function initMenus() {
    disclosure({ button: document.querySelector('[data-nav-toggle]'), panel: document.querySelector('[data-nav]'), openClass: 'is-open' });
    document.querySelectorAll('[data-menu]').forEach((menu) => {
      disclosure({ button: menu.querySelector('[data-menu-button]'), panel: menu.querySelector('[data-menu-panel]') });
    });
    const scrim = document.querySelector('[data-admin-scrim]');
    disclosure({
      button: document.querySelector('[data-admin-menu]'),
      panel: document.querySelector('[data-admin-sidebar]'),
      openClass: 'is-open',
      onToggle: (open) => { if (scrim) scrim.hidden = !open; },
    });
  }

  /* ----- Reveal on scroll ------------------------------------------------- */
  function initReveal() {
    const items = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      items.forEach((el) => el.classList.add('is-visible'));
      return;
    }
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -40px 0px' });
    items.forEach((el) => observer.observe(el));
  }

  /* ----- Dates ------------------------------------------------------------ */
  /** YYYY-MM-DD in the visitor's own time zone (toISOString() would use UTC). */
  function localDate(offsetDays = 0) {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  }

  /** <input type="date" data-min="today|tomorrow"> and data-pair-start / data-pair-end keep return after pick-up. */
  function initDateInputs() {
    document.querySelectorAll('input[type="date"][data-min]').forEach((input) => {
      input.min = localDate(input.dataset.min === 'tomorrow' ? 1 : 0);
    });
    document.querySelectorAll('[data-date-pair]').forEach((scope) => {
      const start = scope.querySelector('[data-pair-start]');
      const end = scope.querySelector('[data-pair-end]');
      if (!start || !end) return;
      const sync = () => {
        if (!start.value) return;
        const next = new Date(`${start.value}T00:00:00`);
        next.setDate(next.getDate() + 1);
        const min = `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}-${String(next.getDate()).padStart(2, '0')}`;
        end.min = min;
        if (end.value && end.value < min) end.value = min;
      };
      start.addEventListener('change', sync);
      sync();
    });
  }

  /* ----- Character counters ----------------------------------------------- */
  function initCounters() {
    document.querySelectorAll('[data-counter][maxlength]').forEach((control) => {
      const max = Number(control.getAttribute('maxlength'));
      const counter = document.createElement('span');
      counter.className = 'field__counter';
      counter.setAttribute('aria-live', 'polite');
      control.insertAdjacentElement('afterend', counter);
      const update = () => {
        const length = control.value.length;
        counter.textContent = `${length} / ${max}`;
        counter.classList.toggle('is-over', length >= max);
      };
      control.addEventListener('input', update);
      control.closest('form')?.addEventListener('reset', () => setTimeout(update, 0));
      update();
    });
  }

  /* ----- Tabs ------------------------------------------------------------- */
  /** Progressive tabs: without JavaScript every panel is visible. */
  function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach((tablist) => {
      const tabs = [...tablist.querySelectorAll('[role="tab"]')];
      const select = (tab, focus = false) => {
        tabs.forEach((t) => {
          const selected = t === tab;
          t.setAttribute('aria-selected', String(selected));
          t.tabIndex = selected ? 0 : -1;
          document.getElementById(t.getAttribute('aria-controls')).hidden = !selected;
        });
        if (focus) tab.focus();
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab.dataset.tab);
        history.replaceState(null, '', url);
      };
      tabs.forEach((tab, index) => {
        tab.addEventListener('click', (event) => { event.preventDefault(); select(tab); });
        tab.addEventListener('keydown', (event) => {
          const moves = { ArrowRight: 1, ArrowLeft: -1 };
          if (event.key in moves) {
            event.preventDefault();
            select(tabs[(index + moves[event.key] + tabs.length) % tabs.length], true);
          }
        });
      });
      select(tabs.find((t) => t.getAttribute('aria-selected') === 'true') || tabs[0]);
    });
  }

  /* ----- Password strength + matching (sign-up and password change) ------- */
  function initPasswordFields() {
    document.querySelectorAll('[data-password-meter]').forEach((meter) => {
      const input = document.getElementById(meter.dataset.passwordMeter);
      const bar = meter.querySelector('span');
      input?.addEventListener('input', () => {
        const v = input.value;
        const score = [v.length >= 8, /[A-Za-z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v) || v.length >= 12].filter(Boolean).length;
        bar.style.width = `${score * 25}%`;
        bar.dataset.level = String(score);
      });
    });
  }

  /* ----- Simple show/hide toggles: <button data-toggle aria-controls="id"> */
  function initToggles() {
    document.querySelectorAll('[data-toggle]').forEach((button) => {
      const target = document.getElementById(button.getAttribute('aria-controls'));
      button.addEventListener('click', () => {
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(open));
        target?.classList.toggle('is-open', open);
      });
    });
  }

  /* ----- Auto-submit filters (e.g. sort dropdown) ------------------------- */
  function initAutoSubmit() {
    document.querySelectorAll('[data-autosubmit]').forEach((control) => {
      control.addEventListener('change', () => control.form?.requestSubmit());
    });
    document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
  }

  document.addEventListener('DOMContentLoaded', () => {
    initToasts();
    initTheme();
    initMenus();
    initConfirmForms();
    initSubmitLoading();
    initReveal();
    initDateInputs();
    initCounters();
    initTabs();
    initPasswordFields();
    initAutoSubmit();
    initToggles();
  });

  return { fetchJson, toast, reportError, confirmAction, confirmOptions, setBusy, showFieldErrors, escapeHtml, icon, localDate };
})();
