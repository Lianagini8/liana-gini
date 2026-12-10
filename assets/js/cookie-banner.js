// Self-contained cookie notice + consent-gated Yandex Metrika.
// Every page just needs <script src="/assets/js/cookie-banner.js" defer></script>.
//
// lianagini.ru (analytics host): banner asks for consent to Yandex Metrika
// (counter 114131818). Metrika loads ONLY after «Принять»; «Только необходимые»
// keeps the site analytics-free. The RKN notification (No. 100515687, 08.12.2026)
// and the privacy policy cover Metrika.
// Any other host (lianagini.com, local preview): no analytics at all, the old
// «necessary storage only» notice.
//
// window.lgGoal(name) -> Promise: sends a Metrika goal if consent was given,
// resolves immediately otherwise (never blocks checkout for long).
(function () {
  var COUNTER = 114131818;
  var ANALYTICS = /(^|\.)lianagini\.ru$/.test(location.hostname);
  var KEY_OLD = 'lg_cookie_ack_v1';      // necessary-only notice (no analytics hosts)
  var KEY = 'lg_cookie_consent_v2';      // 'all' | 'necessary' (analytics host)

  function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function set(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }

  function consent() { return ANALYTICS ? get(KEY) : (get(KEY_OLD) === '1' ? 'necessary' : null); }

  var loaded = false;
  function loadMetrika() {
    if (loaded || !ANALYTICS) return;
    loaded = true;
    (function (m, e, t, r, i, k, a) {
      m[i] = m[i] || function () { (m[i].a = m[i].a || []).push(arguments); };
      m[i].l = 1 * new Date();
      k = e.createElement(t); a = e.getElementsByTagName(t)[0];
      k.async = 1; k.src = r; a.parentNode.insertBefore(k, a);
    })(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js', 'ym');
    window.ym(COUNTER, 'init', {
      clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: true,
    });
  }

  // Webvisor must not record what people type into forms (name, phone, email).
  document.addEventListener('focusin', function (e) {
    var t = e.target;
    if (t && /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)) t.classList.add('ym-disable-keys');
  }, true);

  window.lgGoal = function (name) {
    return new Promise(function (resolve) {
      if (!loaded || typeof window.ym !== 'function') { resolve(); return; }
      var done = false;
      var finish = function () { if (!done) { done = true; resolve(); } };
      setTimeout(finish, 700);
      try { window.ym(COUNTER, 'reachGoal', name, {}, finish); } catch (e) { finish(); }
    });
  };

  // Goal for a paid order, sent once per order (pages can be reloaded).
  window.lgGoalOnce = function (name, orderId) {
    var k = 'lg_goal_' + name + '_' + orderId;
    try { if (sessionStorage.getItem(k)) return; sessionStorage.setItem(k, '1'); } catch (e) {}
    window.lgGoal(name);
  };

  // Clicks on any consultation CTA: links to /konsultaciya/ or #booking, cards with data-pick.
  document.addEventListener('click', function (e) {
    var el = e.target && e.target.closest
      ? e.target.closest('a[href*="/konsultaciya/"], a[href*="#booking"], [data-pick]') : null;
    if (el) window.lgGoal('consult_cta');
  }, true);

  // Reports the banner's own rendered height as a CSS custom property, so any
  // page that cares (mobile.html's app-shell) can reserve that much space at the
  // bottom while the banner is up. Inert on pages that don't use the variable.
  function setSafeBottom(px) {
    document.documentElement.style.setProperty('--lg-cookie-safe-bottom', px + 'px');
  }

  function link(href, text) {
    var a = document.createElement('a');
    a.href = href;
    a.textContent = text;
    return a;
  }

  function mount() {
    if (consent() === 'all') loadMetrika();
    if (consent()) return;
    if (document.getElementById('lg-cookie-banner')) return;

    var style = document.createElement('style');
    style.textContent =
      '#lg-cookie-banner{position:fixed;left:0;right:0;bottom:0;z-index:2147483000;' +
      'display:flex;align-items:center;justify-content:center;gap:16px;flex-wrap:wrap;' +
      'padding:14px 20px;padding-bottom:calc(14px + env(safe-area-inset-bottom));' +
      'background:#181715;color:#F2EFE8;font-family:Manrope,-apple-system,BlinkMacSystemFont,sans-serif;' +
      'box-shadow:0 -2px 24px rgba(0,0,0,0.2);}' +
      '#lg-cookie-banner p{margin:0;font-size:12px;line-height:1.5;max-width:560px;opacity:0.85;}' +
      '#lg-cookie-banner a{color:#F2EFE8;text-decoration:underline;}' +
      '#lg-cookie-banner .lg-cb-btns{display:flex;gap:10px;flex-wrap:wrap;}' +
      '#lg-cookie-banner button{flex-shrink:0;font-family:inherit;border:none;cursor:pointer;' +
      'background:#541F2B;color:#F2EFE8;font-size:12px;font-weight:700;letter-spacing:0.5px;' +
      'text-transform:uppercase;padding:11px 20px;}' +
      '#lg-cookie-banner button.lg-cb-alt{background:transparent;box-shadow:inset 0 0 0 1px rgba(242,239,232,0.45);}' +
      '#lg-cookie-banner button:hover{background:#8C4457;}' +
      '#lg-cookie-banner button:focus-visible{outline:2px solid #F2EFE8;outline-offset:2px;}';
    document.head.appendChild(style);

    var el = document.createElement('div');
    el.id = 'lg-cookie-banner';
    el.setAttribute('role', 'region');
    el.setAttribute('aria-label', 'Уведомление об использовании cookie');

    var p = document.createElement('p');
    var btns = document.createElement('div');
    btns.className = 'lg-cb-btns';
    var onResize = function () { setSafeBottom(el.offsetHeight); };
    var close = function () {
      el.remove();
      window.removeEventListener('resize', onResize);
      setSafeBottom(0);
    };
    var button = function (text, cls, onClick) {
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = text;
      if (cls) b.className = cls;
      b.addEventListener('click', function () { onClick(); close(); });
      btns.appendChild(b);
    };

    if (ANALYTICS) {
      p.appendChild(document.createTextNode('Мы используем cookie, необходимые для работы сайта, а с вашего согласия также сервис Яндекс Метрика, чтобы понимать, как посетители пользуются сайтом. Подробнее в '));
      p.appendChild(link('/cookie-policy.html', 'Политике Cookie'));
      p.appendChild(document.createTextNode(' и '));
      p.appendChild(link('/privacy-policy.html', 'Политике обработки персональных данных'));
      p.appendChild(document.createTextNode('.'));
      button('Принять', '', function () { set(KEY, 'all'); loadMetrika(); });
      button('Только необходимые', 'lg-cb-alt', function () { set(KEY, 'necessary'); });
    } else {
      p.appendChild(document.createTextNode('Мы используем файлы cookie и локальное хранилище для корректной работы сайта. Подробнее — в '));
      p.appendChild(link('/cookie-policy.html', 'Политике Cookie'));
      p.appendChild(document.createTextNode('.'));
      button('Принять', '', function () { set(KEY_OLD, '1'); });
    }

    el.appendChild(p);
    el.appendChild(btns);
    document.body.appendChild(el);

    // Measure after layout (text wraps differently per viewport) and keep in sync.
    requestAnimationFrame(onResize);
    window.addEventListener('resize', onResize);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
  } else {
    mount();
  }
})();
