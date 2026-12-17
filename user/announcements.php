<?php
/**
 * user/announcements.php — University Announcements
 */
require_once __DIR__ . '/../includes/auth.php';
require_user_login();

$u = current_user();

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$whereSql = "WHERE is_published = 1 AND (expires_at IS NULL OR expires_at >= NOW())";

$count = (int) $pdo->query("SELECT COUNT(*) FROM announcements $whereSql")->fetchColumn();
$totalPages = max(1, (int) ceil($count / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$sql = "SELECT a.id, a.title, a.content, a.created_at,
               CONCAT(ad.first_name,' ',ad.last_name) AS author
        FROM announcements a
        LEFT JOIN admins ad ON ad.id = a.admin_id
        $whereSql
        ORDER BY a.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->query($sql);
$announcements = $stmt->fetchAll();

$page_title      = 'Announcements';
$page_breadcrumb = 'Home / Announcements';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Announcements';
        include __DIR__ . '/../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>University Announcements</h1>
                <p>Official news and updates from authorized university personnel.</p>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php if (!empty($announcements)): ?>
                        <?php foreach ($announcements as $a): ?>
                            <div class="panel">
                                <div class="panel-body">
                                    <div class="d-flex gap-3">
                                        <div class="flex-shrink-0">
                                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                                 style="width:46px;height:46px;background:rgba(20,184,166,.12);color:var(--modern-teal);font-size:1.15rem;">
                                                <i class="fa-solid fa-bullhorn"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;">
                                            <h2 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.15rem;margin-bottom:.35rem;">
                                                <?= e($a['title']) ?>
                                            </h2>
                                            <div class="small text-muted-2 mb-3">
                                                <i class="fa-regular fa-user me-1"></i>
                                                <?= e($a['author'] ?: 'Administrator') ?>
                                                &bull;
                                                <i class="fa-regular fa-clock me-1"></i>
                                                <?= e(format_date($a['created_at'], true)) ?>
                                            </div>
                                            <div style="white-space:pre-wrap;line-height:1.7;font-size:.94rem;"><?= e($a['content']) ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($totalPages > 1): ?>
                            <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                                <small class="text-muted-2">Page <?= $page ?> of <?= $totalPages ?></small>
                                <ul class="pagination pagination-sm mb-0">
                                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $page - 1 ?>">
                                            <i class="fa-solid fa-chevron-left"></i>
                                        </a>
                                    </li>
                                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link" href="?page=<?= $page + 1 ?>">
                                            <i class="fa-solid fa-chevron-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="panel">
                            <div class="empty-state">
                                <i class="fa-regular fa-bell"></i>
                                <p>No announcements at the moment. Check back later.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>