// Shared helpers for the PHP backend (no accounts in localStorage anymore).
var JM = (function () {
  function token() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function peso(n) {
    return '\u20b1' + Number(n || 0).toFixed(2);
  }

  function handleResponse(response) {
    return response.json().catch(function () { return {}; }).then(function (payload) {
      if (!response.ok || !payload.ok) {
        var err = new Error(payload.error || 'Request failed. Please try again.');
        err.status = response.status;
        throw err;
      }
      return payload;
    });
  }

  function get(url) {
    return fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    }).then(handleResponse);
  }

  function api(url, data) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': token()
      },
      body: JSON.stringify(data || {})
    }).then(handleResponse);
  }

  return { token: token, peso: peso, get: get, api: api };
})();

// Flash messages close themselves after a while.
(function () {
  var wrap = document.getElementById('flashWrap');
  if (!wrap) return;

  function dismiss(node) {
    if (!node || node.classList.contains('out')) return;
    node.classList.add('out');
    setTimeout(function () { if (node.parentNode) node.parentNode.removeChild(node); }, 300);
  }

  wrap.querySelectorAll('.flash').forEach(function (flash) {
    var close = flash.querySelector('.flash-close');
    if (close) close.addEventListener('click', function () { dismiss(flash); });
    setTimeout(function () { dismiss(flash); }, 6000);
  });
})();
