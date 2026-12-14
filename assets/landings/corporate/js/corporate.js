/**
 * Corporate landing «Корпоративні подарунки» — the design's own behaviour on top of the shared landings.js
 * (forms, validation, phone mask, analytics, modals, auto pop-up → window.LND).
 *
 * Here: anchor menu, quiz (4 steps), scenario cards / cases → quiz, sliders, counters, video on click,
 * floating messenger button + mobile sticky CTA.
 * dataLayer: quiz_start, quiz_step {step: 1–4}, case_cta {case_id}.
 */
(function () {
  'use strict';

  var LND = window.LND;
  if (!LND) { return; }
  var doc = document;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function qs(sel, root) { return (root || doc).querySelector(sel); }
  function qsa(sel, root) { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); }
  function isMobile() { return LND.isMobile(); }

  /* ------------------------------------------------------------- scrollbar */

  // full-bleed blocks (hero) line up with the centred header container: 100vw includes the scrollbar
  function setScrollbar() {
    doc.documentElement.style.setProperty('--cbl-sbw', (window.innerWidth - doc.documentElement.clientWidth) + 'px');
  }
  setScrollbar();
  window.addEventListener('resize', setScrollbar);
  window.addEventListener('load', setScrollbar);

  /* ------------------------------------------------------------------- FAQ */

  // one open question at a time, height animated (native <details> keeps working without JS)
  var FAQ_MS = 320;

  function faqAnimate(item, open) {
    var a = qs('.cbl-faq__a', item);
    if (item._cblAnim) { item._cblAnim.cancel(); item._cblAnim = null; }
    if (reduceMotion || !a || !a.animate) {
      item.open = open;
      return;
    }
    // border-box: height and the bottom padding go to 0 together
    var from = item.open ? a.getBoundingClientRect().height : 0;
    if (open) { item.open = true; }
    var pad = window.getComputedStyle(a).paddingBottom;
    var to = open ? a.getBoundingClientRect().height : 0;
    item.classList.toggle('is-closing', !open);
    var anim = a.animate(
      [
        { height: from + 'px', paddingBottom: open ? '0px' : pad, opacity: open ? 0 : 1 },
        { height: to + 'px', paddingBottom: open ? pad : '0px', opacity: open ? 1 : 0 }
      ],
      { duration: FAQ_MS, easing: 'cubic-bezier(.4,0,.2,1)' }
    );
    item._cblAnim = anim;
    anim.onfinish = function () {
      item._cblAnim = null;
      item.classList.remove('is-closing');
      if (!open) { item.open = false; }
    };
  }

  qsa('.cbl-faq__list').forEach(function (list) {
    var items = qsa('.cbl-faq__item', list);
    items.forEach(function (item) {
      var q = qs('summary', item);
      if (!q) { return; }
      q.addEventListener('click', function (e) {
        e.preventDefault();
        var willOpen = !item.open || item.classList.contains('is-closing');
        items.forEach(function (other) {
          if (other !== item && other.open && !other.classList.contains('is-closing')) { faqAnimate(other, false); }
        });
        faqAnimate(item, willOpen);
      });
    });
  });

  /* ------------------------------------------------------------------ anchors */

  function headerOffset() {
    var h = qs('[data-cbl-header]') || qs('header.header'); // own landing header or the site header
    return h ? Math.min(h.getBoundingClientRect().height, 140) : 0;
  }

  function scrollToId(id) {
    var el = doc.getElementById(id);
    if (!el) { return; }
    var top = el.getBoundingClientRect().top + window.pageYOffset - headerOffset() + 1;
    window.scrollTo({ top: top, behavior: reduceMotion ? 'auto' : 'smooth' });
  }

  doc.addEventListener('click', function (e) {
    var a = e.target.closest('a[href^="#"]');
    if (!a || !qs('.cbl')) { return; }
    var id = a.getAttribute('href').slice(1);
    if (!id || !doc.getElementById(id)) { return; }
    e.preventDefault();

    // scenario card → quiz with the reason chosen
    if (a.hasAttribute('data-cbl-reason')) { quizPreset({ reason: a.getAttribute('data-cbl-reason') }); }
    // case → quiz with the case id
    if (a.hasAttribute('data-cbl-case')) {
      var caseId = a.getAttribute('data-cbl-case');
      LND.track('case_cta', { case_id: caseId });
      quizPreset({ caseId: caseId });
    }
    scrollToId(id);
    if (history.replaceState) { history.replaceState(null, '', '#' + id); }
  });

  // active item of the header anchor menu
  (function () {
    var links = qsa('.cbl-header__menu a[href^="#"]');
    if (!links.length || !('IntersectionObserver' in window)) { return; }
    var map = {};
    links.forEach(function (l) { map[l.getAttribute('href').slice(1)] = l; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting && map[en.target.id]) {
          links.forEach(function (l) { l.classList.remove('is-active'); });
          map[en.target.id].classList.add('is-active');
        }
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    Object.keys(map).forEach(function (id) { var s = doc.getElementById(id); if (s) { io.observe(s); } });
  })();

  /* ------------------------------------------------------------------ quiz */

  var quiz = qs('[data-cbl-quiz]');
  var quizStarted = false;
  var current = 1;
  var STEP_REQ = { 1: ['reason'], 2: ['qty', 'budget'], 3: [], 4: quiz ? (quiz.getAttribute('data-required') || '').split(',').filter(Boolean) : [] };

  function showStep(n, focus) {
    if (!quiz) { return; }
    current = n;
    qsa('.cbl-quiz__step', quiz).forEach(function (st) {
      var on = +st.getAttribute('data-step') === n;
      st.hidden = !on;
      st.classList.toggle('is-entering', on);
    });
    updateSubmitState();
    if (focus) {
      var first = qs('.cbl-quiz__step[data-step="' + n + '"] input:not([type=hidden])', quiz);
      var rect = quiz.getBoundingClientRect();
      if (rect.top < 0 || rect.top > window.innerHeight * 0.6) { scrollToId('quiz'); }
      if (first && !isMobile()) { try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); } }
    }
  }

  function updateSubmitState() {
    if (!quiz) { return; }
    var btn = qs('[data-lnd-submit]', quiz);
    if (btn) {
      var ok = LND.validate(quiz, STEP_REQ[4], false);
      btn.classList.toggle('is-disabled', !ok);
      btn.setAttribute('aria-disabled', ok ? 'false' : 'true');
    }
  }

  function quizPreset(o) {
    if (!quiz) { return; }
    if (o.reason) {
      var r = qsa('input[name="reason"]', quiz).filter(function (i) { return i.value === o.reason; })[0];
      if (r) { r.checked = true; }
      quiz.elements.card_reason.value = o.reason;
      LND.hint(quiz, 'reason', '');
      startQuiz();
    }
    if (o.caseId) { quiz.elements.case_id.value = o.caseId; }
    showStep(1, false);
  }

  // quiz_start on the first answer, then quiz_step {step} = the step the visitor is on: 1 at the start, 2–4 on «Далі»
  function startQuiz() {
    if (!quizStarted) { quizStarted = true; LND.track('quiz_start'); LND.track('quiz_step', { step: 1 }); }
  }

  if (quiz) {
    quiz.addEventListener('change', function (e) {
      startQuiz();
      if (e.target.name) { LND.hint(quiz, e.target.name, ''); }
      updateSubmitState();
    });
    quiz.addEventListener('input', function (e) {
      if (e.target.name && current === 4) {
        if (e.target.closest('.cbl-field').classList.contains('is-invalid')) { LND.validate(quiz, [e.target.name], true); }
        updateSubmitState();
      }
    });
    qsa('.cbl-quiz__step[data-step="4"] .cbl-field__input', quiz).forEach(function (inp) {
      inp.addEventListener('blur', function () { if (inp.value) { LND.validate(quiz, [inp.name], true); } });
    });
    quiz.addEventListener('click', function (e) {
      if (e.target.closest('[data-cbl-next]')) {
        e.preventDefault();
        if (!LND.validate(quiz, STEP_REQ[current], true)) { return; }
        startQuiz();
        showStep(current + 1, true);
        LND.track('quiz_step', { step: current });
      } else if (e.target.closest('[data-cbl-back]')) {
        e.preventDefault();
        if (current > 1) { showStep(current - 1, true); }
      }
    });
    // Enter in a text field of steps 1–3 = «Далі»
    quiz.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && current < 4 && e.target.tagName === 'INPUT') {
        e.preventDefault();
        var next = qs('.cbl-quiz__step[data-step="' + current + '"] [data-cbl-next]', quiz);
        if (next) { next.click(); }
      }
    });
  }

  /* ------------------------------------------------------------------ sliders */

  qsa('[data-cbl-slider]').forEach(function (slider) {
    var track = qs('[data-cbl-track]', slider);
    var dots = qs('[data-cbl-dots]', slider);
    var section = slider.closest('section');
    var arrows = section ? qs('[data-cbl-arrows]', section) : null;
    if (!track) { return; }
    var items = Array.prototype.slice.call(track.children);

    if (dots) {
      dots.innerHTML = items.map(function () { return '<span></span>'; }).join('');
    }

    function state() {
      var max = track.scrollWidth - track.clientWidth - 2;
      if (arrows) {
        var b = qsa('button', arrows);
        b[0].disabled = track.scrollLeft <= 2;
        b[1].disabled = track.scrollLeft >= max;
      }
      if (dots) {
        var w = items[0] ? items[0].getBoundingClientRect().width : 1;
        var i = Math.round(track.scrollLeft / Math.max(1, w));
        qsa('span', dots).forEach(function (d, k) { d.classList.toggle('is-active', k === i); });
      }
    }

    if (arrows) {
      arrows.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b) { return; }
        track.scrollBy({ left: (+b.getAttribute('data-dir')) * track.clientWidth, behavior: reduceMotion ? 'auto' : 'smooth' });
      });
    }
    track.addEventListener('scroll', function () { window.requestAnimationFrame(state); }, { passive: true });
    window.addEventListener('resize', state);
    state();
  });

  // «Більше кейсів / відгуків» without a link: all items as a grid
  doc.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cbl-expand]');
    if (!b) { return; }
    var section = b.closest('section');
    var slider = section && qs('[data-cbl-slider]', section);
    if (slider) {
      slider.classList.add('is-expanded');
      var arrows = qs('[data-cbl-arrows]', section);
      if (arrows) { arrows.hidden = true; }
      var dots = qs('[data-cbl-dots]', section);
      if (dots) { dots.hidden = true; }
    }
    b.closest('.cbl-center').hidden = true;
  });

  /* ------------------------------------------------------------------ counters */

  (function () {
    var nums = qsa('[data-cbl-count]');
    if (!nums.length) { return; }
    function fmt(v, dec) {
      var s = v.toFixed(dec);
      var parts = s.split('.');
      parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
      return parts.join('.');
    }
    function run(el) {
      var target = parseFloat(el.getAttribute('data-cbl-count')) || 0;
      var dec = +el.getAttribute('data-dec') || 0;
      if (reduceMotion) { el.textContent = fmt(target, dec); return; }
      var start = null, dur = 1600;
      function step(ts) {
        if (!start) { start = ts; }
        var p = Math.min(1, (ts - start) / dur);
        var eased = 1 - Math.pow(1 - p, 3);
        el.textContent = fmt(target * eased, dec);
        if (p < 1) { window.requestAnimationFrame(step); }
      }
      window.requestAnimationFrame(step);
    }
    if (!('IntersectionObserver' in window)) { return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { io.unobserve(en.target); run(en.target); }
      });
    }, { threshold: 0.4 });
    nums.forEach(function (n) {
      n.textContent = fmt(0, +n.getAttribute('data-dec') || 0);
      io.observe(n);
    });
  })();

  /* ------------------------------------------------------------------ video (lazy) */

  function playVideo(box) {
    var src = box.getAttribute('data-cbl-video');
    if (!src || box.classList.contains('is-playing')) { return; }
    box.classList.add('is-playing');
    var html;
    if (src.indexOf('file:') === 0) {
      html = '<video src="' + src.slice(5).replace(/"/g, '&quot;') + '" controls autoplay playsinline></video>';
    } else {
      html = '<iframe src="' + src.slice(6).replace(/"/g, '&quot;') + '" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen title="Відео з цеху"></iframe>';
    }
    box.insertAdjacentHTML('beforeend', html);
  }

  doc.addEventListener('click', function (e) {
    var v = e.target.closest('[data-cbl-video]');
    if (v) { playVideo(v); }
  });
  doc.addEventListener('keydown', function (e) {
    var v = e.target.closest && e.target.closest('[data-cbl-video]');
    if (v && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); playVideo(v); }
  });

  /* ------------------------------------------------------------------ floating button + sticky */

  var float = qs('[data-cbl-float]');
  if (float) {
    var toggle = qs('[data-cbl-float-toggle]', float);
    var list = qs('.cbl-float__list', float);
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      list.hidden = !open;
    });
    doc.addEventListener('click', function (e) {
      if (!float.contains(e.target) && toggle.getAttribute('aria-expanded') === 'true') {
        toggle.setAttribute('aria-expanded', 'false');
        list.hidden = true;
      }
    });
  }

  (function () {
    var sticky = qs('[data-cbl-sticky]');
    var hero = qs('#hero') || qs('.cbl-sec');
    var quizSec = qs('#quiz');
    if (!sticky || !('IntersectionObserver' in window)) { return; }
    sticky.hidden = false;
    var pastHero = false, quizVisible = false;
    function upd() {
      var on = pastHero && !quizVisible;
      sticky.classList.toggle('is-visible', on);
      doc.body.classList.toggle('cbl-sticky-on', on && isMobile());
    }
    if (hero) {
      new IntersectionObserver(function (en) { pastHero = !en[0].isIntersecting && en[0].boundingClientRect.top < 0; upd(); }).observe(hero);
    }
    if (quizSec) {
      new IntersectionObserver(function (en) { quizVisible = en[0].isIntersecting; upd(); }, { threshold: 0.05 }).observe(quizSec);
    }
  })();
})();
