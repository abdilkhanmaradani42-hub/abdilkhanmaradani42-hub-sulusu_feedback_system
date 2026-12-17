<?php
/**
 * admin/settings/admins.php — Manage administrator accounts
 */
require_once __DIR__ . '/../../includes/auth.php';
require_admin_login();

$me = current_admin();
/* Only super-admin can access */
if ($me['role'] !== 'super_admin') {
    set_flash('error', 'Only super administrators can manage admin accounts.');
    redirect(APP_URL . '/admin/settings/index.php');
}

$search = clean($_GET['q'] ?? '');
$role   = clean($_GET['role'] ?? '');
if (!in_array($role, ['super_admin','admin','staff'], true)) $role = '';

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR admin_code LIKE ?)';
    for ($i = 0; $i < 4; $i++) $params[] = "%{$search}%";
}
if ($role !== '') {
    $where[] = 'role = ?';
    $params[] = $role;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare(
    "SELECT id, admin_code, first_name, middle_name, last_name, email,
            contact_number, role, status, last_login, created_at
     FROM admins
     $whereSql
     ORDER BY created_at DESC"
);
$stmt->execute($params);
$admins = $stmt->fetchAll();

/* Summary */
$summary = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN role = 'super_admin' THEN 1 ELSE 0 END) AS sa,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS a,
        SUM(CASE WHEN role = 'staff' THEN 1 ELSE 0 END) AS st,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS act
     FROM admins"
)->fetch();

$page_title      = 'Administrator Accounts';
$page_breadcrumb = 'Admin / Settings / Admins';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/admin_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Administrator Accounts';
        include __DIR__ . '/../../includes/admin_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h1>Administrator Accounts</h1>
                    <p>Create, edit, and deactivate administrator accounts.</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#adminModal"
                        onclick="openCreate()">
                    <i class="fa-solid fa-circle-plus me-2"></i> New Admin
                </button>
            </div>

            <!-- Stat cards -->
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-indigo"><i class="fa-solid fa-user-shield"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['total'] ?? 0) ?></div>
                            <div class="sc-label">Total Admins</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-violet"><i class="fa-solid fa-crown"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['sa'] ?? 0) ?></div>
                            <div class="sc-label">Super Admins</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-teal"><i class="fa-solid fa-user-gear"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['a'] ?? 0) ?></div>
                            <div class="sc-label">Admins</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card">
                        <span class="sc-icon i-warning"><i class="fa-solid fa-user-tie"></i></span>
                        <div>
                            <div class="sc-value"><?= (int)($summary['st'] ?? 0) ?></div>
                            <div class="sc-label">Staff</div>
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
                            <input type="text" class="form-control" name="q"
                                   placeholder="Name, email, or code"
                                   value="<?= e($search) ?>">
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small">Role</label>
                            <select name="role" class="form-select">
                                <option value="">All</option>
                                <option value="super_admin" <?= $role === 'super_admin' ? 'selected' : '' ?>>Super Admin</option>
                                <option value="admin"       <?= $role === 'admin'       ? 'selected' : '' ?>>Admin</option>
                                <option value="staff"       <?= $role === 'staff'       ? 'selected' : '' ?>>Staff</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-12 d-flex gap-2">
                            <button class="btn btn-primary flex-fill">
                                <i class="fa-solid fa-filter me-1"></i> Filter
                            </button>
                            <a href="<?= APP_URL ?>/admin/settings/admins.php" class="btn btn-light border">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Table -->
            <div class="panel">
                <div class="panel-head"><h3><i class="fa-solid fa-user-shield me-2 text-indigo"></i>Administrators</h3></div>
                <div class="panel-body p-0">
                    <?php if (!empty($admins)): ?>
                        <div class="table-responsive">
                            <table class="table-modern">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Admin Code</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admins as $ad): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">
                                                    <?= e($ad['first_name'] . ' ' . $ad['last_name']) ?>
                                                    <?php if ((int)$ad['id'] === (int)$me['id']): ?>
                                                        <span class="badge bg-info ms-1" style="font-size:.65rem;">You</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td><?= e($ad['admin_code'] ?: '—') ?></td>
                                            <td class="small"><?= e($ad['email']) ?></td>
                                            <td>
                                                <?php
                                                $roleMap = ['super_admin' => 'danger', 'admin' => 'primary', 'staff' => 'secondary'];
                                                $cls = $roleMap[$ad['role']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?= $cls ?>">
                                                    <?= e(str_replace('_',' ', strtoupper($ad['role']))) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($ad['status'] === 'active'): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted-2 small">
                                                <?= $ad['last_login'] ? e(format_date($ad['last_login'])) : 'Never' ?>
                                            </td>
                                            <td class="text-end">
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-light border" data-bs-toggle="dropdown">
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li>
                                                            <a class="dropdown-item" href="#"
                                                               onclick='openEdit(<?= json_encode([
                                                                    "id" => (int)$ad["id"],
                                                                    "admin_code" => $ad["admin_code"],
                                                                    "first_name" => $ad["first_name"],
                                                                    "middle_name" => $ad["middle_name"],
                                                                    "last_name" => $ad["last_name"],
                                                                    "email" => $ad["email"],
                                                                    "contact_number" => $ad["contact_number"],
                                                                    "role" => $ad["role"],
                                                                    "status" => $ad["status"],
                                                               ], JSON_HEX_APOS|JSON_HEX_QUOT) ?>); return false;'>
                                                                <i class="fa-solid fa-pen me-2 text-muted-2"></i> Edit
                                                            </a>
                                                        </li>
                                                        <?php if ((int)$ad['id'] !== (int)$me['id']): ?>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <a class="dropdown-item text-danger" href="#"
                                                                   onclick='confirmDelete(<?= (int)$ad["id"] ?>, <?= json_encode($ad["first_name"].' '.$ad["last_name"], JSON_HEX_APOS|JSON_HEX_QUOT) ?>); return false;'>
                                                                    <i class="fa-solid fa-trash me-2"></i> Delete
                                                                </a>
                                                            </li>
                                                        <?php endif; ?>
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
                            <p>No administrators found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="adminModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form action="admin_save.php" method="POST" class="modal-content" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ad_id" value="">

            <div class="modal-header">
                <h5 class="modal-title" id="adminModalTitle">
                    <i class="fa-solid fa-user-shield text-indigo me-2"></i>Add Administrator
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small">Admin Code <small class="text-muted-2">(auto if blank)</small></label>
                        <input type="text" class="form-control" name="admin_code" id="ad_code" maxlength="50">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Role <span class="text-danger">*</span></label>
                        <select class="form-select" name="role" id="ad_role" required>
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Status</label>
                        <select class="form-select" name="status" id="ad_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small">First Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="first_name" id="ad_fn" required maxlength="100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Middle Name</label>
                        <input type="text" class="form-control" name="middle_name" id="ad_mn" maxlength="100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Last Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="last_name" id="ad_ln" required maxlength="100">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" name="email" id="ad_email" required maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Contact Number</label>
                        <input type="text" class="form-control" name="contact_number" id="ad_contact" maxlength="30">
                    </div>

                    <div class="col-12">
                        <div class="alert alert-info small mb-0" id="pwNotice">
                            <i class="fa-solid fa-key me-1"></i>
                            For <strong>new accounts</strong>, leave password blank to auto-generate, or set one below.
                            For <strong>edits</strong>, leaving the password blank keeps the current one.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small">Password</label>
                        <input type="password" class="form-control" name="password" id="ad_pw" minlength="8">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Confirm Password</label>
                        <input type="password" class="form-control" name="password_confirm" id="ad_pw2" minlength="8">
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Admin
                </button>
            </div>
        </form>
    </div>
</div>

<form action="admin_delete.php" method="POST" id="deleteForm" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="delete_id">
</form>

<script>
function openCreate() {
    document.getElementById('adminModalTitle').innerHTML = '<i class="fa-solid fa-user-shield text-indigo me-2"></i>Add Administrator';
    ['ad_id','ad_code','ad_fn','ad_mn','ad_ln','ad_email','ad_contact','ad_pw','ad_pw2'].forEach(id => {
        document.getElementById(id).value = '';
    });
    document.getElementById('ad_role').value   = 'staff';
    document.getElementById('ad_status').value = 'active';
}
function openEdit(data) {
    document.getElementById('adminModalTitle').innerHTML = '<i class="fa-solid fa-pen text-indigo me-2"></i>Edit Administrator';
    document.getElementById('ad_id').value      = data.id;
    document.getElementById('ad_code').value    = data.admin_code || '';
    document.getElementById('ad_role').value    = data.role;
    document.getElementById('ad_status').value  = data.status;
    document.getElementById('ad_fn').value      = data.first_name;
    document.getElementById('ad_mn').value      = data.middle_name || '';
    document.getElementById('ad_ln').value      = data.last_name;
    document.getElementById('ad_email').value   = data.email;
    document.getElementById('ad_contact').value = data.contact_number || '';
    document.getElementById('ad_pw').value      = '';
    document.getElementById('ad_pw2').value     = '';
    new bootstrap.Modal(document.getElementById('adminModal')).show();
}
function confirmDelete(id, name) {
    if (confirm('Delete admin "' + name + '"?\n\nThis action cannot be undone.')) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>