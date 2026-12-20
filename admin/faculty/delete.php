<?php
/**
 * Safe Delete Faculty Member
 */
$pageTitle = 'Delete Faculty Member';
$breadcrumb = 'Faculty &rsaquo; Delete';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$facId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT f.*, u.username FROM faculty f JOIN users u ON f.user_id = u.user_id WHERE f.faculty_id = :id");
$stmt->execute([':id' => $facId]);
$fac = $stmt->fetch();

if (!$fac) {
    set_flash('error', 'Faculty member not found.');
    redirect(base_url('admin/faculty/index.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    try {
        $db->beginTransaction();

        // Nullify assigned courses
        $db->prepare("UPDATE courses SET faculty_id = NULL WHERE faculty_id = :id")->execute([':id' => $facId]);

        // Delete user cascades faculty
        $db->prepare("DELETE FROM users WHERE user_id = :uid")->execute([':uid' => $fac['user_id']]);

        $db->commit();
        set_flash('success', 'Faculty member ' . $fac['first_name'] . ' ' . $fac['last_name'] . ' was removed.');
        redirect(base_url('admin/faculty/index.php'));
    } catch (Exception $e) {
        $db->rollBack();
        set_flash('error', 'Error: ' . $e->getMessage());
        redirect(base_url('admin/faculty/index.php'));
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <h1 class="page-title" style="color: #dc2626;"><i class="fas fa-exclamation-triangle me-2"></i> Confirm Faculty Deletion</h1>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header" style="background: #fee2e2; color: #991b1b;">
        Confirm Faculty Removal
    </div>
    <div class="card-body">
        <p>Are you sure you want to delete this faculty instructor profile and login?</p>
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 16px; margin: 16px 0;">
            <div><strong>Name:</strong> <?= e($fac['first_name'] . ' ' . $fac['last_name']) ?></div>
            <div><strong>Faculty Code:</strong> <code><?= e($fac['faculty_code']) ?></code></div>
            <div><strong>Designation:</strong> <?= e($fac['designation']) ?></div>
            <div><strong>Portal User:</strong> <?= e($fac['username']) ?></div>
        </div>
        <p style="font-size: 0.85rem; color: #64748b;">
            Any courses currently assigned to this instructor will become unassigned.
        </p>
        <form method="POST" action="" style="display: flex; gap: 12px; margin-top: 20px;">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger" style="flex: 1;">
                <i class="fas fa-trash me-1"></i> Delete Faculty
            </button>
            <a href="<?= base_url('admin/faculty/index.php') ?>" class="btn btn-secondary" style="flex: 1; text-align: center; justify-content: center;">
                Cancel
            </a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
