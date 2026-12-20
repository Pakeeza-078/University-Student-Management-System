<?php
/**
 * Module 6: Results Management Directory (FR-06)
 */
$pageTitle = 'Examination Results';
$breadcrumb = 'Results & Grading (FR-06)';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

// Get courses assigned to faculty with count of results entered
$stmt = $db->prepare("
    SELECT c.*,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.course_id AND e.status = 'enrolled') as total_students,
           (SELECT COUNT(DISTINCT r.enrollment_id) FROM results r JOIN enrollments e ON r.enrollment_id = e.enrollment_id WHERE e.course_id = c.course_id AND r.exam_type = 'Overall') as graded_students,
           (SELECT AVG(r.percentage) FROM results r JOIN enrollments e ON r.enrollment_id = e.enrollment_id WHERE e.course_id = c.course_id AND r.exam_type = 'Overall') as avg_pct
    FROM courses c
    WHERE c.faculty_id = :fid
    ORDER BY c.course_code ASC
");
$stmt->execute([':fid' => $facultyId]);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-award me-2" style="color: #1d4ed8;"></i> Results & Academic Grading</h1>
        <p class="page-subtitle">Input marks, automatically compute letter grades and GPA points, and publish official award lists</p>
    </div>
    <a href="<?= base_url('faculty/results/manage.php') ?>" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Enter / Update Marks
    </a>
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
                        <th>Enrolled Students</th>
                        <th>Grading Progress</th>
                        <th>Class Average</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 24px; color: #94a3b8;">No courses assigned to your profile.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): 
                            $tot = (int)$c['total_students'];
                            $grd = (int)$c['graded_students'];
                            $avg = $c['avg_pct'] !== null ? round((float)$c['avg_pct'], 1) : null;
                        ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($c['course_code']) ?></span></td>
                                <td><strong><?= e($c['course_title']) ?></strong></td>
                                <td><?= (int)$c['credit_hours'] ?> Cr.</td>
                                <td><?= $tot ?> Students</td>
                                <td>
                                    <?php if ($tot > 0 && $grd >= $tot): ?>
                                        <span class="status-badge badge-present"><i class="fas fa-check me-1"></i> Complete (<?= $grd ?>/<?= $tot ?>)</span>
                                    <?php elseif ($grd > 0): ?>
                                        <span class="status-badge badge-warning">Partial (<?= $grd ?>/<?= $tot ?>)</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-secondary">Pending (0/<?= $tot ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $avg !== null ? '<strong>' . $avg . '%</strong>' : '<span style="color: #94a3b8;">N/A</span>' ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('faculty/results/manage.php?course_id=' . $c['course_id']) ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit me-1"></i> Enter Marks
                                    </a>
                                    <a href="<?= base_url('faculty/results/view.php?course_id=' . $c['course_id']) ?>" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-list-alt me-1"></i> Award List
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
