<?php
/**
 * Module 2: Edit Department (FR-02)
 */
$pageTitle = 'Edit Academic Department';
$breadcrumb = 'Departments &rsaquo; Edit';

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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $code  = strtoupper(trim($_POST['department_code'] ?? ''));
    $name  = trim($_POST['department_name'] ?? '');
    $hod   = trim($_POST['head_of_department'] ?? '');
    $email = trim($_POST['contact_email'] ?? '');
    $phone = trim($_POST['contact_phone'] ?? '');
    $desc  = trim($_POST['description'] ?? '');

    if (empty($code) || empty($name)) {
        $error = 'Department Code and Name are required.';
    } else {
        $chk = $db->prepare("SELECT department_id FROM departments WHERE department_code = :c AND department_id != :id");
        $chk->execute([':c' => $code, ':id' => $deptId]);
        if ($chk->fetch()) {
            $error = 'Department Code is already registered for another department.';
        } else {
            $uStmt = $db->prepare("
                UPDATE departments SET
                    department_code = :c,
                    department_name = :n,
                    head_of_department = :hod,
                    contact_email = :em,
                    contact_phone = :ph,
                    description = :d
                WHERE department_id = :id
            ");
            $uStmt->execute([
                ':c'   => $code,
                ':n'   => $name,
                ':hod' => $hod,
                ':em'  => $email,
                ':ph'  => $phone,
                ':d'   => $desc,
                ':id'  => $deptId
            ]);

            set_flash('success', 'Department updated successfully.');
            redirect(base_url('admin/departments/index.php'));
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="fas fa-edit me-2" style="color: #1d4ed8;"></i> Edit Department</h1>
    <a href="<?= base_url('admin/departments/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to List
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 700px;">
    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label>Department Code *</label>
                    <input type="text" name="department_code" class="form-control" value="<?= e($dept['department_code']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Department Name *</label>
                    <input type="text" name="department_name" class="form-control" value="<?= e($dept['department_name']) ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Head of Department (HoD)</label>
                    <input type="text" name="head_of_department" class="form-control" value="<?= e($dept['head_of_department'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Contact Email</label>
                    <input type="email" name="contact_email" class="form-control" value="<?= e($dept['contact_email'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Contact Phone</label>
                <input type="text" name="contact_phone" class="form-control" value="<?= e($dept['contact_phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="3"><?= e($dept['description'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Department</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
