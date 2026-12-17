<?php
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$status = clean($_GET['status'] ?? '');
if (!in_array($status, ['new','read','replied'], true)) $status = '';

$where = $status ? 'WHERE status = ?' : '';
$params = $status ? [$status] : [];

$stmt = $pdo->prepare("SELECT * FROM contact_messages $where ORDER BY created_at DESC LIMIT 100");
$stmt->execute($params);
$messages = $stmt->fetchAll();

$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_c,
        SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) AS read_c,
        SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END) AS replied_c
     FROM contact_messages"
)->fetch();

$page_title      = 'Contact Messages';
$page_breadcrumb = 'Admin / Communication / Contact';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>
    <div class="app-main">
        <?php $page_title = 'Contact Messages'; include __DIR__ . '/../../includes/admin_header.php'; ?>
        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>Contact Messages</h1>
                <p>Messages sent via the public Contact form.</p>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-inbox"></i></span>
                        <div><div class="sc-value"><?= (int)$summary['total'] ?></div><div class="sc-label">Total</div></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-danger"><i class="fa-solid fa-circle-dot"></i></span>
                        <div><div class="sc-value"><?= (int)$summary['new_c'] ?></div><div class="sc-label">Unread</div></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-envelope-open"></i></span>
                        <div><div class="sc-value"><?= (int)$summary['read_c'] ?></div><div class="sc-label">Read</div></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-reply"></i></span>
                        <div><div class="sc-value"><?= (int)$summary['replied_c'] ?></div><div class="sc-label">Replied</div></div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h3><i class="fa-solid fa-envelope me-2 text-indigo"></i>Messages</h3>
                    <ul class="nav nav-pills" style="gap:.35rem;">
                        <?php foreach (['' => 'All', 'new' => 'Unread', 'read' => 'Read', 'replied' => 'Replied'] as $k => $lbl): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $status === $k ? 'active' : '' ?>"
                                   style="font-size:.82rem;<?= $status === $k ? 'background:var(--electric-indigo);color:#fff;' : 'color:var(--text-muted);' ?>"
                                   href="?status=<?= $k ?>"><?= $lbl ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="panel-body p-0">
                    <?php if ($messages): ?>
                        <?php foreach ($messages as $m): ?>
                            <div class="notif-item <?= $m['status'] === 'new' ? 'unread' : '' ?>">
                                <span class="n-icon"><i class="fa-solid fa-envelope"></i></span>
                                <div class="flex-grow-1" style="min-width:0;">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="n-title"><?= e($m['subject']) ?></div>
                                        <span class="badge bg-<?= $m['status'] === 'new' ? 'danger' : ($m['status'] === 'read' ? 'warning' : 'success') ?>">
                                            <?= ucfirst($m['status']) ?>
                                        </span>
                                    </div>
                                    <div class="small text-muted-2 mt-1">
                                        From: <strong><?= e($m['name']) ?></strong> &lt;<?= e($m['email']) ?>&gt;
                                    </div>
                                    <div class="n-msg mt-1"><?= e(mb_strimwidth($m['message'], 0, 160, '…')) ?></div>
                                    <div class="n-time mt-1">
                                        <i class="fa-regular fa-clock me-1"></i><?= e(format_date($m['created_at'], true)) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa-regular fa-envelope-open"></i>
                            <p>No messages.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>