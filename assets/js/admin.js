// Admin panel: approval countdowns, search, confirmations and reason prompts.
(function () {
  if (document.body.getAttribute('data-page') !== 'admin') return;

  /* ----- live "expires in" countdown for pending registrations ----- */
  function updateCountdowns() {
    document.querySelectorAll('[data-expires-ms]').forEach(function (el) {
      var expires = parseInt(el.getAttribute('data-expires-ms'), 10);
      if (!expires) return;

      var left = expires - Date.now();
      var row = el.closest('tr');
      var badge = row ? row.querySelector('.badge') : null;

      if (left <= 0) {
        el.textContent = 'Expired';
        el.classList.add('bad');
        if (badge) {
          badge.textContent = 'Expired';
          badge.className = 'badge expired';
        }
        var approve = row ? row.querySelector('button[value="approve"]') : null;
        if (approve) approve.remove();
        return;
      }

      var minutes = Math.floor(left / 60000);
      var seconds = Math.floor((left % 60000) / 1000);
      el.textContent = minutes > 0
        ? minutes + 'm ' + seconds + 's left'
        : seconds + 's left';

      if (left < 5 * 60000) el.classList.add('bad');
      else el.classList.remove('bad');
    });
  }

  updateCountdowns();
  setInterval(updateCountdowns, 1000);

  /* ----- search players ----- */
  var search = document.getElementById('search');
  if (search) {
    search.addEventListener('input', function () {
      var query = search.value.trim().toLowerCase();
      var rows = document.querySelectorAll('#userRows tr[data-player]');
      var shown = 0;

      rows.forEach(function (row) {
        var match = row.getAttribute('data-player').toLowerCase().indexOf(query) > -1;
        row.hidden = !match;
        if (match) shown++;
      });

      var msg = document.getElementById('adminMsg');
      if (msg) {
        msg.textContent = (query && shown === 0) ? 'No player matches your search.' : '';
        msg.className = 'msg';
      }
    });
  }

  /* ----- confirm dangerous actions ----- */
  document.addEventListener('click', function (e) {
    var button = e.target.closest ? e.target.closest('[data-confirm]') : null;
    if (!button) return;
    if (!window.confirm(button.getAttribute('data-confirm'))) {
      e.preventDefault();
      e.stopPropagation();
    }
  });

  /* ----- ask for a rejection reason ----- */
  document.querySelectorAll('[data-reason]').forEach(function (button) {
    button.addEventListener('click', function (e) {
      var reason = window.prompt('Reason for rejecting this registration (optional):', '');
      if (reason === null) {
        e.preventDefault();
        return;
      }
      if (button.form && button.form.reason) {
        button.form.reason.value = reason;
      }
    });
  });

  /* ----- PC status dropdowns save immediately ----- */
  document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
    select.addEventListener('change', function () {
      if (select.form) select.form.submit();
    });
  });

  /* ----- open collapsed sections when linked with #hash ----- */
  function openHashSection() {
    var hash = window.location.hash;
    if (!hash || hash.length < 2) return;

    var target;
    try { target = document.querySelector(hash); } catch (err) { return; }
    if (!target) return;

    target.querySelectorAll('details').forEach(function (details) { details.open = true; });
    var parentDetails = target.closest('details');
    while (parentDetails) {
      parentDetails.open = true;
      parentDetails = parentDetails.parentElement ? parentDetails.parentElement.closest('details') : null;
    }
    target.scrollIntoView();
  }

  window.addEventListener('hashchange', openHashSection);
  openHashSection();
})();
