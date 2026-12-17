<?php
/**
 * admin/departments/index.php — Departments / Offices Management
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$search = clean($_GET['q'] ?? '');
$status = clean($_GET['status'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(name LIKE ? OR description LIKE ? OR email LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
if ($status === 'active')   { $where[] = 'is_active = 1'; }
if ($status === 'inactive') { $where[] = 'is_active = 0'; }

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$count = $pdo->prepare("SELECT COUNT(*) FROM departments $whereSql");
$count->execute($params);
$totalRows  = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$sql = "SELECT d.id, d.name, d.description, d.email, d.contact, d.is_active, d.updated_at,
               (SELECT COUNT(*) FROM complaints c WHERE c.department_id = d.id) AS complaint_count
        FROM departments d
        $whereSql
        ORDER BY d.name ASC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$departments = $stmt->fetchAll();

$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) AS inactive
     FROM departments"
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

$page_title      = 'Departments & Offices';
$page_breadcrumb = 'Admin / Management / Departments';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Departments & Offices';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Departments &amp; Offices</h1>
                    <p>Manage the university offices that receive and respond to complaints.</p>
                </div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#deptModal"
                        onclick="openCreate()">
                    <i class="fa-solid fa-circle-plus me-2"></i> Add Department
                </button>
            </div>

            <!-- Stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-4">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-building-columns"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total Offices</div>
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
                                       placeholder="Search by name, email, or description"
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
                            <a href="<?= APP_URL ?>/admin/departments/index.php" class="btn btn-light border">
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
                        <i class="fa-solid fa-building-columns me-2 text-indigo"></i>
                        Departments
                        <span class="badge bg-light text-dark ms-2 fw-semibold"><?= $totalRows ?></span>
                    </h3>
                </div>
                <div class="panel-body p-0">
                    <?php if (!empty($departments)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Department / Office</th>
                                        <th>Contact</th>
                                        <th>Complaints</th>
                                        <th>Status</th>
                                        <th>Updated</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($departments as $i => $d): ?>
                                        <tr>
                                            <td class="text-muted-2"><?= $offset + $i + 1 ?></td>
                                            <td>
                                                <div class="fw-semibold"><?= e($d['name']) ?></div>
                                                <?php if (!empty($d['description'])): ?>
                                                    <small class="text-muted-2">
                                                        <?= e(mb_strimwidth($d['description'], 0, 55, '…')) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($d['email'])): ?>
                                                    <div><i class="fa-solid fa-envelope me-1 text-muted-2"></i>
                                                        <small><?= e($d['email']) ?></small></div>
                                                <?php endif; ?>
                                                <?php if (!empty($d['contact'])): ?>
                                                    <div><i class="fa-solid fa-phone me-1 text-muted-2"></i>
                                                        <small><?= e($d['contact']) ?></small></div>
                                                <?php endif; ?>
                                                <?php if (empty($d['email']) && empty($d['contact'])): ?>
                                                    <span class="text-muted-2">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-indigo-soft text-indigo">
                                                    <?= (int)$d['complaint_count'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ((int)$d['is_active'] === 1): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted-2"><?= e(format_date($d['updated_at'])) ?></td>
                                            <td class="text-end">
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-light border" data-bs-toggle="dropdown">
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li>
                                                            <a href="#" class="dropdown-item"
                                                               onclick='openEdit(<?= json_encode([
                                                                    "id"          => (int)$d["id"],
                                                                    "name"        => $d["name"],
                                                                    "description" => $d["description"],
                                                                    "email"       => $d["email"],
                                                                    "contact"     => $d["contact"],
                                                                    "is_active"   => (int)$d["is_active"],
                                                               ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>); return false;'>
                                                                <i class="fa-solid fa-pen me-2 text-muted-2"></i> Edit
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a href="<?= APP_URL ?>/admin/departments/toggle.php?id=<?= (int)$d['id'] ?>&to=<?= (int)$d['is_active'] === 1 ? 0 : 1 ?>"
                                                               class="dropdown-item">
                                                                <?php if ((int)$d['is_active'] === 1): ?>
                                                                    <i class="fa-solid fa-circle-pause me-2 text-muted-2"></i> Deactivate
                                                                <?php else: ?>
                                                                    <i class="fa-solid fa-circle-play me-2 text-muted-2"></i> Activate
                                                                <?php endif; ?>
                                                            </a>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <a href="#" class="dropdown-item text-danger"
                                                               onclick='confirmDelete(<?= (int)$d["id"] ?>, <?= json_encode($d["name"], JSON_HEX_APOS | JSON_HEX_QUOT) ?>, <?= (int)$d["complaint_count"] ?>); return false;'>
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
                            <p>No departments found.</p>
                            <button class="btn btn-primary btn-sm mt-3"
                                    data-bs-toggle="modal" data-bs-target="#deptModal" onclick="openCreate()">
                                <i class="fa-solid fa-circle-plus me-1"></i> Add First Department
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
<div class="modal fade" id="deptModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="save.php" method="POST" class="modal-content" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="dept_id" value="">

            <div class="modal-header">
                <h5 class="modal-title" id="deptModalTitle">
                    <i class="fa-solid fa-building-columns text-indigo me-2"></i>Add Department
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <div class="mb-3">
                    <label class="form-label">Department Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" id="dept_name"
                           maxlength="150" required
                           placeholder="e.g. Registrar's Office">
                </div>

                <div class="mb-3">
                    <label class="form-label">Description <small class="text-muted-2">(optional)</small></label>
                    <textarea class="form-control" name="description" id="dept_desc"
                              rows="2" maxlength="500"
                              placeholder="Short description of the office…"></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Email <small class="text-muted-2">(optional)</small></label>
                        <input type="email" class="form-control" name="email" id="dept_email"
                               maxlength="150"
                               placeholder="office@sulusu.edu.ph">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact <small class="text-muted-2">(optional)</small></label>
                        <input type="text" class="form-control" name="contact" id="dept_contact"
                               maxlength="30"
                               placeholder="09XX XXX XXXX">
                    </div>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch"
                           name="is_active" id="dept_active" value="1" checked>
                    <label class="form-check-label" for="dept_active">Active</label>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Department
                </button>
            </div>
        </form>
    </div>
</div>

<form action="delete.php" method="POST" id="deleteForm" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function openCreate() {
    document.getElementById('deptModalTitle').innerHTML = '<i class="fa-solid fa-building-columns text-indigo me-2"></i>Add Department';
    document.getElementById('dept_id').value       = '';
    document.getElementById('dept_name').value     = '';
    document.getElementById('dept_desc').value     = '';
    document.getElementById('dept_email').value    = '';
    document.getElementById('dept_contact').value  = '';
    document.getElementById('dept_active').checked = true;
}
function openEdit(data) {
    document.getElementById('deptModalTitle').innerHTML = '<i class="fa-solid fa-pen text-indigo me-2"></i>Edit Department';
    document.getElementById('dept_id').value       = data.id;
    document.getElementById('dept_name').value     = data.name;
    document.getElementById('dept_desc').value     = data.description || '';
    document.getElementById('dept_email').value    = data.email || '';
    document.getElementById('dept_contact').value  = data.contact || '';
    document.getElementById('dept_active').checked = data.is_active === 1;
    new bootstrap.Modal(document.getElementById('deptModal')).show();
}
function confirmDelete(id, name, count) {
    if (count > 0) {
        alert('Cannot delete "' + name + '". It is assigned to ' + count + ' complaint(s).\n\nDeactivate it instead to hide it from new assignments.');
        return;
    }
    if (confirm('Delete department "' + name + '"? This action cannot be undone.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>