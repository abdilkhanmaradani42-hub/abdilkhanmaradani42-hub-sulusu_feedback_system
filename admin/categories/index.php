<?php
/**
 * admin/categories/index.php — Complaint Categories Management
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$search = clean($_GET['q'] ?? '');
$status = clean($_GET['status'] ?? ''); // '', 'active', 'inactive'
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(name LIKE ? OR description LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status === 'active')   { $where[] = 'is_active = 1'; }
if ($status === 'inactive') { $where[] = 'is_active = 0'; }

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* Count */
$count = $pdo->prepare("SELECT COUNT(*) FROM complaint_categories $whereSql");
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

/* Fetch with complaint count */
$sql = "SELECT cat.id, cat.name, cat.description, cat.is_active, cat.created_at, cat.updated_at,
               (SELECT COUNT(*) FROM complaints c WHERE c.category_id = cat.id) AS complaint_count
        FROM complaint_categories cat
        $whereSql
        ORDER BY cat.name ASC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

/* Summary counts */
$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive
     FROM complaint_categories"
)->fetch();

function build_q(array $overrides = []): string {
    $base = [
        'q'      => $_GET['q']      ?? '',
        'status' => $_GET['status'] ?? '',
        'page'   => $_GET['page']   ?? '',
    ];
    $merged = array_filter(array_merge($base, $overrides), fn($v) => $v !== '' && $v !== null);
    return $merged ? '?' . http_build_query($merged) : '';
}

$page_title      = 'Complaint Categories';
$page_breadcrumb = 'Admin / Management / Categories';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Complaint Categories';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Complaint Categories</h1>
                    <p>Manage the categories students and faculty can choose when submitting complaints.</p>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#catModal"
                        onclick="openCreate()">
                    <i class="fa-solid fa-circle-plus me-2"></i> Add Category
                </button>
            </div>

            <!-- Stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-tags"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total Categories</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <span class="sc-icon i-success"><i class="fa-solid fa-circle-check"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['active'] ?? 0) ?></div>
                            <div class="sc-label">Active</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-circle-pause"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['inactive'] ?? 0) ?></div>
                            <div class="sc-label">Inactive</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="panel">
                <div class="panel-body">
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-lg-6 col-md-6">
                            <label class="form-label small">Search</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="fa-solid fa-magnifying-glass text-muted-2"></i>
                                </span>
                                <input type="text" class="form-control" name="q"
                                       placeholder="Search by name or description"
                                       value="<?= e($search) ?>">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="">All</option>
                                <option value="active"   <?= $status === 'active'   ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="fa-solid fa-filter me-1"></i> Filter
                            </button>
                            <a href="<?= APP_URL ?>/admin/categories/index.php" class="btn btn-light border">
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
                        <i class="fa-solid fa-tags me-2 text-indigo"></i>
                        Categories
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($categories)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Complaints</th>
                                        <th>Status</th>
                                        <th>Updated</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categories as $i => $cat): ?>
                                        <tr>
                                            <td class="text-muted-2"><?= $offset + $i + 1 ?></td>
                                            <td>
                                                <div class="fw-semibold"><?= e($cat['name']) ?></div>
                                            </td>
                                            <td class="text-muted-2">
                                                <?= e($cat['description'] ? mb_strimwidth($cat['description'], 0, 60, '…') : '—') ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-indigo-soft text-indigo">
                                                    <?= (int)$cat['complaint_count'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ((int)$cat['is_active'] === 1): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted-2"><?= e(format_date($cat['updated_at'])) ?></td>
                                            <td class="text-end">
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-light border" data-bs-toggle="dropdown">
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li>
                                                            <a href="#" class="dropdown-item"
                                                               onclick='openEdit(<?= json_encode([
                                                                    "id"          => (int)$cat["id"],
                                                                    "name"        => $cat["name"],
                                                                    "description" => $cat["description"],
                                                                    "is_active"   => (int)$cat["is_active"],
                                                               ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>); return false;'>
                                                                <i class="fa-solid fa-pen me-2 text-muted-2"></i> Edit
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a href="<?= APP_URL ?>/admin/categories/toggle.php?id=<?= (int)$cat['id'] ?>&to=<?= (int)$cat['is_active'] === 1 ? 0 : 1 ?>"
                                                               class="dropdown-item">
                                                                <?php if ((int)$cat['is_active'] === 1): ?>
                                                                    <i class="fa-solid fa-circle-pause me-2 text-muted-2"></i> Deactivate
                                                                <?php else: ?>
                                                                    <i class="fa-solid fa-circle-play me-2 text-muted-2"></i> Activate
                                                                <?php endif; ?>
                                                            </a>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <a href="#" class="dropdown-item text-danger"
                                                               onclick='confirmDelete(<?= (int)$cat["id"] ?>, <?= json_encode($cat["name"], JSON_HEX_APOS | JSON_HEX_QUOT) ?>, <?= (int)$cat["complaint_count"] ?>); return false;'>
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
                            <i class="fa-regular fa-folder-open"></i>
                            <p>No categories found.</p>
                            <button class="btn btn-primary btn-sm mt-3"
                                    data-bs-toggle="modal" data-bs-target="#catModal" onclick="openCreate()">
                                <i class="fa-solid fa-circle-plus me-1"></i> Add First Category
                            </button>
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

<!-- Add/Edit Modal -->
<div class="modal fade" id="catModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="save.php" method="POST" class="modal-content" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="cat_id" value="">

            <div class="modal-header">
                <h5 class="modal-title" id="catModalTitle">
                    <i class="fa-solid fa-tag text-indigo me-2"></i>Add Category
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <div class="mb-3">
                    <label class="form-label">Category Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" id="cat_name"
                           maxlength="150" required
                           placeholder="e.g. Library Concerns">
                </div>

                <div class="mb-3">
                    <label class="form-label">Description <small class="text-muted-2">(optional)</small></label>
                    <textarea class="form-control" name="description" id="cat_desc"
                              rows="3" maxlength="500"
                              placeholder="Short description of what falls under this category…"></textarea>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch"
                           name="is_active" id="cat_active" value="1" checked>
                    <label class="form-check-label" for="cat_active">Active</label>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Category
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Delete form (hidden) -->
<form action="delete.php" method="POST" id="deleteForm" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function openCreate() {
    document.getElementById('catModalTitle').innerHTML = '<i class="fa-solid fa-tag text-indigo me-2"></i>Add Category';
    document.getElementById('cat_id').value    = '';
    document.getElementById('cat_name').value  = '';
    document.getElementById('cat_desc').value  = '';
    document.getElementById('cat_active').checked = true;
}
function openEdit(data) {
    document.getElementById('catModalTitle').innerHTML = '<i class="fa-solid fa-pen text-indigo me-2"></i>Edit Category';
    document.getElementById('cat_id').value    = data.id;
    document.getElementById('cat_name').value  = data.name;
    document.getElementById('cat_desc').value  = data.description || '';
    document.getElementById('cat_active').checked = data.is_active === 1;
    new bootstrap.Modal(document.getElementById('catModal')).show();
}
function confirmDelete(id, name, count) {
    if (count > 0) {
        alert('Cannot delete "' + name + '". It is used by ' + count + ' complaint(s).\n\nDeactivate it instead to hide it from new submissions.');
        return;
    }
    if (confirm('Delete category "' + name + '"? This action cannot be undone.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>