<?php
/**
 * Module 3: Safe Relational Delete Course (FR-03)
 */
$pageTitle = 'Delete Course';
$breadcrumb = 'Courses &rsaquo; Delete';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$courseId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM courses WHERE course_id = :id");
$stmt->execute([':id' => $courseId]);
$course = $stmt->fetch();

if (!$course) {
    set_flash('error', 'Course not found.');
    redirect(base_url('admin/courses/index.php'));
}

// Enrollment dependency check
$enrollCheck = $db->prepare("SELECT COUNT(*) FROM enrollments WHERE course_id = :id");
$enrollCheck->execute([':id' => $courseId]);
$enrolledStudents = (int)$enrollCheck->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($enrolledStudents > 0) {
        set_flash('error', 'Relational Safety Block: Cannot delete course while students are actively registered for it. Drop or reassign student enrollments first.');
        redirect(base_url('admin/courses/index.php'));
    }

    $del = $db->prepare("DELETE FROM courses WHERE course_id = :id");
    $del->execute([':id' => $courseId]);

    set_flash('success', 'Course ' . $course['course_code'] . ' deleted successfully.');
    redirect(base_url('admin/courses/index.php'));
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title" style="color: #dc2626;"><i class="fas fa-shield-alt me-2"></i> Relational Safe Delete: Course</h1>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header" style="<?= $enrolledStudents > 0 ? 'background: #fffbeb; color: #b45309;' : 'background: #fee2e2; color: #991b1b;' ?>">
        <?= $enrolledStudents > 0 ? 'Deletion Blocked by Relational Safety Constraints' : 'Confirm Course Deletion' ?>
    </div>
    <div class="card-body">
        <h3><?= e($course['course_title']) ?> (<?= e($course['course_code']) ?>)</h3>
        <p style="color: #64748b;">Credit Hours: <?= (int)$course['credit_hours'] ?> &bull; Semester: <?= (int)$course['semester'] ?></p>

        <?php if ($enrolledStudents > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-ban me-2"></i> <strong>Safe Deletion Enforced:</strong> This course cannot be deleted because <strong><?= $enrolledStudents ?> student(s)</strong> are actively enrolled in it.
            </div>
            <a href="<?= base_url('admin/courses/index.php') ?>" class="btn btn-secondary">
                &larr; Return to Course Directory
            </a>
        <?php else: ?>
            <p>This course has no student registrations and can be safely deleted.</p>
            <form method="POST" action="" style="display: flex; gap: 12px; margin-top: 20px;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger" style="flex: 1;">
                    <i class="fas fa-trash me-1"></i> Delete Course
                </button>
                <a href="<?= base_url('admin/courses/index.php') ?>" class="btn btn-secondary" style="flex: 1; text-align: center; justify-content: center;">
                    Cancel
                </a>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
