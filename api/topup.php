<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';

$user = require_api_login('player');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required.'], 405);
}

require_csrf();
$input = request_input();

$amount = round((float) ($input['amount'] ?? 0), 2);
$method = (string) ($input['method'] ?? '');

if ($amount < 10 || $amount > 10000) {
    json_out(['ok' => false, 'error' => 'Top up amount must be between ₱10 and ₱10,000.'], 422);
}
if (!in_array($method, ['gcash', 'maya'], true)) {
    json_out(['ok' => false, 'error' => 'Choose GCash or PayMaya.'], 422);
}

$db = db();
$reference = 'JM-' . strtoupper(bin2hex(random_bytes(4)));

try {
    $db->beginTransaction();

    $stmt = $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ? AND role = 'player' AND status = 'active'");
    $stmt->execute([money_string($amount), $user['id']]);

    if ($stmt->rowCount() === 0) {
        throw new RuntimeException('This account is not active anymore.');
    }

    $db->prepare(
        "INSERT INTO topups (user_id, amount, method, reference, status, created_at)
         VALUES (?, ?, ?, ?, 'completed', ?)"
    )->execute([$user['id'], money_string($amount), $method, $reference, now()]);

    $balance = $db->prepare('SELECT balance FROM users WHERE id = ? LIMIT 1');
    $balance->execute([$user['id']]);
    $newBalance = money_string((string) $balance->fetchColumn());

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Top up failed: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Top up failed. Please try again.'], 500);
}

json_out([
    'ok' => true,
    'balance' => $newBalance,
    'reference' => $reference,
    'message' => peso($amount) . ' added with ' . ($method === 'gcash' ? 'GCash' : 'PayMaya') . '.',
]);
