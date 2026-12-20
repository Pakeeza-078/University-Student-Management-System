<?php
/**
 * Module 3: Add Course (FR-03)
 */
$pageTitle = 'Add Course';
$breadcrumb = 'Courses &rsaquo; Add';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$departments = $db->query("SELECT department_id, department_name, department_code FROM departments WHERE status = 'active' ORDER BY department_name")->fetchAll();
$faculty = $db->query("SELECT faculty_id, first_name, last_name, designation FROM faculty WHERE status = 'active' ORDER BY first_name")->fetchAll();

$error = '';
$form = [
    'course_code' => '',
    'course_title' => '',
    'department_id' => '',
    'faculty_id' => '',
    'credit_hours' => 3,
    'semester' => 1,
    'description' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['course_code']   = strtoupper(trim($_POST['course_code'] ?? ''));
    $form['course_title']  = trim($_POST['course_title'] ?? '');
    $form['department_id'] = (int)($_POST['department_id'] ?? 0);
    $form['faculty_id']    = !empty($_POST['faculty_id']) ? (int)$_POST['faculty_id'] : null;
    $form['credit_hours']  = (int)($_POST['credit_hours'] ?? 3);
    $form['semester']      = (int)($_POST['semester'] ?? 1);
    $form['description']   = trim($_POST['description'] ?? '');

    if (empty($form['course_code']) || empty($form['course_title']) || empty($form['department_id'])) {
        $error = 'Course Code, Course Title, and Department are required.';
    } else {
        $chk = $db->prepare("SELECT course_id FROM courses WHERE course_code = :c");
        $chk->execute([':c' => $form['course_code']]);
        if ($chk->fetch()) {
            $error = 'Course Code "' . $form['course_code'] . '" is already registered.';
        } else {
            $stmt = $db->prepare("
                INSERT INTO courses (department_id, faculty_id, course_code, course_title, credit_hours, semester, description)
                VALUES (:dept, :fac, :code, :title, :ch, :sem, :desc)
            ");
            $stmt->execute([
                ':dept'  => $form['department_id'],
                ':fac'   => $form['faculty_id'],
                ':code'  => $form['course_code'],
                ':title' => $form['course_title'],
                ':ch'    => $form['credit_hours'],
                ':sem'   => $form['semester'],
                ':desc'  => $form['description']
            ]);

            set_flash('success', 'Course ' . $form['course_code'] . ' added successfully.');
            redirect(base_url('admin/courses/index.php'));
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="fas fa-plus-circle me-2" style="color: #1d4ed8;"></i> Add Course</h1>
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
                    <input type="text" name="course_code" class="form-control" value="<?= e($form['course_code']) ?>" placeholder="e.g. IT-301, CS-201" required>
                </div>
                <div class="form-group">
                    <label>Course Title *</label>
                    <input type="text" name="course_title" class="form-control" value="<?= e($form['course_title']) ?>" placeholder="e.g. Web Technologies" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Academic Department *</label>
                    <select name="department_id" class="form-control" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= $form['department_id'] == $d['department_id'] ? 'selected' : '' ?>>
                                <?= e($d['department_code'] . ' - ' . $d['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assigned Instructor</label>
                    <select name="faculty_id" class="form-control">
                        <option value="">Unassigned (Select later)</option>
                        <?php foreach ($faculty as $f): ?>
                            <option value="<?= $f['faculty_id'] ?>" <?= $form['faculty_id'] == $f['faculty_id'] ? 'selected' : '' ?>>
                                <?= e($f['first_name'] . ' ' . $f['last_name'] . ' (' . $f['designation'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Credit Hours (1 - 6) *</label>
                    <input type="number" name="credit_hours" class="form-control" min="1" max="6" value="<?= (int)$form['credit_hours'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Semester (1 - 8) *</label>
                    <input type="number" name="semester" class="form-control" min="1" max="8" value="<?= (int)$form['semester'] ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Course Description / Syllabus Outline</label>
                <textarea name="description" class="form-control" rows="3"><?= e($form['description']) ?></textarea>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Course</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
