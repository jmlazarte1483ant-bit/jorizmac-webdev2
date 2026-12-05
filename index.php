<?php
declare(strict_types=1);
require __DIR__ . '/config/bootstrap.php';

$title = 'JorizMac Extreme Internet Cafe';
$homeUser = current_user();
include __DIR__ . '/header.php';
?>
<main>
<section class="hero">
  <div class="banner"><img src="assets/img/banner.jpg" alt="JorizMac Extreme Internet Cafe banner"></div>
  <div class="hero-inner">
    <div class="logo-ring"><img src="assets/img/logo.jpg" alt="JorizMac Extreme logo"></div>
    <h1>JorizMac <em>Extreme</em></h1>
    <p class="tag">Internet Cafe</p>
    <p class="lead">High-end gaming PCs, fast fiber internet, and a crew that plays to win. Reserve your seat and jump in.</p>
    <div class="cta">
      <?php if ($homeUser): ?>
        <a class="btn" href="<?= $homeUser['role'] === 'admin' ? 'admin.php' : 'dashboard.php' ?>">
          <?= $homeUser['role'] === 'admin' ? 'Open admin panel' : 'Go to my dashboard' ?>
        </a>
      <?php else: ?>
        <a class="btn" href="register.php">Create account</a>
        <a class="btn btn-ghost" href="login.php">Log in</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<section id="games" class="section">
  <h2>Games on every PC</h2>
  <div class="grid">
    <article class="card"><h3>PUBG Mobile</h3><p>Squad up and chase the chicken dinner on our emulator rigs.</p></article>
    <article class="card"><h3>Dota 2</h3><p>Low ping, 144Hz screens, and mechanical keyboards for every lane.</p></article>
    <article class="card"><h3>Mobile Legends</h3><p>Rank up with your team in a comfortable, air-conditioned room.</p></article>
    <article class="card"><h3>Valorant &amp; more</h3><p>Ask the counter for the full game library installed on each PC.</p></article>
  </div>
</section>

<section id="rates" class="section alt">
  <h2>Rates</h2>
  <div class="grid">
    <div class="card price"><h3>Regular</h3><strong>₱20<small>/hr</small></strong><p>Standard gaming PC</p></div>
    <div class="card price hot"><h3>Extreme</h3><strong>₱30<small>/hr</small></strong><p>High-end PC, 144Hz monitor</p></div>
    <div class="card price"><h3>Night owl</h3><strong>₱100<small>/5 hrs</small></strong><p>Open 10 PM – 6 AM</p></div>
  </div>
  <p class="note">Sample rates. Edit these in index.php.</p>
</section>

<section id="about" class="section">
  <h2>About us</h2>
  <div class="about-grid">
    <div>
      <h3 class="about-name">Jorizmac Internet Cafe &amp; Online Games</h3>
      <p>We are an internet caf&eacute; and online gaming hub in Antipolo. Play PUBG Mobile, Dota 2 and other online games on our gaming PCs, with a Regular area and a VIP area.</p>
      <p>Create an account, top up your balance online, and check which computers are free before you walk in.</p>
    </div>
    <div class="facts">
      <div><strong>1.5K</strong><span>Facebook followers</span></div>
      <div><strong>50</strong><span>Gaming PCs</span></div>
      <div><strong>2</strong><span>Areas: Regular &amp; VIP</span></div>
    </div>
  </div>
</section>

<section id="contact" class="section alt">
  <h2>Contact us</h2>
  <div class="contact-grid">
    <div class="c-card"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><h3>Visit us</h3>
      <p>2nd Flr. Maylor 2 Plaza Building<br>Near Andoks, Antipolo, Philippines 1870</p>
      <a class="btn btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=Maylor+2+Plaza+Building+Antipolo+Philippines">Open in Google Maps</a></div>
    <div class="c-card"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><h3>Email</h3>
      <p><a href="mailto:joizmac1979@gmail.com">joizmac1979@gmail.com</a></p>
      <a class="btn btn-sm" href="mailto:joizmac1979@gmail.com">Send an email</a></div>
    <div class="c-card"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/></svg><h3>Facebook &amp; Messenger</h3>
      <p>Jorizmac Internet Cafe &amp; Online Games</p>
      <div class="c-actions"><a class="btn btn-sm" target="_blank" rel="noopener" href="https://m.me/jorizmac1979">Message us</a>
      <a class="btn btn-sm btn-ghost" target="_blank" rel="noopener" href="https://www.facebook.com/jorizmac1979">Visit page</a></div></div>
    <div class="c-card"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><h3>Opening hours</h3>
      <p>Hours can change. Please check our Facebook page for today&rsquo;s opening hours.</p></div>
  </div>
</section>
</main>
<footer class="footer">
  <p><strong>Jorizmac Internet Cafe &amp; Online Games</strong></p>
  <p>2nd Flr. Maylor 2 Plaza Building Near Andoks, Antipolo, Philippines 1870</p>
  <p>&copy; <?= date("Y") ?> JorizMac Extreme Internet Cafe</p>
</footer>
<script src="assets/js/main.js"></script>
</body></html>
