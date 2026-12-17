<?php
/**
 * user/complaints/success.php — Submission Confirmation
 */
require_once __DIR__ . '/../../includes/auth.php';
require_user_login();

$u      = current_user();
$userId = (int) $u['id'];
$id     = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect(APP_URL . '/user/complaints/index.php');
}

// Fetch complaint (only if it belongs to the current user)
$stmt = $pdo->prepare(
    "SELECT c.*, cat.name AS category, dep.name AS department
     FROM complaints c
     LEFT JOIN complaint_categories cat ON cat.id = c.category_id
     LEFT JOIN departments dep ON dep.id = c.department_id
     WHERE c.id = ? AND c.user_id = ?
     LIMIT 1"
);
$stmt->execute([$id, $userId]);
$complaint = $stmt->fetch();

if (!$complaint) {
    set_flash('error', 'Complaint not found.');
    redirect(APP_URL . '/user/complaints/index.php');
}

$page_title      = 'Complaint Submitted';
$page_breadcrumb = 'Home / Complaints / Submitted';
$extra_css       = ['dashboard.css'];
$extra_js        = ['dashboard.js'];
$body_class      = 'dashboard-page';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-shell">
    <?php include __DIR__ . '/../../includes/user_sidebar.php'; ?>

    <div class="app-main">
        <?php
        $page_title = 'Submission Confirmed';
        include __DIR__ . '/../../includes/user_header.php';
        ?>

        <main class="app-content">

            <div class="row justify-content-center">
                <div class="col-lg-8">

                    <!-- Success Hero -->
                    <div class="panel text-center">
                        <div class="panel-body py-5">

                            <div class="mb-3">
                                <div class="d-inline-flex align-items-center justify-content-center"
                                     style="width:80px;height:80px;border-radius:50%;background:rgba(16,185,129,.12);color:var(--success);font-size:2rem;">
                                    <i class="fa-solid fa-circle-check"></i>
                                </div>
                            </div>

                            <h1 class="mb-2" style="font-family:'Poppins',sans-serif;font-weight:700;font-size:1.6rem;">
                                Complaint Submitted Successfully
                            </h1>
                            <p class="text-muted-2 mb-4">
                                Your complaint has been received. Authorized personnel will review it shortly.
                            </p>

                            <!-- Reference number -->
                            <div class="d-inline-flex flex-column align-items-center px-4 py-3 rounded-3 mb-4"
                                 style="background:var(--bg-soft);border:1px dashed var(--border);">
                                <small class="text-muted-2 text-uppercase fw-bold"
                                       style="letter-spacing:.12em;font-size:.7rem;">
                                    Reference Number
                                </small>
                                <div class="ref-link" style="font-size:1.2rem;margin-top:.35rem;">
                                    <?= e($complaint['reference_no']) ?>
                                </div>
                            </div>

                            <!-- Summary -->
                            <div class="text-start mx-auto" style="max-width:560px;">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <small class="text-muted-2 text-uppercase fw-bold"
                                               style="letter-spacing:.08em;font-size:.7rem;">Title</small>
                                        <div class="fw-semibold"><?= e($complaint['title']) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <small class="text-muted-2 text-uppercase fw-bold"
                                               style="letter-spacing:.08em;font-size:.7rem;">Status</small>
                                        <div><?= status_badge($complaint['status']) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <small class="text-muted-2 text-uppercase fw-bold"
                                               style="letter-spacing:.08em;font-size:.7rem;">Category</small>
                                        <div><?= e($complaint['category'] ?: '—') ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <small class="text-muted-2 text-uppercase fw-bold"
                                               style="letter-spacing:.08em;font-size:.7rem;">Department</small>
                                        <div><?= e($complaint['department'] ?: '—') ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <small class="text-muted-2 text-uppercase fw-bold"
                                               style="letter-spacing:.08em;font-size:.7rem;">Priority</small>
                                        <div><?= priority_badge($complaint['priority']) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <small class="text-muted-2 text-uppercase fw-bold"
                                               style="letter-spacing:.08em;font-size:.7rem;">Submitted</small>
                                        <div><?= e(format_date($complaint['created_at'], true)) ?></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                                <a href="<?= APP_URL ?>/user/complaints/view.php?id=<?= (int)$complaint['id'] ?>"
                                   class="btn btn-primary">
                                    <i class="fa-solid fa-eye me-2"></i> View Complaint
                                </a>
                                <a href="<?= APP_URL ?>/user/complaints/index.php"
                                   class="btn btn-outline-primary">
                                    <i class="fa-solid fa-list-check me-2"></i> My Complaints
                                </a>
                                <a href="<?= APP_URL ?>/user/dashboard.php"
                                   class="btn btn-light border">
                                    <i class="fa-solid fa-gauge-high me-2"></i> Dashboard
                                </a>
                            </div>

                            <div class="alert alert-info text-start mt-4 mb-0">
                                <i class="fa-solid fa-lightbulb me-2"></i>
                                <strong>Tip:</strong> Save your reference number
                                <span class="ref-link ms-1"><?= e($complaint['reference_no']) ?></span> — you can use it to
                                look up your complaint or share it when following up with the concerned office.
                            </div>

                        </div>
                    </div>

                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>