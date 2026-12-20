/* zenX Order Alert: chime + toast when a new online order arrives.
 * Config comes from window.ZENX_ORDER_ALERT_CONFIG set by the admin
 * head injection or the POS observer. Browsers block audio until the
 * user interacts with the page, so the first click/keypress unlocks
 * the chime; the bell button doubles as mute + test. */
(function () {
  var cfg = window.ZENX_ORDER_ALERT_CONFIG;
  if (!cfg || !cfg.endpoint || window.__zenxOrderAlert) return;
  window.__zenxOrderAlert = true;

  var since = parseInt(cfg.initial, 10) || 0;
  var pollMs = Math.max(5, parseInt(cfg.pollSeconds, 10) || 20) * 1000;
  var repeatMs = Math.max(15, parseInt(cfg.repeatSeconds, 10) || 60) * 1000;
  var tabId = Math.random().toString(36).slice(2);
  var audioCtx = null;
  var pending = null;      // {orders:[...], repeats:n, timer:id}
  var toastEl = null;

  function lsGet(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function lsSet(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function muted() { var v = lsGet('zenxOrderAlertMuted'); if (v === null) v = lsGet('jnsOrderAlertMuted'); return v === '1'; }

  function unlockAudio() {
    if (!audioCtx) {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (AC) audioCtx = new AC();
    }
    if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
  }
  document.addEventListener('pointerdown', unlockAudio, true);
  document.addEventListener('keydown', unlockAudio, true);

  function note(freq, start, dur) {
    var o = audioCtx.createOscillator();
    var g = audioCtx.createGain();
    o.type = 'sine';
    o.frequency.value = freq;
    g.gain.setValueAtTime(0.0001, start);
    g.gain.exponentialRampToValueAtTime(0.35, start + 0.02);
    g.gain.exponentialRampToValueAtTime(0.0001, start + dur);
    o.connect(g).connect(audioCtx.destination);
    o.start(start);
    o.stop(start + dur + 0.05);
  }
  function chime() {
    unlockAudio();
    if (!audioCtx) return;
    var t = audioCtx.currentTime + 0.05;
    // Two rounds of a rising three-note bell.
    [0, 0.85].forEach(function (off) {
      note(659.25, t + off, 0.5);        // E5
      note(880.00, t + off + 0.18, 0.5); // A5
      note(1318.51, t + off + 0.36, 0.7);// E6
    });
  }

  function money(v) {
    return '$' + Number(v || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }

  function ack(id) {
    if (id) lsSet('zenxOrderAlertAck', String(id));
    if (pending && pending.timer) clearInterval(pending.timer);
    pending = null;
    if (toastEl) { toastEl.remove(); toastEl = null; }
  }
  function ackedId() { return parseInt(lsGet('zenxOrderAlertAck') || lsGet('jnsOrderAlertAck'), 10) || 0; }

  function showToast(orders) {
    if (toastEl) toastEl.remove();
    var last = orders[orders.length - 1];
    var extra = orders.length > 1 ? ' (+' + (orders.length - 1) + ' more)' : '';
    toastEl = document.createElement('div');
    toastEl.setAttribute('role', 'alert');
    toastEl.style.cssText = 'position:fixed;top:16px;right:16px;z-index:2147483000;'
      + 'background:#14532d;color:#fff;border-radius:14px;padding:14px 16px;'
      + 'box-shadow:0 10px 30px rgba(0,0,0,.35);font:15px/1.45 system-ui,sans-serif;'
      + 'max-width:min(360px,90vw);cursor:pointer;';
    toastEl.innerHTML = '<strong style="font-size:17px;">🔔 New order #' + last.id + extra + '</strong><br>'
      + esc(last.name) + ' &mdash; ' + money(last.total)
      + '<br><span style="opacity:.85;font-size:13px;">'
      + (cfg.ordersUrl ? 'Click to view orders.' : 'Click to dismiss.')
      + ' Chime repeats until dismissed.</span>';
    toastEl.title = 'Dismiss order alert';
    toastEl.addEventListener('click', function () {
      ack(last.id);
      if (cfg.ordersUrl) window.location.href = cfg.ordersUrl;
    });
    document.body.appendChild(toastEl);
  }

  /* Only one tab in this browser chimes for a given order; other tabs
   * still show the toast silently. Different computers each chime. */
  function claimSound(id) {
    var raw = lsGet('zenxOrderAlertClaim') || lsGet('jnsOrderAlertClaim');
    if (raw) {
      try {
        var c = JSON.parse(raw);
        if (c.id === id && c.tab !== tabId && (Date.now() - c.t) < 15000) return false;
      } catch (e) {}
    }
    lsSet('zenxOrderAlertClaim', JSON.stringify({id: id, t: Date.now(), tab: tabId}));
    return true;
  }

  function alertOrders(orders) {
    var last = orders[orders.length - 1];
    if (last.id <= ackedId()) return;
    showToast(orders);
    if (muted()) return;
    if (!claimSound(last.id)) return;
    chime();
    if (pending && pending.timer) clearInterval(pending.timer);
    pending = {id: last.id, repeats: 0, timer: null};
    pending.timer = setInterval(function () {
      if (!pending || ackedId() >= pending.id || muted() || pending.repeats >= 10) {
        if (pending && pending.timer) clearInterval(pending.timer);
        if (ackedId() >= (pending ? pending.id : 0) && toastEl) { toastEl.remove(); toastEl = null; }
        pending = null;
        return;
      }
      pending.repeats++;
      chime();
    }, repeatMs);
  }

  function poll() {
    fetch(cfg.endpoint + '&since=' + since, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: {'X-Requested-With': 'XMLHttpRequest'}
    }).then(function (r) { return r.json(); }).then(function (data) {
      if (!data || !data.ok) return;
      if (data.latest > since) since = data.latest;
      if (data.orders && data.orders.length) alertOrders(data.orders);
    }).catch(function () { /* silent; next poll retries */ });
  }

  function bell() {
    var b = document.createElement('button');
    b.type = 'button';
    b.id = 'zenx-order-alert-bell';
    b.style.cssText = 'position:fixed;bottom:16px;right:16px;z-index:2147483000;'
      + 'border:0;border-radius:999px;padding:9px 14px;cursor:pointer;'
      + 'background:#14532d;color:#fff;font:600 13px system-ui,sans-serif;'
      + 'box-shadow:0 6px 18px rgba(0,0,0,.3);opacity:.92;';
    function paint() {
      b.textContent = muted() ? '🔕 Order alerts muted' : '🔔 Order alerts on';
      b.title = muted() ? 'Click to unmute order alerts (plays a test chime)'
                        : 'Click to mute order alerts on this computer';
    }
    b.addEventListener('click', function () {
      var nowMuted = !muted();
      lsSet('zenxOrderAlertMuted', nowMuted ? '1' : '0');
      paint();
      if (!nowMuted) { unlockAudio(); chime(); }
      if (nowMuted && pending) ack(pending.id);
    });
    paint();
    document.body.appendChild(b);
  }

  function start() {
    bell();
    setInterval(poll, pollMs);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) poll();
    });
  }
  if (document.body) start();
  else document.addEventListener('DOMContentLoaded', start);
})();
