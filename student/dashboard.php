<?php
/**
 * Student Personal Dashboard
 */
$pageTitle = 'Student Dashboard';
$breadcrumb = 'Student Portal';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$db = getDB();
$user = current_user();
$studentId = $user['profile_id'];

if (!$studentId) {
    $stmt = $db->prepare("SELECT student_id FROM students WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $user['user_id']]);
    $studentId = $stmt->fetchColumn();
}

// Student Details
$sStmt = $db->prepare("SELECT s.*, d.department_name, d.department_code FROM students s JOIN departments d ON s.department_id = d.department_id WHERE s.student_id = :sid");
$sStmt->execute([':sid' => $studentId]);
$student = $sStmt->fetch();

// Enrolled Courses in Active Session
$enrolledStmt = $db->prepare("
    SELECT e.enrollment_id, c.course_id, c.course_code, c.course_title, c.credit_hours,
           CONCAT(f.first_name, ' ', f.last_name) as instructor_name,
           (SELECT COUNT(*) FROM attendance a WHERE a.enrollment_id = e.enrollment_id) as total_lectures,
           (SELECT COUNT(*) FROM attendance a WHERE a.enrollment_id = e.enrollment_id AND a.status = 'Present') as present_lectures,
           r.grade, r.percentage, r.gpa_point, r.is_published
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    JOIN academic_sessions sess ON e.session_id = sess.session_id
    LEFT JOIN faculty f ON c.faculty_id = f.faculty_id
    LEFT JOIN results r ON r.enrollment_id = e.enrollment_id AND r.exam_type = 'Overall'
    WHERE e.student_id = :sid AND sess.is_current = 1 AND e.status = 'enrolled'
");
$enrolledStmt->execute([':sid' => $studentId]);
$courses = $enrolledStmt->fetchAll();

// Calculate Overall Attendance Percentage & Semester GPA
$totalClassesAll = 0;
$attendedClassesAll = 0;
$totalCredits = 0;
$totalWeightedGpa = 0;
$hasResults = false;

foreach ($courses as $c) {
    $totalClassesAll += (int)$c['total_lectures'];
    $attendedClassesAll += (int)$c['present_lectures'];

    if (!empty($c['grade']) && $c['is_published']) {
        $hasResults = true;
        $cr = (int)$c['credit_hours'];
        $totalCredits += $cr;
        $totalWeightedGpa += ((float)$c['gpa_point'] * $cr);
    }
}

$overallAttPct = $totalClassesAll > 0 ? round(($attendedClassesAll / $totalClassesAll) * 100, 1) : 100;
$currentSgpa = ($totalCredits > 0) ? round($totalWeightedGpa / $totalCredits, 2) : 0.00;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-tachometer-alt me-2" style="color: #1d4ed8;"></i> Student Academic Portal</h1>
        <p class="page-subtitle">Welcome, <?= e($student['first_name'] . ' ' . $student['last_name']) ?> &bull; <code><?= e($student['student_reg_no']) ?></code></p>
    </div>
    <div>
        <a href="<?= base_url('student/results.php') ?>" class="btn btn-primary">
            <i class="fas fa-graduation-cap me-1"></i> View Results
        </a>
    </div>
</div>

<?php if ($overallAttPct < 75.0 && $totalClassesAll > 0): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle me-2"></i> <strong>Attendance Warning:</strong> Your aggregate attendance is <strong><?= $overallAttPct ?>%</strong>. A minimum of 75% attendance is required to remain eligible for semester final examinations.
    </div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-book-reader"></i></div>
        <div>
            <div class="stat-val"><?= count($courses) ?></div>
            <div class="stat-lbl">Registered Courses</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon <?= $overallAttPct >= 75 ? 'green' : 'amber' ?>"><i class="fas fa-user-check"></i></div>
        <div>
            <div class="stat-val"><?= $overallAttPct ?>%</div>
            <div class="stat-lbl">Attendance Rate</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-award"></i></div>
        <div>
            <div class="stat-val"><?= $hasResults ? number_format($currentSgpa, 2) : 'In Progress' ?></div>
            <div class="stat-lbl">Current Term SGPA</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-university"></i></div>
        <div>
            <div class="stat-val">Sem <?= (int)$student['current_semester'] ?></div>
            <div class="stat-lbl"><?= e($student['department_code']) ?> Department</div>
        </div>
    </div>
</div>

<!-- Enrolled Courses Overview -->
<div class="card">
    <div class="card-header">
        <span><i class="fas fa-book-open me-2" style="color: #1d4ed8;"></i> Active Courses & Attendance Status</span>
        <a href="<?= base_url('student/attendance.php') ?>" class="btn btn-secondary btn-sm">Full Attendance</a>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Instructor</th>
                        <th>Attendance</th>
                        <th>Exam Eligibility</th>
                        <th>Result</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 24px; color: #94a3b8;">You are not enrolled in any courses for the current semester.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): 
                            $att = $c['total_lectures'] > 0 ? round(($c['present_lectures'] / $c['total_lectures']) * 100, 1) : null;
                        ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($c['course_code']) ?></span></td>
                                <td><strong><?= e($c['course_title']) ?></strong></td>
                                <td><?= (int)$c['credit_hours'] ?> Cr.</td>
                                <td><?= !empty($c['instructor_name']) ? e($c['instructor_name']) : 'TBA' ?></td>
                                <td>
                                    <?php if ($att !== null): ?>
                                        <span class="status-badge <?= $att >= 75 ? 'badge-present' : 'badge-absent' ?>">
                                            <?= $att ?>% (<?= $c['present_lectures'] ?>/<?= $c['total_lectures'] ?>)
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">No lectures yet</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($att === null || $att >= 75): ?>
                                        <span class="status-badge badge-present"><i class="fas fa-check me-1"></i> Eligible</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-absent"><i class="fas fa-times me-1"></i> Shortage</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($c['grade']) && $c['is_published']): ?>
                                        <?= get_grade_badge($c['grade']) ?> (<?= number_format($c['gpa_point'], 2) ?>)
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">In Progress</span>
                                    <?php endif; ?>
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
