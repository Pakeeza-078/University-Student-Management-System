<?php
/**
 * Module 5: Printable Attendance Sheet / Register (FR-05)
 */
$pageTitle = 'Class Attendance Register';
$breadcrumb = 'Attendance &rsaquo; Register View';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

$courseId = (int)($_GET['course_id'] ?? 0);

$cStmt = $db->prepare("SELECT c.*, d.department_name FROM courses c JOIN departments d ON c.department_id = d.department_id WHERE c.course_id = :cid AND c.faculty_id = :fid");
$cStmt->execute([':cid' => $courseId, ':fid' => $facultyId]);
$course = $cStmt->fetch();

if (!$course) {
    set_flash('error', 'Course not found or not assigned to your instructor profile.');
    redirect(base_url('faculty/courses.php'));
}

// Get all attendance dates recorded for this course
$dStmt = $db->prepare("
    SELECT DISTINCT a.attendance_date
    FROM attendance a
    JOIN enrollments e ON a.enrollment_id = e.enrollment_id
    WHERE e.course_id = :cid
    ORDER BY a.attendance_date ASC
");
$dStmt->execute([':cid' => $courseId]);
$dates = $dStmt->fetchAll(PDO::FETCH_COLUMN);

// Get student roster and attendance counts
$rStmt = $db->prepare("
    SELECT e.enrollment_id, s.student_reg_no, s.first_name, s.last_name,
           COUNT(a.attendance_id) as total_classes,
           SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    LEFT JOIN attendance a ON a.enrollment_id = e.enrollment_id
    WHERE e.course_id = :cid AND e.status = 'enrolled'
    GROUP BY e.enrollment_id
    ORDER BY s.student_reg_no ASC
");
$rStmt->execute([':cid' => $courseId]);
$roster = $rStmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-file-alt me-2" style="color: #1d4ed8;"></i> Attendance Register Sheet</h1>
        <p class="page-subtitle"><?= e($course['course_code']) ?> &bull; <?= e($course['course_title']) ?> (Total Lectures: <?= count($dates) ?>)</p>
    </div>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print me-1"></i> Print Register</button>
        <a href="<?= base_url('faculty/courses.php') ?>" class="btn btn-primary">&larr; Back to Courses</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span><?= e($course['course_code']) ?> Attendance Summary Register</span>
        <span class="session-badge">Spring 2025</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reg No</th>
                        <th>Student Name</th>
                        <th>Lectures Held</th>
                        <th>Lectures Attended</th>
                        <th>Attendance %</th>
                        <th>Exam Eligibility (&ge; 75%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($roster)): ?>
                        <tr><td colspan="6" class="text-center" style="padding: 24px; color: #94a3b8;">No students enrolled.</td></tr>
                    <?php else: ?>
                        <?php foreach ($roster as $r): 
                            $pct = $r['total_classes'] > 0 ? round(($r['present_count'] / $r['total_classes']) * 100, 1) : 0;
                            $eligible = $pct >= 75.0;
                        ?>
                            <tr>
                                <td><code><?= e($r['student_reg_no']) ?></code></td>
                                <td><strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong></td>
                                <td><?= (int)$r['total_classes'] ?></td>
                                <td><?= (int)$r['present_count'] ?></td>
                                <td>
                                    <span class="status-badge <?= $pct >= 75 ? 'badge-present' : 'badge-absent' ?>">
                                        <?= $pct ?>%
                                    </span>
                                </td>
                                <td>
                                    <?php if ($eligible): ?>
                                        <span class="status-badge badge-present"><i class="fas fa-check me-1"></i> Eligible</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-absent"><i class="fas fa-times me-1"></i> Shortage</span>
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
