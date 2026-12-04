/* Site language + dark-mode switches managed by the CMS.
   The theme's own script flips the page to right-to-left on click; on the CMS site the EN / عربي button
   instead opens the same page in the other language (/… ↔ /ar/…), so search engines and shared links get the
   right language. */
(function () {
  var d = document, h = d.documentElement, cfg = (d.currentScript || {}).dataset || {};
  var lang = cfg.lang || 'en', dir = cfg.dir || 'ltr';
  // the theme script may have applied a language remembered from an earlier visit: the address decides
  h.setAttribute('lang', lang); h.setAttribute('dir', dir);
  try { localStorage.setItem('nv-lang', lang); } catch (e) {}

  var label = lang === 'ar' ? 'عربي' : 'EN';
  d.querySelectorAll('button[aria-label="Language"], button[aria-label*="anguage"]').forEach(function (b) {
    if (cfg.arabic !== '1') { b.style.display = 'none'; return; }
    var w = d.createTreeWalker(b, NodeFilter.SHOW_TEXT), n;
    while ((n = w.nextNode())) { if (/^(EN|AR|عربي|English)$/i.test(n.nodeValue.trim())) { n.nodeValue = n.nodeValue.replace(/EN|AR|عربي|English/i, label); break; } }
    b.setAttribute('title', lang === 'ar' ? 'English' : 'العربية');
  });
  d.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('button[aria-label="Language"], button[aria-label*="anguage"]');
    if (!b || cfg.arabic !== '1') return;
    e.preventDefault(); e.stopImmediatePropagation();
    window.location.href = cfg.switch || '/';
  }, true);

  if (dir === 'rtl') {
    // numbers like "1200+", "+31%", "$240M" keep their left-to-right order inside Arabic text
    var NUM = /^[+\-−]?[$€£]?\d[\d.,]*\s*(%|\+|×|x|[KMB]\+?|pts|hrs)?\+?$|^[+\-−][$€£]?\d[\d.,]*\s*[%KMBx×]?$/i;
    d.querySelectorAll('body *').forEach(function (el) {
      if (el.children.length || /^(SCRIPT|STYLE|TEXTAREA|OPTION)$/.test(el.tagName)) return;
      var t = el.textContent.trim();
      if (t && t.length < 16 && NUM.test(t) && /[+%$€£×xKMB]/i.test(t)) el.textContent = '\u200E' + t + '\u200E';
    });
    // scroll-driven horizontal tracks and logo marquees move left-to-right by design: keep their direction
    var fix = function () {
      d.querySelectorAll('[id$="-track"]').forEach(function (t) { t.style.direction = 'ltr'; Array.prototype.forEach.call(t.children, function (c) { c.style.direction = 'rtl'; }); });
      d.querySelectorAll('body *').forEach(function (el) {
        var a = getComputedStyle(el).animationName || '';
        if (/marquee/i.test(a)) { el.style.direction = 'ltr'; Array.prototype.forEach.call(el.children, function (c) { c.style.direction = 'rtl'; }); }
      });
    };
    if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', fix); else fix();
  }

  if (cfg.dark === '0') {
    try { localStorage.removeItem('nv-dark'); } catch (e) {}
    d.querySelectorAll('button[aria-label="Toggle dark mode"]').forEach(function (b) { b.style.display = 'none'; });
  }
})();
