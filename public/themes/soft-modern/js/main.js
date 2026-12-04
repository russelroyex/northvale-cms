/* Northvale static site — vanilla JS interactions. No frameworks. */
(function () {
  var doc = document, body = doc.body;

  /* Preloader */
  function loaded() { body.classList.add('nv-loaded'); }
  if (doc.readyState === 'complete') setTimeout(loaded, 200); else window.addEventListener('load', function () { setTimeout(loaded, 200); });
  setTimeout(loaded, 6000);

  /* Header: scrolled state */
  var header = doc.querySelector('header');
  function onScroll() { body.classList.toggle('nv-scrolled', window.scrollY > 80); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  window.addEventListener('scroll', function () { if (window.fixHeaderT) return; window.fixHeaderT = setTimeout(function () { window.fixHeaderT = 0; if (typeof fixHeader === 'function') fixHeader(); }, 120); }, { passive: true });

  /* Mobile menu */
  var burger = doc.querySelector('header button[aria-label="Menu"]');
  if (!burger && header) {
    burger = doc.createElement('button'); burger.type = 'button'; burger.className = 'nv-burger'; burger.setAttribute('aria-label', 'Menu');
    burger.innerHTML = '<span></span><span></span>';
    var dmb = header.querySelector('button[aria-label="Toggle dark mode"]');
    var cta = Array.prototype.find.call(header.querySelectorAll('a'), function (a) { return !a.closest('.nv-desk-nav') && /contact/i.test(a.getAttribute('href') || ''); });
    var box = (dmb && dmb.parentElement) || (cta && cta.parentElement) || header.querySelector('.container') || header;
    if (box.closest('.nv-desk-nav')) box = header.querySelector('.container') || header;
    box.appendChild(burger);
  }
  function closeMenu() { body.classList.remove('nv-menu-open'); }
  if (burger) burger.addEventListener('click', function () { body.classList.toggle('nv-menu-open'); });
  doc.querySelectorAll('.nv-mnav__close, .nv-mnav a').forEach(function (el) { el.addEventListener('click', closeMenu); });
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });

  /* Scroll reveal */
  var rev = doc.querySelectorAll('.nv-reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('nv-in'); io.unobserve(e.target); } }); }, { rootMargin: '0px 0px -8% 0px' });
    rev.forEach(function (el) { io.observe(el); });
  } else rev.forEach(function (el) { el.classList.add('nv-in'); });

  /* Accordions (FAQ etc.): a button followed by a grid-rows panel */
  doc.querySelectorAll('[style*="grid-template-rows"]').forEach(function (panel) {
    var gtr = panel.style.gridTemplateRows; if (gtr !== '0fr' && gtr !== '1fr') return;
    var btn = panel.previousElementSibling; if (!btn || btn.tagName !== 'BUTTON') return;
    var icons = Array.prototype.filter.call(btn.querySelectorAll('span'), function (s) { return /rotate/.test(s.style.transform) || (s.style.transition || '').indexOf('transform') > -1; });
    var openT = icons.map(function (s) { return /rotate\((45|180)deg\)/.test(s.style.transform) ? s.style.transform : (s.textContent.trim() === '+' ? 'rotate(45deg)' : 'rotate(180deg)'); });
    function set(open) { panel.style.gridTemplateRows = open ? '1fr' : '0fr'; icons.forEach(function (s, i) { s.style.transform = open ? openT[i] : 'none'; }); btn.setAttribute('aria-expanded', open); }
    set(gtr === '1fr');
    btn.addEventListener('click', function () {
      var open = panel.style.gridTemplateRows !== '1fr';
      var list = btn.parentElement && btn.parentElement.parentElement;
      if (open && list) list.querySelectorAll(':scope > * > [style*="grid-template-rows"]').forEach(function (p) { if (p !== panel && p.style.gridTemplateRows === '1fr' && p.previousElementSibling) p.previousElementSibling.click(); });
      set(open);
    });
  });

  /* Fading rotators (hero slides, quotes): sibling groups where one item is visible */
  var groups = new Map(); var rotators = [];
  doc.querySelectorAll('[style*="opacity"]').forEach(function (el) {
    if (el.classList.contains('nv-reveal') || (el.style.opacity !== '1' && el.style.opacity !== '0')) return;
    var p = el.parentElement; if (!p) return;
    if (!groups.has(p)) groups.set(p, []); groups.get(p).push(el);
  });
  groups.forEach(function (items) {
    if (items.length < 2) return;
    var vis = items.filter(function (el) { return el.style.opacity === '1'; });
    var hid = items.filter(function (el) { return el.style.opacity === '0'; });
    if (vis.length !== 1 || hid.length < 1) return;
    var on = { o: '1', t: vis[0].style.transform, pe: vis[0].style.pointerEvents };
    var off = { o: '0', t: hid[0].style.transform, pe: hid[0].style.pointerEvents };
    var i = items.indexOf(vis[0]);
    var R = { items: items, sec: items[0].closest('section') || body, idx: i, listeners: [], auto: true };
    R.show = function (n) { n = (n + items.length) % items.length; R.idx = n; items.forEach(function (el, k) { var s = k === n ? on : off; el.style.opacity = s.o; el.style.transform = s.t; el.style.pointerEvents = s.pe; }); R.listeners.forEach(function (f) { f(n); }); };
    rotators.push(R);
    setInterval(function () { if (R.auto) R.show(R.idx + 1); }, 6500);
  });


  /* Scroll-driven horizontal tracks (e.g. Selected Work): any element with an id ending in "-track" */
  doc.querySelectorAll('[id$="-track"]').forEach(function (track) {
    var clip = track.parentElement; while (clip && getComputedStyle(clip).overflow.indexOf('hidden') < 0 && clip !== body) clip = clip.parentElement;
    if (!clip || clip === body) return;
    var outer = clip.parentElement; var section = track.closest('section') || outer;
    var origPos = clip.style.position, origTop = clip.style.top;
    function mobile() { return window.innerWidth <= 900; }
    function layout() {
      if (mobile()) { outer.style.height = ''; section.style.height = ''; clip.style.overflowX = 'auto'; clip.style.position = 'relative'; track.style.transform = 'none'; return; }
      clip.style.overflowX = ''; clip.style.position = origPos; clip.style.top = origTop;
      if (getComputedStyle(clip).position !== 'sticky') { clip.style.position = 'sticky'; clip.style.top = Math.max(0, (window.innerHeight - clip.offsetHeight) / 2) + 'px'; }
      var extra = Math.max(0, track.scrollWidth - clip.clientWidth);
      var h = window.innerHeight + extra;
      outer.style.height = h + 'px'; if (section !== outer) section.style.height = 'auto';
      move();
    }
    function setBar(p) { setBar(p); }
    clip.addEventListener('scroll', function () { if (mobile()) { var m = clip.scrollWidth - clip.clientWidth; setBar(m > 0 ? clip.scrollLeft / m : 0); } }, { passive: true });
    function move() {
      if (mobile()) return;
      var extra = Math.max(0, track.scrollWidth - clip.clientWidth);
      var r = outer.getBoundingClientRect(); var span = outer.offsetHeight - window.innerHeight;
      var p = span > 0 ? Math.min(1, Math.max(0, -r.top / span)) : 0;
      track.style.transform = 'translate3d(' + (-p * extra).toFixed(1) + 'px,0,0)'; var wb = doc.getElementById('work-bar'); if (wb) wb.style.transform = 'scaleX(' + p.toFixed(3) + ')';
    }
    track.style.willChange = 'transform';
    window.addEventListener('scroll', function () { requestAnimationFrame(move); }, { passive: true });
    window.addEventListener('resize', layout); window.addEventListener('load', layout); layout();
  });



  /* Home 01 hero slider: clip-path slides + stacked headlines + tab buttons */
  (function () {
    var hero = doc.getElementById('top'); if (!hero) return;
    var slides = Array.prototype.filter.call(hero.querySelectorAll('div'), function (d) { return /clip-path/.test(d.getAttribute('style') || '') && /inset/.test(d.style.clipPath || ''); });
    var heads = hero.querySelectorAll('h1');
    var btns = hero.querySelectorAll('.hero__button');
    if (slides.length < 2 || btns.length !== slides.length) return;
    hero.setAttribute('data-nv-slider', '1');
    var bar = hero.querySelector('.hero__span-7');
    var cur = Array.prototype.findIndex.call(slides, function (s) { return s.style.zIndex === '3'; }); if (cur < 0) cur = 0;
    var EASE = 'clip-path 1.3s cubic-bezier(.7,0,.2,1)';
    function show(n) {
      n = (n + slides.length) % slides.length; if (n === cur) return;
      var prev = cur; cur = n;
      slides.forEach(function (s, k) {
        if (k === n) { s.style.transition = 'none'; s.style.clipPath = 'inset(0px 0px 0px 100%)'; s.style.zIndex = 3; void s.offsetWidth; s.style.transition = EASE; s.style.clipPath = 'inset(0px)'; }
        else if (k === prev) { s.style.zIndex = 2; s.style.transition = 'none'; s.style.clipPath = 'inset(0px)'; }
        else { s.style.zIndex = 1; s.style.transition = 'none'; s.style.clipPath = 'inset(0px 0px 0px 100%)'; }
      });
      Array.prototype.forEach.call(heads, function (h, k) {
        h.querySelectorAll('span > span').forEach(function (sp, li) { sp.style.transition = 'transform 1s cubic-bezier(.2,.8,.2,1) ' + (k === n ? (0.35 + li * 0.08) : 0) + 's'; sp.style.transform = k === n ? 'translateY(0px)' : 'translateY(110%)'; });
      });
      Array.prototype.forEach.call(btns, function (b, k) { b.style.opacity = k === n ? 1 : 0.55; });
      if (bar) { var host = btns[n].querySelector('.hero__span-6'); if (host) { host.appendChild(bar); bar.style.animation = 'none'; void bar.offsetWidth; bar.style.animation = ''; } }
      restart();
    }
    var timer; function restart() { clearInterval(timer); timer = setInterval(function () { show(cur + 1); }, 6500); }
    Array.prototype.forEach.call(btns, function (b, k) { b.addEventListener('click', function () { show(k); }); });
    restart();
  })();

  /* Tabs, dots and prev/next controls linked to rotators in the same section */
  function rotFor(el, len) { var sec = el.closest('section') || body; var c = rotators.filter(function (r) { return r.sec === sec; }); if (len) { var m = c.filter(function (r) { return r.items.length === len; }); if (m.length) return m[0]; } return c[0]; }
  doc.querySelectorAll('section button[aria-label]').forEach(function (b) {
    var l = b.getAttribute('aria-label');
    var dir = /prev|previous|back/i.test(l) ? -1 : (/next|forward/i.test(l) ? 1 : 0); if (!dir) return;
    b.addEventListener('click', function () { var r = rotFor(b); if (r) { r.auto = false; r.show(r.idx + dir); } });
  });
  var seen = new Set();
  doc.querySelectorAll('section button, section [role="tab"]').forEach(function (b) {
    var p = b.parentElement; if (!p || seen.has(p) || b.closest('[data-nv-slider]')) return; seen.add(p);
    var btns = Array.prototype.filter.call(p.children, function (c) { return c.tagName === b.tagName && !/prev|next/i.test(c.getAttribute('aria-label') || ''); });
    if (btns.length < 2) return;
    var st = btns.map(function (c) { return c.getAttribute('style') || ''; });
    var uniq = st.filter(function (s, k) { return st.indexOf(s) === k; }); if (uniq.length !== 2) return;
    var cnt = uniq.map(function (u) { return st.filter(function (s) { return s === u; }).length; });
    var activeStyle = cnt[0] === 1 ? uniq[0] : (cnt[1] === 1 ? uniq[1] : null); if (activeStyle === null) return;
    var idleStyle = uniq[0] === activeStyle ? uniq[1] : uniq[0];
    var r = rotFor(b, btns.length);
    function setActive(n) { btns.forEach(function (c, k) { c.setAttribute('style', k === n ? activeStyle : idleStyle); }); }
    btns.forEach(function (c, k) { c.addEventListener('click', function () { setActive(k); if (r) { r.auto = false; r.show(k); } }); });
    if (r) r.listeners.push(setActive);
  });

  /* Back to top */
  var top = doc.querySelector('a[aria-label="Back to top"]');
  if (top) { var tt = function () { var on = window.scrollY > 900; top.style.opacity = on ? 1 : 0; top.style.transform = on ? 'none' : 'translateY(16px)'; top.style.pointerEvents = on ? 'auto' : 'none'; }; window.addEventListener('scroll', tt, { passive: true }); tt(); top.addEventListener('click', function (e) { e.preventDefault(); window.scrollTo({ top: 0, behavior: 'smooth' }); }); }

  /* Language toggle (EN / Arabic, right-to-left) */
  doc.querySelectorAll('button[aria-label*="anguage"]').forEach(function (b) {
    var walker = doc.createTreeWalker(b, NodeFilter.SHOW_TEXT); var lab = null, nd; while ((nd = walker.nextNode())) { if (/^(EN|AR|عربي|English)\b/i.test(nd.nodeValue.trim())) { lab = nd; break; } }
    function set(ar) { doc.documentElement.setAttribute('dir', ar ? 'rtl' : 'ltr'); doc.documentElement.setAttribute('lang', ar ? 'ar' : 'en'); if (lab) lab.nodeValue = lab.nodeValue.replace(/EN|AR|عربي|English/i, ar ? 'عربي' : 'EN'); try { localStorage.setItem('nv-lang', ar ? 'ar' : 'en'); } catch (e) {} }
    b.addEventListener('click', function () { set(doc.documentElement.getAttribute('dir') !== 'rtl'); });
    try { if (window.top === window && localStorage.getItem('nv-lang') === 'ar') set(true); } catch (e) {}
  });

  /* Count-up numbers when they come into view */
  if ('IntersectionObserver' in window) {
    var nums = Array.prototype.filter.call(doc.querySelectorAll('section div, section span'), function (el) { return el.children.length === 0 && /^[$€£]?\d[\d,.]*(\+|%|[KMB]\+?|x)?$/.test(el.textContent.trim()) && parseFloat(getComputedStyle(el).fontSize) >= 30; });
    var co = new IntersectionObserver(function (es) { es.forEach(function (e) { if (!e.isIntersecting) return; co.unobserve(e.target); var el = e.target, txt = el.textContent.trim(); var m = txt.match(/^([$€£]?)([\d,.]+)(.*)$/); if (!m) return; var end = parseFloat(m[2].replace(/,/g, '')), dec = (m[2].split('.')[1] || '').length, comma = m[2].indexOf(',') > -1, t0 = null;
      function fmt(v) { var s = v.toFixed(dec); if (comma) s = Number(s).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }); return m[1] + s + m[3]; }
      function step(ts) { if (!t0) t0 = ts; var p = Math.min(1, (ts - t0) / 1400); el.textContent = fmt(end * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); else el.textContent = txt; }
      requestAnimationFrame(step); }); }, { threshold: .6 });
    nums.forEach(function (el) { co.observe(el); });
  }


  /* Expanding image frames (clip-path opens as you scroll) */
  var exp = doc.querySelectorAll('[data-expand]');
  if (exp.length) {
    var expT = false;
    function expUpd() { var vh = window.innerHeight; exp.forEach(function (el) { var r = el.getBoundingClientRect(); var p = Math.max(0, Math.min(1, (vh - r.top) / (vh * 0.85))); var x = ((1 - p) * 10).toFixed(2), rad = ((1 - p) * 24).toFixed(1); el.style.clipPath = 'inset(0 ' + x + '% 0 ' + x + '% round ' + rad + 'px)'; }); expT = false; }
    window.addEventListener('scroll', function () { if (!expT) { expT = true; requestAnimationFrame(expUpd); } }, { passive: true }); window.addEventListener('resize', expUpd); expUpd();
  }

  /* Mouse depth parallax ([data-depth] layers move with the pointer) */
  var depthHosts = new Set(); doc.querySelectorAll('[data-depth]').forEach(function (el) { var h = el.closest('section') || el.parentElement; depthHosts.add(h); });
  depthHosts.forEach(function (h) {
    var layers = h.querySelectorAll('[data-depth]');
    h.addEventListener('mousemove', function (e) { var r = h.getBoundingClientRect(); var x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5; layers.forEach(function (el) { var d = parseFloat(el.getAttribute('data-depth')); el.style.translate = (x * d).toFixed(1) + 'px ' + (y * d).toFixed(1) + 'px'; }); });
    h.addEventListener('mouseleave', function () { layers.forEach(function (el) { el.style.translate = '0px 0px'; }); });
  });


  /* Hover cards: grayscale portraits turn colour, zoom, and reveal hidden socials */
  doc.querySelectorAll('img').forEach(function (img) {
    var hasG = function (el) { return /grayscale\(1\)/.test(el.getAttribute('style') || ''); };
    var g = hasG(img) ? img : (img.parentElement && hasG(img.parentElement) ? img.parentElement : null); if (!g) return;
    var card = g; while (card.parentElement && card.parentElement.children.length < 2) card = card.parentElement;
    while (card.parentElement && !Array.prototype.some.call(card.parentElement.children, function (c) { return c !== card && c.querySelector && c.querySelector('[style*="grayscale(1)"]'); })) { card = card.parentElement; if (card === body) return; }
    if (card.__nvHover) return; card.__nvHover = true;
    var zoomEls = Array.prototype.filter.call(card.querySelectorAll('[style*="scale(1)"]'), function (e) { return /transform/.test(e.getAttribute('style')); });
    var hidden = Array.prototype.filter.call(card.querySelectorAll('[style*="opacity: 0"]'), function (e) { return /translateY\(16px\)/.test(e.getAttribute('style')); });
    var grays = card.querySelectorAll('[style*="grayscale(1)"]');
    function on(v) {
      Array.prototype.forEach.call(grays, function (e) { e.style.filter = v ? 'grayscale(0)' : 'grayscale(1)'; });
      zoomEls.forEach(function (e) { e.style.transform = v ? 'scale(1.05)' : 'scale(1)'; });
      hidden.forEach(function (e) { e.style.opacity = v ? 1 : 0; e.style.transform = v ? 'none' : 'translateY(16px)'; e.style.pointerEvents = v ? 'auto' : 'none'; });
    }
    card.addEventListener('mouseenter', function () { on(true); }); card.addEventListener('mouseleave', function () { on(false); });
    card.addEventListener('touchstart', function () { on(true); }, { passive: true });
  });

  /* Parallax */
  var par = doc.querySelectorAll('[data-par]');
  if (par.length && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var tick = false;
    function upd() { par.forEach(function (el) { var r = el.parentElement.getBoundingClientRect(); var c = r.top + r.height / 2 - window.innerHeight / 2; el.style.transform = 'translate3d(0,' + (-c * parseFloat(el.getAttribute('data-par'))).toFixed(1) + 'px,0)'; }); tick = false; }
    window.addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(upd); } }, { passive: true }); upd();
  }

  /* Dark mode: re-tints light surfaces, dark text and light borders across the whole page */
  var dm = doc.querySelector('button[aria-label="Toggle dark mode"]');
  var page = doc.querySelector('.page__div') || doc.documentElement;
  var DARK = { '--paper': '#0B1320', '--card': '#121C2C', '--mist': '#18243A', '--soft': '#121C2C', '--field': '#121C2C', '--ink': '#F2F0EA', '--inkrgb': '242,240,234', '--muted': '#B7BFCC', '--muted2': '#C9D0DA', '--body': '#C9D0DA', '--muted3': '#9AA4B2', '--line': '#2A3850', '--line2': '#22304A' };
  function rgb(s) { var m = /rgba?\(([^)]+)\)/.exec(s || ''); if (!m) return null; var p = m[1].split(/[ ,\/]+/).filter(Boolean).map(parseFloat); return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 }; }
  function lum(c) { return (0.2126 * c.r + 0.7152 * c.g + 0.0722 * c.b) / 255; }
  function sat(c) { var mx = Math.max(c.r, c.g, c.b) / 255, mn = Math.min(c.r, c.g, c.b) / 255, l = (mx + mn) / 2; return mx === mn ? 0 : (mx - mn) / (1 - Math.abs(2 * l - 1)); }
  function chroma(c) { return Math.max(c.r, c.g, c.b) - Math.min(c.r, c.g, c.b); }
  function isLight(c) { return lum(c) > 0.82 && chroma(c) < 40; }
  function gradLight(img) { var st = (img.match(/rgba?\([^)]+\)/g) || []).map(rgb).filter(Boolean); return st.length > 0 && st.every(function (c) { return c.a < 0.05 || isLight(c); }); }
  function isInk(c) { var L = lum(c); return L < 0.3 || (L < 0.5 && sat(c) < 0.4); }
  function setP(el, p, v) { el.__nvD = el.__nvD || {}; if (!(p in el.__nvD)) el.__nvD[p] = [el.style.getPropertyValue(p), el.style.getPropertyPriority(p)]; el.style.setProperty(p, v, 'important'); }
  function undo(el) { if (!el.__nvD) return; for (var p in el.__nvD) { var o = el.__nvD[p]; if (o[0]) el.style.setProperty(p, o[0], o[1]); else el.style.removeProperty(p); } el.__nvD = null; }
  var SKIP = 'header, header *, svg *, .nv-mnav, .nv-mnav *, #nv-cust, #nv-cust *, .nv-preloader, .nv-preloader *';
  function isIconBox(el) { var r = el.getBoundingClientRect(); if (!r.width || r.width > 120 || r.height > 120) return false; for (var k = 0; k < el.childNodes.length; k++) { var n = el.childNodes[k]; if (n.nodeType === 3 && n.textContent.trim()) return false; } return !!el.querySelector('span, svg, img, i'); }
  function paint(root) {
    var els = [root].concat(Array.prototype.slice.call(root.querySelectorAll('*'))).filter(function (el) { return el.nodeType === 1 && !el.matches(SKIP) && el.tagName !== 'IMG' && el.tagName !== 'SCRIPT' && el.tagName !== 'STYLE'; });
    var info = els.map(function (el) { var cs = getComputedStyle(el); return { el: el, bg: rgb(cs.backgroundColor), img: cs.backgroundImage, fg: rgb(cs.color), sides: ['top', 'right', 'bottom', 'left'].map(function (sd) { return [sd, rgb(cs.getPropertyValue('border-' + sd + '-color')), parseFloat(cs.getPropertyValue('border-' + sd + '-width'))]; }) }; });
    var surf = new Map();
    function surfAt(el) { var hdr = el.closest('header'); var r = hdr.getBoundingClientRect(); var pe = hdr.style.pointerEvents; hdr.style.pointerEvents = 'none'; var under = doc.elementFromPoint(Math.max(1, r.left + 4), Math.min(window.innerHeight - 1, r.bottom + 2)); hdr.style.pointerEvents = pe; var n = under; while (n && n !== doc.documentElement) { var c = rgb(getComputedStyle(n).backgroundColor); if (c && c.a > 0.35) return isLight(c) ? 'light' : 'dark'; var gi = getComputedStyle(n).backgroundImage; if (gi && /gradient/.test(gi) && !/url\(/.test(gi)) return gradLight(gi) ? 'light' : 'dark'; if (n.tagName === 'IMG') return 'dark'; n = n.parentElement; } return 'light'; }
    function surface(el) { var n = el; if (el && el.closest && el.closest('header') && !(el.closest('header').getBoundingClientRect().top < -5)) { var hb = rgb(getComputedStyle(el.closest('header')).backgroundColor); if (!hb || hb.a < 0.35) return body.classList.contains('nv-scrolled') ? 'light' : (doc.querySelector('[data-light-hero]') ? 'light' : surfAt(el)); } while (n && n !== doc.documentElement) { if (surf.has(n)) return surf.get(n); n = n.parentElement; } return 'light'; }
    info.forEach(function (i) {
      var kind = null;
      if (i.bg && i.bg.a > 0.35) { var L = lum(i.bg); kind = isLight(i.bg) ? 'light' : (L < 0.3 ? 'dark' : 'color'); }
      if (i.img && i.img !== 'none' && /gradient/.test(i.img) && !/url\(/.test(i.img)) { if (gradLight(i.img)) { kind = 'light'; i.lg = true; } else if (!kind || kind === 'light') kind = 'color'; }
      if (kind) surf.set(i.el, kind);
    });
    info.forEach(function (i) {
      var under = surface(i.el.parentElement || i.el);
      if (i.bg && i.bg.a > 0.35 && surf.get(i.el) === 'light' && isIconBox(i.el)) { surf.set(i.el, 'color'); return; }
      if (i.bg && i.bg.a > 0.35 && surf.get(i.el) === 'light') { var L = lum(i.bg); setP(i.el, 'background-color', L > 0.97 ? 'rgba(11,19,32,' + i.bg.a + ')' : 'rgba(18,28,44,' + i.bg.a + ')'); }
      if (i.lg) { setP(i.el, 'background-image', 'none'); setP(i.el, 'background-color', '#0B1320'); }
      var own = surf.get(i.el) || under;
      if (i.fg && own === 'light' && isInk(i.fg)) setP(i.el, 'color', lum(i.fg) < 0.2 ? '#F2F0EA' : '#B7BFCC');
      if (own === 'light') i.sides.forEach(function (sd) { var c = sd[1]; if (!c || sd[2] <= 0 || c.a < 0.05) return; if (lum(c) > 0.6 && chroma(c) < 40) setP(i.el, 'border-' + sd[0] + '-color', 'rgba(242,240,234,.14)'); else if (isInk(c)) setP(i.el, 'border-' + sd[0] + '-color', 'rgba(242,240,234,.3)'); });
    });
    root.querySelectorAll('svg [stroke="#0B1320"], svg [fill="#0B1320"]').forEach(function (n) { if (surface(n.closest('svg').parentElement) !== 'light') return; n.__nvA = n.__nvA || { s: n.getAttribute('stroke'), f: n.getAttribute('fill') }; if (n.getAttribute('stroke') === '#0B1320') n.setAttribute('stroke', '#F2F0EA'); if (n.getAttribute('fill') === '#0B1320') n.setAttribute('fill', '#F2F0EA'); });
  }
  function fixHeader() {
    return;
    var hb = rgb(getComputedStyle(header).backgroundColor);
    var darkHdr = hb && hb.a > 0.35 && lum(hb) < 0.3;
    if (!darkHdr) return;
    [header].concat(Array.prototype.slice.call(header.querySelectorAll('*'))).forEach(function (el) {
      if (el.matches(SKIP) || el.tagName === 'IMG') return;
      var cs = getComputedStyle(el), fg = rgb(cs.color), bg = rgb(cs.backgroundColor);
      if (bg && bg.a > 0.35 && !isLight(bg) && lum(bg) >= 0.3) return;
      if (fg && isInk(fg)) setP(el, 'color', '#F2F0EA');
      var bc = rgb(cs.borderTopColor); if (bc && parseFloat(cs.borderTopWidth) > 0 && isInk(bc)) setP(el, 'border-color', 'rgba(242,240,234,.35)');
    });
  }
  function effBg(el) { var n = el; while (n && n !== doc.documentElement) { var cs = getComputedStyle(n); var c = rgb(cs.backgroundColor); if (c && c.a > 0.5) return c; if (cs.backgroundImage && cs.backgroundImage !== 'none') { if (/url\(/.test(cs.backgroundImage)) return { r: 11, g: 19, b: 32, a: 1 }; var st = (cs.backgroundImage.match(/rgba?\([^)]+\)/g) || []).map(rgb).filter(Boolean); if (st.length) { var s0 = st[0]; return s0; } } if (n.tagName === 'IMG') return { r: 11, g: 19, b: 32, a: 1 }; n = n.parentElement; } return { r: 11, g: 19, b: 32, a: 1 }; }
  function relL(c) { function f(v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); } return 0.2126 * f(c.r) + 0.7152 * f(c.g) + 0.0722 * f(c.b); }
  function contrast(a, b) { var x = relL(a), y = relL(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
  function contrastPass() {
    if (!isDark()) return;
    Array.prototype.forEach.call(body.querySelectorAll('*'), function (el) { try {
      if (el.matches(SKIP) || el.tagName === 'IMG' || el.tagName === 'SCRIPT' || el.tagName === 'STYLE') return;
      var mcs = getComputedStyle(el); var mi = mcs.webkitMaskImage || mcs.maskImage; if (mi && mi !== 'none') { var ib = rgb(mcs.backgroundColor), pb = effBg(el.parentElement || el); if (ib && ib.a > 0.3 && contrast(ib, pb) < 2.6) setP(el, 'background-color', relL(pb) < 0.25 ? '#D4A24C' : '#1B3150'); return; }
      var txt = false; for (var k = 0; k < el.childNodes.length; k++) { var nd = el.childNodes[k]; if (nd.nodeType === 3 && nd.textContent.trim()) { txt = true; break; } } if (!txt) return;
      var ecs = getComputedStyle(el); var fg = rgb(ecs.color); if (!fg) return; var bg = effBg(el);
      var need = parseFloat(ecs.fontSize) >= 24 || (parseFloat(ecs.fontSize) >= 18.5 && parseInt(ecs.fontWeight, 10) >= 600) ? 3 : 4.5;
      if (fg.a < 1) fg = { r: fg.r * fg.a + bg.r * (1 - fg.a), g: fg.g * fg.a + bg.g * (1 - fg.a), b: fg.b * fg.a + bg.b * (1 - fg.a), a: 1 };
      var op = parseFloat(ecs.opacity); if (op < 1) fg = { r: fg.r * op + bg.r * (1 - op), g: fg.g * op + bg.g * (1 - op), b: fg.b * op + bg.b * (1 - op), a: 1 };
      if (contrast(fg, bg) < need) { var want = relL(bg) < 0.25 ? '#F2F0EA' : '#0B1320'; setP(el, 'color', want); Array.prototype.forEach.call(el.querySelectorAll('*'), function (ch) { if (!ch.matches(SKIP) && ch.tagName !== 'IMG' && effBg(ch) === bg) setP(ch, 'color', want); }); }
    } catch (e) {} });
  }
  function unpaint(root) { [root].concat(Array.prototype.slice.call(root.querySelectorAll('*'))).forEach(undo); root.querySelectorAll('svg [stroke], svg [fill]').forEach(function (n) { if (n.__nvA) { if (n.__nvA.s) n.setAttribute('stroke', n.__nvA.s); if (n.__nvA.f) n.setAttribute('fill', n.__nvA.f); n.__nvA = null; } }); }
  function isDark() { return doc.documentElement.classList.contains('nv-dark'); }
  function setDark(on) {
    unpaint(body);
    if (on) paint(body);
    Object.keys(DARK).forEach(function (k) { if (on) { page.style.setProperty(k, DARK[k]); doc.documentElement.style.setProperty(k, DARK[k]); } else { page.style.removeProperty(k); doc.documentElement.style.removeProperty(k); } });
    doc.documentElement.classList.toggle('nv-dark', on);
    doc.documentElement.style.colorScheme = on ? 'dark' : '';
    body.style.background = on ? '#0B1320' : '';
    if (on) { requestAnimationFrame(contrastPass); setTimeout(contrastPass, 600); setTimeout(contrastPass, 1500); }
    if (dm) { dm.setAttribute('aria-pressed', on); dm.setAttribute('title', on ? 'Switch to light mode' : 'Switch to dark mode'); }
    try { localStorage.setItem('nv-dark', on ? '1' : '0'); } catch (e) {}
  }
  if (dm) dm.addEventListener('click', function () { setDark(!isDark()); });
  var cpT = 0; window.addEventListener('scroll', function () { if (!isDark()) return; clearTimeout(cpT); cpT = setTimeout(contrastPass, 350); }, { passive: true });
  window.addEventListener('load', function () { if (isDark()) contrastPass(); });
  if (header) { var lastS = body.classList.contains('nv-scrolled'); new MutationObserver(function () { var s = body.classList.contains('nv-scrolled'); if (s !== lastS) { lastS = s; if (isDark()) { unpaint(header); Object.keys(DARK).forEach(function (k) { page.style.removeProperty(k); doc.documentElement.style.removeProperty(k); }); paint(header); Object.keys(DARK).forEach(function (k) { page.style.setProperty(k, DARK[k]); doc.documentElement.style.setProperty(k, DARK[k]); }); requestAnimationFrame(fixHeader); } } }).observe(body, { attributes: true, attributeFilter: ['class'] }); }
  try { if (localStorage.getItem('nv-dark') === '1') setTimeout(function () { setDark(true); }, 60); } catch (e) {}

})();
