<?php
/**
 * Module 1: Delete Student Record (FR-01)
 */
$pageTitle = 'Delete Student Confirmation';
$breadcrumb = 'Students &rsaquo; Delete';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$studentId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT s.*, d.department_name, u.username
    FROM students s
    JOIN departments d ON s.department_id = d.department_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.student_id = :id
    LIMIT 1
");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('error', 'Student not found.');
    redirect(base_url('admin/students/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $db->beginTransaction();

        // Deleting user record will cascade delete student, enrollments, attendance, results
        $delUser = $db->prepare("DELETE FROM users WHERE user_id = :uid");
        $delUser->execute([':uid' => $student['user_id']]);

        $db->commit();
        set_flash('success', 'Student ' . $student['first_name'] . ' ' . $student['last_name'] . ' and portal user account were deleted.');
        redirect(base_url('admin/students/index.php'));
    } catch (Exception $e) {
        $db->rollBack();
        set_flash('error', 'Failed to delete student: ' . $e->getMessage());
        redirect(base_url('admin/students/index.php'));
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title" style="color: #dc2626;"><i class="fas fa-exclamation-triangle me-2"></i> Confirm Student Deletion</h1>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header" style="background: #fee2e2; color: #991b1b;">
        Irreversible Action Warning
    </div>
    <div class="card-body">
        <p>Are you sure you want to permanently delete the following student record?</p>
        
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 16px; margin: 16px 0;">
            <div><strong>Student Name:</strong> <?= e($student['first_name'] . ' ' . $student['last_name']) ?></div>
            <div><strong>Registration No:</strong> <code><?= e($student['student_reg_no']) ?></code></div>
            <div><strong>Department:</strong> <?= e($student['department_name']) ?></div>
            <div><strong>Portal Username:</strong> <?= e($student['username']) ?></div>
        </div>

        <p style="font-size: 0.85rem; color: #64748b;">
            <i class="fas fa-info-circle me-1"></i> This will delete the student profile, all course registrations, attendance logs, and exam marks.
        </p>

        <form method="POST" action="" style="display: flex; gap: 12px; margin-top: 20px;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger" style="flex: 1;">
                <i class="fas fa-trash me-1"></i> Yes, Permanently Delete
            </button>
            <a href="<?= base_url('admin/students/index.php') ?>" class="btn btn-secondary" style="flex: 1; text-align: center; justify-content: center;">
                Cancel
            </a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
