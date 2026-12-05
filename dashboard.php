<?php
declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

$user = require_login('player');
sync_system_state();

// Refresh the account after housekeeping (balance/status may have changed).
$user = current_user(true);
if (!$user || $user['status'] !== 'active') {
    logout_user();
    flash('This account is no longer active. Please see the cafe counter.', 'bad');
    redirect('login.php');
}

$statement = db()->prepare(
    "SELECT r.id, r.pc_id, r.rate, r.ends_at
       FROM reservations r
      WHERE r.user_id = ? AND r.status = 'active'
      ORDER BY r.ends_at ASC
      LIMIT 1"
);
$statement->execute([$user['id']]);
$activeReservation = $statement->fetch() ?: null;

$title = 'Home | JorizMac Extreme';
$bodyClass = 'home';
$page = 'dashboard';
include __DIR__ . '/header.php';
?>
<main class="home-wrap">
  <section class="home-top">
    <div>
      <p class="eyebrow">Welcome back</p>
      <h1>Hello, <span id="uname"><?= e($user['username']) ?></span></h1>
      <?php if ($activeReservation): ?>
        <p class="reservation-note">
          PC <?= (int) $activeReservation['pc_id'] ?> is reserved for you until
          <strong><?= e(date('g:i A', strtotime((string) $activeReservation['ends_at']))) ?></strong>.
        </p>
      <?php endif; ?>
    </div>
    <div class="clock" aria-live="off">
      <div id="clockTime">--:--:--</div>
      <div id="clockDate"></div>
    </div>
  </section>

  <section class="stats">
    <div class="stat balance" id="topup">
      <span class="label">Account balance</span>
      <strong>&#8369;<span id="balance"><?= money_string($user['balance']) ?></span></strong>
      <div class="chips">
        <button type="button" class="chip" data-amt="50">+50</button>
        <button type="button" class="chip" data-amt="100">+100</button>
        <button type="button" class="chip" data-amt="200">+200</button>
        <button type="button" class="chip" data-amt="500">+500</button>
      </div>
      <div class="topup-row">
        <input type="number" id="amt" min="10" max="10000" step="10" placeholder="Other amount">
        <button type="button" class="btn btn-sm" id="topupBtn">Top up</button>
      </div>
      <p class="hint">Pay with GCash or PayMaya</p>
      <p class="msg" id="topupMsg"></p>
    </div>
    <div class="stat"><span class="label">Regular PCs (1&ndash;30)</span><strong><span id="cntReg">0</span><small>/30 free</small></strong><p>&#8369;20 per hour</p></div>
    <div class="stat vip"><span class="label">VIP PCs (31&ndash;50)</span><strong><span id="cntVip">0</span><small>/20 free</small></strong><p>&#8369;30 per hour</p></div>
  </section>

  <section id="pcs" class="pcs">
    <div class="pcs-head">
      <h2>Computer stations</h2>
      <div class="tabs" role="tablist">
        <button class="tab on" data-f="all">All</button>
        <button class="tab" data-f="reg">Regular</button>
        <button class="tab" data-f="vip">VIP</button>
      </div>
    </div>
    <div class="legend">
      <span class="dot ok"></span> Available
      <span class="dot busy"></span> In use
      <span class="dot maint"></span> Maintenance
      <span class="dot off"></span> Not available
      <span class="live">&#9679; Live</span>
    </div>
    <div id="pcGrid"><p class="hint">Loading computers&hellip;</p></div>
  </section>

  <div class="picked" id="picked" hidden>
    <div><strong id="pkTitle"></strong><p id="pkInfo"></p></div>
    <button type="button" class="btn btn-sm" id="pkBtn">Reserve 1 hour</button>
  </div>
</main>

<div class="modal" id="payModal" hidden role="dialog" aria-modal="true" aria-labelledby="payTitle">
  <div class="modal-box">
    <div id="payStep1">
      <h2 id="payTitle">Choose payment method</h2>
      <p class="sub">Top up <strong id="payAmt1"></strong></p>
      <div class="methods">
        <button type="button" class="method" data-m="gcash"><span class="logo gcash">G</span> GCash</button>
        <button type="button" class="method" data-m="maya"><span class="logo maya">m</span> PayMaya</button>
      </div>
      <button type="button" class="btn btn-ghost full" id="payBack">Cancel</button>
    </div>
    <div id="payStep2" hidden>
      <h2>Scan to pay</h2>
      <p class="sub">Pay <strong id="payAmt2"></strong> with <span id="payName"></span></p>
      <div class="qr" id="qrBox"></div>
      <div class="bar"><span id="payBar"></span></div>
      <p class="pay-status" id="payStatus">Waiting for payment...</p>
      <p class="demo">Demo only. No real payment is made. It completes by itself in 10 seconds.</p>
      <button type="button" class="btn btn-ghost full" id="payCancel">Cancel payment</button>
    </div>
    <div id="payDone" hidden>
      <div class="check">&#10003;</div>
      <h2>Payment successful</h2>
      <p class="sub" id="doneInfo"></p>
      <button type="button" class="btn full" id="payClose">Done</button>
    </div>
  </div>
</div>
<script src="assets/js/main.js"></script>
<script src="assets/js/home.js"></script>
</body></html>
