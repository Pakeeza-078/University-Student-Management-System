<?php
/**
 * Module 4: Delete / Drop Enrollment (FR-04)
 */
$pageTitle = 'Drop Course Enrollment';
$breadcrumb = 'Enrollments &rsaquo; Delete';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$enrollId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT e.*, s.student_reg_no, s.first_name, s.last_name, c.course_code, c.course_title
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    JOIN courses c ON e.course_id = c.course_id
    WHERE e.enrollment_id = :id
    LIMIT 1
");
$stmt->execute([':id' => $enrollId]);
$en = $stmt->fetch();

if (!$en) {
    set_flash('error', 'Enrollment not found.');
    redirect(base_url('admin/enrollments/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $del = $db->prepare("DELETE FROM enrollments WHERE enrollment_id = :id");
    $del->execute([':id' => $enrollId]);

    set_flash('success', 'Course enrollment was removed.');
    redirect(base_url('admin/enrollments/index.php'));
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title" style="color: #dc2626;"><i class="fas fa-exclamation-triangle me-2"></i> Confirm Enrollment Removal</h1>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header" style="background: #fee2e2; color: #991b1b;">
        Remove Registration
    </div>
    <div class="card-body">
        <p>Are you sure you want to remove this course enrollment?</p>
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 16px; margin: 16px 0;">
            <div><strong>Student:</strong> <?= e($en['first_name'] . ' ' . $en['last_name']) ?> (<code><?= e($en['student_reg_no']) ?></code>)</div>
            <div><strong>Course:</strong> <?= e($en['course_code'] . ' - ' . $en['course_title']) ?></div>
        </div>
        <p style="font-size: 0.85rem; color: #64748b;">
            <i class="fas fa-info-circle me-1"></i> Removing this enrollment will delete associated attendance logs and results for this course registration.
        </p>
        <form method="POST" action="" style="display: flex; gap: 12px; margin-top: 20px;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger" style="flex: 1;">
                <i class="fas fa-trash me-1"></i> Remove Enrollment
            </button>
            <a href="<?= base_url('admin/enrollments/index.php') ?>" class="btn btn-secondary" style="flex: 1; text-align: center; justify-content: center;">
                Cancel
            </a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
