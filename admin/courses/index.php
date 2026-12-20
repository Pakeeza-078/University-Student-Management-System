<?php
/**
 * Module 3: Course Catalog Directory (FR-03)
 */
$pageTitle = 'Course Management';
$breadcrumb = 'Courses (FR-03)';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();

$sql = "
    SELECT c.*, d.department_name, d.department_code,
           CONCAT(f.first_name, ' ', f.last_name) as instructor_name,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.course_id) as enrolled_count
    FROM courses c
    JOIN departments d ON c.department_id = d.department_id
    LEFT JOIN faculty f ON c.faculty_id = f.faculty_id
    ORDER BY c.semester ASC, c.course_code ASC
";
$courses = $db->query($sql)->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-book-open me-2" style="color: #1d4ed8;"></i> Course Management</h1>
        <p class="page-subtitle">Configure curriculum courses, credit hours, semesters, and assigned faculty instructors</p>
    </div>
    <a href="<?= base_url('admin/courses/add.php') ?>" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Add Course
    </a>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Semester</th>
                        <th>Department</th>
                        <th>Assigned Instructor</th>
                        <th>Students Enrolled</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="8" class="text-center" style="padding: 24px; color: #94a3b8;">No courses added yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td>
                                    <span class="status-badge badge-info" style="font-family: Consolas, monospace; font-size: 0.85rem;">
                                        <?= e($c['course_code']) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= e($c['course_title']) ?></strong><br>
                                    <small style="color: #64748b;"><?= e(substr($c['description'] ?? '', 0, 50)) ?>...</small>
                                </td>
                                <td><?= (int)$c['credit_hours'] ?> Cr.</td>
                                <td>Semester <?= (int)$c['semester'] ?></td>
                                <td><span class="status-badge badge-secondary"><?= e($c['department_code']) ?></span></td>
                                <td>
                                    <?= !empty($c['instructor_name']) ? '<i class="fas fa-chalkboard-teacher me-1" style="color: #059669;"></i> ' . e($c['instructor_name']) : '<span style="color: #94a3b8;">Unassigned</span>' ?>
                                </td>
                                <td>
                                    <span class="status-badge badge-present"><?= (int)$c['enrolled_count'] ?> Enrolled</span>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('admin/courses/edit.php?id=' . $c['course_id']) ?>" class="btn btn-secondary btn-sm" title="Edit Course">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?= base_url('admin/courses/delete.php?id=' . $c['course_id']) ?>" class="btn btn-danger btn-sm" title="Delete Course">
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
