<?php
/**
 * Module 6: Official Class Award List & Evaluation Summary (FR-06)
 */
$pageTitle = 'Class Award List';
$breadcrumb = 'Results &rsaquo; Award List';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

$courseId = (int)($_GET['course_id'] ?? 0);
$examType = $_GET['exam_type'] ?? 'Overall';

$cStmt = $db->prepare("SELECT c.*, d.department_name, d.department_code FROM courses c JOIN departments d ON c.department_id = d.department_id WHERE c.course_id = :cid AND c.faculty_id = :fid");
$cStmt->execute([':cid' => $courseId, ':fid' => $facultyId]);
$course = $cStmt->fetch();

if (!$course) {
    set_flash('error', 'Course not found.');
    redirect(base_url('faculty/results/index.php'));
}

// Fetch results
$rStmt = $db->prepare("
    SELECT e.enrollment_id, s.student_reg_no, s.first_name, s.last_name,
           r.total_marks, r.obtained_marks, r.percentage, r.grade, r.gpa_point, r.remarks, r.is_published
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    LEFT JOIN results r ON r.enrollment_id = e.enrollment_id AND r.exam_type = :etype
    WHERE e.course_id = :cid AND e.status = 'enrolled'
    ORDER BY r.obtained_marks DESC, s.student_reg_no ASC
");
$rStmt->execute([':cid' => $courseId, ':etype' => $examType]);
$results = $rStmt->fetchAll();

// Calculate Class Statistics
$gradedCount = 0;
$totalScore = 0;
$highest = 0;
$lowest = 100;
$passCount = 0;

foreach ($results as $r) {
    if ($r['obtained_marks'] !== null) {
        $gradedCount++;
        $pct = (float)$r['percentage'];
        $totalScore += $pct;
        if ($pct > $highest) $highest = $pct;
        if ($pct < $lowest) $lowest = $pct;
        if ($pct >= 50.0) $passCount++;
    }
}
$classAverage = $gradedCount > 0 ? round($totalScore / $gradedCount, 2) : 0;
$passRate = $gradedCount > 0 ? round(($passCount / $gradedCount) * 100, 1) : 0;
if ($gradedCount === 0) $lowest = 0;

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-file-contract me-2" style="color: #1d4ed8;"></i> Official Class Award List</h1>
        <p class="page-subtitle"><?= e($course['course_code']) ?> &bull; <?= e($course['course_title']) ?> (<?= e($examType) ?> Assessment)</p>
    </div>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print me-1"></i> Print Award List</button>
        <a href="<?= base_url('faculty/results/manage.php?course_id=' . $courseId) ?>" class="btn btn-primary"><i class="fas fa-edit me-1"></i> Edit Marks</a>
    </div>
</div>

<!-- Class Performance Summary Cards -->
<div class="stats-grid no-print">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
        <div>
            <div class="stat-val"><?= $classAverage ?>%</div>
            <div class="stat-lbl">Class Average</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div>
            <div class="stat-val"><?= $passRate ?>%</div>
            <div class="stat-lbl">Pass Rate (<?= $passCount ?>/<?= $gradedCount ?>)</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-trophy"></i></div>
        <div>
            <div class="stat-val"><?= $highest ?>%</div>
            <div class="stat-lbl">Highest Score</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-users"></i></div>
        <div>
            <div class="stat-val"><?= $gradedCount ?> / <?= count($results) ?></div>
            <div class="stat-lbl">Graded Count</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span><?= e($course['course_code']) ?> - <?= e($course['course_title']) ?> (Award Sheet)</span>
        <span class="session-badge">Spring 2025</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Reg No</th>
                        <th>Student Name</th>
                        <th>Max Marks</th>
                        <th>Obtained Marks</th>
                        <th>Percentage</th>
                        <th>Letter Grade</th>
                        <th>GPA Point</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr><td colspan="9" class="text-center" style="padding: 24px; color: #94a3b8;">No results entered.</td></tr>
                    <?php else: ?>
                        <?php $rank = 1; foreach ($results as $res): ?>
                            <tr>
                                <td>#<?= $rank++ ?></td>
                                <td><code><?= e($res['student_reg_no']) ?></code></td>
                                <td><strong><?= e($res['first_name'] . ' ' . $res['last_name']) ?></strong></td>
                                <td><?= $res['total_marks'] !== null ? (float)$res['total_marks'] : '-' ?></td>
                                <td><strong><?= $res['obtained_marks'] !== null ? (float)$res['obtained_marks'] : '<span style="color: #94a3b8;">-</span>' ?></strong></td>
                                <td><?= $res['percentage'] !== null ? number_format($res['percentage'], 2) . '%' : '-' ?></td>
                                <td>
                                    <?= !empty($res['grade']) ? get_grade_badge($res['grade']) : '<span style="color: #94a3b8;">Pending</span>' ?>
                                </td>
                                <td><?= $res['gpa_point'] !== null ? number_format($res['gpa_point'], 2) : '-' ?></td>
                                <td><small style="color: #64748b;"><?= e($res['remarks'] ?? '') ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
