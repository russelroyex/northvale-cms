/* NorthVale CMS — first-party, cookie-less page analytics. */
(function () {
  var s = document.currentScript; if (!s || navigator.doNotTrack === '1' || window.__nvTracked) return;
  window.__nvTracked = true;
  var ep = s.getAttribute('data-endpoint'), start = Date.now(), pv = null, sent = false;
  function post(body, beacon) {
    var data = JSON.stringify(body);
    if (beacon && navigator.sendBeacon) return navigator.sendBeacon(ep, new Blob([data], { type: 'application/json' }));
    return fetch(ep, { method: 'POST', body: data, keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'application/json' } });
  }
  post({ t: 'pv', u: location.pathname + location.search, r: document.referrer, ti: document.title })
    .then(function (r) { return r.status === 200 ? r.json() : null; }).then(function (j) { pv = j; }).catch(function () {});
  function ping() { if (!pv || sent) return; sent = true; post({ t: 'ping', id: pv.id, k: pv.k, d: Math.round((Date.now() - start) / 1000) }, true); }
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') ping(); else sent = false; });
  window.addEventListener('pagehide', ping);
  window.nvTrack = function () {};
})();
