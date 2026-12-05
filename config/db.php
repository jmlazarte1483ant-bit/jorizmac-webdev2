<?php
declare(strict_types=1);

/**
 * Shared PDO connection (one per request).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        if (defined('JM_INSTALLING') && JM_INSTALLING) {
            throw $e;
        }
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Database not ready</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#0b0709;color:#f3eeee;max-width:680px;margin:10vh auto;padding:0 1.2rem;line-height:1.6}'
           . 'a{color:#ff6b6b}code{background:#1c0d12;padding:.15rem .4rem;border-radius:4px}</style></head><body>';
        echo '<h1>Database not ready</h1>';
        echo '<p>Could not connect to the <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code> database.</p>';
        echo '<ol><li>Open the XAMPP Control Panel and start <strong>Apache</strong> and <strong>MySQL</strong>.</li>';
        echo '<li>Open <a href="install.php">install.php</a> and click <strong>Install database</strong>.</li></ol>';
        echo '<p style="color:#b4a6a8;font-size:.9rem">MySQL says: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '</body></html>';
        exit;
    }

    return $pdo;
}

/**
 * Connection without selecting a database - only used by install.php.
 */
function db_server(): PDO
{
    return new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
}
