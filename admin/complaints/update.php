<?php
/**
 * admin/complaints/update.php
 * Process status / priority / department changes.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(APP_URL . '/admin/complaints/index.php');
}

$admin   = current_admin();
$adminId = (int) $admin['id'];

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Session expired. Please try again.');
    redirect(APP_URL . '/admin/complaints/index.php');
}

$complaintId  = (int) ($_POST['complaint_id'] ?? 0);
$newStatus    = clean($_POST['status']        ?? '');
$newPriority  = clean($_POST['priority']      ?? '');
$newDept      = (int) ($_POST['department_id'] ?? 0);
$remarks      = trim((string) ($_POST['remarks'] ?? ''));

$validStatuses   = ['submitted','pending_review','under_review','assigned','in_progress','resolved','rejected','closed'];
$validPriorities = ['low','normal','high','urgent'];

if ($complaintId <= 0) {
    set_flash('error', 'Invalid complaint ID.');
    redirect(APP_URL . '/admin/complaints/index.php');
}
if (!in_array($newStatus, $validStatuses, true)) {
    set_flash('error', 'Invalid status.');
    redirect(APP_URL . '/admin/complaints/view.php?id=' . $complaintId);
}
if (!in_array($newPriority, $validPriorities, true)) {
    set_flash('error', 'Invalid priority.');
    redirect(APP_URL . '/admin/complaints/view.php?id=' . $complaintId);
}
if (mb_strlen($remarks) > 500) {
    $remarks = mb_substr($remarks, 0, 500);
}

/* ---------- Fetch existing complaint ---------- */
$stmt = $pdo->prepare(
    "SELECT id, reference_no, user_id, status, priority, department_id, title
     FROM complaints WHERE id = ? LIMIT 1"
);
$stmt->execute([$complaintId]);
$c = $stmt->fetch();

if (!$c) {
    set_flash('error', 'Complaint not found.');
    redirect(APP_URL . '/admin/complaints/index.php');
}

/* ---------- Validate department (if provided) ---------- */
$deptToUse = $newDept;
if ($deptToUse > 0) {
    $chk = $pdo->prepare("SELECT id FROM departments WHERE id = ? AND is_active = 1");
    $chk->execute([$deptToUse]);
    if (!$chk->fetch()) {
        $deptToUse = (int) $c['department_id'];
    }
}

/* ---------- Determine changes ---------- */
$statusChanged     = ($c['status']        !== $newStatus);
$priorityChanged   = ($c['priority']      !== $newPriority);
$departmentChanged = ((int)$c['department_id'] !== (int)$deptToUse);

if (!$statusChanged && !$priorityChanged && !$departmentChanged && $remarks === '') {
    set_flash('info', 'No changes were made.');
    redirect(APP_URL . '/admin/complaints/view.php?id=' . $complaintId);
}

/* ---------- Build update query ---------- */
$setParts = [];
$params   = [];

$setParts[] = 'priority = ?';      $params[] = $newPriority;
$setParts[] = 'department_id = ?'; $params[] = $deptToUse > 0 ? $deptToUse : null;
$setParts[] = 'status = ?';        $params[] = $newStatus;

if ($newStatus === 'resolved' && $c['status'] !== 'resolved') {
    $setParts[] = 'resolved_at = NOW()';
} elseif ($newStatus === 'closed') {
    $setParts[] = 'closed_at = NOW()';
    $setParts[] = 'resolved_at = COALESCE(resolved_at, NOW())';
}

$params[] = $complaintId;

try {
    $pdo->beginTransaction();

    /* 1. Update complaint */
    $updateSql = "UPDATE complaints SET " . implode(', ', $setParts) . " WHERE id = ?";
    $upd = $pdo->prepare($updateSql);
    $upd->execute($params);

    /* 2. Log status history if status changed */
    if ($statusChanged) {
        $hist = $pdo->prepare(
            "INSERT INTO complaint_status_history
                (complaint_id, old_status, new_status, changed_by, changer_type, remarks)
             VALUES (?, ?, ?, ?, 'admin', ?)"
        );
        $hist->execute([
            $complaintId,
            $c['status'],
            $newStatus,
            $adminId,
            $remarks !== '' ? $remarks : null,
        ]);
    }

    /* 3. Notify the user */
    $notifTitle = 'Complaint status updated';
    $notifMsg   = "Your complaint {$c['reference_no']} is now marked as " . ucwords(str_replace('_',' ', $newStatus)) . '.';
    if ($remarks !== '') {
        $notifMsg .= ' Remarks: ' . mb_strimwidth($remarks, 0, 100, '…');
    }
    $notifLink = APP_URL . '/user/complaints/view.php?id=' . $complaintId;

    create_notification($pdo, 'user', (int)$c['user_id'], $notifTitle, $notifMsg, $notifLink);

    /* 4. Activity log */
    $log = $pdo->prepare(
        "INSERT INTO activity_logs (actor_type, actor_id, action, description, ip_address)
         VALUES ('admin', ?, 'complaint_updated', ?, ?)"
    );
    $logDesc = "Updated complaint {$c['reference_no']}: ";
    $bits = [];
    if ($statusChanged)     $bits[] = "status {$c['status']} → {$newStatus}";
    if ($priorityChanged)   $bits[] = "priority {$c['priority']} → {$newPriority}";
    if ($departmentChanged) $bits[] = "department reassigned";
    $logDesc .= implode(', ', $bits) ?: 'remarks only';

    $log->execute([
        $adminId,
        $logDesc,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);

    $pdo->commit();

    set_flash('success', 'Complaint updated successfully.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', 'Update failed. Please try again.');
}

redirect(APP_URL . '/admin/complaints/view.php?id=' . $complaintId);