<?php
/**
 * Module 4: Enroll Student in Course (FR-04)
 * Strict duplicate check: UNIQUE(student_id, course_id, session_id)
 */
$pageTitle = 'Enroll Student in Course';
$breadcrumb = 'Enrollments &rsaquo; New Registration';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();

$students = $db->query("SELECT student_id, student_reg_no, first_name, last_name, current_semester FROM students WHERE status = 'active' ORDER BY student_reg_no ASC")->fetchAll();
$courses = $db->query("SELECT course_id, course_code, course_title, semester, credit_hours FROM courses WHERE status = 'active' ORDER BY course_code ASC")->fetchAll();
$sessions = $db->query("SELECT session_id, session_name, is_current FROM academic_sessions ORDER BY session_id DESC")->fetchAll();

$error = '';
$form = [
    'student_id'      => '',
    'course_id'       => '',
    'session_id'      => '',
    'enrollment_date' => date('Y-m-d')
];

// Pre-select current session if available
foreach ($sessions as $s) {
    if ($s['is_current']) {
        $form['session_id'] = $s['session_id'];
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['student_id']      = (int)($_POST['student_id'] ?? 0);
    $form['course_id']       = (int)($_POST['course_id'] ?? 0);
    $form['session_id']      = (int)($_POST['session_id'] ?? 0);
    $form['enrollment_date'] = !empty($_POST['enrollment_date']) ? $_POST['enrollment_date'] : date('Y-m-d');

    if (empty($form['student_id']) || empty($form['course_id']) || empty($form['session_id'])) {
        $error = 'Please select Student, Course, and Academic Term.';
    } else {
        // Enforce duplicate check
        $dupCheck = $db->prepare("
            SELECT enrollment_id FROM enrollments 
            WHERE student_id = :sid AND course_id = :cid AND session_id = :sess_id
            LIMIT 1
        ");
        $dupCheck->execute([
            ':sid'     => $form['student_id'],
            ':cid'     => $form['course_id'],
            ':sess_id' => $form['session_id']
        ]);

        if ($dupCheck->fetch()) {
            $error = 'Duplicate Enrollment Blocked: This student is already registered for this course in the selected academic term.';
        } else {
            $stmt = $db->prepare("
                INSERT INTO enrollments (student_id, course_id, session_id, enrollment_date, status)
                VALUES (:sid, :cid, :sess_id, :edate, 'enrolled')
            ");
            $stmt->execute([
                ':sid'     => $form['student_id'],
                ':cid'     => $form['course_id'],
                ':sess_id' => $form['session_id'],
                ':edate'   => $form['enrollment_date']
            ]);

            set_flash('success', 'Student successfully enrolled into the course.');
            redirect(base_url('admin/enrollments/index.php'));
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="fas fa-user-plus me-2" style="color: #1d4ed8;"></i> Course Enrollment Registration</h1>
    <a href="<?= base_url('admin/enrollments/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Enrollments
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fas fa-ban me-2"></i> <?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 700px;">
    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="form-group">
                <label for="student_id">Select Student *</label>
                <select id="student_id" name="student_id" class="form-control" required>
                    <option value="">-- Choose Student (Reg No - Name) --</option>
                    <?php foreach ($students as $st): ?>
                        <option value="<?= $st['student_id'] ?>" <?= $form['student_id'] == $st['student_id'] ? 'selected' : '' ?>>
                            <?= e($st['student_reg_no'] . ' - ' . $st['first_name'] . ' ' . $st['last_name'] . ' (Sem ' . $st['current_semester'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="course_id">Select Course to Register *</label>
                <select id="course_id" name="course_id" class="form-control" required>
                    <option value="">-- Choose Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['course_id'] ?>" <?= $form['course_id'] == $c['course_id'] ? 'selected' : '' ?>>
                            <?= e($c['course_code'] . ' - ' . $c['course_title'] . ' (' . $c['credit_hours'] . ' Cr, Sem ' . $c['semester'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="session_id">Academic Term / Session *</label>
                    <select id="session_id" name="session_id" class="form-control" required>
                        <?php foreach ($sessions as $s): ?>
                            <option value="<?= $s['session_id'] ?>" <?= $form['session_id'] == $s['session_id'] ? 'selected' : '' ?>>
                                <?= e($s['session_name']) . ($s['is_current'] ? ' (Current Active)' : '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="enrollment_date">Enrollment Date *</label>
                    <input type="date" id="enrollment_date" name="enrollment_date" class="form-control" value="<?= e($form['enrollment_date']) ?>" required>
                </div>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-check-circle me-1"></i> Confirm Course Enrollment</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
