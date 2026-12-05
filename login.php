<?php
declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';
sync_system_state();

$existing = current_user();
if ($existing && $existing['status'] === 'active') {
    redirect($existing['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errors[] = 'Enter your username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Wrong username or password.';
        } else {
            switch ($user['status']) {
                case 'pending':
                    $expiresAt = $user['approval_expires_at'] ? strtotime((string) $user['approval_expires_at']) : false;
                    if (!$expiresAt || $expiresAt <= time()) {
                        db()->prepare("UPDATE users SET status = 'expired' WHERE id = ?")->execute([$user['id']]);
                        $errors[] = 'Your registration request expired after 1 hour. Please register again.';
                    } else {
                        $minutesLeft = max(1, (int) ceil(($expiresAt - time()) / 60));
                        $errors[] = 'Your account is waiting for admin approval. About ' . $minutesLeft . ' minute(s) left.';
                    }
                    break;

                case 'rejected':
                    $reason = trim((string) ($user['rejection_reason'] ?? ''));
                    $errors[] = 'Your registration was rejected by the admin.'
                        . ($reason !== '' ? ' Reason: ' . $reason : '');
                    break;

                case 'expired':
                    $errors[] = 'Your registration request expired after 1 hour. Please register again.';
                    break;

                case 'banned':
                    $errors[] = 'This account is banned. Please see the cafe counter.';
                    break;

                case 'active':
                    login_user($user);
                    db()->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute([now(), $user['id']]);
                    flash('Welcome back, ' . $user['username'] . '!', 'ok');
                    redirect($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');

                default:
                    $errors[] = 'This account cannot log in right now. Please see the cafe counter.';
            }
        }
    }
}

$title = 'Log in | JorizMac Extreme';
$bodyClass = 'auth';
$page = 'login';
include __DIR__ . '/header.php';
?>
<main class="auth-wrap">
  <form class="panel" id="loginForm" action="login.php" method="post" novalidate>
    <h1>Welcome back</h1>
    <p class="sub">Log in to reserve your seat.</p>

    <?php foreach ($errors as $error): ?>
      <div class="alert"><?= e($error) ?></div>
    <?php endforeach; ?>

    <?= csrf_field() ?>
    <label>Username
      <input id="identity" name="username" value="<?= e($username) ?>" required autocomplete="username" autofocus>
    </label>
    <label>Password
      <input type="password" id="loginPw" name="password" required autocomplete="current-password">
    </label>
    <button class="btn full" type="submit">Log in</button>
    <p class="switch">New here? <a href="register.php">Create an account</a></p>
    <p class="hint">Admin accounts log in here too.</p>
  </form>
</main>
<script src="assets/js/main.js"></script>
</body></html>
