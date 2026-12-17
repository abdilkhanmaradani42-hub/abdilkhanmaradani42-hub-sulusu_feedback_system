<?php
/**
 * user/profile/index.php — View & Edit Profile
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u = current_user();
$userId = (int) $u['id'];

/* Fetch fresh data from DB */
$stmt = $pdo->prepare(
    "SELECT id, school_id, user_type, first_name, middle_name, last_name,
            gender, college, email, contact_number, profile_picture,
            status, created_at, last_login
     FROM users WHERE id = ? LIMIT 1"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    logout();
    redirect(APP_URL . '/login.php');
}

$page_title      = 'My Profile';
$page_breadcrumb = 'Home / Profile';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'My Profile';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <?php display_flash(); ?>

            <div class="page-header">
                <h1>My Profile</h1>
                <p>Manage your personal information and profile picture.</p>
            </div>

            <div class="row g-4">

                <!-- LEFT: Avatar -->
                <div class="col-lg-4">
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-user-circle me-2 text-indigo"></i>Profile Picture</h3>
                        </div>
                        <div class="panel-body text-center">

                            <div class="mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                                     style="width:130px;height:130px;background:var(--electric-indigo);color:#fff;
                                            font-weight:700;font-size:2.6rem;overflow:hidden;">
                                    <?php
                                    $av = $user['profile_picture'] ?? '';
                                    $avPath = __DIR__ . '/../../uploads/profiles/' . $av;
                                    if ($av && file_exists($avPath)): ?>
                                        <img src="<?= APP_URL ?>/uploads/profiles/<?= e($av) ?>?v=<?= time() ?>"
                                             style="width:100%;height:100%;object-fit:cover;" alt="Avatar">
                                    <?php else: ?>
                                        <?= e(strtoupper(substr($user['first_name'],0,1) . substr($user['last_name'],0,1))) ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <form action="update.php" method="POST" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="avatar">
                                <label for="avatar" class="form-label small">Upload a new picture</label>
                                <input type="file" class="form-control form-control-sm mb-2"
                                       id="avatar" name="avatar" accept=".jpg,.jpeg,.png">
                                <div class="form-text text-start mb-2">
                                    JPG or PNG &bull; Max 2 MB
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100">
                                    <i class="fa-solid fa-upload me-1"></i> Upload Picture
                                </button>
                            </form>

                            <hr class="my-3">

                            <div class="small text-muted-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Role</span>
                                    <strong class="text-capitalize"><?= e($user['user_type']) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Status</span>
                                    <strong>
                                        <?php if ($user['status'] === 'active'): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Joined</span>
                                    <strong><?= e(format_date($user['created_at'])) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Last Login</span>
                                    <strong><?= $user['last_login'] ? e(format_date($user['last_login'])) : 'Never' ?></strong>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- RIGHT: Profile info -->
                <div class="col-lg-8">
                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-user-pen me-2 text-indigo"></i>Personal Information</h3>
                        </div>
                        <div class="panel-body">

                            <div class="alert alert-info small">
                                <i class="fa-solid fa-circle-info me-2"></i>
                                Your <strong>Student/Employee ID</strong>, <strong>Role</strong>, and <strong>Registered Email</strong> are locked. Contact the administrator to change them.
                            </div>

                            <form action="update.php" method="POST" novalidate>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="profile">

                                <div class="row g-3">

                                    <div class="col-md-6">
                                        <label class="form-label small">Student / Employee ID</label>
                                        <input type="text" class="form-control" value="<?= e($user['school_id']) ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Role</label>
                                        <input type="text" class="form-control text-capitalize"
                                               value="<?= e($user['user_type']) ?>" disabled>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="first_name" class="form-label small">First Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="first_name" name="first_name"
                                               value="<?= e($user['first_name']) ?>" required maxlength="100">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="middle_name" class="form-label small">Middle Name</label>
                                        <input type="text" class="form-control" id="middle_name" name="middle_name"
                                               value="<?= e($user['middle_name'] ?? '') ?>" maxlength="100">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="last_name" class="form-label small">Last Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="last_name" name="last_name"
                                               value="<?= e($user['last_name']) ?>" required maxlength="100">
                                    </div>

                                    <div class="col-md-6">
                                        <label for="gender" class="form-label small">Gender</label>
                                        <select class="form-select" id="gender" name="gender">
                                            <option value="">— Select —</option>
                                            <option value="male"   <?= $user['gender']==='male'?'selected':'' ?>>Male</option>
                                            <option value="female" <?= $user['gender']==='female'?'selected':'' ?>>Female</option>
                                            <option value="other"  <?= $user['gender']==='other'?'selected':'' ?>>Prefer not to say</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="college" class="form-label small">College / Department</label>
                                        <input type="text" class="form-control" id="college" name="college"
                                               value="<?= e($user['college'] ?? '') ?>" maxlength="150">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label small">Email (locked)</label>
                                        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="contact_number" class="form-label small">Contact Number</label>
                                        <input type="text" class="form-control" id="contact_number" name="contact_number"
                                               value="<?= e($user['contact_number'] ?? '') ?>"
                                               pattern="[0-9+\-\s()]{7,30}" maxlength="30">
                                    </div>

                                </div>

                                <hr class="my-4">

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <small class="text-muted-2">
                                        <i class="fa-solid fa-shield-halved me-1"></i>
                                        Changes are logged.
                                    </small>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-floppy-disk me-2"></i> Save Changes
                                    </button>
                                </div>
                            </form>

                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-head">
                            <h3><i class="fa-solid fa-key me-2 text-indigo"></i>Password</h3>
                        </div>
                        <div class="panel-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="fw-semibold">Change your password</div>
                                <small class="text-muted-2">
                                    Keep your account secure by using a strong password.
                                </small>
                            </div>
                            <a href="change_password.php" class="btn btn-outline-primary">
                                <i class="fa-solid fa-key me-1"></i> Change Password
                            </a>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>