<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'operator'");
$stmt->execute([$id]);
$operator = $stmt->fetch();
if (!$operator) {
    flash('error', 'Operator not found.');
    header('Location: ' . baseUrl('admin/operators.php'));
    exit;
}
if (!canManageUser($pdo, $id)) {
    flash('error', 'You do not have access to that operator.');
    header('Location: ' . baseUrl('admin/operators.php'));
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValid()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_assignments') {
        $selected = array_map('intval', $_POST['event_ids'] ?? []);
        // Only keep events the current admin is actually allowed to touch — this
        // prevents a regular admin from assigning their operator to another
        // admin's event by tampering with the form.
        $selected = array_values(array_filter($selected, fn($ev) => canManageEvent($pdo, $ev)));

        $pdo->beginTransaction();
        if (isSuperAdmin()) {
            $pdo->prepare("DELETE FROM operator_assignments WHERE operator_id = ?")->execute([$id]);
        } else {
            // Regular admin: only clear assignments to events they own so we
            // don't blow away assignments made by another admin. Subquery form
            // works on MySQL and Postgres (Supabase); multi-table DELETE does not.
            $pdo->prepare(
                "DELETE FROM operator_assignments
                  WHERE operator_id = ?
                    AND event_id IN (SELECT id FROM events WHERE created_by = ?)"
            )->execute([$id, currentUserId()]);
        }
        if ($selected) {
            // MySQL has INSERT IGNORE; Postgres has ON CONFLICT DO NOTHING. Both
            // silently drop rows that would violate the unique (operator_id,
            // event_id) constraint from operator_assignments.
            $insertSql = dbIsPgsql()
                ? "INSERT INTO operator_assignments (operator_id, event_id) VALUES (?, ?) ON CONFLICT DO NOTHING"
                : "INSERT IGNORE INTO operator_assignments (operator_id, event_id) VALUES (?, ?)";
            $ins = $pdo->prepare($insertSql);
            foreach ($selected as $evId) {
                $ins->execute([$id, $evId]);
            }
        }
        $pdo->commit();
        flash('success', 'Event assignments updated.');
        header('Location: ' . baseUrl('admin/operator_assign.php?id=' . $id));
        exit;

    } elseif ($action === 'toggle_status') {
        $newStatus = $operator['status'] === 'active' ? 'inactive' : 'active';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
        flash('success', $newStatus === 'active' ? 'Operator re-enabled.' : 'Operator disabled — they can no longer log in.');
        header('Location: ' . baseUrl('admin/operator_assign.php?id=' . $id));
        exit;

    } elseif ($action === 'reset_password') {
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 6) {
            $error = 'New password must be at least 6 characters.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $id]);
            flash('success', 'Password updated.');
            header('Location: ' . baseUrl('admin/operator_assign.php?id=' . $id));
            exit;
        }

    } elseif ($action === 'delete_operator') {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        flash('success', 'Operator removed.');
        header('Location: ' . baseUrl('admin/operators.php'));
        exit;
    }
}

if (isSuperAdmin()) {
    $events = $pdo->query("SELECT * FROM events WHERE status != 'cancelled' ORDER BY start_date DESC")->fetchAll();
} else {
    $evStmt = $pdo->prepare("SELECT * FROM events WHERE status != 'cancelled' AND created_by = ? ORDER BY start_date DESC");
    $evStmt->execute([currentUserId()]);
    $events = $evStmt->fetchAll();
}

$assignedStmt = $pdo->prepare("SELECT event_id FROM operator_assignments WHERE operator_id = ?");
$assignedStmt->execute([$id]);
$assignedIds = array_column($assignedStmt->fetchAll(), 'event_id');

$pageTitle = $operator['full_name'];
$activeNav = 'more';
$showBack = true;
$backUrl = baseUrl('admin/operators.php');
$topbarTitle = 'Operator settings';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <span class="eyebrow">@<?= e($operator['username']) ?></span>
  <div class="flex-between">
    <h1 class="page-title" style="font-size:19px;"><?= e($operator['full_name']) ?></h1>
    <span class="badge <?= $operator['status'] === 'active' ? 'badge-valid' : 'badge-duplicate' ?>"><?= $operator['status'] === 'active' ? 'Active' : 'Disabled' ?></span>
  </div>
</div>

<?php if ($msg = flash('success')): ?><div class="toast success"><?= e($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="auth-error"><?= e($error) ?></div><?php endif; ?>

<div class="section-title">Assigned events</div>
<form method="POST" class="card">
  <?= csrfField() ?>
  <input type="hidden" name="action" value="save_assignments">
  <?php if (!$events): ?>
    <p class="text-dim" style="font-size:13px;">No events available yet.</p>
  <?php else: foreach ($events as $ev): ?>
    <label class="list-row" style="cursor:pointer;">
      <input type="checkbox" name="event_ids[]" value="<?= $ev['id'] ?>" <?= in_array($ev['id'], $assignedIds) ? 'checked' : '' ?> style="width:18px;height:18px;">
      <div class="main">
        <div class="title"><?= e($ev['name']) ?></div>
        <div class="sub"><?= formatDateRange($ev['start_date'], $ev['end_date']) ?></div>
      </div>
      <?= eventStatusBadge($ev['status']) ?>
    </label>
  <?php endforeach; endif; ?>
  <button class="btn btn-primary" type="submit" style="margin-top:10px;">Save assignments</button>
</form>

<div class="section-title">Account</div>
<div class="card">
  <form method="POST" style="margin-bottom:16px;">
    <?= csrfField() ?>
    <div class="field">
      <label>Set a new password</label>
      <input type="password" name="new_password" placeholder="At least 6 characters">
    </div>
    <input type="hidden" name="action" value="reset_password">
    <button class="btn btn-outline" type="submit">Update password</button>
  </form>

  <form method="POST" style="margin-bottom:10px;">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="toggle_status">
    <button class="btn <?= $operator['status'] === 'active' ? 'btn-danger' : 'btn-valid' ?>" type="submit">
      <?= $operator['status'] === 'active' ? icon('ban') . ' Disable login' : icon('check-circle') . ' Re-enable login' ?>
    </button>
  </form>

  <form method="POST">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="delete_operator">
    <button class="btn btn-ghost" type="submit" data-confirm="Permanently delete this operator account?">
      <?= icon('trash') ?> Delete operator
    </button>
  </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
