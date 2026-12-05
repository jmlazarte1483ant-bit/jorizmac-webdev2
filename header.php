<?php
$currentUser = current_user();
if ($currentUser && $currentUser['status'] !== 'active') {
    $currentUser = null;
}
$flashes = take_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title ?? APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@500;700&family=Orbitron:wght@800;900&family=Rajdhani:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($bodyClass ?? '') ?>" data-page="<?= e($page ?? '') ?>">
<header class="nav">
  <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo.jpg" alt=""> JORIZMAC <span>extreme</span></a>
  <?php if ($currentUser): ?>
    <?php if ($currentUser['role'] === 'admin'): ?>
    <nav>
      <a href="admin.php">Players</a>
      <a href="admin.php#approvals">Approvals</a>
      <a href="admin.php#pcs-admin">Computers</a>
      <span class="who"><?= e($currentUser['username']) ?></span>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
    <?php else: ?>
    <nav>
      <a href="dashboard.php">Home</a>
      <a href="dashboard.php#topup">Top up</a>
      <a href="dashboard.php#pcs">Computers</a>
      <span class="who"><?= e($currentUser['username']) ?></span>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
    <?php endif; ?>
  <?php else: ?>
  <nav>
    <a href="index.php#games">Games</a>
    <a href="index.php#rates">Rates</a>
    <a href="index.php#about">About</a>
    <a href="index.php#contact">Contact</a>
    <a href="login.php">Log in</a>
    <a class="btn btn-sm" href="register.php">Sign up</a>
  </nav>
  <?php endif; ?>
</header>
<?php if ($flashes): ?>
<div class="flash-wrap" id="flashWrap">
  <?php foreach ($flashes as $flash): ?>
    <div class="flash <?= $flash['t'] === 'ok' ? 'ok' : 'bad' ?>">
      <span><?= e($flash['m']) ?></span>
      <button type="button" class="flash-close" aria-label="Close message">&times;</button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
