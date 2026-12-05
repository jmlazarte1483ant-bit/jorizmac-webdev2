<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';

$user = require_api_login('player');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'POST required.'], 405);
}

require_csrf();
sync_system_state();

$input = request_input();
$pcId = (int) ($input['pc_id'] ?? 0);

if ($pcId < 1 || $pcId > 50) {
    json_out(['ok' => false, 'error' => 'Choose a valid computer.'], 422);
}

$db = db();

try {
    $db->beginTransaction();

    $pcStmt = $db->prepare('SELECT id, area, rate, status FROM pcs WHERE id = ? FOR UPDATE');
    $pcStmt->execute([$pcId]);
    $pc = $pcStmt->fetch();

    if (!$pc) {
        throw new RuntimeException('Computer not found.');
    }
    if ($pc['status'] !== 'available') {
        throw new RuntimeException('That PC is not available. Pick a green one.');
    }

    $userStmt = $db->prepare("SELECT id, balance FROM users WHERE id = ? AND role = 'player' AND status = 'active' FOR UPDATE");
    $userStmt->execute([$user['id']]);
    $account = $userStmt->fetch();

    if (!$account) {
        throw new RuntimeException('This account is not active anymore.');
    }

    $existingStmt = $db->prepare(
        "SELECT pc_id, ends_at FROM reservations WHERE user_id = ? AND status = 'active' ORDER BY ends_at LIMIT 1"
    );
    $existingStmt->execute([$user['id']]);
    $existing = $existingStmt->fetch();
    if ($existing) {
        throw new RuntimeException(
            'You already have PC ' . (int) $existing['pc_id'] . ' reserved until '
            . date('g:i A', strtotime((string) $existing['ends_at'])) . '.'
        );
    }

    $rate = (float) $pc['rate'];
    if ((float) $account['balance'] < $rate) {
        throw new RuntimeException('Not enough balance. Top up at least ' . peso($rate) . ' first.');
    }

    $startsAt = now();
    $endsAt = date('Y-m-d H:i:s', time() + 3600);

    $db->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')
        ->execute([money_string($rate), $user['id']]);

    $db->prepare(
        "INSERT INTO reservations (user_id, pc_id, rate, hours, starts_at, ends_at, status, created_at)
         VALUES (?, ?, ?, 1, ?, ?, 'active', ?)"
    )->execute([$user['id'], $pcId, money_string($rate), $startsAt, $endsAt, $startsAt]);

    $db->prepare("UPDATE pcs SET status = 'busy' WHERE id = ?")->execute([$pcId]);

    $balanceStmt = $db->prepare('SELECT balance FROM users WHERE id = ? LIMIT 1');
    $balanceStmt->execute([$user['id']]);
    $newBalance = money_string((string) $balanceStmt->fetchColumn());

    $db->commit();
} catch (RuntimeException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    json_out(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Reservation failed: ' . $e->getMessage());
    json_out(['ok' => false, 'error' => 'Could not reserve that PC. Please try again.'], 500);
}

json_out([
    'ok' => true,
    'balance' => $newBalance,
    'pc_id' => $pcId,
    'rate' => $rate,
    'ends_at' => $endsAt,
    'message' => 'PC ' . $pcId . ' reserved for 1 hour (' . peso($rate) . ' deducted).',
]);
