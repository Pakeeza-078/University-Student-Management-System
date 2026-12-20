<?php
/**
 * Module 2: Safe Relational Delete Department (FR-02)
 */
$pageTitle = 'Delete Department';
$breadcrumb = 'Departments &rsaquo; Delete';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$deptId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM departments WHERE department_id = :id");
$stmt->execute([':id' => $deptId]);
$dept = $stmt->fetch();

if (!$dept) {
    set_flash('error', 'Department not found.');
    redirect(base_url('admin/departments/index.php'));
}

// Relational Dependency Checks
$studentCount = $db->prepare("SELECT COUNT(*) FROM students WHERE department_id = :id");
$studentCount->execute([':id' => $deptId]);
$numStudents = (int)$studentCount->fetchColumn();

$courseCount = $db->prepare("SELECT COUNT(*) FROM courses WHERE department_id = :id");
$courseCount->execute([':id' => $deptId]);
$numCourses = (int)$courseCount->fetchColumn();

$facultyCount = $db->prepare("SELECT COUNT(*) FROM faculty WHERE department_id = :id");
$facultyCount->execute([':id' => $deptId]);
$numFaculty = (int)$facultyCount->fetchColumn();

$hasDependencies = ($numStudents > 0 || $numCourses > 0 || $numFaculty > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if ($hasDependencies) {
        set_flash('error', 'Relational Safety Block: Cannot delete this department while it has linked students, faculty, or courses. Reassign or remove them first.');
        redirect(base_url('admin/departments/index.php'));
    }

    $delStmt = $db->prepare("DELETE FROM departments WHERE department_id = :id");
    $delStmt->execute([':id' => $deptId]);

    set_flash('success', 'Department ' . $dept['department_name'] . ' deleted successfully.');
    redirect(base_url('admin/departments/index.php'));
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title" style="color: #dc2626;"><i class="fas fa-shield-alt me-2"></i> Relational Safe Delete: Department</h1>
</div>

<div class="card" style="max-width: 650px; margin: 0 auto;">
    <div class="card-header" style="<?= $hasDependencies ? 'background: #fffbeb; color: #b45309;' : 'background: #fee2e2; color: #991b1b;' ?>">
        <?= $hasDependencies ? 'Deletion Blocked by Relational Safety Constraints' : 'Confirm Department Deletion' ?>
    </div>
    <div class="card-body">
        <h3><?= e($dept['department_name']) ?> (<?= e($dept['department_code']) ?>)</h3>

        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 16px; margin: 16px 0;">
            <div style="display: flex; gap: 20px;">
                <div><strong>Enrolled Students:</strong> <?= $numStudents ?></div>
                <div><strong>Offered Courses:</strong> <?= $numCourses ?></div>
                <div><strong>Instructors:</strong> <?= $numFaculty ?></div>
            </div>
        </div>

        <?php if ($hasDependencies): ?>
            <div class="alert alert-warning">
                <i class="fas fa-ban me-2"></i> <strong>Safe Deletion Enforced:</strong> This department cannot be deleted because it actively references:
                <ul style="margin: 8px 0 0 20px;">
                    <?php if ($numStudents > 0): ?><li><?= $numStudents ?> Active Student(s)</li><?php endif; ?>
                    <?php if ($numCourses > 0): ?><li><?= $numCourses ?> Course(s)</li><?php endif; ?>
                    <?php if ($numFaculty > 0): ?><li><?= $numFaculty ?> Faculty Member(s)</li><?php endif; ?>
                </ul>
            </div>
            <a href="<?= base_url('admin/departments/index.php') ?>" class="btn btn-secondary">
                &larr; Return to Department Directory
            </a>
        <?php else: ?>
            <p>This department has no active dependent records and can be safely deleted.</p>
            <form method="POST" action="" style="display: flex; gap: 12px; margin-top: 20px;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger" style="flex: 1;">
                    <i class="fas fa-trash me-1"></i> Delete Department
                </button>
                <a href="<?= base_url('admin/departments/index.php') ?>" class="btn btn-secondary" style="flex: 1; text-align: center; justify-content: center;">
                    Cancel
                </a>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
