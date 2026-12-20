<?php
/**
 * Student Personal Profile View & Contact Update
 */
$pageTitle = 'Student Profile';
$breadcrumb = 'Student &rsaquo; My Profile';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$db = getDB();
$user = current_user();
$studentId = $user['profile_id'];

$stmt = $db->prepare("
    SELECT s.*, d.department_name, d.department_code, u.username, u.last_login
    FROM students s
    JOIN departments d ON s.department_id = d.department_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.student_id = :sid
");
$stmt->execute([':sid' => $studentId]);
$student = $stmt->fetch();

// Allow student to update contact phone & address
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $uStmt = $db->prepare("UPDATE students SET phone = :ph, address = :addr WHERE student_id = :sid");
    $uStmt->execute([':ph' => $phone, ':addr' => $address, ':sid' => $studentId]);

    set_flash('success', 'Contact details updated successfully.');
    redirect(base_url('student/profile.php'));
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-id-card me-2" style="color: #1d4ed8;"></i> My Student Profile</h1>
        <p class="page-subtitle">Official institutional demographic record and contact information</p>
    </div>
</div>

<div class="card" style="max-width: 800px;">
    <div class="card-header">Institutional Credentials</div>
    <div class="card-body">
        <div class="form-row">
            <div>
                <small style="color: #64748b; display: block;">Registration Number</small>
                <strong style="font-size: 1.15rem; color: #1d4ed8; font-family: Consolas, monospace;"><?= e($student['student_reg_no']) ?></strong>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Full Student Name</small>
                <strong><?= e($student['first_name'] . ' ' . $student['last_name']) ?></strong>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Academic Department</small>
                <strong><?= e($student['department_name']) ?> (<?= e($student['department_code']) ?>)</strong>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Current Semester</small>
                <span class="status-badge badge-info">Semester <?= (int)$student['current_semester'] ?></span>
            </div>
        </div>

        <div class="form-row" style="margin-top: 16px;">
            <div>
                <small style="color: #64748b; display: block;">Institutional Email</small>
                <span><?= e($student['email']) ?></span>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Date of Admission</small>
                <span><?= format_date($student['admission_date']) ?></span>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Gender</small>
                <span><?= e($student['gender']) ?></span>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Account Status</small>
                <span class="status-badge badge-present"><?= ucfirst(e($student['status'])) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card" style="max-width: 800px;">
    <div class="card-header">Update Contact Information</div>
    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="form-group">
                <label>Contact Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?= e($student['phone'] ?? '') ?>" placeholder="+92 300 0000000">
            </div>
            <div class="form-group">
                <label>Current Residential Address</label>
                <input type="text" name="address" class="form-control" value="<?= e($student['address'] ?? '') ?>" placeholder="Hostel or Home Address">
            </div>
        </div>
        <div class="card-footer" style="text-align: right;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Contact Info</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
