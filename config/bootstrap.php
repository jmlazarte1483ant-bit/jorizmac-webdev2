<?php
declare(strict_types=1);

/**
 * Bootstraps the app: config, database, session, helpers and auth.
 * Every page/API endpoint includes this file before doing anything else.
 */
require_once __DIR__ . '/config.php';
date_default_timezone_set(APP_TIMEZONE);
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_name('JMSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Authenticated pages should not be served from the browser cache.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

/* ------------------------------------------------------------------
 * Small helpers
 * ------------------------------------------------------------------ */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return str_contains($accept, 'application/json')
        || str_contains($contentType, 'application/json')
        || $requestedWith === 'XMLHttpRequest';
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Read JSON bodies (fetch) and normal form posts.
 */
function request_input(): array
{
    static $data = null;
    if (is_array($data)) {
        return $data;
    }

    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '' && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $data = $decoded;
        }
    }

    return $data = $_POST;
}

/* ------------------------------------------------------------------
 * CSRF
 * ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function request_csrf_token(): ?string
{
    $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    return is_string($token) ? $token : null;
}

function csrf_valid(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $token !== '' && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function require_csrf(): void
{
    if (csrf_valid(request_csrf_token())) {
        return;
    }

    if (wants_json()) {
        json_out(['ok' => false, 'error' => 'Your session expired. Refresh the page and try again.'], 419);
    }

    http_response_code(419);
    exit('Invalid or expired form token. Go back, refresh the page and try again.');
}

/* ------------------------------------------------------------------
 * Flash messages (survive one redirect)
 * ------------------------------------------------------------------ */

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'][] = ['m' => $message, 't' => $type === 'bad' ? 'bad' : 'ok'];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($flashes) ? $flashes : [];
}

/* ------------------------------------------------------------------
 * Authentication
 * ------------------------------------------------------------------ */

function current_user(bool $refresh = false): ?array
{
    if (!$refresh && array_key_exists('jm_current_user', $GLOBALS)) {
        return $GLOBALS['jm_current_user'];
    }

    $id = (int) ($_SESSION['uid'] ?? 0);
    if ($id <= 0) {
        return $GLOBALS['jm_current_user'] = null;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    return $GLOBALS['jm_current_user'] = ($user ?: null);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    unset($GLOBALS['jm_current_user']);
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool) ($params['secure'] ?? false),
            (bool) ($params['httponly'] ?? true)
        );
    }

    session_destroy();
    $_SESSION = [];
    session_start();
    session_regenerate_id(true);
    unset($GLOBALS['jm_current_user']);
}

function require_login(string $role = ''): array
{
    $user = current_user();

    if (!$user) {
        flash('Please log in first.', 'bad');
        redirect('login.php');
    }

    if ($user['status'] !== 'active') {
        $message = match ($user['status']) {
            'banned' => 'This account is banned. Please see the cafe counter.',
            'pending' => 'Your account is still waiting for admin approval.',
            default => 'This account is not active. Please log in again.',
        };
        logout_user();
        flash($message, 'bad');
        redirect('login.php');
    }

    if ($role !== '' && $user['role'] !== $role) {
        http_response_code(403);
        exit('Forbidden. You do not have access to this page.');
    }

    return $user;
}

function require_api_login(string $role = 'player'): array
{
    $user = current_user();

    if (!$user || $user['status'] !== 'active') {
        json_out(['ok' => false, 'error' => 'Please log in again.'], 401);
    }

    if ($role !== '' && $user['role'] !== $role) {
        json_out(['ok' => false, 'error' => 'You do not have access to this action.'], 403);
    }

    return $user;
}

/* ------------------------------------------------------------------
 * Database housekeeping
 * ------------------------------------------------------------------ */

/**
 * Pending registrations expire after APPROVAL_WINDOW_MINUTES.
 */
function expire_pending_requests(): void
{
    $stmt = db()->prepare(
        "UPDATE users
            SET status = 'expired'
          WHERE status = 'pending'
            AND role = 'player'
            AND approval_expires_at IS NOT NULL
            AND approval_expires_at <= ?"
    );
    $stmt->execute([now()]);
}

/**
 * Finish reservations whose hour is over so PCs become available again.
 */
function release_finished_reservations(): void
{
    $db = db();
    $db->prepare(
        "UPDATE reservations
            SET status = 'completed'
          WHERE status = 'active'
            AND ends_at <= ?"
    )->execute([now()]);

    $db->exec(
        "UPDATE pcs
            SET status = 'available'
          WHERE status = 'busy'
            AND id NOT IN (SELECT pc_id FROM reservations WHERE status = 'active')"
    );
}

/**
 * Keeps expiry + PC availability in sync. Called by every dynamic page.
 */
function sync_system_state(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    release_finished_reservations();
    expire_pending_requests();
}

/* ------------------------------------------------------------------
 * Misc formatting / validation
 * ------------------------------------------------------------------ */

function peso(float|int|string $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function valid_username(string $username): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_]{3,30}$/', $username);
}

function money_string(float|int|string $amount): string
{
    return number_format((float) $amount, 2, '.', '');
}

function status_label(string $status): string
{
    return match ($status) {
        'active' => 'Active',
        'pending' => 'Pending',
        'banned' => 'Banned',
        'rejected' => 'Rejected',
        'expired' => 'Expired',
        'available' => 'Available',
        'busy' => 'In use',
        'maintenance' => 'Maintenance',
        'off' => 'Not available',
        default => ucfirst($status),
    };
}

function datetime_display(?string $value): string
{
    if (!$value) {
        return '—';
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : '—';
}
