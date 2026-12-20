<?php
/**
 * Module 1: Edit Student Record (FR-01)
 */
$pageTitle = 'Edit Student';
$breadcrumb = 'Students &rsaquo; Edit';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$studentId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT s.*, u.username
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    WHERE s.student_id = :id
    LIMIT 1
");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('error', 'Student record not found.');
    redirect(base_url('admin/students/index.php'));
}

$departments = $db->query("SELECT department_id, department_name, department_code FROM departments WHERE status = 'active' ORDER BY department_name")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $regNo     = trim($_POST['student_reg_no'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $deptId    = (int)($_POST['department_id'] ?? 0);
    $semester  = (int)($_POST['current_semester'] ?? 1);
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $status    = $_POST['status'] ?? 'active';
    $password  = $_POST['new_password'] ?? '';

    if (empty($regNo) || empty($firstName) || empty($lastName) || empty($deptId) || empty($email)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Reg No uniqueness check
        $rCheck = $db->prepare("SELECT student_id FROM students WHERE student_reg_no = :reg AND student_id != :id LIMIT 1");
        $rCheck->execute([':reg' => $regNo, ':id' => $studentId]);
        if ($rCheck->fetch()) {
            $error = 'Registration Number is already in use by another student.';
        } else {
            try {
                $db->beginTransaction();

                // Update Students table
                $uStmt = $db->prepare("
                    UPDATE students SET 
                        student_reg_no = :reg,
                        first_name = :fn,
                        last_name = :ln,
                        department_id = :dept,
                        current_semester = :sem,
                        email = :em,
                        phone = :ph,
                        status = :st
                    WHERE student_id = :id
                ");
                $uStmt->execute([
                    ':reg'  => $regNo,
                    ':fn'   => $firstName,
                    ':ln'   => $lastName,
                    ':dept' => $deptId,
                    ':sem'  => $semester,
                    ':em'   => $email,
                    ':ph'   => $phone,
                    ':st'   => $status,
                    ':id'   => $studentId
                ]);

                // Update Users table email and status
                $userUpdate = $db->prepare("UPDATE users SET email = :em, status = :st WHERE user_id = :uid");
                $userUpdate->execute([':em' => $email, ':st' => ($status === 'active' ? 'active' : 'inactive'), ':uid' => $student['user_id']]);

                // Optional Password Reset
                if (!empty($password)) {
                    $pwHash = password_hash($password, PASSWORD_BCRYPT);
                    $pwStmt = $db->prepare("UPDATE users SET password_hash = :p WHERE user_id = :uid");
                    $pwStmt->execute([':p' => $pwHash, ':uid' => $student['user_id']]);
                }

                $db->commit();
                set_flash('success', 'Student record updated successfully.');
                redirect(base_url('admin/students/index.php'));
            } catch (Exception $ex) {
                $db->rollBack();
                $error = 'Database Error: ' . $ex->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-user-edit me-2" style="color: #1d4ed8;"></i> Edit Student Record</h1>
        <p class="page-subtitle"><?= e($student['first_name'] . ' ' . $student['last_name']) ?> (<?= e($student['student_reg_no']) ?>)</p>
    </div>
    <a href="<?= base_url('admin/students/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to List
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="">
    <?= csrf_field() ?>

    <div class="card">
        <div class="card-header">Academic Details</div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label>Registration Number *</label>
                    <input type="text" name="student_reg_no" class="form-control" value="<?= e($student['student_reg_no']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Department *</label>
                    <select name="department_id" class="form-control" required>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= $student['department_id'] == $d['department_id'] ? 'selected' : '' ?>>
                                <?= e($d['department_code'] . ' - ' . $d['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Current Semester *</label>
                    <select name="current_semester" class="form-control" required>
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?= $i ?>" <?= $student['current_semester'] == $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Account Status</label>
                    <select name="status" class="form-control">
                        <option value="active" <?= $student['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="graduated" <?= $student['status'] === 'graduated' ? 'selected' : '' ?>>Graduated</option>
                        <option value="suspended" <?= $student['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        <option value="dropped" <?= $student['status'] === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" value="<?= e($student['first_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" value="<?= e($student['last_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Institutional Email *</label>
                    <input type="email" name="email" class="form-control" value="<?= e($student['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($student['phone']) ?>">
                </div>
            </div>

            <div class="form-group" style="margin-top: 10px;">
                <label>Reset Password (Optional)</label>
                <input type="text" name="new_password" class="form-control" placeholder="Leave empty to retain existing password">
                <small style="color: #64748b;">Only enter a value if you wish to reset the user password.</small>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save me-1"></i> Save Changes
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
