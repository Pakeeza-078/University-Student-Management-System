<?php
/**
 * Module 1: Student Profile View (FR-01)
 */
$pageTitle = 'Student Profile';
$breadcrumb = 'Students &rsaquo; Profile';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();
$studentId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT s.*, d.department_name, d.department_code, u.username, u.last_login
    FROM students s
    JOIN departments d ON s.department_id = d.department_id
    JOIN users u ON s.user_id = u.user_id
    WHERE s.student_id = :id
    LIMIT 1
");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    set_flash('error', 'Student not found.');
    redirect(base_url('admin/students/index.php'));
}

// Enrolled Courses & Attendance & Results
$enrollmentsStmt = $db->prepare("
    SELECT e.enrollment_id, e.status, c.course_code, c.course_title, c.credit_hours, sess.session_name,
           (SELECT COUNT(*) FROM attendance a WHERE a.enrollment_id = e.enrollment_id) as total_lectures,
           (SELECT COUNT(*) FROM attendance a WHERE a.enrollment_id = e.enrollment_id AND a.status = 'Present') as present_lectures,
           r.grade, r.percentage, r.gpa_point, r.is_published
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    JOIN academic_sessions sess ON e.session_id = sess.session_id
    LEFT JOIN results r ON r.enrollment_id = e.enrollment_id AND r.exam_type = 'Overall'
    WHERE e.student_id = :sid
    ORDER BY sess.session_id DESC, c.course_code ASC
");
$enrollmentsStmt->execute([':sid' => $studentId]);
$enrollments = $enrollmentsStmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-id-card me-2" style="color: #1d4ed8;"></i> Student Record Profile</h1>
        <p class="page-subtitle"><?= e($student['first_name'] . ' ' . $student['last_name']) ?> &bull; <code><?= e($student['student_reg_no']) ?></code></p>
    </div>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="fas fa-print me-1"></i> Print Profile
        </button>
        <a href="<?= base_url('admin/students/edit.php?id=' . $student['student_id']) ?>" class="btn btn-primary">
            <i class="fas fa-edit me-1"></i> Edit Record
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">Official Student Demographics</div>
    <div class="card-body">
        <div class="form-row">
            <div>
                <small style="color: #64748b; display: block;">Registration Number</small>
                <strong style="font-size: 1.1rem; color: #1d4ed8; font-family: Consolas, monospace;"><?= e($student['student_reg_no']) ?></strong>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Full Name</small>
                <strong><?= e($student['first_name'] . ' ' . $student['last_name']) ?></strong>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Department</small>
                <strong><?= e($student['department_name']) ?> (<?= e($student['department_code']) ?>)</strong>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Current Semester</small>
                <span class="status-badge badge-info">Semester <?= (int)$student['current_semester'] ?></span>
            </div>
        </div>

        <div class="form-row" style="margin-top: 16px;">
            <div>
                <small style="color: #64748b; display: block;">Email Address</small>
                <span><?= e($student['email']) ?></span>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Phone Number</small>
                <span><?= e($student['phone'] ?? 'N/A') ?></span>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Gender</small>
                <span><?= e($student['gender']) ?></span>
            </div>
            <div>
                <small style="color: #64748b; display: block;">Date of Admission</small>
                <span><?= format_date($student['admission_date']) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Academic Course Enrollments & Performance</div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Session</th>
                        <th>Attendance %</th>
                        <th>Grade</th>
                        <th>GPA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($enrollments)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 24px; color: #94a3b8;">No course enrollments registered.</td></tr>
                    <?php else: ?>
                        <?php foreach ($enrollments as $en): 
                            $attPct = $en['total_lectures'] > 0 ? round(($en['present_lectures'] / $en['total_lectures']) * 100, 1) : null;
                        ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($en['course_code']) ?></span></td>
                                <td><strong><?= e($en['course_title']) ?></strong></td>
                                <td><?= (int)$en['credit_hours'] ?> Cr.</td>
                                <td><?= e($en['session_name']) ?></td>
                                <td>
                                    <?php if ($attPct !== null): ?>
                                        <span class="status-badge <?= $attPct >= 75 ? 'badge-present' : 'badge-absent' ?>">
                                            <?= $attPct ?>% (<?= $en['present_lectures'] ?>/<?= $en['total_lectures'] ?>)
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">No lectures</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($en['grade']) && $en['is_published']): ?>
                                        <?= get_grade_badge($en['grade']) ?>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= !empty($en['gpa_point']) && $en['is_published'] ? number_format($en['gpa_point'], 2) : '-' ?>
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
