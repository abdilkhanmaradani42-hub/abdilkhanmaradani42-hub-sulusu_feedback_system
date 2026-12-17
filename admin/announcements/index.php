<?php
/**
 * admin/announcements/index.php — Manage Announcements
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$search = clean($_GET['q'] ?? '');
$filter = clean($_GET['filter'] ?? 'all'); // all|published|draft|expired
if (!in_array($filter, ['all','published','draft','expired'], true)) $filter = 'all';

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(a.title LIKE ? OR a.content LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($filter === 'published')      $where[] = 'a.is_published = 1 AND (a.expires_at IS NULL OR a.expires_at >= NOW())';
elseif ($filter === 'draft')      $where[] = 'a.is_published = 0';
elseif ($filter === 'expired')    $where[] = 'a.is_published = 1 AND a.expires_at IS NOT NULL AND a.expires_at < NOW()';

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* Count */
$count = $pdo->prepare("SELECT COUNT(*) FROM announcements a $whereSql");
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

/* Fetch */
$sql = "SELECT a.id, a.title, a.content, a.is_published, a.expires_at, a.created_at, a.updated_at,
               CONCAT(ad.first_name,' ',ad.last_name) AS author
        FROM announcements a
        LEFT JOIN admins ad ON ad.id = a.admin_id
        $whereSql
        ORDER BY a.created_at DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$announcements = $stmt->fetchAll();

/* Summary */
$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN is_published = 1 AND (expires_at IS NULL OR expires_at >= NOW()) THEN 1 ELSE 0 END) AS published_c,
        SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) AS draft_c,
        SUM(CASE WHEN is_published = 1 AND expires_at IS NOT NULL AND expires_at < NOW() THEN 1 ELSE 0 END) AS expired_c
     FROM announcements"
)->fetch();

function build_q(array $overrides = []): string {
    $base = ['q' => $_GET['q'] ?? '', 'filter' => $_GET['filter'] ?? '', 'page' => $_GET['page'] ?? ''];
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

function ann_status($a) {
    if ((int)$a['is_published'] === 0) {
        return '<span class="badge bg-secondary">Draft</span>';
    }
    if (!empty($a['expires_at']) && strtotime($a['expires_at']) < time()) {
        return '<span class="badge bg-danger">Expired</span>';
    }
    return '<span class="badge bg-success">Published</span>';
}

$page_title      = 'Announcements';
$page_breadcrumb = 'Admin / Communication / Announcements';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Announcements';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Announcements</h1>
                    <p>Publish news and updates visible on every user's dashboard.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/announcements/create.php" class="btn btn-primary">
                    <i class="fa-solid fa-circle-plus me-2"></i> New Announcement
                </a>
            </div>

            <!-- Stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-bullhorn"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['published_c'] ?? 0) ?></div>
                            <div class="sc-label">Published</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-file-pen"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['draft_c'] ?? 0) ?></div>
                            <div class="sc-label">Drafts</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-danger"><i class="fa-solid fa-clock-rotate-left"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['expired_c'] ?? 0) ?></div>
                            <div class="sc-label">Expired</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter tabs -->
            <div class="panel">
                <div class="panel-body p-2">
                    <ul class="nav nav-pills flex-nowrap overflow-auto" style="gap:.35rem;">
                        <?php
                        $tabs = [
                            'all'       => ['All',       (int)($summary['total'] ?? 0)],
                            'published' => ['Published', (int)($summary['published_c'] ?? 0)],
                            'draft'     => ['Drafts',    (int)($summary['draft_c'] ?? 0)],
                            'expired'   => ['Expired',   (int)($summary['expired_c'] ?? 0)],
                        ];
                        foreach ($tabs as $key => $meta):
                            $isActive = $filter === $key;
                        ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $isActive ? 'active' : '' ?>"
                                   style="white-space:nowrap;font-size:.85rem;font-weight:600;
                                          <?= $isActive ? 'background:var(--electric-indigo);color:#fff;' : 'color:var(--text-muted);' ?>"
                                   href="<?= e(build_q(['filter' => $key, 'page' => 1])) ?>">
                                    <?= e($meta[0]) ?>
                                    <span class="badge ms-1 <?= $isActive ? 'bg-white text-dark' : 'bg-light text-dark' ?>"
                                          style="font-size:.68rem;"><?= $meta[1] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <!-- Search -->
            <div class="panel">
                <div class="panel-body">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <input type="hidden" name="filter" value="<?= e($filter) ?>">
                        <div class="col-lg-8 col-md-6">
                            <label class="form-label small">Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="fa-solid fa-magnifying-glass text-muted-2"></i>
                                </span>
                                <input type="text" class="form-control" name="q"
                                       placeholder="Search title or content"
                                       value="<?= e($search) ?>">
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6 d-flex gap-2">
                            <button class="btn btn-primary flex-fill">
                                <i class="fa-solid fa-filter me-1"></i> Search
                            </button>
                            <a href="<?= APP_URL ?>/admin/announcements/index.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Table -->
            <div class="panel">
                <div class="panel-head">
                    <h3>
                        <i class="fa-solid fa-bullhorn me-2 text-indigo"></i>
                        Announcements
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($announcements)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Author</th>
                                        <th>Status</th>
                                        <th>Expires</th>
                                        <th>Published</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($announcements as $a): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e(mb_strimwidth($a['title'], 0, 50, '…')) ?>
                                                </div>
                                                <small class="text-muted-2">
                                                    <?= e(mb_strimwidth($a['content'], 0, 60, '…')) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <small><?= e($a['author'] ?: '—') ?></small>
                                            </td>
                                            <td><?= ann_status($a) ?></td>
                                            <td class="text-muted-2">
                                                <?= $a['expires_at'] ? e(format_date($a['expires_at'])) : '—' ?>
                                            </td>
                                            <td class="text-muted-2"><?= e(format_date($a['created_at'])) ?></td>
                                            <td class="text-end">
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-light border" data-bs-toggle="dropdown">
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li>
                                                            <a class="dropdown-item"
                                                               href="<?= APP_URL ?>/admin/announcements/edit.php?id=<?= (int)$a['id'] ?>">
                                                                <i class="fa-solid fa-pen me-2 text-muted-2"></i> Edit
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a class="dropdown-item"
                                                               href="<?= APP_URL ?>/admin/announcements/toggle_publish.php?id=<?= (int)$a['id'] ?>&to=<?= (int)$a['is_published'] === 1 ? 0 : 1 ?>">
                                                                <?php if ((int)$a['is_published'] === 1): ?>
                                                                    <i class="fa-solid fa-eye-slash me-2 text-muted-2"></i> Unpublish
                                                                <?php else: ?>
                                                                    <i class="fa-solid fa-paper-plane me-2 text-muted-2"></i> Publish
                                                                <?php endif; ?>
                                                            </a>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <a class="dropdown-item text-danger"
                                                               href="#"
                                                               onclick='confirmDelete(<?= (int)$a["id"] ?>, <?= json_encode($a["title"], JSON_HEX_APOS | JSON_HEX_QUOT) ?>); return false;'>
                                                                <i class="fa-solid fa-trash me-2"></i> Delete
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fa-regular fa-bullhorn"></i>
                            <p>No announcements found.</p>
                            <a href="<?= APP_URL ?>/admin/announcements/create.php"
                               class="btn btn-primary btn-sm mt-3">
                                <i class="fa-solid fa-circle-plus me-1"></i> Create Your First Announcement
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                    <small class="text-muted-2">Page <?= $page ?> of <?= $totalPages ?></small>
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(build_q(['page' => $page - 1])) ?>">
                                <i class="fa-solid fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e(build_q(['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e(build_q(['page' => $page + 1])) ?>">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>

        </main>
    </div>
</div>

<form action="delete.php" method="POST" id="deleteForm" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function confirmDelete(id, title) {
    if (confirm('Delete announcement "' + title + '"?\n\nThis action cannot be undone.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>