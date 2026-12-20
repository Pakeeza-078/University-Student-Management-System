<?php
/**
 * Faculty Roster Directory
 */
$pageTitle = 'Faculty Directory';
$breadcrumb = 'Faculty Roster';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();

$sql = "
    SELECT f.*, d.department_name, d.department_code, u.username,
           (SELECT COUNT(*) FROM courses c WHERE c.faculty_id = f.faculty_id) as assigned_courses
    FROM faculty f
    JOIN departments d ON f.department_id = d.department_id
    JOIN users u ON f.user_id = u.user_id
    ORDER BY f.faculty_id ASC
";
$faculty = $db->query($sql)->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-chalkboard-teacher me-2" style="color: #1d4ed8;"></i> Faculty Roster</h1>
        <p class="page-subtitle">Academic instructors, designations, departmental postings, and course loads</p>
    </div>
    <a href="<?= base_url('admin/faculty/add.php') ?>" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Add Faculty Member
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Faculty Code</th>
                        <th>Instructor Name</th>
                        <th>Department</th>
                        <th>Designation & Qualification</th>
                        <th>Contact Email & Phone</th>
                        <th>Assigned Courses</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faculty)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 24px; color: #94a3b8;">No faculty members registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($faculty as $f): ?>
                            <tr>
                                <td><code><?= e($f['faculty_code']) ?></code></td>
                                <td>
                                    <strong><?= e($f['first_name'] . ' ' . $f['last_name']) ?></strong><br>
                                    <small style="color: #64748b;">Username: <?= e($f['username']) ?></small>
                                </td>
                                <td><span class="status-badge badge-info"><?= e($f['department_code']) ?></span></td>
                                <td>
                                    <div><?= e($f['designation']) ?></div>
                                    <small style="color: #64748b;"><?= e($f['qualification'] ?? '') ?></small>
                                </td>
                                <td>
                                    <div><?= e($f['email']) ?></div>
                                    <small style="color: #64748b;"><?= e($f['phone'] ?? '') ?></small>
                                </td>
                                <td><span class="status-badge badge-present"><?= (int)$f['assigned_courses'] ?> Courses</span></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('admin/faculty/edit.php?id=' . $f['faculty_id']) ?>" class="btn btn-secondary btn-sm" title="Edit Faculty">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?= base_url('admin/faculty/delete.php?id=' . $f['faculty_id']) ?>" class="btn btn-danger btn-sm" title="Delete Faculty">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
