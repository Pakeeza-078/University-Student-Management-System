<?php
/**
 * Module 2: Department Management Directory (FR-02)
 */
$pageTitle = 'Departments Management';
$breadcrumb = 'Departments (FR-02)';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();

$sql = "
    SELECT d.*, 
           (SELECT COUNT(*) FROM students s WHERE s.department_id = d.department_id) as student_count,
           (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.department_id) as course_count,
           (SELECT COUNT(*) FROM faculty f WHERE f.department_id = d.department_id) as faculty_count
    FROM departments d
    ORDER BY d.department_id ASC
";
$departments = $db->query($sql)->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-building me-2" style="color: #1d4ed8;"></i> Academic Departments</h1>
        <p class="page-subtitle">Manage university faculties, assigned HoDs, and active academic divisions</p>
    </div>
    <a href="<?= base_url('admin/departments/add.php') ?>" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Add Department
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Department Name</th>
                        <th>Head of Department</th>
                        <th>Contact Email & Phone</th>
                        <th>Enrolled Students</th>
                        <th>Courses</th>
                        <th>Faculty</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($departments)): ?>
                        <tr><td colspan="8" class="text-center" style="padding: 24px; color: #94a3b8;">No departments created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td>
                                    <span class="status-badge badge-info" style="font-size: 0.85rem; font-weight: 700;">
                                        <?= e($dept['department_code']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= e($dept['department_name']) ?></strong><br>
                                    <small style="color: #64748b;"><?= e(substr($dept['description'] ?? '', 0, 60)) ?>...</small>
                                </td>
                                <td><?= e($dept['head_of_department'] ?? 'Not Assigned') ?></td>
                                <td>
                                    <div><?= e($dept['contact_email'] ?? 'N/A') ?></div>
                                    <small style="color: #64748b;"><?= e($dept['contact_phone'] ?? '') ?></small>
                                </td>
                                <td><span class="status-badge badge-present"><?= (int)$dept['student_count'] ?> Students</span></td>
                                <td><?= (int)$dept['course_count'] ?> Courses</td>
                                <td><?= (int)$dept['faculty_count'] ?> Faculty</td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('admin/departments/edit.php?id=' . $dept['department_id']) ?>" class="btn btn-secondary btn-sm" title="Edit Department">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?= base_url('admin/departments/delete.php?id=' . $dept['department_id']) ?>" class="btn btn-danger btn-sm" title="Delete Department">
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
