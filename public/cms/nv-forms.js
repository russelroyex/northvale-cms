/* NorthVale CMS — form handling for any theme.
 * Forms in the theme markup have no names; fields are recognised from their labels, placeholders and types.
 * One email field only  -> newsletter signup.  Anything else -> contact enquiry (becomes a Lead).
 * Chip groups (several type="button" in one row, one highlighted) are sent as the selected option.
 */
(function () {
  var doc = document;
  var meta = doc.querySelector('meta[name="csrf-token"]');
  var csrf = meta ? meta.getAttribute('content') : '';
  var script = doc.currentScript;
  var siteKey = script ? script.getAttribute('data-recaptcha') : '';
  var loadedAt = Date.now();
  var ERR = '#B4412F';
  var LANG = (doc.documentElement.getAttribute('lang') || 'en').slice(0, 2);
  var MSG = LANG === 'ar' ? {
    complete: 'يرجى إكمال الحقول المحددة.', many: 'محاولات كثيرة. يرجى الانتظار دقيقة ثم المحاولة مرة أخرى.',
    wrong: 'حدث خطأ ما. يرجى المحاولة مرة أخرى.', network: 'خطأ في الاتصال. يرجى المحاولة مرة أخرى.', thanks: 'شكرًا لك'
  } : {
    complete: 'Please complete the highlighted fields.', many: 'Too many attempts. Please wait a minute and try again.',
    wrong: 'Something went wrong. Please try again.', network: 'Network error. Please try again.', thanks: 'Thank you'
  };

  if (siteKey) {
    var s = doc.createElement('script');
    s.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(siteKey);
    s.async = true; doc.head.appendChild(s);
  }

  function text(el) { return (el && el.textContent || '').replace(/\s+/g, ' ').trim(); }

  function labelFor(input) {
    var lab = input.closest('label');
    if (lab) {
      var t = Array.prototype.map.call(lab.querySelectorAll('span,div'), text).filter(Boolean)[0];
      if (t) return t;
      return text(lab);
    }
    if (input.id) { var l = doc.querySelector('label[for="' + input.id + '"]'); if (l) return text(l); }
    var prev = input.previousElementSibling; if (prev && text(prev).length < 60) return text(prev);
    return input.getAttribute('placeholder') || input.getAttribute('aria-label') || '';
  }

  function classify(label, input) {
    var l = (label + ' ' + (input.getAttribute('placeholder') || '')).toLowerCase();
    var type = (input.getAttribute('type') || '').toLowerCase();
    if (type === 'email' || /e-?mail|البريد|الإيميل|ايميل/.test(l)) return 'email';
    if (type === 'tel' || /phone|mobile|tel\b|whatsapp|هاتف|الجوال|جوال|واتساب/.test(l)) return 'phone';
    if (input.tagName === 'TEXTAREA' || /message|how can we help|tell us|details|project|goals|enquiry|inquiry|رسال|كيف يمكننا|أخبرنا|تفاصيل|مشروع|أهداف|استفسار/.test(l)) return 'message';
    if (/company|organi[sz]ation|business|brand|شركة|الشركة|مؤسسة|المؤسسة|علامة/.test(l)) return 'company';
    if (/budget|ميزانية|الميزانية/.test(l)) return 'budget';
    if (/service|interest|help with|need help|خدمة|الخدمة|اهتمام/.test(l)) return 'service';
    if (/name|اسم|الاسم/.test(l)) return 'name';
    return null;
  }

  function isRequired(label, input) {
    return /\*/.test(label) || input.required || (input.getAttribute('type') || '') === 'email';
  }

  function chipGroups(form) {
    var groups = [], seen = new Set();
    form.querySelectorAll('button[type="button"]').forEach(function (b) {
      var p = b.parentElement; if (!p || seen.has(p)) return; seen.add(p);
      var btns = Array.prototype.filter.call(p.children, function (c) { return c.tagName === 'BUTTON'; });
      if (btns.length < 2) return;
      var label = '';
      var host = p.parentElement;
      if (host) { var first = host.firstElementChild; if (first && first !== p) label = text(first); }
      groups.push({ label: label, buttons: btns });
    });
    return groups;
  }

  function selectedChip(g) {
    var st = g.buttons.map(function (b) { return b.getAttribute('style') || ''; });
    var counts = {}; st.forEach(function (s) { counts[s] = (counts[s] || 0) + 1; });
    for (var i = 0; i < st.length; i++) if (counts[st[i]] === 1 && g.buttons.length > 2) return text(g.buttons[i]);
    return '';
  }

  function setError(input, on) {
    if (!input) return;
    if (on) { if (input.__nvBorder === undefined) input.__nvBorder = input.style.borderColor; input.style.borderColor = ERR; input.setAttribute('aria-invalid', 'true'); }
    else { if (input.__nvBorder !== undefined) input.style.borderColor = input.__nvBorder; input.removeAttribute('aria-invalid'); }
    var lab = input.closest('label');
    var span = lab && lab.querySelector('span');
    if (span) { if (on) { if (span.__nvColor === undefined) span.__nvColor = span.style.color; span.style.color = ERR; } else if (span.__nvColor !== undefined) span.style.color = span.__nvColor; }
  }

  function note(form, msg, ok) {
    var n = form.querySelector('.nv-form-note');
    if (!n) {
      n = doc.createElement('div'); n.className = 'nv-form-note'; n.setAttribute('role', 'status');
      n.style.cssText = 'margin-top:10px;font-size:13px;line-height:1.4';
      form.appendChild(n);
    }
    n.style.color = ok ? 'inherit' : ERR; n.textContent = msg || '';
  }

  function captcha(action) {
    return new Promise(function (resolve) {
      if (!siteKey || !window.grecaptcha) return resolve('');
      window.grecaptcha.ready(function () { window.grecaptcha.execute(siteKey, { action: action }).then(resolve, function () { resolve(''); }); });
    });
  }

  doc.querySelectorAll('form').forEach(function (form) {
    if (form.closest('[data-nv-ignore]')) return;
    var inputs = Array.prototype.filter.call(form.querySelectorAll('input,textarea,select'), function (i) {
      var t = (i.getAttribute('type') || '').toLowerCase(); return t !== 'hidden' && t !== 'submit' && t !== 'button';
    });
    var kind = inputs.length === 1 && classify(labelFor(inputs[0]), inputs[0]) === 'email' ? 'newsletter' : 'contact';
    form.setAttribute('data-nv-form', kind);

    // honeypot (bots fill it, people never see it)
    var hp = doc.createElement('input'); hp.type = 'text'; hp.name = 'website'; hp.tabIndex = -1; hp.autocomplete = 'off';
    hp.setAttribute('aria-hidden', 'true'); hp.style.cssText = 'position:absolute!important;left:-10000px!important;width:1px;height:1px;opacity:0';
    form.appendChild(hp);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('[type="submit"]') || form.querySelector('button:not([type="button"])');
      if (form.__nvBusy || (btn && btn.disabled)) return;
      var payload = { website: hp.value, _ts: loadedAt, _lang: LANG, extra: {} }, invalid = [];
      inputs.forEach(function (i) {
        var label = labelFor(i), key = classify(label, i), v = (i.type === 'checkbox' ? (i.checked ? '1' : '') : (i.value || '')).trim();
        setError(i, false);
        if (i.type === 'checkbox') { if (/agree|consent|privacy/i.test(label + text(i.parentElement))) payload.consent = !!i.checked; return; }
        if (isRequired(label, i) && !v) invalid.push(i);
        if (key === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) invalid.push(i);
        if (key && !payload[key]) payload[key] = v; else if (v) payload.extra[(label || 'field').replace(/[*:]/g, '').trim().slice(0, 60)] = v;
      });
      chipGroups(form).forEach(function (g) {
        var v = selectedChip(g); if (!v) return;
        var key = /budget|ميزانية/i.test(g.label) ? 'budget' : (/help|service|interest|need|خدمة|الخدمة|مساعدة|اهتمام/i.test(g.label) ? 'service' : null);
        if (key && !payload[key]) payload[key] = v; else payload.extra[g.label.replace(/^\d+\s*·\s*/, '').slice(0, 60) || 'option'] = v;
      });
      if (kind === 'contact' && !payload.name) {
        // single-field "name" missing from some designs: use the email's local part
        if (payload.email) payload.name = payload.email.split('@')[0];
      }
      if (invalid.length) { invalid.forEach(function (i) { setError(i, true); }); invalid[0].focus(); note(form, MSG.complete, false); return; }
      form.__nvBusy = true;
      var label = btn ? btn.innerHTML : '';
      if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
      captcha(kind).then(function (token) {
        payload._captcha = token;
        return fetch(kind === 'newsletter' ? '/forms/newsletter' : '/forms/contact', {
          method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify(payload)
        });
      }).then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
        .then(function (res) {
          form.__nvBusy = false;
          if (res.status === 200 && res.body.ok) {
            if (btn) btn.textContent = res.body.message || MSG.thanks;
            inputs.forEach(function (i) { if (i.type !== 'checkbox') i.value = ''; });
            note(form, '', true);
            if (window.nvTrack) window.nvTrack('form_submit', kind);
            return;
          }
          if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); btn.innerHTML = label; }
          if (res.status === 422 && res.body.errors) {
            Object.keys(res.body.errors).forEach(function (k) {
              inputs.forEach(function (i) { if (classify(labelFor(i), i) === k) setError(i, true); });
            });
            note(form, res.body.errors[Object.keys(res.body.errors)[0]][0], false);
          } else if (res.status === 429) {
            note(form, MSG.many, false);
          } else {
            note(form, (res.body && res.body.message) || MSG.wrong, false);
          }
        }).catch(function () {
          form.__nvBusy = false;
          if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); btn.innerHTML = label; }
          note(form, MSG.network, false);
        });
    });
  });
})();
