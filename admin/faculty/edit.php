<?php
/**
 * Edit Faculty Member
 */
$pageTitle = 'Edit Faculty';
$breadcrumb = 'Faculty &rsaquo; Edit';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$facId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM faculty WHERE faculty_id = :id");
$stmt->execute([':id' => $facId]);
$fac = $stmt->fetch();

if (!$fac) {
    set_flash('error', 'Faculty member not found.');
    redirect(base_url('admin/faculty/index.php'));
}

$departments = $db->query("SELECT department_id, department_name, department_code FROM departments WHERE status = 'active' ORDER BY department_name")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $code   = strtoupper(trim($_POST['faculty_code'] ?? ''));
    $fn     = trim($_POST['first_name'] ?? '');
    $ln     = trim($_POST['last_name'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0);
    $desig  = trim($_POST['designation'] ?? '');
    $qual   = trim($_POST['qualification'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $phone  = trim($_POST['phone'] ?? '');

    if (empty($code) || empty($fn) || empty($ln) || empty($deptId) || empty($email)) {
        $error = 'Please fill all required fields.';
    } else {
        $uStmt = $db->prepare("
            UPDATE faculty SET
                faculty_code = :c,
                first_name = :fn,
                last_name = :ln,
                department_id = :dept,
                designation = :desig,
                qualification = :qual,
                email = :em,
                phone = :ph
            WHERE faculty_id = :id
        ");
        $uStmt->execute([
            ':c'     => $code,
            ':fn'    => $fn,
            ':ln'    => $ln,
            ':dept'  => $deptId,
            ':desig' => $desig,
            ':qual'  => $qual,
            ':em'    => $email,
            ':ph'    => $phone,
            ':id'    => $facId
        ]);

        // Also update users email
        $userUp = $db->prepare("UPDATE users SET email = :em WHERE user_id = :uid");
        $userUp->execute([':em' => $email, ':uid' => $fac['user_id']]);

        set_flash('success', 'Faculty details updated successfully.');
        redirect(base_url('admin/faculty/index.php'));
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="fas fa-edit me-2" style="color: #1d4ed8;"></i> Edit Faculty Member</h1>
    <a href="<?= base_url('admin/faculty/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Faculty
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
                    <label>Faculty Code *</label>
                    <input type="text" name="faculty_code" class="form-control" value="<?= e($fac['faculty_code']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Department *</label>
                    <select name="department_id" class="form-control" required>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= $d['department_id'] ?>" <?= $fac['department_id'] == $d['department_id'] ? 'selected' : '' ?>>
                                <?= e($d['department_code'] . ' - ' . $d['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" class="form-control" value="<?= e($fac['first_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" class="form-control" value="<?= e($fac['last_name']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Designation *</label>
                    <input type="text" name="designation" class="form-control" value="<?= e($fac['designation']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Academic Qualification</label>
                    <input type="text" name="qualification" class="form-control" value="<?= e($fac['qualification'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" class="form-control" value="<?= e($fac['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($fac['phone'] ?? '') ?>">
                </div>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Faculty Member</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
