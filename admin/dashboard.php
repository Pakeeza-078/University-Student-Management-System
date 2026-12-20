<?php
/**
 * Administrator Dashboard
 */
$pageTitle = 'Admin Dashboard';
$breadcrumb = 'Admin Dashboard';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = getDB();

// Fetch summary metrics
$studentCount = $db->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
$deptCount = $db->query("SELECT COUNT(*) FROM departments WHERE status = 'active'")->fetchColumn();
$courseCount = $db->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn();
$facultyCount = $db->query("SELECT COUNT(*) FROM faculty WHERE status = 'active'")->fetchColumn();
$enrollCount = $db->query("SELECT COUNT(*) FROM enrollments WHERE status = 'enrolled'")->fetchColumn();

// Recent Enrollments
$recentEnrollments = $db->query("
    SELECT e.enrollment_date, s.student_reg_no, s.first_name, s.last_name, c.course_code, c.course_title, sess.session_name
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    JOIN courses c ON e.course_id = c.course_id
    JOIN academic_sessions sess ON e.session_id = sess.session_id
    ORDER BY e.created_at DESC
    LIMIT 5
")->fetchAll();

// Recent Students
$recentStudents = $db->query("
    SELECT s.student_reg_no, s.first_name, s.last_name, d.department_code, s.current_semester, s.admission_date
    FROM students s
    JOIN departments d ON s.department_id = d.department_id
    ORDER BY s.student_id DESC
    LIMIT 5
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-th-large me-2" style="color: #1d4ed8;"></i> Administration Overview</h1>
        <p class="page-subtitle">Real-time academic metrics, departmental records, and active term stats</p>
    </div>
    <div>
        <a href="<?= base_url('admin/students/add.php') ?>" class="btn btn-primary">
            <i class="fas fa-user-plus me-1"></i> Add Student
        </a>
        <a href="<?= base_url('admin/enrollments/add.php') ?>" class="btn btn-secondary">
            <i class="fas fa-user-check me-1"></i> Enroll Course
        </a>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-user-graduate"></i></div>
        <div>
            <div class="stat-val"><?= (int)$studentCount ?></div>
            <div class="stat-lbl">Active Students</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-building"></i></div>
        <div>
            <div class="stat-val"><?= (int)$deptCount ?></div>
            <div class="stat-lbl">Academic Departments</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-book-open"></i></div>
        <div>
            <div class="stat-val"><?= (int)$courseCount ?></div>
            <div class="stat-lbl">Offered Courses</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-chalkboard-teacher"></i></div>
        <div>
            <div class="stat-val"><?= (int)$facultyCount ?></div>
            <div class="stat-lbl">Faculty Instructors</div>
        </div>
    </div>
</div>

<div class="form-row">
    <!-- Recent Enrollments Card -->
    <div class="card">
        <div class="card-header">
            <span><i class="fas fa-clipboard-list me-2" style="color: #1d4ed8;"></i> Latest Course Enrollments</span>
            <a href="<?= base_url('admin/enrollments/index.php') ?>" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Term</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentEnrollments)): ?>
                            <tr><td colspan="4" class="text-center" style="padding: 24px; color: #94a3b8;">No enrollments recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentEnrollments as $re): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($re['first_name'] . ' ' . $re['last_name']) ?></strong><br>
                                        <small style="color: #64748b;"><?= e($re['student_reg_no']) ?></small>
                                    </td>
                                    <td>
                                        <span class="status-badge badge-info"><?= e($re['course_code']) ?></span><br>
                                        <small><?= e($re['course_title']) ?></small>
                                    </td>
                                    <td><?= e($re['session_name']) ?></td>
                                    <td><?= format_date($re['enrollment_date']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Students Card -->
    <div class="card">
        <div class="card-header">
            <span><i class="fas fa-user-graduate me-2" style="color: #059669;"></i> Recently Registered Students</span>
            <a href="<?= base_url('admin/students/index.php') ?>" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reg No</th>
                            <th>Name</th>
                            <th>Dept</th>
                            <th>Sem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentStudents)): ?>
                            <tr><td colspan="4" class="text-center" style="padding: 24px; color: #94a3b8;">No students registered yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentStudents as $rs): ?>
                                <tr>
                                    <td><code><?= e($rs['student_reg_no']) ?></code></td>
                                    <td><strong><?= e($rs['first_name'] . ' ' . $rs['last_name']) ?></strong></td>
                                    <td><span class="status-badge badge-secondary"><?= e($rs['department_code']) ?></span></td>
                                    <td>Semester <?= (int)$rs['current_semester'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
