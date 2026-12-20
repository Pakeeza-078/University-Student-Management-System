<?php
/**
 * Add Faculty Member
 */
$pageTitle = 'Add Faculty Member';
$breadcrumb = 'Faculty &rsaquo; Add';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$departments = $db->query("SELECT department_id, department_name, department_code FROM departments WHERE status = 'active' ORDER BY department_name")->fetchAll();

$error = '';
$form = [
    'faculty_code' => '',
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'username' => '',
    'password' => 'Password@123',
    'department_id' => '',
    'designation' => 'Assistant Professor',
    'qualification' => 'MS / PhD',
    'phone' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['faculty_code']  = strtoupper(trim($_POST['faculty_code'] ?? ''));
    $form['first_name']    = trim($_POST['first_name'] ?? '');
    $form['last_name']     = trim($_POST['last_name'] ?? '');
    $form['email']         = trim($_POST['email'] ?? '');
    $form['username']      = trim($_POST['username'] ?? '');
    $form['password']      = $_POST['password'] ?? 'Password@123';
    $form['department_id'] = (int)($_POST['department_id'] ?? 0);
    $form['designation']   = trim($_POST['designation'] ?? 'Assistant Professor');
    $form['qualification'] = trim($_POST['qualification'] ?? '');
    $form['phone']         = trim($_POST['phone'] ?? '');

    if (empty($form['faculty_code']) || empty($form['first_name']) || empty($form['last_name']) || empty($form['email']) || empty($form['username']) || empty($form['department_id'])) {
        $error = 'Please fill all required fields marked with *';
    } else {
        $uChk = $db->prepare("SELECT user_id FROM users WHERE username = :u OR email = :e");
        $uChk->execute([':u' => $form['username'], ':e' => $form['email']]);
        if ($uChk->fetch()) {
            $error = 'Username or Email is already registered.';
        } else {
            $fChk = $db->prepare("SELECT faculty_id FROM faculty WHERE faculty_code = :c");
            $fChk->execute([':c' => $form['faculty_code']]);
            if ($fChk->fetch()) {
                $error = 'Faculty Code already assigned to another instructor.';
            } else {
                try {
                    $db->beginTransaction();

                    $pwHash = password_hash($form['password'], PASSWORD_BCRYPT);
                    $uStmt = $db->prepare("INSERT INTO users (username, email, password_hash, role, status) VALUES (:u, :e, :p, 'faculty', 'active')");
                    $uStmt->execute([':u' => $form['username'], ':e' => $form['email'], ':p' => $pwHash]);
                    $userId = $db->lastInsertId();

                    $fStmt = $db->prepare("
                        INSERT INTO faculty (user_id, department_id, faculty_code, first_name, last_name, email, phone, designation, qualification, joining_date, status)
                        VALUES (:uid, :dept, :code, :fn, :ln, :em, :ph, :desig, :qual, NOW(), 'active')
                    ");
                    $fStmt->execute([
                        ':uid'   => $userId,
                        ':dept'  => $form['department_id'],
                        ':code'  => $form['faculty_code'],
                        ':fn'    => $form['first_name'],
                        ':ln'    => $form['last_name'],
                        ':em'    => $form['email'],
                        ':ph'    => $form['phone'],
                        ':desig' => $form['designation'],
                        ':qual'  => $form['qualification']
                    ]);

                    $db->commit();
                    set_flash('success', 'Faculty member ' . $form['first_name'] . ' ' . $form['last_name'] . ' added successfully.');
                    redirect(base_url('admin/faculty/index.php'));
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
    <h1 class="page-title"><i class="fas fa-user-plus me-2" style="color: #1d4ed8;"></i> Add Faculty Instructor</h1>
    <a href="<?= base_url('admin/faculty/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Faculty
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" action="">
    <?= csrf_field() ?>
    <div class="card" style="max-width: 750px;">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label>Faculty Code *</label>
                    <input type="text" name="faculty_code" class="form-control" value="<?= e($form['faculty_code']) ?>" placeholder="e.g. FAC-IT-003" required>
                </div>
                <div class="form-group">
                    <label>Department *</label>
                    <select name="department_id" class="form-control" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= $form['department_id'] == $d['department_id'] ? 'selected' : '' ?>>
                                <?= e($d['department_code'] . ' - ' . $d['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" value="<?= e($form['first_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" value="<?= e($form['last_name']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Designation *</label>
                    <input type="text" name="designation" class="form-control" value="<?= e($form['designation']) ?>" placeholder="e.g. Assistant Professor, Lecturer" required>
                </div>
                <div class="form-group">
                    <label>Academic Qualification</label>
                    <input type="text" name="qualification" class="form-control" value="<?= e($form['qualification']) ?>" placeholder="e.g. MS in Information Technology">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" placeholder="instructor@usms.edu" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($form['phone']) ?>">
                </div>
            </div>

            <div class="form-row" style="margin-top: 10px; border-top: 1px solid #e2e8f0; padding-top: 16px;">
                <div class="form-group">
                    <label>Portal Username *</label>
                    <input type="text" name="username" class="form-control" value="<?= e($form['username']) ?>" placeholder="e.g. dr.instructor" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="text" name="password" class="form-control" value="<?= e($form['password']) ?>" required>
                </div>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Register Faculty Member</button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
