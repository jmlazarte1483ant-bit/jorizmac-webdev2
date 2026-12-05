<?php
declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';
sync_system_state();

$existing = current_user();
if ($existing && $existing['status'] === 'active') {
    redirect($existing['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
}

$errors = [];
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $oldUsername = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password2'] ?? '');

    if (!valid_username($oldUsername)) {
        $errors[] = 'Username must be 3-30 letters, numbers or underscores.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$oldUsername]);
        $found = $stmt->fetch();

        $canReregister = $found
            && $found['role'] === 'player'
            && in_array($found['status'], ['expired', 'rejected'], true);

        if ($found && !$canReregister) {
            if ($found['status'] === 'pending') {
                $errors[] = 'A request for that username is already waiting for admin approval.';
            } elseif ($found['status'] === 'banned') {
                $errors[] = 'That account is banned. Please see the cafe counter.';
            } else {
                $errors[] = 'That username is already taken.';
            }
        } else {
            $expiresAt = date('Y-m-d H:i:s', time() + APPROVAL_WINDOW_MINUTES * 60);
            $hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                if ($canReregister) {
                    // Give expired/rejected users another chance with the same username.
                    $update = db()->prepare(
                        "UPDATE users
                            SET password_hash = ?, status = 'pending', balance = 0.00,
                                approval_expires_at = ?, approved_at = NULL, approved_by = NULL,
                                rejected_at = NULL, rejected_by = NULL, rejection_reason = NULL,
                                created_at = ?
                          WHERE id = ? AND role = 'player'"
                    );
                    $update->execute([$hash, $expiresAt, now(), $found['id']]);
                    db()->prepare("UPDATE reservations SET status = 'cancelled' WHERE user_id = ? AND status = 'active'")
                        ->execute([$found['id']]);
                } else {
                    $insert = db()->prepare(
                        "INSERT INTO users (username, password_hash, role, status, balance, approval_expires_at, created_at)
                         VALUES (?, ?, 'player', 'pending', 0.00, ?, ?)"
                    );
                    $insert->execute([$oldUsername, $hash, $expiresAt, now()]);
                }

                flash(
                    'Registration request sent! An admin has 1 hour to approve it. You can log in after approval.',
                    'ok'
                );
                redirect('login.php');
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    $errors[] = 'That username is already taken.';
                } else {
                    $errors[] = 'Could not create the account. Please try again.';
                }
            }
        }
    }
}

$title = 'Sign up | JorizMac Extreme';
$bodyClass = 'auth';
$page = 'register';
include __DIR__ . '/header.php';
?>
<main class="auth-wrap">
  <form class="panel" id="regForm" action="register.php" method="post" novalidate>
    <h1>Create your account</h1>
    <p class="sub">Join the JorizMac crew. An admin must approve your request within 1 hour.</p>

    <?php foreach ($errors as $error): ?>
      <div class="alert"><?= e($error) ?></div>
    <?php endforeach; ?>

    <?= csrf_field() ?>
    <label>Username
      <input id="regUser" name="username" value="<?= e($oldUsername) ?>" required pattern="[A-Za-z0-9_]{3,30}"
             title="3-30 letters, numbers, or underscores" autocomplete="username" autofocus>
    </label>
    <label>Password
      <input type="password" id="pw" name="password" required minlength="8" autocomplete="new-password">
    </label>
    <label>Confirm password
      <input type="password" id="pw2" name="password2" required autocomplete="new-password">
    </label>
    <button class="btn full" type="submit">Create account</button>
    <p class="switch">Already have an account? <a href="login.php">Log in</a></p>
    <p class="hint">Approval requests expire after 1 hour. If yours expires, just register again.</p>
  </form>
</main>
<script src="assets/js/main.js"></script>
</body></html>
