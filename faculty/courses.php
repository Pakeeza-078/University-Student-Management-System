<?php
/**
 * Faculty Assigned Courses & Rosters
 */
$pageTitle = 'My Assigned Courses';
$breadcrumb = 'Faculty &rsaquo; Courses';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

$stmt = $db->prepare("
    SELECT c.*, d.department_name, d.department_code,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.course_id AND e.status = 'enrolled') as student_count
    FROM courses c
    JOIN departments d ON c.department_id = d.department_id
    WHERE c.faculty_id = :fid
    ORDER BY c.course_code ASC
");
$stmt->execute([':fid' => $facultyId]);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-book-reader me-2" style="color: #1d4ed8;"></i> My Assigned Courses</h1>
        <p class="page-subtitle">Courses assigned to you for teaching, attendance tracking, and examination evaluation</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Semester</th>
                        <th>Department</th>
                        <th>Enrolled Students</th>
                        <th style="text-align: right;">Portal Operations</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 24px; color: #94a3b8;">No courses assigned.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($c['course_code']) ?></span></td>
                                <td>
                                    <strong><?= e($c['course_title']) ?></strong><br>
                                    <small style="color: #64748b;"><?= e($c['description'] ?? '') ?></small>
                                </td>
                                <td><?= (int)$c['credit_hours'] ?> Credit Hours</td>
                                <td>Semester <?= (int)$c['semester'] ?></td>
                                <td><?= e($c['department_name']) ?></td>
                                <td><span class="status-badge badge-present"><?= (int)$c['student_count'] ?> Enrolled</span></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('faculty/attendance/mark.php?course_id=' . $c['course_id']) ?>" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-calendar-check me-1"></i> Mark Attendance
                                    </a>
                                    <a href="<?= base_url('faculty/attendance/view.php?course_id=' . $c['course_id']) ?>" class="btn btn-secondary btn-sm" title="View Register">
                                        <i class="fas fa-eye"></i> Register
                                    </a>
                                    <a href="<?= base_url('faculty/results/manage.php?course_id=' . $c['course_id']) ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-award me-1"></i> Enter Marks
                                    </a>
                                    <a href="<?= base_url('faculty/results/view.php?course_id=' . $c['course_id']) ?>" class="btn btn-secondary btn-sm" title="Award List">
                                        <i class="fas fa-list-alt"></i> Award List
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
