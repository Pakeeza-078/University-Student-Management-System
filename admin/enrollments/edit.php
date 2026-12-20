<?php
/**
 * Module 4: Edit Course Enrollment Status (FR-04)
 */
$pageTitle = 'Edit Enrollment';
$breadcrumb = 'Enrollments &rsaquo; Edit';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$enrollId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT e.*, s.student_reg_no, s.first_name, s.last_name, c.course_code, c.course_title, sess.session_name
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    JOIN courses c ON e.course_id = c.course_id
    JOIN academic_sessions sess ON e.session_id = sess.session_id
    WHERE e.enrollment_id = :id
    LIMIT 1
");
$stmt->execute([':id' => $enrollId]);
$en = $stmt->fetch();

if (!$en) {
    set_flash('error', 'Enrollment record not found.');
    redirect(base_url('admin/enrollments/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $status = $_POST['status'] ?? 'enrolled';
    $uStmt = $db->prepare("UPDATE enrollments SET status = :st WHERE enrollment_id = :id");
    $uStmt->execute([':st' => $status, ':id' => $enrollId]);

    set_flash('success', 'Enrollment status updated.');
    redirect(base_url('admin/enrollments/index.php'));
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="fas fa-edit me-2" style="color: #1d4ed8;"></i> Update Enrollment Status</h1>
    <a href="<?= base_url('admin/enrollments/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to List
    </a>
</div>

<div class="card" style="max-width: 600px;">
    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="card-body">
            <div style="background: #f8fafc; padding: 14px; border-radius: 6px; margin-bottom: 16px; border: 1px solid #cbd5e1;">
                <div><strong>Student:</strong> <?= e($en['first_name'] . ' ' . $en['last_name']) ?> (<code><?= e($en['student_reg_no']) ?></code>)</div>
                <div><strong>Course:</strong> <?= e($en['course_code'] . ' - ' . $en['course_title']) ?></div>
                <div><strong>Academic Session:</strong> <?= e($en['session_name']) ?></div>
                <div><strong>Enrolled Date:</strong> <?= format_date($en['enrollment_date']) ?></div>
            </div>

            <div class="form-group">
                <label>Enrollment Status *</label>
                <select name="status" class="form-control">
                    <option value="enrolled" <?= $en['status'] === 'enrolled' ? 'selected' : '' ?>>Enrolled (Active)</option>
                    <option value="completed" <?= $en['status'] === 'completed' ? 'selected' : '' ?>>Completed (Term Finished)</option>
                    <option value="dropped" <?= $en['status'] === 'dropped' ? 'selected' : '' ?>>Dropped (Withdrawn)</option>
                </select>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Status</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
