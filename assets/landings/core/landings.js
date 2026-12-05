/**
 * Landings — shared front-end for every landing (vanilla JS, no dependencies).
 * Config: window.lndConfig (Registry::assets). API for the landing's own JS: window.LND.
 *
 * Markup contract (any design):
 *   <form data-lnd-form="quiz" data-required="name,company,phone,messenger"> … </form>
 *   wrapper of a field   [data-lnd-field]          → .is-invalid
 *   hint under a field   [data-hint-for="phone"]
 *   phone input          [data-lnd-phone]          (any country; +380 XX XXX XX XX by default)
 *   select / date        [data-lnd-value]          (wrapper gets .has-value)
 *   file input           [data-lnd-file] + [data-lnd-file-name data-default="…"]
 *   submit button        [data-lnd-submit]         (.is-busy while sending)
 *   form error           [data-lnd-error]
 *   honeypot             <input name="website">
 *   modal                [data-lnd-modal="catalog"] (hidden), open: [data-lnd-popup="catalog" data-trigger="hero"],
 *                        close: [data-lnd-close]; auto pop-up — lndConfig.popup
 *
 * dataLayer: generate_lead {form, landing, event_id}, click_phone, click_email, click_messenger {messenger},
 *            catalog_download ([data-lnd-download]), {modal}_popup_open {trigger} (modal with data-track-open).
 */
(function () {
  'use strict';

  var cfg = window.lndConfig || {};
  var doc = document;
  var LS_LEAD = 'lnd_lead_sent_' + (cfg.landing || '');
  var SS_POPUP = 'lnd_popup_' + (cfg.landing || '');
  var initTime = Date.now();
  var hints = cfg.hints || {};

  function qs(sel, root) { return (root || doc).querySelector(sel); }
  function qsa(sel, root) { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); }
  function isMobile() { return window.matchMedia('(max-width: 767px)').matches; }

  function store(type, key, val) {
    try {
      var s = type === 'local' ? window.localStorage : window.sessionStorage;
      if (val === undefined) { return s.getItem(key); }
      s.setItem(key, val);
    } catch (e) { /* private mode */ }
    return null;
  }

  /* ------------------------------------------------------------------ analytics */

  function track(event, params) {
    window.dataLayer = window.dataLayer || [];
    var payload = { event: event };
    if (params) { for (var k in params) { if (Object.prototype.hasOwnProperty.call(params, k)) { payload[k] = params[k]; } } }
    window.dataLayer.push(payload);
  }

  function uuid() {
    if (window.crypto && window.crypto.randomUUID) { return window.crypto.randomUUID(); }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      var r = Math.random() * 16 | 0;
      return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
    });
  }

  // contacts on the whole page (header, blocks, floating button, footer)
  doc.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) { return; }
    var href = a.getAttribute('href') || '';
    var kind = a.getAttribute('data-lnd-click');
    var messenger = a.getAttribute('data-messenger');
    if (!kind) {
      if (/^tel:/i.test(href)) { kind = 'phone'; }
      else if (/^mailto:/i.test(href)) { kind = 'email'; }
      else if (/^tg:|t\.me\//i.test(href)) { kind = 'messenger'; messenger = 'telegram'; }
      else if (/^viber:/i.test(href)) { kind = 'messenger'; messenger = 'viber'; }
      else if (/wa\.me\/|whatsapp/i.test(href)) { kind = 'messenger'; messenger = 'whatsapp'; }
    }
    if (kind === 'phone') { track('click_phone'); }
    else if (kind === 'email') { track('click_email'); }
    else if (kind === 'messenger') { track('click_messenger', { messenger: messenger || '' }); }
    if (a.hasAttribute('data-lnd-download')) { track('catalog_download'); }
  });

  /* ------------------------------------------------------------------ fields */

  function fieldOf(el) { return el && el.closest ? (el.closest('[data-lnd-field]') || null) : null; }

  /*
   * Phone: any country. Ukrainian numbers are the default (+380 prefilled, «0XX…» / «80XX…» → +380) and get
   * the mask +380 XX XXX XX XX; any other code after «+» (or «00») is kept as typed: + and up to 15 digits (E.164).
   */
  function phoneDigits(v) {
    var raw = String(v || '').trim();
    // «+» typed after the prefilled «+380 » (or anywhere later) starts a new number: «+380 +48 512…» → «+48 512…»
    if (raw.lastIndexOf('+') > 0) { raw = raw.slice(raw.lastIndexOf('+')); }
    var d = raw.replace(/\D/g, '');
    var plus = raw.charAt(0) === '+';
    if (!plus && d.indexOf('00') === 0) { d = d.slice(2); plus = true; }            // 0048… → +48…
    if (!plus) {
      if (d.charAt(0) === '0') { d = '38' + d; }                                   // 0XX… → 380XX…
      else if (d.indexOf('80') === 0 && d.length >= 11) { d = '3' + d; }           // 80XX… → 380XX…
    }
    return d;
  }

  function phoneFormat(v, focused) {
    var d = phoneDigits(v);
    if (!d) { return focused ? '+' : ''; }
    if (d.indexOf('380') === 0) {
      var n = d.slice(3, 12), out = '+380';
      if (n.length) { out += ' ' + n.slice(0, 2); }
      if (n.length > 2) { out += ' ' + n.slice(2, 5); }
      if (n.length > 5) { out += ' ' + n.slice(5, 7); }
      if (n.length > 7) { out += ' ' + n.slice(7, 9); }
      return out;
    }
    return '+' + d.slice(0, 15);
  }

  function phoneMask(input) {
    function format() {
      var pos = input.selectionStart === input.value.length;
      input.value = phoneFormat(input.value, doc.activeElement === input);
      if (pos) { input.setSelectionRange(input.value.length, input.value.length); }
    }
    input.addEventListener('focus', function () { if (!input.value) { input.value = '+380 '; } });
    input.addEventListener('blur', function () {
      if (phoneDigits(input.value).length <= 3) { input.value = ''; } else { input.value = phoneFormat(input.value, false); }
    });
    input.addEventListener('input', format);
  }

  // +380 + 9 digits; other countries: 8–15 digits incl. the country code (E.164), no leading 0
  function phoneValid(v) {
    var d = phoneDigits(v);
    return d.indexOf('380') === 0 ? /^380\d{9}$/.test(d) : /^[1-9]\d{7,14}$/.test(d);
  }

  qsa('[data-lnd-phone]').forEach(phoneMask);

  qsa('[data-lnd-value]').forEach(function (el) {
    function upd() { var f = fieldOf(el); if (f) { f.classList.toggle('has-value', !!el.value); } }
    el.addEventListener('change', upd);
    el.addEventListener('input', upd);
    upd();
  });

  qsa('[data-lnd-file]').forEach(function (input) {
    input.addEventListener('change', function () {
      var wrap = input.parentNode;
      var label = qs('[data-lnd-file-name]', wrap);
      var f = input.files && input.files[0];
      if (f && f.size > 15 * 1024 * 1024) {
        hint(input.form, input.name, 'Файл завеликий (до 15 МБ).');
        input.value = '';
        f = null;
      } else {
        hint(input.form, input.name, '');
      }
      wrap.classList.toggle('has-file', !!f);
      if (label) { label.textContent = f ? f.name : label.getAttribute('data-default'); }
    });
  });

  function hint(form, name, text) {
    if (!form) { return; }
    var h = qs('[data-hint-for="' + name + '"]', form);
    if (h) { h.textContent = text || ''; }
    var input = form.elements[name];
    var field = input && !input.length ? fieldOf(input) : null;
    if (field) { field.classList.toggle('is-invalid', !!text); }
  }

  function value(form, name) {
    var el = form.elements[name];
    if (!el) { return ''; }
    return String(el.value || '').trim();   // RadioNodeList.value works for radio groups
  }

  var CHOOSE = ['reason', 'qty', 'budget'];

  /** Validates fields of a form; hints are shown when `show`. Returns true if everything is fine. */
  function validate(form, names, show) {
    var ok = true;
    (names || []).forEach(function (n) {
      var v = value(form, n);
      var msg = '';
      if (!v) {
        msg = n === 'messenger' ? hints.messenger : (CHOOSE.indexOf(n) !== -1 || (form.elements[n] && form.elements[n].length && !form.elements[n].tagName) ? (hints.choose || hints.required) : hints.required);
      } else if (n === 'phone' && !phoneValid(v)) {
        msg = hints.phone;
      }
      if (msg) { ok = false; }
      if (show || !msg) { hint(form, n, msg); }
    });
    return ok;
  }

  function required(form) {
    return (form.getAttribute('data-required') || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
  }

  /* ------------------------------------------------------------------ submit */

  function utmFromCookie() {
    var m = doc.cookie.match(/(?:^|;\s*)lnd_utm=([^;]+)/);
    if (!m) { return {}; }
    try { return JSON.parse(decodeURIComponent(m[1])) || {}; } catch (e) { return {}; }
  }

  function leadSent() { return store('local', LS_LEAD) === '1'; }

  function conversion(form, eventId) {
    track('generate_lead', { form: form, landing: cfg.landing || '', event_id: eventId });
    if (typeof window.fbq === 'function') {
      window.fbq('track', 'Lead', { content_name: (cfg.landing || '') + ':' + form }, { eventID: eventId });
    }
    if (cfg.adsSendTo && typeof window.gtag === 'function') {
      window.gtag('event', 'conversion', { send_to: cfg.adsSendTo, transaction_id: eventId });
    }
  }

  qsa('[data-lnd-form]').forEach(function (form) {
    var type = form.getAttribute('data-lnd-form');
    var busy = false;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (busy) { return; }
      var err = qs('[data-lnd-error]', form);
      if (err) { err.hidden = true; }
      if (!validate(form, required(form), true)) {
        var bad = qs('.is-invalid input, .is-invalid select, .is-invalid textarea', form);
        if (bad) { bad.focus(); }
        form.dispatchEvent(new CustomEvent('lnd:invalid', { bubbles: true }));
        return;
      }
      busy = true;
      var btn = qs('[data-lnd-submit]', form);
      if (btn) { btn.classList.add('is-busy'); }

      var eventId = uuid();
      var fd = new FormData(form);
      fd.append('action', 'lnd_submit');
      fd.append('landing', cfg.landing || '');
      fd.append('form', type);
      fd.append('page_url', location.href);
      fd.append('event_id', eventId);
      fd.append('t', String(Date.now() - initTime));
      var utm = utmFromCookie();
      ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'fbclid'].forEach(function (k) {
        if (utm[k]) { fd.append(k, utm[k]); }
      });

      fetch(cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
        // tolerant to PHP notices printed before the JSON (servers with display_errors on)
        .then(function (r) { return r.text(); })
        .then(function (t) {
          var i = t.indexOf('{"success"');
          try { return JSON.parse(i > 0 ? t.slice(i) : t); } catch (ex) { return { success: false }; }
        })
        .then(function (r) {
          if (!r || !r.success) {
            var d = (r && r.data) || {};
            if (d.fields) { Object.keys(d.fields).forEach(function (n) { hint(form, n, d.fields[n]); }); }
            throw new Error(d.message || hints.error);
          }
          store('local', LS_LEAD, '1');
          conversion(type, r.data.event_id || eventId);
          // give GTM a moment to send the conversion before leaving the page
          setTimeout(function () { location.href = r.data.redirect || cfg.thanks; }, 700);
        })
        .catch(function (ex) {
          busy = false;
          if (btn) { btn.classList.remove('is-busy'); }
          if (err) { err.textContent = (ex && ex.message) || hints.error; err.hidden = false; }
        });
    });
  });

  /* ------------------------------------------------------------------ modals */

  var lastFocus = null;

  function openModal(name, trigger) {
    var m = qs('[data-lnd-modal="' + name + '"]');
    if (!m) { return; }
    qsa('[data-lnd-modal]').forEach(function (o) { o.hidden = true; });
    lastFocus = doc.activeElement;
    m.hidden = false;
    doc.documentElement.classList.add('lnd-lock');
    var f = qs('input:not([type=hidden]):not([tabindex="-1"])', m);
    setTimeout(function () { if (f && !isMobile()) { f.focus(); } }, 60);
    store('session', SS_POPUP + '_' + name, '1');
    var ev = m.getAttribute('data-track-open');
    if (ev) { track(ev, { trigger: trigger || 'button' }); }
  }

  function closeModal() {
    qsa('[data-lnd-modal]').forEach(function (m) { m.hidden = true; });
    doc.documentElement.classList.remove('lnd-lock');
    if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
  }

  doc.addEventListener('click', function (e) {
    var t = e.target.closest('[data-lnd-popup]');
    if (t) {
      e.preventDefault();
      openModal(t.getAttribute('data-lnd-popup'), t.getAttribute('data-trigger'));
      return;
    }
    if (e.target.closest('[data-lnd-close]')) { closeModal(); }
  });

  doc.addEventListener('keydown', function (e) {
    var open = qs('[data-lnd-modal]:not([hidden])');
    if (!open) { return; }
    if (e.key === 'Escape') { closeModal(); }
    if (e.key === 'Tab') {   // keep focus inside the dialog
      var f = qsa('a[href], button, input:not([type=hidden]):not([tabindex="-1"]), select, textarea', open).filter(function (x) { return x.offsetParent !== null; });
      if (!f.length) { return; }
      if (e.shiftKey && doc.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && doc.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    }
  });

  // automatic pop-up: desktop — exit-intent, mobile — timer; once per session, never after a lead
  (function () {
    var p = cfg.popup || {};
    if (!p.auto || !p.modal || !qs('[data-lnd-modal="' + p.modal + '"]') || cfg.isThanks) { return; }
    function allowed() {
      return !leadSent() && store('session', SS_POPUP + '_' + p.modal) !== '1' && !qs('[data-lnd-modal]:not([hidden])');
    }
    if (isMobile()) {
      var min = Math.max(5, +p.delayMin || 40), max = Math.max(min, +p.delayMax || 60);
      setTimeout(function () { if (allowed()) { openModal(p.modal, 'timer'); } }, (min + Math.random() * (max - min)) * 1000);
    } else if (p.exitIntent) {
      var armed = false;
      setTimeout(function () { armed = true; }, 5000);
      doc.addEventListener('mouseout', function (e) {
        if (!armed || e.relatedTarget || e.clientY > 0) { return; }
        if (allowed()) { openModal(p.modal, 'exit_intent'); }
      });
    }
  })();

  window.LND = {
    config: cfg,
    track: track,
    uuid: uuid,
    validate: validate,
    hint: hint,
    value: value,
    phoneValid: phoneValid,
    openModal: openModal,
    closeModal: closeModal,
    leadSent: leadSent,
    isMobile: isMobile
  };
})();
