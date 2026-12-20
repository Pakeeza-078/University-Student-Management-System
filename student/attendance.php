<?php
/**
 * Student Attendance Progress (FR-05)
 */
$pageTitle = 'Attendance Record';
$breadcrumb = 'Student &rsaquo; Attendance';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$db = getDB();
$user = current_user();
$studentId = $user['profile_id'];

// Course-wise Attendance summary
$stmt = $db->prepare("
    SELECT c.course_id, c.course_code, c.course_title, c.credit_hours,
           COUNT(a.attendance_id) as total_lectures,
           SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
           SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
           SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count,
           SUM(CASE WHEN a.status = 'Excused' THEN 1 ELSE 0 END) as excused_count
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    LEFT JOIN attendance a ON a.enrollment_id = e.enrollment_id
    WHERE e.student_id = :sid AND e.status = 'enrolled'
    GROUP BY c.course_id
    ORDER BY c.course_code ASC
");
$stmt->execute([':sid' => $studentId]);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-user-check me-2" style="color: #1d4ed8;"></i> Lecture Attendance Progress</h1>
        <p class="page-subtitle">Track lecture attendance rates and examination eligibility status (Minimum requirement: 75%)</p>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Total Lectures</th>
                        <th>Attended</th>
                        <th>Absent</th>
                        <th>Late / Excused</th>
                        <th>Attendance %</th>
                        <th>Exam Eligibility</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="8" class="text-center" style="padding: 24px; color: #94a3b8;">No attendance data found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): 
                            $pct = $c['total_lectures'] > 0 ? round(($c['present_count'] / $c['total_lectures']) * 100, 1) : null;
                            $eligible = ($pct === null || $pct >= 75.0);
                        ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($c['course_code']) ?></span></td>
                                <td><strong><?= e($c['course_title']) ?></strong></td>
                                <td><?= (int)$c['total_lectures'] ?></td>
                                <td><span class="status-badge badge-present"><?= (int)$c['present_count'] ?></span></td>
                                <td><span class="status-badge badge-absent"><?= (int)$c['absent_count'] ?></span></td>
                                <td><?= (int)$c['late_count'] ?> / <?= (int)$c['excused_count'] ?></td>
                                <td>
                                    <?php if ($pct !== null): ?>
                                        <span class="status-badge <?= $pct >= 75 ? 'badge-present' : 'badge-absent' ?>" style="font-weight: 700;">
                                            <?= $pct ?>%
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">No classes yet</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($eligible): ?>
                                        <span class="status-badge badge-present"><i class="fas fa-check me-1"></i> Eligible for Exams</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-absent"><i class="fas fa-ban me-1"></i> Shortage Ineligible</span>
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
