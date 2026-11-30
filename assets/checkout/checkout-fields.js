/**
 * Кошик, контактні дані (lib/checkout-fields.php):
 * 1) коли кошик показує помилки форми, підсвічуємо й порожні «Прізвище», «E-mail» і (для «На подарунок»)
 *    «Прізвище отримувача» — усі помилки видно одразу;
 * 2) прізвища зберігаються в браузері, як інші контакти, і очищуються на сторінці «Дякуємо» (lib/thank-you.php).
 */
(function () {
  'use strict';

  var STORE = {'billing[last_name]': 'cb_checkout_last_name', 'gift[to_last_name]': 'cb_checkout_gift_last_name'};
  var lastName = document.querySelector('input[name="billing[last_name]"]');
  var giftLastName = document.querySelector('input[name="gift[to_last_name]"]');
  var email = document.querySelector('input[name="billing[email]"]');
  if (!lastName) { return; }

  function giftOn() {
    var fs = giftLastName && giftLastName.closest('fieldset');
    return !!giftLastName && !(fs && (fs.disabled || fs.hidden));
  }

  /* ---- 1. errors together with the cart's own ones ---- */

  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function mark(input, message) {
    var group = input && input.closest('.form-group');
    if (!group || group.classList.contains('has-error')) { return; } // already marked by the cart
    group.classList.add('has-error');
    var msg = document.createElement('span');
    msg.className = 'cbbf-field-error';
    msg.textContent = message;
    group.appendChild(msg);
  }

  function markMissing() {
    if (lastName.value.trim().length < 2) { mark(lastName, 'Вкажіть прізвище'); }
    if (giftOn() && giftLastName.value.trim().length < 2) { mark(giftLastName, 'Вкажіть прізвище отримувача'); }
    if (email) {
      var v = email.value.trim();
      if (!v) { mark(email, 'Вкажіть e-mail'); } else if (!EMAIL_RE.test(v)) { mark(email, 'Перевірте e-mail'); }
    }
  }

  // the cart shows its error box after its own check and after the server's answer — add ours at that moment
  var box = document.querySelector('[data-cbbf-errors]');
  if (box && window.MutationObserver) {
    new MutationObserver(function () {
      if (!box.hidden) { markMissing(); }
    }).observe(box, {attributes: true, attributeFilter: ['hidden'], childList: true});
  }

  // the mark disappears as soon as the field is filled in
  [lastName, giftLastName, email].forEach(function (input) {
    if (!input) { return; }
    input.addEventListener('input', function () {
      var group = input.closest('.form-group.has-error');
      if (!group) { return; }
      var ok = input === email ? EMAIL_RE.test(input.value.trim()) : input.value.trim().length >= 2;
      if (ok) {
        group.classList.remove('has-error');
        var m = group.querySelector('.cbbf-field-error');
        if (m) { m.remove(); }
      }
    });
  });

  /* ---- 2. remember the surnames ---- */

  [lastName, giftLastName].forEach(function (input) {
    if (!input) { return; }
    var key = STORE[input.name];
    try {
      var saved = window.localStorage.getItem(key);
      if (saved && !input.value) {
        input.value = saved;
        var g = input.closest('.form-group');
        if (g) { g.classList.add('has-value'); }
      }
    } catch (e) {}
    input.addEventListener('input', function () {
      try { window.localStorage.setItem(key, input.value.trim()); } catch (e) {}
    });
  });
})();
