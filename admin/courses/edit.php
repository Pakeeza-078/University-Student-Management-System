<?php
/**
 * Module 3: Edit Course (FR-03)
 */
$pageTitle = 'Edit Course';
$breadcrumb = 'Courses &rsaquo; Edit';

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

$departments = $db->query("SELECT department_id, department_name, department_code FROM departments WHERE status = 'active' ORDER BY department_name")->fetchAll();
$faculty = $db->query("SELECT faculty_id, first_name, last_name, designation FROM faculty WHERE status = 'active' ORDER BY first_name")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $code   = strtoupper(trim($_POST['course_code'] ?? ''));
    $title  = trim($_POST['course_title'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0);
    $facId  = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;
    $ch     = (int)($_POST['credit_hours'] ?? 3);
    $sem    = (int)($_POST['semester'] ?? 1);
    $desc   = trim($_POST['description'] ?? '');

    if (empty($code) || empty($title) || empty($deptId)) {
        $error = 'Course Code, Title, and Department are required.';
    } else {
        $chk = $db->prepare("SELECT course_id FROM courses WHERE course_code = :c AND course_id != :id");
        $chk->execute([':c' => $code, ':id' => $courseId]);
        if ($chk->fetch()) {
            $error = 'Course Code is already in use by another course.';
        } else {
            $uStmt = $db->prepare("
                UPDATE courses SET
                    course_code = :code,
                    course_title = :title,
                    department_id = :dept,
                    faculty_id = :fac,
                    credit_hours = :ch,
                    semester = :sem,
                    description = :desc
                WHERE course_id = :id
            ");
            $uStmt->execute([
                ':code'  => $code,
                ':title' => $title,
                ':dept'  => $deptId,
                ':fac'   => $facId,
                ':ch'    => $ch,
                ':sem'   => $sem,
                ':desc'  => $desc,
                ':id'    => $courseId
            ]);

            set_flash('success', 'Course updated successfully.');
            redirect(base_url('admin/courses/index.php'));
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="fas fa-edit me-2" style="color: #1d4ed8;"></i> Edit Course</h1>
    <a href="<?= base_url('admin/courses/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Courses
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 750px;">
    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label>Course Code *</label>
                    <input type="text" name="course_code" class="form-control" value="<?= e($course['course_code']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Course Title *</label>
                    <input type="text" name="course_title" class="form-control" value="<?= e($course['course_title']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Academic Department *</label>
                    <select name="department_id" class="form-control" required>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= $course['department_id'] == $d['department_id'] ? 'selected' : '' ?>>
                                <?= e($d['department_code'] . ' - ' . $d['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assigned Instructor</label>
                    <select name="faculty_id" class="form-control">
                        <option value="">Unassigned</option>
                        <?php foreach ($faculty as $f): ?>
                            <option value="<?= $f['faculty_id'] ?>" <?= $course['faculty_id'] == $f['faculty_id'] ? 'selected' : '' ?>>
                                <?= e($f['first_name'] . ' ' . $f['last_name'] . ' (' . $f['designation'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Credit Hours *</label>
                    <input type="number" name="credit_hours" class="form-control" min="1" max="6" value="<?= (int)$course['credit_hours'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Semester *</label>
                    <input type="number" name="semester" class="form-control" min="1" max="8" value="<?= (int)$course['semester'] ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3"><?= e($course['description'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Course</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
