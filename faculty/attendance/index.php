<?php
/**
 * Module 5: Attendance Log & History (FR-05)
 */
$pageTitle = 'Attendance History';
$breadcrumb = 'Attendance &rsaquo; Log';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

// Get distinct lecture dates and course sessions recorded
$stmt = $db->prepare("
    SELECT a.attendance_date, c.course_id, c.course_code, c.course_title,
           COUNT(a.attendance_id) as total_students,
           SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_count,
           SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
           SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_count,
           SUM(CASE WHEN a.status = 'Excused' THEN 1 ELSE 0 END) as excused_count
    FROM attendance a
    JOIN enrollments e ON a.enrollment_id = e.enrollment_id
    JOIN courses c ON e.course_id = c.course_id
    WHERE c.faculty_id = :fid
    GROUP BY a.attendance_date, c.course_id
    ORDER BY a.attendance_date DESC, c.course_code ASC
");
$stmt->execute([':fid' => $facultyId]);
$attendanceLogs = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-calendar-check me-2" style="color: #1d4ed8;"></i> Lecture Attendance Logs</h1>
        <p class="page-subtitle">Track conducted lecture dates, daily class presence, and session logs</p>
    </div>
    <div>
        <a href="<?= base_url('faculty/attendance/mark.php') ?>" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Mark Today's Lecture
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Lecture Date</th>
                        <th>Course</th>
                        <th>Total Students</th>
                        <th>Present</th>
                        <th>Absent</th>
                        <th>Late / Excused</th>
                        <th>Attendance %</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendanceLogs)): ?>
                        <tr><td colspan="8" class="text-center" style="padding: 24px; color: #94a3b8;">No lecture attendance has been recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($attendanceLogs as $log): 
                            $pct = $log['total_students'] > 0 ? round(($log['present_count'] / $log['total_students']) * 100, 1) : 0;
                        ?>
                            <tr>
                                <td><strong><?= format_date($log['attendance_date']) ?></strong></td>
                                <td>
                                    <span class="status-badge badge-info"><?= e($log['course_code']) ?></span>
                                    <?= e($log['course_title']) ?>
                                </td>
                                <td><?= (int)$log['total_students'] ?></td>
                                <td><span class="status-badge badge-present"><?= (int)$log['present_count'] ?></span></td>
                                <td><span class="status-badge badge-absent"><?= (int)$log['absent_count'] ?></span></td>
                                <td><?= (int)$log['late_count'] ?> / <?= (int)$log['excused_count'] ?></td>
                                <td>
                                    <span class="status-badge <?= $pct >= 75 ? 'badge-present' : 'badge-warning' ?>">
                                        <?= $pct ?>%
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="<?= base_url('faculty/attendance/mark.php?course_id=' . $log['course_id'] . '&date=' . $log['attendance_date']) ?>" class="btn btn-secondary btn-sm" title="Edit/Review Record">
                                        <i class="fas fa-edit me-1"></i> Edit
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
