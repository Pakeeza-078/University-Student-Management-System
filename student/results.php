<?php
/**
 * Student Academic Results & Official Semester Transcript (FR-06)
 * Security Isolation: Shows ONLY published results belonging to the logged-in student
 */
$pageTitle = 'Academic Results';
$breadcrumb = 'Student &rsaquo; Results';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$db = getDB();
$user = current_user();
$studentId = $user['profile_id'];

// Student demographics for official transcript header
$sStmt = $db->prepare("
    SELECT s.*, d.department_name, d.department_code 
    FROM students s 
    JOIN departments d ON s.department_id = d.department_id 
    WHERE s.student_id = :sid
");
$sStmt->execute([':sid' => $studentId]);
$student = $sStmt->fetch();

// Fetch all published results for this student
$rStmt = $db->prepare("
    SELECT r.*, c.course_code, c.course_title, c.credit_hours, sess.session_name
    FROM results r
    JOIN enrollments e ON r.enrollment_id = e.enrollment_id
    JOIN courses c ON e.course_id = c.course_id
    JOIN academic_sessions sess ON e.session_id = sess.session_id
    WHERE e.student_id = :sid AND r.is_published = 1 AND r.exam_type = 'Overall'
    ORDER BY sess.session_id DESC, c.course_code ASC
");
$rStmt->execute([':sid' => $studentId]);
$results = $rStmt->fetchAll();

// Calculate Semester GPA (SGPA)
$totalCredits = 0;
$totalQualityPoints = 0;

foreach ($results as $r) {
    $cr = (int)$r['credit_hours'];
    $gpa = (float)$r['gpa_point'];
    $totalCredits += $cr;
    $totalQualityPoints += ($cr * $gpa);
}

$sgpa = $totalCredits > 0 ? round($totalQualityPoints / $totalCredits, 2) : 0.00;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-graduation-cap me-2" style="color: #1d4ed8;"></i> Official Academic Results</h1>
        <p class="page-subtitle">Published examination marks, letter grades, and Semester Grade Point Average (SGPA)</p>
    </div>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-secondary">
            <i class="fas fa-print me-1"></i> Print Transcript
        </button>
    </div>
</div>

<!-- SGPA Banner Card -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-award"></i></div>
        <div>
            <div class="stat-val"><?= number_format($sgpa, 2) ?></div>
            <div class="stat-lbl">Semester GPA (SGPA)</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-book"></i></div>
        <div>
            <div class="stat-val"><?= $totalCredits ?></div>
            <div class="stat-lbl">Earned Credit Hours</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div>
            <div class="stat-val"><?= count($results) ?></div>
            <div class="stat-lbl">Courses Evaluated</div>
        </div>
    </div>
</div>

<!-- Official Transcript Card -->
<div class="card">
    <div class="card-header">
        <div>
            <strong>Academic Transcript:</strong> <?= e($student['first_name'] . ' ' . $student['last_name']) ?> (<code><?= e($student['student_reg_no']) ?></code>)
        </div>
        <span class="session-badge">Spring 2025</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credit Hours</th>
                        <th>Obtained Marks</th>
                        <th>Percentage</th>
                        <th>Letter Grade</th>
                        <th>Grade Point</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr><td colspan="8" class="text-center" style="padding: 24px; color: #94a3b8;">No examination results have been published for your account yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($results as $res): ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($res['course_code']) ?></span></td>
                                <td><strong><?= e($res['course_title']) ?></strong></td>
                                <td><?= (int)$res['credit_hours'] ?></td>
                                <td><?= (float)$res['obtained_marks'] ?> / <?= (float)$res['total_marks'] ?></td>
                                <td><strong><?= number_format($res['percentage'], 2) ?>%</strong></td>
                                <td><?= get_grade_badge($res['grade']) ?></td>
                                <td><strong><?= number_format($res['gpa_point'], 2) ?></strong></td>
                                <td><small style="color: #64748b;"><?= e($res['remarks'] ?? 'Normal') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer" style="display: flex; justify-content: space-between; align-items: center;">
        <div style="font-size: 0.85rem; color: #64748b;">
            Grading Scale: A (85%+ &bull; 4.00), B (70%+ &bull; 3.00), C (58%+ &bull; 2.00), D (50%+ &bull; 1.00), F (&lt;50% &bull; 0.00)
        </div>
        <div style="font-size: 1rem; font-weight: 700; color: #0e2439;">
            Cumulative Term SGPA: <span style="color: #1d4ed8; font-size: 1.2rem;"><?= number_format($sgpa, 2) ?> / 4.00</span>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
