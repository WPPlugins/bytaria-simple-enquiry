/* Bytaria Simple Enquiry: cached-page tokens, private tab-scoped recovery, uncached results. */
(function () {
  'use strict';
  var ttl = 15 * 60 * 1000;
  function key() { return 'bse-draft:' + location.origin + location.pathname; }
  function save(form) {
    try {
      var fields = {};
      Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || !/^bse_(name|email|phone|location|message|extra\[\d+\])$/.test(el.name)) return;
        if (el.type === 'checkbox' || el.type === 'radio') return;
        fields[el.name] = el.value;
      });
      sessionStorage.setItem(key(), JSON.stringify({time: Date.now(), fields: fields}));
    } catch (e) { /* Storage can be disabled; submission still works. */ }
  }
  function clear() { try { sessionStorage.removeItem(key()); } catch (e) {} }
  function restore(form) {
    try {
      var item = JSON.parse(sessionStorage.getItem(key()) || 'null');
      if (!item || Date.now() - item.time > ttl) { clear(); return; }
      Object.keys(item.fields).forEach(function (name) {
        var el = form.elements.namedItem(name);
        if (el && typeof el.value === 'string') el.value = item.fields[name];
      });
    } catch (e) { clear(); }
  }
  function show(wrap, status) {
    var el = wrap.querySelector('.bse-result-notice');
    if (!el) return;
    el.classList.remove('bse-success', 'bse-error');
    el.classList.add(status === 'success' ? 'bse-success' : 'bse-error');
    el.textContent = status === 'success' ? el.dataset.bseSuccess : (status === 'rate_limited' ? el.dataset.bseRate : el.dataset.bseError);
    el.hidden = false;
  }
  document.addEventListener('DOMContentLoaded', function () {
    var forms = document.querySelectorAll('form.bse-form[data-bse-refresh]');
    if (!forms.length) return;
    var params = new URLSearchParams(location.search);
    var status = params.get('bse_status');
    var token = params.get('bse_token');
    if (!/^(success|error|rate_limited)$/.test(status || '') || !/^[a-f0-9]{32}$/.test(token || '')) return;
    var form = forms[0], wrap = form.closest('.bse-form-wrap');
    var body = 'action=bse_result&token=' + encodeURIComponent(token);
    fetch(form.dataset.bseResult, {method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: body})
      .then(function (response) { if (!response.ok) throw new Error('Result unavailable'); return response.json(); })
      .then(function (response) {
        if (!response.success || !response.data || response.data.status !== status) throw new Error('Invalid result');
        if (status === 'success') clear(); else restore(form);
        show(wrap, status);
      }).catch(function () { /* Do not show an unverified result. Retain draft for retry. */ })
      .then(function () {
        // Remove the one-time token from the address bar and browser history.
        try { params.delete('bse_status'); params.delete('bse_token');
          var query = params.toString();
          history.replaceState(null, '', location.pathname + (query ? '?' + query : '') + location.hash);
        } catch (e) {}
      });
  });
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || !form.matches || !form.matches('form.bse-form[data-bse-refresh]') || form.dataset.bseReady === '1') return;
    event.preventDefault();
    if (form.dataset.bseBusy === '1') return;
    save(form);
    form.dataset.bseBusy = '1';
    var button = form.querySelector('button[type="submit"]');
    if (button) button.disabled = true;
    var notice = form.querySelector('.bse-token-error');
    if (!notice) {
      notice = document.createElement('p');
      notice.className = 'bse-token-error';
      notice.setAttribute('role', 'alert');
      form.insertBefore(notice, form.firstChild);
    }
    notice.textContent = '';
    fetch(form.dataset.bseRefresh, {method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'action=bse_refresh_token'})
      .then(function (response) { if (!response.ok) throw new Error('Token unavailable'); return response.json(); })
      .then(function (response) {
        if (!response.success || !response.data) throw new Error('Invalid token response');
        var data = response.data;
        if (typeof data.nonce !== 'string' || typeof data.signature !== 'string' || !Number.isInteger(data.started)) throw new Error('Invalid token data');
        form.elements['bse_nonce'].value = data.nonce;
        form.elements['bse_started'].value = data.started;
        form.elements['bse_signature'].value = data.signature;
        form.dataset.bseReady = '1';
        HTMLFormElement.prototype.submit.call(form);
      }).catch(function () {
        notice.textContent = form.getAttribute('data-bse-error') || 'Unable to prepare the form. Please check your connection and try again.';
        form.dataset.bseBusy = '0';
        if (button) button.disabled = false;
      });
  }, true);
}());
