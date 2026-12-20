<?php
/**
 * Module 2: Add Department (FR-02)
 */
$pageTitle = 'Add Academic Department';
$breadcrumb = 'Departments &rsaquo; Add';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$error = '';
$form = ['code' => '', 'name' => '', 'hod' => '', 'email' => '', 'phone' => '', 'desc' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $form['code']  = strtoupper(trim($_POST['department_code'] ?? ''));
    $form['name']  = trim($_POST['department_name'] ?? '');
    $form['hod']   = trim($_POST['head_of_department'] ?? '');
    $form['email'] = trim($_POST['contact_email'] ?? '');
    $form['phone'] = trim($_POST['contact_phone'] ?? '');
    $form['desc']  = trim($_POST['description'] ?? '');

    if (empty($form['code']) || empty($form['name'])) {
        $error = 'Department Code and Name are required.';
    } else {
        $chk = $db->prepare("SELECT department_id FROM departments WHERE department_code = :c");
        $chk->execute([':c' => $form['code']]);
        if ($chk->fetch()) {
            $error = 'Department Code "' . $form['code'] . '" is already registered.';
        } else {
            $stmt = $db->prepare("
                INSERT INTO departments (department_code, department_name, head_of_department, contact_email, contact_phone, description)
                VALUES (:c, :n, :hod, :em, :ph, :d)
            ");
            $stmt->execute([
                ':c'   => $form['code'],
                ':n'   => $form['name'],
                ':hod' => $form['hod'],
                ':em'  => $form['email'],
                ':ph'  => $form['phone'],
                ':d'   => $form['desc']
            ]);

            set_flash('success', 'Department ' . $form['name'] . ' added successfully.');
            redirect(base_url('admin/departments/index.php'));
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="fas fa-plus-circle me-2" style="color: #1d4ed8;"></i> Create New Academic Department</h1>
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
                    <input type="text" name="department_code" class="form-control" value="<?= e($form['code']) ?>" placeholder="e.g. CS, IT, SE, BBA" required>
                </div>
                <div class="form-group">
                    <label>Department Name *</label>
                    <input type="text" name="department_name" class="form-control" value="<?= e($form['name']) ?>" placeholder="e.g. Department of Computer Science" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Head of Department (HoD)</label>
                    <input type="text" name="head_of_department" class="form-control" value="<?= e($form['hod']) ?>" placeholder="e.g. Dr. Jane Doe">
                </div>
                <div class="form-group">
                    <label>Contact Email</label>
                    <input type="email" name="contact_email" class="form-control" value="<?= e($form['email']) ?>" placeholder="department@usms.edu">
                </div>
            </div>
            <div class="form-group">
                <label>Contact Phone</label>
                <input type="text" name="contact_phone" class="form-control" value="<?= e($form['phone']) ?>" placeholder="+92 51 0000000">
            </div>
            <div class="form-group">
                <label>Description & Scope</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Brief outline of programs offered"><?= e($form['desc']) ?></textarea>
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Department</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
