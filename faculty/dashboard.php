<?php
/**
 * Faculty Instructor Dashboard
 */
$pageTitle = 'Faculty Dashboard';
$breadcrumb = 'Faculty Portal';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

// If profile_id is not set in session, retrieve it
if (!$facultyId) {
    $stmt = $db->prepare("SELECT faculty_id FROM faculty WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $user['user_id']]);
    $facultyId = $stmt->fetchColumn();
}

// Assigned courses count
$cStmt = $db->prepare("SELECT COUNT(*) FROM courses WHERE faculty_id = :fid AND status = 'active'");
$cStmt->execute([':fid' => $facultyId]);
$totalCourses = (int)$cStmt->fetchColumn();

// Total distinct students enrolled in instructor courses
$sStmt = $db->prepare("
    SELECT COUNT(DISTINCT e.student_id)
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    WHERE c.faculty_id = :fid AND e.status = 'enrolled'
");
$sStmt->execute([':fid' => $facultyId]);
$totalStudents = (int)$sStmt->fetchColumn();

// Attendance lectures conducted
$aStmt = $db->prepare("SELECT COUNT(DISTINCT a.attendance_date, e.course_id) FROM attendance a JOIN enrollments e ON a.enrollment_id = e.enrollment_id JOIN courses c ON e.course_id = c.course_id WHERE c.faculty_id = :fid");
$aStmt->execute([':fid' => $facultyId]);
$totalLectures = (int)$aStmt->fetchColumn();

// Assigned courses list
$coursesStmt = $db->prepare("
    SELECT c.*, d.department_code,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.course_id AND e.status = 'enrolled') as student_count
    FROM courses c
    JOIN departments d ON c.department_id = d.department_id
    WHERE c.faculty_id = :fid
    ORDER BY c.course_code ASC
");
$coursesStmt->execute([':fid' => $facultyId]);
$courses = $coursesStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-chalkboard-teacher me-2" style="color: #1d4ed8;"></i> Faculty Instructor Portal</h1>
        <p class="page-subtitle">Welcome, <?= e($user['display_name']) ?> &bull; Manage assigned courses, attendance registers, and academic award lists</p>
    </div>
    <div>
        <a href="<?= base_url('faculty/attendance/mark.php') ?>" class="btn btn-primary">
            <i class="fas fa-calendar-check me-1"></i> Mark Attendance
        </a>
        <a href="<?= base_url('faculty/results/manage.php') ?>" class="btn btn-secondary">
            <i class="fas fa-award me-1"></i> Enter Marks
        </a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-book-open"></i></div>
        <div>
            <div class="stat-val"><?= $totalCourses ?></div>
            <div class="stat-lbl">Assigned Courses</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-user-graduate"></i></div>
        <div>
            <div class="stat-val"><?= $totalStudents ?></div>
            <div class="stat-lbl">Active Students</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-calendar-alt"></i></div>
        <div>
            <div class="stat-val"><?= $totalLectures ?></div>
            <div class="stat-lbl">Lectures Logged</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span><i class="fas fa-chalkboard me-2" style="color: #1d4ed8;"></i> My Assigned Courses (Spring 2025)</span>
        <a href="<?= base_url('faculty/courses.php') ?>" class="btn btn-secondary btn-sm">Full View</a>
    </div>
    <div class="card-body" style="padding: 0;">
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
                        <th style="text-align: right;">Quick Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 24px; color: #94a3b8;">No courses currently assigned to your profile.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($c['course_code']) ?></span></td>
                                <td><strong><?= e($c['course_title']) ?></strong></td>
                                <td><?= (int)$c['credit_hours'] ?> Cr.</td>
                                <td>Semester <?= (int)$c['semester'] ?></td>
                                <td><span class="status-badge badge-secondary"><?= e($c['department_code']) ?></span></td>
                                <td><span class="status-badge badge-present"><?= (int)$c['student_count'] ?> Students</span></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('faculty/attendance/mark.php?course_id=' . $c['course_id']) ?>" class="btn btn-secondary btn-sm" title="Mark Attendance">
                                        <i class="fas fa-calendar-check"></i> Attendance
                                    </a>
                                    <a href="<?= base_url('faculty/results/manage.php?course_id=' . $c['course_id']) ?>" class="btn btn-primary btn-sm" title="Enter Marks">
                                        <i class="fas fa-award"></i> Results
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
