<?php
/**
 * Module 1: Add New Student (FR-01)
 */
$pageTitle = 'Register New Student';
$breadcrumb = 'Students &rsaquo; Register';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$departments = $db->query("SELECT department_id, department_name, department_code FROM departments WHERE status = 'active' ORDER BY department_name")->fetchAll();

$error = '';
$form = [
    'student_reg_no'   => '',
    'first_name'       => '',
    'last_name'        => '',
    'email'            => '',
    'username'         => '',
    'password'         => 'Password@123',
    'department_id'    => '',
    'current_semester' => 1,
    'gender'           => 'Male',
    'phone'            => '',
    'date_of_birth'    => '',
    'admission_date'   => date('Y-m-d'),
    'address'          => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['student_reg_no']   = trim($_POST['student_reg_no'] ?? '');
    $form['first_name']       = trim($_POST['first_name'] ?? '');
    $form['last_name']        = trim($_POST['last_name'] ?? '');
    $form['email']            = trim($_POST['email'] ?? '');
    $form['username']         = trim($_POST['username'] ?? '');
    $form['password']         = $_POST['password'] ?? 'Password@123';
    $form['department_id']    = (int)($_POST['department_id'] ?? 0);
    $form['current_semester'] = (int)($_POST['current_semester'] ?? 1);
    $form['gender']           = $_POST['gender'] ?? 'Male';
    $form['phone']            = trim($_POST['phone'] ?? '');
    $form['date_of_birth']    = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $form['admission_date']   = !empty($_POST['admission_date']) ? $_POST['admission_date'] : date('Y-m-d');
    $form['address']          = trim($_POST['address'] ?? '');

    // Validation
    if (empty($form['student_reg_no']) || empty($form['first_name']) || empty($form['last_name']) || empty($form['email']) || empty($form['username']) || empty($form['department_id'])) {
        $error = 'Please fill in all required fields marked with *';
    } else {
        // Check uniqueness of username, email, and student_reg_no
        $chkStmt = $db->prepare("SELECT user_id FROM users WHERE username = :u OR email = :e LIMIT 1");
        $chkStmt->execute([':u' => $form['username'], ':e' => $form['email']]);
        if ($chkStmt->fetch()) {
            $error = 'A user account with this username or email already exists.';
        } else {
            $regChk = $db->prepare("SELECT student_id FROM students WHERE student_reg_no = :reg LIMIT 1");
            $regChk->execute([':reg' => $form['student_reg_no']]);
            if ($regChk->fetch()) {
                $error = 'Student Registration Number is already allocated to another student.';
            } else {
                try {
                    $db->beginTransaction();

                    // 1. Create Portal Login User Account
                    $pwHash = password_hash($form['password'], PASSWORD_BCRYPT);
                    $uStmt = $db->prepare("
                        INSERT INTO users (username, email, password_hash, role, status)
                        VALUES (:u, :e, :p, 'student', 'active')
                    ");
                    $uStmt->execute([
                        ':u' => $form['username'],
                        ':e' => $form['email'],
                        ':p' => $pwHash
                    ]);
                    $userId = $db->lastInsertId();

                    // 2. Create Student Profile Record
                    $sStmt = $db->prepare("
                        INSERT INTO students (
                            user_id, department_id, student_reg_no, first_name, last_name, 
                            email, phone, date_of_birth, gender, admission_date, current_semester, address, status
                        ) VALUES (
                            :uid, :dept, :reg, :fn, :ln, 
                            :email, :phone, :dob, :gender, :adm, :sem, :addr, 'active'
                        )
                    ");
                    $sStmt->execute([
                        ':uid'    => $userId,
                        ':dept'   => $form['department_id'],
                        ':reg'    => $form['student_reg_no'],
                        ':fn'     => $form['first_name'],
                        ':ln'     => $form['last_name'],
                        ':email'  => $form['email'],
                        ':phone'  => $form['phone'],
                        ':dob'    => $form['date_of_birth'],
                        ':gender' => $form['gender'],
                        ':adm'    => $form['admission_date'],
                        ':sem'    => $form['current_semester'],
                        ':addr'   => $form['address']
                    ]);

                    $db->commit();
                    set_flash('success', 'Student ' . $form['first_name'] . ' ' . $form['last_name'] . ' successfully registered!');
                    redirect(base_url('admin/students/index.php'));
                } catch (Exception $ex) {
                    $db->rollBack();
                    $error = 'Database Error: ' . $ex->getMessage();
                }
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
        <h1 class="page-title"><i class="fas fa-user-plus me-2" style="color: #1d4ed8;"></i> Register New Student</h1>
        <p class="page-subtitle">Creates student demographic profile and automatic portal access account</p>
    </div>
    <a href="<?= base_url('admin/students/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Student List
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i> <?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="">
    <?= csrf_field() ?>
    
    <div class="card">
        <div class="card-header">Academic Information</div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label for="student_reg_no">Student Registration No *</label>
                    <input type="text" id="student_reg_no" name="student_reg_no" class="form-control" 
                           value="<?= e($form['student_reg_no']) ?>" placeholder="e.g. UOC-ITEF2025-101" required>
                </div>
                <div class="form-group">
                    <label for="department_id">Department *</label>
                    <select id="department_id" name="department_id" class="form-control" required>
                        <option value="">Select Academic Department</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= $form['department_id'] == $d['department_id'] ? 'selected' : '' ?>>
                                <?= e($d['department_code'] . ' - ' . $d['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="current_semester">Current Semester *</label>
                    <select id="current_semester" name="current_semester" class="form-control" required>
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?= $i ?>" <?= $form['current_semester'] == $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="admission_date">Admission Date *</label>
                    <input type="date" id="admission_date" name="admission_date" class="form-control" value="<?= e($form['admission_date']) ?>" required>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Personal Demographics</div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" class="form-control" value="<?= e($form['first_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" class="form-control" value="<?= e($form['last_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" class="form-control">
                        <option value="Male" <?= $form['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $form['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other" <?= $form['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" value="<?= e($form['date_of_birth']) ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Institutional / Contact Email *</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= e($form['email']) ?>" placeholder="student@student.usms.edu" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?= e($form['phone']) ?>" placeholder="+92 300 0000000">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label for="address">Residential Address</label>
                    <input type="text" id="address" name="address" class="form-control" value="<?= e($form['address']) ?>" placeholder="Hostel or home address">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Portal Authentication Credentials</div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Portal Username *</label>
                    <input type="text" id="username" name="username" class="form-control" value="<?= e($form['username']) ?>" placeholder="e.g. john.doe" required>
                    <small style="color: #64748b;">Used for logging in to student portal</small>
                </div>
                <div class="form-group">
                    <label for="password">Account Password *</label>
                    <input type="text" id="password" name="password" class="form-control" value="<?= e($form['password']) ?>" required>
                    <small style="color: #64748b;">Default: <code>Password@123</code></small>
                </div>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                <i class="fas fa-save me-1"></i> Register Student Account
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
