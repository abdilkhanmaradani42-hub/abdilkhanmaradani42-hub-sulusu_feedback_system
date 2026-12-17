<?php
/**
 * admin/reports/print.php — Print-friendly report
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

/* ---------- Read same filters ---------- */
$fromDate   = clean($_GET['from_date']   ?? '');
$toDate     = clean($_GET['to_date']     ?? '');
$status     = clean($_GET['status']      ?? '');
$priority   = clean($_GET['priority']    ?? '');
$category   = (int) ($_GET['category']   ?? 0);
$department = (int) ($_GET['department'] ?? 0);
$userType   = clean($_GET['user_type']   ?? '');
$groupBy    = clean($_GET['group_by']    ?? 'none');

$validStatuses   = ['submitted','pending_review','under_review','assigned','in_progress','resolved','rejected','closed'];
$validPriorities = ['low','normal','high','urgent'];
$validUserTypes  = ['student','faculty'];
$validGroups     = ['none','status','priority','category','department','month','user_type'];

if ($status   !== '' && !in_array($status,   $validStatuses,   true)) $status   = '';
if ($priority !== '' && !in_array($priority, $validPriorities, true)) $priority = '';
if ($userType !== '' && !in_array($userType, $validUserTypes,  true)) $userType = '';
if (!in_array($groupBy, $validGroups, true)) $groupBy = 'none';

$where  = [];
$params = [];
if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) { $where[] = 'DATE(c.created_at) >= ?'; $params[] = $fromDate; }
if ($toDate   !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate))   { $where[] = 'DATE(c.created_at) <= ?'; $params[] = $toDate; }
if ($status !== '')     { $where[] = 'c.status = ?';        $params[] = $status; }
if ($priority !== '')   { $where[] = 'c.priority = ?';      $params[] = $priority; }
if ($category > 0)      { $where[] = 'c.category_id = ?';   $params[] = $category; }
if ($department > 0)    { $where[] = 'c.department_id = ?'; $params[] = $department; }
if ($userType !== '')   { $where[] = 'u.user_type = ?';     $params[] = $userType; }
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* ---------- Summary ---------- */
$sumStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN c.status = 'resolved' THEN 1 ELSE 0 END) AS resolved,
        SUM(CASE WHEN c.status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
        SUM(CASE WHEN c.priority = 'urgent' THEN 1 ELSE 0 END) AS urgent,
        ROUND(AVG(CASE WHEN c.resolved_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, c.created_at, c.resolved_at) END), 1) AS avg_hours
     FROM complaints c LEFT JOIN users u ON u.id = c.user_id $whereSql"
);
$sumStmt->execute($params);
$s = $sumStmt->fetch();

/* ---------- Rows or grouped ---------- */
$groupedRows = [];
$groupLabel  = '';
if ($groupBy !== 'none') {
    $map = [
        'status'     => ['col' => 'c.status',    'label' => 'Status'],
        'priority'   => ['col' => 'c.priority',  'label' => 'Priority'],
        'category'   => ['col' => 'cat.name',    'label' => 'Category'],
        'department' => ['col' => 'dep.name',    'label' => 'Department'],
        'month'      => ['col' => "DATE_FORMAT(c.created_at, '%Y-%m')", 'label' => 'Month'],
        'user_type'  => ['col' => 'u.user_type', 'label' => 'User Type'],
    ];
    $col = $map[$groupBy]['col'];
    $groupLabel = $map[$groupBy]['label'];
    $gStmt = $pdo->prepare(
        "SELECT $col AS grp, COUNT(*) AS c
         FROM complaints c
         LEFT JOIN users u ON u.id = c.user_id
         LEFT JOIN complaint_categories cat ON cat.id = c.category_id
         LEFT JOIN departments dep ON dep.id = c.department_id
         $whereSql
         GROUP BY grp
         ORDER BY c DESC"
    );
    $gStmt->execute($params);
    $groupedRows = $gStmt->fetchAll();
}

$rows = [];
if ($groupBy === 'none') {
    $stmt = $pdo->prepare(
        "SELECT c.id, c.reference_no, c.title, c.status, c.priority, c.created_at, c.resolved_at,
                cat.name AS category, dep.name AS department,
                CONCAT(u.first_name,' ',u.last_name) AS complainant, u.user_type
         FROM complaints c
         LEFT JOIN users u ON u.id = c.user_id
         LEFT JOIN complaint_categories cat ON cat.id = c.category_id
         LEFT JOIN departments dep ON dep.id = c.department_id
         $whereSql
         ORDER BY c.created_at DESC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

/* ---------- Human-readable filter chips ---------- */
$chips = [];
if ($fromDate) $chips[] = 'From: ' . date('M d, Y', strtotime($fromDate));
if ($toDate)   $chips[] = 'To: ' . date('M d, Y', strtotime($toDate));
if ($status)   $chips[] = 'Status: ' . ucwords(str_replace('_',' ', $status));
if ($priority) $chips[] = 'Priority: ' . ucfirst($priority);
if ($category) {
    $cs = $pdo->prepare("SELECT name FROM complaint_categories WHERE id = ?");
    $cs->execute([$category]);
    $chips[] = 'Category: ' . ($cs->fetchColumn() ?: '—');
}
if ($department) {
    $ds = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
    $ds->execute([$department]);
    $chips[] = 'Department: ' . ($ds->fetchColumn() ?: '—');
}
if ($userType) $chips[] = 'User Type: ' . ucfirst($userType);
if ($groupBy !== 'none') $chips[] = 'Grouped by: ' . $groupLabel;
if (empty($chips)) $chips[] = 'No filters applied (all complaints)';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complaint Report — SuluSU Voice</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; color: #0F172A; margin: 0; padding: 24px; background: #F8FAFC; font-size: 13px; }
        .sheet { max-width: 1100px; margin: 0 auto; background: #fff; padding: 32px 32px 40px; border-radius: 8px; box-shadow: 0 4px 14px rgba(15,23,42,.08); }

        .header { display: flex; align-items: center; gap: 16px; padding-bottom: 20px; border-bottom: 2px solid #172554; margin-bottom: 20px; }
        .header img { height: 60px; }
        .header .titles h1 { font-family: 'Poppins', sans-serif; font-size: 20px; margin: 0; color: #172554; }
        .header .titles p { margin: 2px 0 0; color: #64748B; font-size: 12px; }

        .meta { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; font-size: 12px; color: #64748B; }
        .meta strong { color: #0F172A; }

        .chips { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 20px; }
        .chip { background: #EEF2FF; color: #4338CA; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; }

        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 22px; }
        .stat { border: 1px solid #E2E8F0; border-radius: 10px; padding: 12px 14px; background: #fff; }
        .stat .label { font-size: 10px; text-transform: uppercase; letter-spacing: .08em; color: #64748B; font-weight: 700; }
        .stat .value { font-family: 'Poppins', sans-serif; font-size: 22px; font-weight: 700; color: #172554; margin-top: 4px; }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { padding: 8px 10px; text-align: left; font-size: 11.5px; border-bottom: 1px solid #E2E8F0; vertical-align: top; }
        th { background: #F1F5F9; text-transform: uppercase; letter-spacing: .04em; font-size: 10px; color: #475569; font-weight: 700; }
        tr:nth-child(even) td { background: #FAFBFC; }

        .badge { display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
        .b-low { background:#E2E8F0; color:#334155; }
        .b-normal { background:#DBEAFE; color:#1D4ED8; }
        .b-high { background:#FEF3C7; color:#B45309; }
        .b-urgent { background:#FEE2E2; color:#B91C1C; }
        .b-submitted { background:#DBEAFE; color:#1D4ED8; }
        .b-under_review { background:#E0E7FF; color:#4338CA; }
        .b-assigned { background:#EDE9FE; color:#6D28D9; }
        .b-in_progress { background:#FEF3C7; color:#B45309; }
        .b-resolved { background:#DCFCE7; color:#166534; }
        .b-rejected { background:#FEE2E2; color:#B91C1C; }
        .b-closed { background:#E2E8F0; color:#334155; }
        .b-pending_review { background:#E2E8F0; color:#334155; }

        .footer { margin-top: 28px; padding-top: 14px; border-top: 1px solid #E2E8F0; font-size: 10.5px; color: #64748B; display: flex; justify-content: space-between; }
        .print-btn { position: fixed; top: 16px; right: 16px; padding: 10px 16px; background: #4F46E5; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; box-shadow: 0 4px 14px rgba(79,70,229,.4); }
        .print-btn:hover { background: #4338CA; }

        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; border-radius: 0; padding: 12mm; max-width: 100%; }
            .print-btn { display: none; }
            .chips { display: none; }
            a { color: inherit; text-decoration: none; }
        }
    </style>
</head>
<body>

<button class="print-btn" onclick="window.print()">
    🖨️ Print / Save as PDF
</button>

<div class="sheet">

    <div class="header">
        <img src="<?= APP_URL ?>/assets/images/sulusu-logo.png" alt="SuluSU Logo">
        <div class="titles">
            <h1>Complaint Report — SuluSU Voice</h1>
            <p>Sulu State University &bull; Web-Based Feedback &amp; Complaint Management System</p>
        </div>
    </div>

    <div class="meta">
        <div>Generated: <strong><?= date('F d, Y g:i A') ?></strong></div>
        <div>Generated by: <strong><?= e(current_admin()['name']) ?></strong></div>
        <div>Report ID: <strong>RPT-<?= date('YmdHis') ?></strong></div>
    </div>

    <div class="chips">
        <?php foreach ($chips as $chip): ?>
            <span class="chip"><?= e($chip) ?></span>
        <?php endforeach; ?>
    </div>

    <div class="stats">
        <div class="stat">
            <div class="label">Total Complaints</div>
            <div class="value"><?= (int)($s['total'] ?? 0) ?></div>
        </div>
        <div class="stat">
            <div class="label">Resolved</div>
            <div class="value"><?= (int)($s['resolved'] ?? 0) ?></div>
        </div>
        <div class="stat">
            <div class="label">Rejected</div>
            <div class="value"><?= (int)($s['rejected'] ?? 0) ?></div>
        </div>
        <div class="stat">
            <div class="label">Avg. Resolution</div>
            <div class="value">
                <?php
                $avg = (float)($s['avg_hours'] ?? 0);
                if ($avg <= 0) { echo '—'; }
                elseif ($avg < 24) { echo round($avg, 1) . 'h'; }
                else { echo round($avg / 24, 1) . 'd'; }
                ?>
            </div>
        </div>
    </div>

    <?php if ($groupBy !== 'none' && !empty($groupedRows)): ?>
        <h2 style="font-family:'Poppins',sans-serif;font-size:14px;margin:0 0 8px;">
            Grouped by <?= e($groupLabel) ?>
        </h2>
        <table>
            <thead>
                <tr><th><?= e($groupLabel) ?></th><th style="text-align:right;">Count</th><th style="text-align:right;">% of Total</th></tr>
            </thead>
            <tbody>
                <?php $tot = max(1, (int)($s['total'] ?? 1)); foreach ($groupedRows as $g): ?>
                    <tr>
                        <td><?= e($g['grp'] ?: 'Unassigned / Unknown') ?></td>
                        <td style="text-align:right;font-weight:700;"><?= (int)$g['c'] ?></td>
                        <td style="text-align:right;"><?= round(((int)$g['c'] / $tot) * 100, 1) ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Complainant</th>
                    <th>Category</th>
                    <th>Department</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Resolved</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td style="font-family:monospace;font-size:10.5px;"><?= e($r['reference_no']) ?></td>
                            <td><?= e($r['complainant']) ?></td>
                            <td><?= e($r['category'] ?: '—') ?></td>
                            <td><?= e($r['department'] ?: '—') ?></td>
                            <td><span class="badge b-<?= e($r['priority']) ?>"><?= e($r['priority']) ?></span></td>
                            <td><span class="badge b-<?= e($r['status']) ?>"><?= e(str_replace('_',' ', $r['status'])) ?></span></td>
                            <td><?= e(format_date($r['created_at'])) ?></td>
                            <td><?= $r['resolved_at'] ? e(format_date($r['resolved_at'])) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center;padding:24px;color:#94A3B8;">No complaints match the selected filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        <div>SuluSU Voice &bull; Feedback &amp; Complaint Management System</div>
        <div>Speak &bull; Track &bull; Resolve</div>
    </div>

</div>

</body>
</html>