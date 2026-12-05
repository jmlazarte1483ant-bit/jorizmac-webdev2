// Player dashboard: live clock, top up (GCash/PayMaya demo), and PC reservations.
(function () {
  var $ = function (id) { return document.getElementById(id); };
  if (!$('pcGrid')) return;

  var balanceEl = $('balance');
  var bal = parseFloat(balanceEl ? balanceEl.textContent : '0') || 0;
  var clockTimer, pollTimer, payTimer = null;
  var pcs = [], filter = 'all', picked = null, myReservation = null;
  var pcsSignature = '';

  function showBalance() {
    if (balanceEl) balanceEl.textContent = bal.toFixed(2);
  }
  function say(text, cls) {
    var m = $('topupMsg');
    if (!m) return;
    m.textContent = text;
    m.className = 'msg ' + (cls || '');
  }
  function goLogin() { location.href = 'login.php'; }
  function parseDate(value) {
    return new Date(String(value || '').replace(' ', 'T'));
  }
  function timeLabel(value) {
    var d = parseDate(value);
    if (isNaN(d.getTime())) return '';
    return d.toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit' });
  }
  function handleApiError(err) {
    if (err && err.status === 401) { goLogin(); return true; }
    return false;
  }

  /* ----- live clock ----- */
  function tick() {
    var d = new Date();
    $('clockTime').textContent = d.toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    $('clockDate').textContent = d.toLocaleDateString('en-PH', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
  }
  tick();
  clockTimer = setInterval(tick, 1000);

  /* ----- top up ----- */
  var METHODS = {
    gcash: { key: 'gcash', name: 'GCash', color: '#0b6bff', letter: 'G' },
    maya:  { key: 'maya',  name: 'PayMaya', color: '#00b86b', letter: 'm' }
  };
  var payAmount = 0;

  document.querySelectorAll('.chip').forEach(function (b) {
    b.addEventListener('click', function () {
      $('amt').value = b.dataset.amt;
      markChip(b);
    });
  });
  function markChip(on) {
    document.querySelectorAll('.chip').forEach(function (c) { c.classList.toggle('on', c === on); });
  }
  $('amt').addEventListener('input', function () { markChip(null); });
  $('topupBtn').addEventListener('click', function () {
    var n = parseFloat($('amt').value);
    if (!(n >= 10)) return say('Minimum top up is \u20b110.', 'bad');
    if (n > 10000) return say('Maximum top up is \u20b110,000.', 'bad');
    openPay(Math.round(n * 100) / 100);
  });

  function step(id) {
    ['payStep1', 'payStep2', 'payDone'].forEach(function (x) { $(x).hidden = x !== id; });
  }
  function openPay(n) {
    payAmount = n;
    $('payAmt1').textContent = JM.peso(n);
    step('payStep1');
    $('payModal').hidden = false;
    document.querySelector('#payStep1 .method').focus();
  }
  function closePay() {
    clearInterval(payTimer);
    payTimer = null;
    $('payModal').hidden = true;
  }
  function cancelPay() {
    closePay();
    say('Payment cancelled. No money was added.', 'bad');
  }

  function makeQR(m) { // decorative sample QR (not scannable)
    var N = 25, P = 2, S = N + P * 2, d = '';
    function fd(x, y) { return x === 0 || x === 6 || y === 0 || y === 6 || (x >= 2 && x <= 4 && y >= 2 && y <= 4); }
    for (var y = 0; y < N; y++) for (var x = 0; x < N; x++) {
      var on;
      if (x < 8 && y < 8) on = x < 7 && y < 7 && fd(x, y);
      else if (x >= N - 8 && y < 8) on = x > N - 8 && y < 7 && fd(x - (N - 7), y);
      else if (x < 8 && y >= N - 8) on = x < 7 && y > N - 8 && fd(x, y - (N - 7));
      else if (x >= 9 && x <= 15 && y >= 9 && y <= 15) on = false;
      else on = Math.random() < 0.5;
      if (on) d += 'M' + (x + P) + ' ' + (y + P) + 'h1v1h-1z';
    }
    var c = P + 12.5;
    return '<svg viewBox="0 0 ' + S + ' ' + S + '" role="img" aria-label="Sample QR code for ' + m.name + '">' +
      '<rect width="' + S + '" height="' + S + '" fill="#fff"/><path d="' + d + '" fill="#111"/>' +
      '<rect x="' + (c - 4) + '" y="' + (c - 4) + '" width="8" height="8" rx="1.8" fill="#fff"/>' +
      '<rect x="' + (c - 3.4) + '" y="' + (c - 3.4) + '" width="6.8" height="6.8" rx="1.4" fill="' + m.color + '"/>' +
      '<text x="' + c + '" y="' + (c + 1.9) + '" text-anchor="middle" font-size="5.4" font-weight="700" font-family="Arial,sans-serif" fill="#fff">' + m.letter + '</text></svg>';
  }

  function startPay(key) {
    var m = METHODS[key], t0 = Date.now(), TOTAL = 10000;
    $('payAmt2').textContent = JM.peso(payAmount);
    $('payName').textContent = m.name;
    $('qrBox').innerHTML = makeQR(m);
    $('payBar').style.width = '0%';
    $('payStatus').textContent = 'Waiting for payment... 10s';
    step('payStep2');
    $('payCancel').focus();

    payTimer = setInterval(function () {
      var left = TOTAL - (Date.now() - t0);
      if (left <= 0) return finishPay(m);
      $('payBar').style.width = (100 - left / TOTAL * 100) + '%';
      $('payStatus').textContent = 'Waiting for payment... ' + Math.ceil(left / 1000) + 's';
    }, 100);
  }

  async function finishPay(m) {
    clearInterval(payTimer);
    payTimer = null;
    $('payStatus').textContent = 'Confirming payment...';

    try {
      var data = await JM.api('api/topup.php', { amount: payAmount, method: m.key });
      bal = parseFloat(data.balance) || 0;
      showBalance();
      renderPicked();

      $('doneInfo').textContent = data.message + ' Ref: ' + data.reference;
      step('payDone');
      $('payClose').focus();
      say(data.message, 'good');
      $('amt').value = '';
      markChip(null);
    } catch (err) {
      if (handleApiError(err)) return;
      closePay();
      say(err.message, 'bad');
    }
  }

  document.querySelectorAll('.method').forEach(function (b) {
    b.addEventListener('click', function () { startPay(b.dataset.m); });
  });
  $('payBack').addEventListener('click', cancelPay);
  $('payCancel').addEventListener('click', cancelPay);
  $('payClose').addEventListener('click', closePay);

  function onKey(e) {
    if (e.key !== 'Escape' || $('payModal').hidden) return;
    if ($('payDone').hidden) cancelPay(); else closePay();
  }
  document.addEventListener('keydown', onKey);

  /* ----- computer stations (from MySQL) ----- */
  var LABEL = { available: 'Available', busy: 'In use', maintenance: 'Maintenance', off: 'Not available' };
  var ICON = '<svg viewBox="0 0 48 48" width="40" height="40" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="7" width="38" height="26" rx="3"/><path d="M17 41h14M24 33v8"/><path d="M12 14h10" opacity=".6"/></svg>';

  function get(n) {
    return pcs.filter(function (p) { return p.id === n; })[0] || null;
  }

  function render() {
    var grid = $('pcGrid');
    grid.innerHTML = '';

    [['reg', 'Regular PCs 1\u201330', false], ['vip', 'VIP PCs 31\u201350', true]].forEach(function (g) {
      if (filter !== 'all' && filter !== g[0]) return;

      var h = document.createElement('h3');
      h.className = 'grp' + (g[2] ? ' vip' : '');
      h.textContent = g[1];
      grid.appendChild(h);

      var row = document.createElement('div');
      row.className = 'pc-row';

      pcs.filter(function (p) { return p.vip === g[2]; }).forEach(function (p) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'pc ' + p.status + (p.vip ? ' vip' : '') + (picked === p.id ? ' sel' : '');
        b.innerHTML = ICON + '<span>PC ' + p.id + '</span><em>' + LABEL[p.status] + '</em>';
        b.setAttribute('aria-label', 'PC ' + p.id + (p.vip ? ' VIP ' : ' ') + LABEL[p.status]);
        b.addEventListener('click', function () {
          picked = p.id;
          render();
        });
        row.appendChild(b);
      });

      grid.appendChild(row);
    });

    $('cntReg').textContent = pcs.filter(function (p) { return !p.vip && p.status === 'available'; }).length;
    $('cntVip').textContent = pcs.filter(function (p) { return p.vip && p.status === 'available'; }).length;

    renderPicked();
  }

  function renderPicked() {
    var box = $('picked');
    if (!picked) { box.hidden = true; return; }

    var p = get(picked);
    if (!p) { box.hidden = true; return; }

    box.hidden = false;
    var title = $('pkTitle'), info = $('pkInfo'), btn = $('pkBtn');

    title.textContent = 'PC ' + p.id + (p.vip ? ' (VIP)' : ' (Regular)') + ' \u2013 \u20b1' + p.rate + '/hr';
    btn.disabled = false;
    btn.textContent = 'Reserve 1 hour';

    if (myReservation) {
      if (myReservation.pc_id === p.id) {
        title.textContent = 'PC ' + p.id + ' is yours!';
        info.textContent = '1 hour booked. It is reserved until ' + timeLabel(myReservation.ends_at) + '.';
        btn.disabled = true;
        btn.textContent = 'Reserved';
      } else {
        info.textContent = 'You already have PC ' + myReservation.pc_id + ' reserved until '
          + timeLabel(myReservation.ends_at) + '. Finish that hour before booking another PC.';
        btn.disabled = true;
        btn.textContent = 'Already reserved';
      }
      return;
    }

    if (p.status !== 'available') {
      btn.disabled = true;
      btn.textContent = LABEL[p.status];
      info.textContent = p.status === 'busy'
        ? 'This PC is taken right now. Pick a green one.'
        : p.status === 'maintenance'
          ? 'This PC is under maintenance. Pick a green one.'
          : 'This PC is not available. Pick a green one.';
      return;
    }

    var mins = Math.floor(bal / p.rate * 60);
    info.textContent = 'Your balance covers about ' + Math.floor(mins / 60) + ' hr ' + (mins % 60) + ' min on this PC.';
  }

  $('pkBtn').addEventListener('click', async function () {
    var p = get(picked);
    if (!p || p.status !== 'available' || myReservation) return;

    if (bal < p.rate) {
      $('pkInfo').textContent = 'Not enough balance. Top up at least \u20b1' + p.rate + ' first.';
      return;
    }

    var btn = this;
    btn.disabled = true;
    btn.textContent = 'Reserving...';

    try {
      var data = await JM.api('api/reserve.php', { pc_id: p.id });
      bal = parseFloat(data.balance) || 0;
      showBalance();
      myReservation = { pc_id: data.pc_id, ends_at: data.ends_at };
      say(data.message, 'good');
      await loadPcs();
    } catch (err) {
      if (handleApiError(err)) return;
      $('pkInfo').textContent = err.message;
      btn.disabled = false;
      btn.textContent = 'Reserve 1 hour';
    }
  });

  document.querySelectorAll('.tab').forEach(function (t) {
    t.addEventListener('click', function () {
      document.querySelectorAll('.tab').forEach(function (x) { x.classList.remove('on'); });
      t.classList.add('on');
      filter = t.dataset.f;
      render();
    });
  });

  /* ----- load PCs from the server and poll for changes ----- */
  async function loadPcs() {
    try {
      var data = await JM.get('api/pcs.php');
      var signature = JSON.stringify([data.pcs, data.reservation, data.balance]);

      pcs = data.pcs || [];
      myReservation = data.reservation || null;
      bal = parseFloat(data.balance) || 0;
      showBalance();

      // Only rebuild the grid when something actually changed. Rebuilding on
      // every poll would detach buttons while the player is clicking.
      if (signature !== pcsSignature) {
        pcsSignature = signature;
        render();
      }
    } catch (err) {
      if (handleApiError(err)) return;
      if (!pcs.length) {
        var grid = $('pcGrid');
        grid.innerHTML = '';
        var note = document.createElement('p');
        note.className = 'hint';
        note.textContent = 'Could not load computers. Retrying...';
        grid.appendChild(note);
      }
    }
  }

  showBalance();
  loadPcs();
  pollTimer = setInterval(loadPcs, 5000);

  window.addEventListener('beforeunload', function () {
    clearInterval(clockTimer);
    clearInterval(pollTimer);
    clearInterval(payTimer);
    document.removeEventListener('keydown', onKey);
  });
})();
