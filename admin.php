<?php
declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

$admin = require_login('admin');
sync_system_state();

/* ------------------------------------------------------------------
 * Handle admin actions (POST + redirect, so refresh is safe)
 * ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = (string) ($_POST['action'] ?? '');
    $db = db();

    try {
        switch ($action) {
            case 'approve': {
                $id = (int) ($_POST['user_id'] ?? 0);
                $db->beginTransaction();

                $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND role = 'player' FOR UPDATE");
                $stmt->execute([$id]);
                $target = $stmt->fetch();

                if (!$target) {
                    throw new RuntimeException('Player not found.');
                }
                if ($target['status'] !== 'pending') {
                    throw new RuntimeException('Only pending requests can be approved.');
                }

                $expiresAt = $target['approval_expires_at'] ? strtotime((string) $target['approval_expires_at']) : false;
                if (!$expiresAt || $expiresAt <= time()) {
                    $db->prepare("UPDATE users SET status = 'expired' WHERE id = ?")->execute([$id]);
                    $db->commit();
                    throw new RuntimeException('That request already expired. The player must register again.');
                }

                $db->prepare(
                    "UPDATE users
                        SET status = 'active', approved_at = ?, approved_by = ?,
                            approval_expires_at = NULL, rejected_at = NULL, rejected_by = NULL,
                            rejection_reason = NULL
                      WHERE id = ?"
                )->execute([now(), $admin['id'], $id]);

                $db->commit();
                flash($target['username'] . ' was approved and can now log in.', 'ok');
                break;
            }

            case 'reject': {
                $id = (int) ($_POST['user_id'] ?? 0);
                $reason = trim((string) ($_POST['reason'] ?? ''));
                if (function_exists('mb_substr')) {
                    $reason = mb_substr($reason, 0, 255);
                } else {
                    $reason = substr($reason, 0, 255);
                }

                $stmt = $db->prepare(
                    "UPDATE users
                        SET status = 'rejected', rejected_at = ?, rejected_by = ?,
                            rejection_reason = ?, approval_expires_at = NULL
                      WHERE id = ? AND role = 'player' AND status IN ('pending', 'expired')"
                );
                $stmt->execute([now(), $admin['id'], ($reason !== '' ? $reason : null), $id]);

                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException('That request cannot be rejected anymore.');
                }

                flash('Registration request rejected.', 'ok');
                break;
            }

            case 'delete_request': {
                $id = (int) ($_POST['user_id'] ?? 0);
                $stmt = $db->prepare(
                    "DELETE FROM users
                      WHERE id = ? AND role = 'player' AND status IN ('pending', 'expired', 'rejected')"
                );
                $stmt->execute([$id]);

                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException('That request cannot be deleted.');
                }

                flash('Registration request deleted.', 'ok');
                break;
            }

            case 'ban': {
                $id = (int) ($_POST['user_id'] ?? 0);
                $db->beginTransaction();

                $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND role = 'player' FOR UPDATE");
                $stmt->execute([$id]);
                $target = $stmt->fetch();

                if (!$target || $target['status'] !== 'active') {
                    throw new RuntimeException('Only active players can be banned.');
                }

                $db->prepare("UPDATE users SET status = 'banned' WHERE id = ?")->execute([$id]);
                $db->prepare("UPDATE reservations SET status = 'cancelled' WHERE user_id = ? AND status = 'active'")
                    ->execute([$id]);
                $db->exec(
                    "UPDATE pcs SET status = 'available'
                      WHERE status = 'busy'
                        AND id NOT IN (SELECT pc_id FROM reservations WHERE status = 'active')"
                );

                $db->commit();
                flash($target['username'] . ' has been banned and their active reservation was cancelled.', 'ok');
                break;
            }

            case 'unban': {
                $id = (int) ($_POST['user_id'] ?? 0);
                $stmt = $db->prepare(
                    "UPDATE users SET status = 'active' WHERE id = ? AND role = 'player' AND status = 'banned'"
                );
                $stmt->execute([$id]);

                if ($stmt->rowCount() === 0) {
                    throw new RuntimeException('That player is not banned.');
                }

                flash('Player unbanned.', 'ok');
                break;
            }

            case 'delete_player': {
                $id = (int) ($_POST['user_id'] ?? 0);
                $db->beginTransaction();

                $stmt = $db->prepare("SELECT username FROM users WHERE id = ? AND role = 'player' FOR UPDATE");
                $stmt->execute([$id]);
                $target = $stmt->fetch();
                if (!$target) {
                    throw new RuntimeException('Player not found.');
                }

                $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                $db->exec(
                    "UPDATE pcs SET status = 'available'
                      WHERE status = 'busy'
                        AND id NOT IN (SELECT pc_id FROM reservations WHERE status = 'active')"
                );

                $db->commit();
                flash($target['username'] . ' was deleted.', 'ok');
                break;
            }

            case 'add_balance': {
                $id = (int) ($_POST['user_id'] ?? 0);
                $amount = round((float) ($_POST['amount'] ?? 0), 2);

                if ($amount < 1 || $amount > 100000) {
                    throw new RuntimeException('Enter an amount between ₱1 and ₱100,000.');
                }

                $db->beginTransaction();
                $stmt = $db->prepare("SELECT username FROM users WHERE id = ? AND role = 'player' FOR UPDATE");
                $stmt->execute([$id]);
                $target = $stmt->fetch();
                if (!$target) {
                    throw new RuntimeException('Player not found.');
                }

                $db->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')
                    ->execute([money_string($amount), $id]);

                $db->commit();
                flash(peso($amount) . ' added to ' . $target['username'] . '.', 'ok');
                break;
            }

            case 'change_password': {
                $current = (string) ($_POST['current_password'] ?? '');
                $new = (string) ($_POST['new_password'] ?? '');
                $confirm = (string) ($_POST['confirm_password'] ?? '');

                if (!password_verify($current, $admin['password_hash'])) {
                    throw new RuntimeException('Your current password is wrong.');
                }
                if (strlen($new) < 8) {
                    throw new RuntimeException('The new password must be at least 8 characters.');
                }
                if ($new !== $confirm) {
                    throw new RuntimeException('The new passwords do not match.');
                }

                $stmt = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND role = \'admin\'');
                $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);

                flash('Admin password updated.', 'ok');
                break;
            }

            case 'set_pc_status': {
                $pcId = (int) ($_POST['pc_id'] ?? 0);
                $status = (string) ($_POST['status'] ?? '');

                if (!in_array($status, ['available', 'maintenance', 'off'], true)) {
                    throw new RuntimeException('Invalid computer status.');
                }

                $db->beginTransaction();
                $stmt = $db->prepare('SELECT id, status FROM pcs WHERE id = ? FOR UPDATE');
                $stmt->execute([$pcId]);
                $pc = $stmt->fetch();
                if (!$pc) {
                    throw new RuntimeException('Computer not found.');
                }

                $active = $db->prepare("SELECT COUNT(*) FROM reservations WHERE pc_id = ? AND status = 'active'");
                $active->execute([$pcId]);
                if ((int) $active->fetchColumn() > 0) {
                    throw new RuntimeException('That PC is in use right now. Wait for the reservation to finish.');
                }

                $db->prepare('UPDATE pcs SET status = ? WHERE id = ?')->execute([$status, $pcId]);
                $db->commit();
                flash('PC ' . $pcId . ' is now ' . $status . '.', 'ok');
                break;
            }

            default:
                throw new RuntimeException('Unknown admin action.');
        }
    } catch (RuntimeException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        flash($e->getMessage(), 'bad');
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Admin action failed: ' . $e->getMessage());
        flash('Something went wrong. Please try again.', 'bad');
    }

    redirect('admin.php');
}

/* ------------------------------------------------------------------
 * Page data
 * ------------------------------------------------------------------ */
$stats = db()->query(
    "SELECT COALESCE(SUM(status IN ('active', 'banned', 'pending')), 0) AS total,
            COALESCE(SUM(status = 'active'), 0) AS active,
            COALESCE(SUM(status = 'banned'), 0) AS banned,
            COALESCE(SUM(status = 'pending'), 0) AS pending
       FROM users
      WHERE role = 'player'"
)->fetch();

$totalBalance = db()->query(
    "SELECT COALESCE(SUM(balance), 0) FROM users WHERE role = 'player' AND status = 'active'"
)->fetchColumn();

$requests = db()->query(
    "SELECT id, username, status, created_at, approval_expires_at, rejection_reason
       FROM users
      WHERE role = 'player' AND status IN ('pending', 'expired', 'rejected')
      ORDER BY FIELD(status, 'pending', 'expired', 'rejected'), created_at DESC
      LIMIT 60"
)->fetchAll();

$players = db()->query(
    "SELECT id, username, balance, status, created_at, last_login_at
       FROM users
      WHERE role = 'player' AND status IN ('active', 'banned')
      ORDER BY username"
)->fetchAll();

$pcs = db()->query(
    "SELECT p.id, p.area, p.rate, p.status, r.ends_at AS busy_until
       FROM pcs p
       LEFT JOIN reservations r ON r.pc_id = p.id AND r.status = 'active'
      ORDER BY p.id"
)->fetchAll();

$title = 'Admin panel | JorizMac Extreme';
$bodyClass = 'home';
$page = 'admin';
include __DIR__ . '/header.php';
?>
<main class="home-wrap">
  <section class="home-top">
    <div>
      <p class="eyebrow">Administrator</p>
      <h1>Admin panel</h1>
    </div>
  </section>

  <section class="stats five">
    <div class="stat"><span class="label">Players</span><strong id="stTotal"><?= (int) $stats['total'] ?></strong></div>
    <div class="stat"><span class="label">Active</span><strong id="stActive"><?= (int) $stats['active'] ?></strong></div>
    <div class="stat"><span class="label">Banned</span><strong id="stBanned"><?= (int) $stats['banned'] ?></strong></div>
    <div class="stat"><span class="label">Waiting approval</span><strong id="stPending"><?= (int) $stats['pending'] ?></strong></div>
    <div class="stat balance"><span class="label">Total balance</span><strong>&#8369;<span id="stBalance"><?= money_string($totalBalance) ?></span></strong></div>
  </section>

  <!-- ================= Pending approvals ================= -->
  <section class="admin-block" id="approvals">
    <div class="block-head">
      <h2>Pending approvals</h2>
      <span class="pill"><?= (int) $stats['pending'] ?> waiting</span>
    </div>
    <p class="hint">A new registration must be approved within 1 hour. After that it expires automatically and the player has to register again.</p>

    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Player</th><th>Requested</th><th>Expires in</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (!$requests): ?>
          <tr><td class="empty" colspan="5">No registration requests yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($requests as $request): ?>
          <?php
            $isExpired = $request['status'] === 'expired'
                || ($request['status'] === 'pending'
                    && (!$request['approval_expires_at'] || strtotime((string) $request['approval_expires_at']) <= time()));
            $displayStatus = $isExpired ? 'expired' : $request['status'];
          ?>
          <tr>
            <td class="name"><?= e($request['username']) ?></td>
            <td><?= e(datetime_display($request['created_at'])) ?></td>
            <td class="expires">
              <?php if ($request['status'] === 'pending' && !$isExpired): ?>
                <span class="countdown" data-expires-ms="<?= (int) strtotime((string) $request['approval_expires_at']) * 1000 ?>">
                  <?= e(datetime_display($request['approval_expires_at'])) ?>
                </span>
              <?php else: ?>
                <span class="muted">—</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?= e($displayStatus) ?>"><?= e(status_label($displayStatus)) ?></span>
              <?php if ($request['status'] === 'rejected' && $request['rejection_reason']): ?>
                <div class="row-note"><?= e($request['rejection_reason']) ?></div>
              <?php endif; ?>
            </td>
            <td class="actions">
              <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int) $request['id'] ?>">
                <input type="hidden" name="reason" value="">
                <?php if ($request['status'] === 'pending' && !$isExpired): ?>
                  <button class="btn btn-sm btn-green" type="submit" name="action" value="approve">Approve</button>
                <?php endif; ?>
                <?php if ($request['status'] === 'pending' || $request['status'] === 'expired'): ?>
                  <button class="btn btn-sm btn-ghost" type="submit" name="action" value="reject" data-reason>Reject</button>
                <?php endif; ?>
                <button class="btn btn-sm btn-ghost" type="submit" name="action" value="delete_request"
                        data-confirm="Delete the registration request for <?= e($request['username']) ?>?">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- ================= Players ================= -->
  <section class="admin-block" id="players">
    <div class="block-head">
      <h2>Players</h2>
      <div class="admin-tools">
        <input type="search" id="search" placeholder="Search player...">
      </div>
    </div>
    <p class="msg" id="adminMsg"></p>

    <div class="table-wrap">
      <table class="table" id="playerTable">
        <thead>
          <tr><th>Player</th><th>Balance</th><th>Status</th><th>Joined</th><th>Last login</th><th>Add balance</th><th>Actions</th></tr>
        </thead>
        <tbody id="userRows">
        <?php if (!$players): ?>
          <tr><td class="empty" colspan="7">No approved players yet. Approve a registration request above.</td></tr>
        <?php endif; ?>
        <?php foreach ($players as $player): ?>
          <tr data-player="<?= e($player['username']) ?>">
            <td class="name"><?= e($player['username']) ?></td>
            <td><?= peso($player['balance']) ?></td>
            <td><span class="badge <?= e($player['status']) ?>"><?= e(status_label($player['status'])) ?></span></td>
            <td><?= e(date('M j, Y', strtotime((string) $player['created_at']))) ?></td>
            <td><?= e($player['last_login_at'] ? datetime_display($player['last_login_at']) : '—') ?></td>
            <td class="addcell">
              <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int) $player['id'] ?>">
                <input type="number" class="mini" name="amount" min="1" max="100000" step="10" placeholder="₱" required
                       aria-label="Amount to add for <?= e($player['username']) ?>">
                <button class="btn btn-sm" type="submit" name="action" value="add_balance">Add</button>
              </form>
            </td>
            <td class="actions">
              <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int) $player['id'] ?>">
                <?php if ($player['status'] === 'active'): ?>
                  <button class="btn btn-sm btn-ghost" type="submit" name="action" value="ban"
                          data-confirm="Ban <?= e($player['username']) ?>? Their active reservation will be cancelled.">Ban</button>
                <?php else: ?>
                  <button class="btn btn-sm btn-green" type="submit" name="action" value="unban">Unban</button>
                <?php endif; ?>
                <button class="btn btn-sm btn-ghost" type="submit" name="action" value="delete_player"
                        data-confirm="Delete <?= e($player['username']) ?> permanently? This also deletes their top ups and reservations.">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- ================= Computers ================= -->
  <section class="admin-block" id="pcs-admin">
    <div class="block-head">
      <h2>Computers</h2>
    </div>
    <p class="hint">Reservations automatically mark a PC as in use for 1 hour. Set a PC to maintenance or not available when needed.</p>

    <details class="pcs-details">
      <summary>Show all <?= count($pcs) ?> computers</summary>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>PC</th><th>Area</th><th>Rate</th><th>Status</th><th>Free at</th><th>Set status</th></tr>
          </thead>
          <tbody>
          <?php foreach ($pcs as $pc): ?>
            <?php $busy = $pc['status'] === 'busy' || $pc['busy_until']; ?>
            <tr>
              <td class="name">PC <?= (int) $pc['id'] ?></td>
              <td><?= $pc['area'] === 'vip' ? 'VIP' : 'Regular' ?></td>
              <td><?= peso($pc['rate']) ?>/hr</td>
              <td><span class="badge <?= e($pc['status']) ?>"><?= e(status_label($pc['status'])) ?></span></td>
              <td><?= e($pc['busy_until'] ? datetime_display($pc['busy_until']) : '—') ?></td>
              <td class="addcell">
                <?php if ($busy): ?>
                  <span class="muted">In use</span>
                <?php else: ?>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="pc_id" value="<?= (int) $pc['id'] ?>">
                    <input type="hidden" name="action" value="set_pc_status">
                    <select class="mini-select" name="status" aria-label="Status for PC <?= (int) $pc['id'] ?>" data-autosubmit>
                      <option value="available" <?= $pc['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                      <option value="maintenance" <?= $pc['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                      <option value="off" <?= $pc['status'] === 'off' ? 'selected' : '' ?>>Not available</option>
                    </select>
                    <button class="btn btn-sm" type="submit">Save</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </details>
  </section>

  <!-- ================= Admin security ================= -->
  <section class="admin-block" id="admin-security">
    <details class="pcs-details">
      <summary>Change admin password</summary>
      <form method="post" class="password-form">
        <?= csrf_field() ?>
        <label>Current password
          <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>New password
          <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
        </label>
        <label>Confirm new password
          <input type="password" name="confirm_password" required autocomplete="new-password">
        </label>
        <button class="btn" type="submit" name="action" value="change_password">Update password</button>
      </form>
    </details>
  </section>
</main>
<script src="assets/js/main.js"></script>
<script src="assets/js/admin.js"></script>
</body></html>
