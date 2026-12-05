<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';

$user = require_api_login('player');
sync_system_state();

$pcs = db()->query(
    'SELECT id, area, rate, status FROM pcs ORDER BY id'
)->fetchAll();

foreach ($pcs as &$pc) {
    $pc['id'] = (int) $pc['id'];
    $pc['rate'] = (float) $pc['rate'];
    $pc['vip'] = $pc['area'] === 'vip';
}
unset($pc);

$balance = db()->prepare('SELECT balance FROM users WHERE id = ? LIMIT 1');
$balance->execute([$user['id']]);

$activeReservation = db()->prepare(
    "SELECT pc_id, ends_at FROM reservations WHERE user_id = ? AND status = 'active' ORDER BY ends_at LIMIT 1"
);
$activeReservation->execute([$user['id']]);
$reservation = $activeReservation->fetch() ?: null;

json_out([
    'ok' => true,
    'pcs' => $pcs,
    'balance' => money_string((string) $balance->fetchColumn()),
    'reservation' => $reservation
        ? ['pc_id' => (int) $reservation['pc_id'], 'ends_at' => $reservation['ends_at']]
        : null,
]);
