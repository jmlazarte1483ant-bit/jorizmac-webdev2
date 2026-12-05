<?php
declare(strict_types=1);

/**
 * One-click database installer for XAMPP.
 * Open http://localhost/webdev1/install.php and press the button.
 * You can also import database/schema.sql directly in phpMyAdmin.
 */

define('JM_INSTALLING', true);
require __DIR__ . '/config/bootstrap.php';

$error = null;
$done = false;

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('The installer can only be opened from localhost.');
}

/** Split a simple SQL file into individual statements. */
function split_sql_statements(string $sql): array
{
    $sql = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
    $statements = [];

    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }
    }

    return $statements;
}

function database_installed(): bool
{
    try {
        $server = db_server();
        $check = $server->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
              WHERE table_schema = ?
                AND table_name IN ('users', 'pcs', 'reservations', 'topups')"
        );
        $check->execute([DB_NAME]);
        return (int) $check->fetchColumn() >= 4;
    } catch (Throwable $e) {
        return false;
    }
}

$alreadyInstalled = database_installed();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($alreadyInstalled) {
        $error = 'The database is already installed. For safety the installer is locked. Delete install.php.';
    } else {
        require_csrf();

        try {
            $server = db_server();
            $schemaFile = __DIR__ . '/database/schema.sql';
            if (!is_readable($schemaFile)) {
                throw new RuntimeException('database/schema.sql is missing.');
            }

            foreach (split_sql_statements((string) file_get_contents($schemaFile)) as $statement) {
                $server->exec($statement);
            }

            $done = true;
            $alreadyInstalled = true;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install database | <?= e(APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@500;700&family=Rajdhani:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth">
<main class="auth-wrap">
  <div class="panel">
    <p class="eyebrow">Setup</p>
    <h1>Database installer</h1>
    <p class="sub">Creates the <strong><?= e(DB_NAME) ?></strong> database, tables, first admin and 50 computer stations.</p>

    <?php if ($done): ?>
      <div class="alert ok">Database installed successfully. You can now use the website.</div>
      <p class="hint">Admin login: <strong><?= e(DEFAULT_ADMIN_USERNAME) ?></strong> / <strong><?= e(DEFAULT_ADMIN_PASSWORD) ?></strong>.
        Change this password inside the admin panel after logging in.</p>
      <p style="margin-top:1rem">
        <a class="btn full" href="index.php">Open website</a>
      </p>
      <p class="hint" style="margin-top:1rem">For safety, delete <code>install.php</code> after setup.</p>
    <?php else: ?>
      <?php if ($error): ?>
        <div class="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($alreadyInstalled): ?>
        <div class="alert ok">The database is already installed. No changes were made.</div>
        <p class="hint">For safety, delete <code>install.php</code> now. To manage data, use phpMyAdmin and the <code>jorizmac</code> database.</p>
        <p style="margin-top:1rem"><a class="btn full" href="index.php">Open website</a></p>
      <?php else: ?>
        <form method="post">
          <?= csrf_field() ?>
          <button class="btn full" type="submit">Install database</button>
        </form>

        <p class="hint" style="margin-top:1.2rem">
          Before installing, start <strong>Apache</strong> and <strong>MySQL</strong> in the XAMPP Control Panel.
          MySQL settings: host <code><?= e(DB_HOST) ?>:<?= e(DB_PORT) ?></code>, user <code><?= e(DB_USER) ?></code>.
          Edit <code>config/config.php</code> if yours are different.
        </p>
      <?php endif; ?>
      <p class="switch"><a href="index.php">Back to website</a></p>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
