<?php
/**
 * Module 6: Enter & Update Student Examination Marks (FR-06)
 * Real-time JavaScript grade calculation + Server-side PHP evaluation + Upsert
 */
$pageTitle = 'Enter Student Marks';
$breadcrumb = 'Results &rsaquo; Enter Marks';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

// Get faculty assigned courses
$coursesStmt = $db->prepare("SELECT course_id, course_code, course_title FROM courses WHERE faculty_id = :fid AND status = 'active' ORDER BY course_code ASC");
$coursesStmt->execute([':fid' => $facultyId]);
$courses = $coursesStmt->fetchAll();

$selectedCourseId = (int)($_GET['course_id'] ?? ($courses[0]['course_id'] ?? 0));
$examType = $_GET['exam_type'] ?? 'Overall';

// Exam types list
$examTypes = ['Overall' => 100, 'Midterm' => 30, 'Final' => 50, 'Quiz' => 10, 'Assignment' => 10];
$maxMarks = $examTypes[$examType] ?? 100;

// Fetch Student Roster and any existing results for this course & exam_type
$roster = [];
if ($selectedCourseId > 0) {
    $rStmt = $db->prepare("
        SELECT e.enrollment_id, s.student_reg_no, s.first_name, s.last_name,
               r.result_id, r.total_marks, r.obtained_marks, r.percentage, r.grade, r.gpa_point, r.remarks, r.is_published
        FROM enrollments e
        JOIN students s ON e.student_id = s.student_id
        LEFT JOIN results r ON r.enrollment_id = e.enrollment_id AND r.exam_type = :etype
        WHERE e.course_id = :cid AND e.status = 'enrolled'
        ORDER BY s.student_reg_no ASC
    ");
    $rStmt->execute([':cid' => $selectedCourseId, ':etype' => $examType]);
    $roster = $rStmt->fetchAll();
}

// Process Marks Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $postCourseId = (int)($_POST['course_id'] ?? 0);
    $postExamType = $_POST['exam_type'] ?? 'Overall';
    $postTotalMarks = (float)($_POST['total_marks'] ?? 100);
    $obtainedMarks  = $_POST['obtained_marks'] ?? [];
    $remarks        = $_POST['remarks'] ?? [];
    $isPublished    = isset($_POST['is_published']) ? 1 : 1; // Default published

    try {
        $db->beginTransaction();

        $upsertStmt = $db->prepare("
            INSERT INTO results (enrollment_id, exam_type, total_marks, obtained_marks, percentage, grade, gpa_point, remarks, is_published, evaluated_by)
            VALUES (:eid, :etype, :tot, :obt, :pct, :grd, :gpa, :rmk, :pub, :eval)
            ON DUPLICATE KEY UPDATE
                total_marks = VALUES(total_marks),
                obtained_marks = VALUES(obtained_marks),
                percentage = VALUES(percentage),
                grade = VALUES(grade),
                gpa_point = VALUES(gpa_point),
                remarks = VALUES(remarks),
                is_published = VALUES(is_published),
                evaluated_by = VALUES(evaluated_by),
                updated_at = NOW()
        ");

        $savedCount = 0;
        foreach ($obtainedMarks as $enrollmentId => $obtVal) {
            if ($obtVal === '' || !is_numeric($obtVal)) {
                continue; // Skip unfilled rows
            }
            $obtained = (float)$obtVal;
            $percentage = $postTotalMarks > 0 ? round(($obtained / $postTotalMarks) * 100, 2) : 0;
            $gradeInfo = calculate_grade($percentage);

            $rmk = trim($remarks[$enrollmentId] ?? '');

            $upsertStmt->execute([
                ':eid'   => $enrollmentId,
                ':etype' => $postExamType,
                ':tot'   => $postTotalMarks,
                ':obt'   => $obtained,
                ':pct'   => $percentage,
                ':grd'   => $gradeInfo['grade'],
                ':gpa'   => $gradeInfo['gpa'],
                ':rmk'   => $rmk ?: null,
                ':pub'   => $isPublished,
                ':eval'  => $facultyId
            ]);
            $savedCount++;
        }

        $db->commit();
        set_flash('success', 'Grades and results for ' . $savedCount . ' student(s) successfully recorded!');
        redirect(base_url('faculty/results/view.php?course_id=' . $postCourseId));
    } catch (Exception $e) {
        $db->rollBack();
        set_flash('error', 'Error saving results: ' . $e->getMessage());
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-edit me-2" style="color: #1d4ed8;"></i> Grade & Marks Entry Portal</h1>
        <p class="page-subtitle">Live grade calculation based on official university GPA scale (A &bull; 4.00 to F &bull; 0.00)</p>
    </div>
    <a href="<?= base_url('faculty/results/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-list me-1"></i> Results Overview
    </a>
</div>

<!-- Selection Filter -->
<div class="card">
    <div class="card-body">
        <form method="GET" action="" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin: 0; flex: 2; min-width: 250px;">
                <label>Select Course *</label>
                <select name="course_id" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['course_id'] ?>" <?= $selectedCourseId == $c['course_id'] ? 'selected' : '' ?>>
                            <?= e($c['course_code'] . ' - ' . $c['course_title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin: 0; flex: 1; min-width: 180px;">
                <label>Assessment Category *</label>
                <select name="exam_type" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($examTypes as $et => $tmarks): ?>
                        <option value="<?= $et ?>" <?= $examType === $et ? 'selected' : '' ?>>
                            <?= $et ?> Exam (Total: <?= $tmarks ?> Marks)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-sync-alt me-1"></i> Refresh Table
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (empty($roster)): ?>
    <div class="card">
        <div class="card-body text-center" style="padding: 30px; color: #94a3b8;">
            No students enrolled in this course.
        </div>
    </div>
<?php else: ?>
    <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
        <input type="hidden" name="exam_type" value="<?= e($examType) ?>">
        <input type="hidden" name="total_marks" value="<?= $maxMarks ?>">

        <div class="card">
            <div class="card-header">
                <div>
                    <strong><?= e($examType) ?> Evaluation:</strong> Total Maximum Marks = <strong><?= $maxMarks ?></strong>
                </div>
                <div style="font-size: 0.85rem; color: #64748b;">
                    <i class="fas fa-bolt me-1" style="color: #d97706;"></i> Live JavaScript Calculation Enabled
                </div>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="table" id="marksTable">
                        <thead>
                            <tr>
                                <th>Reg No</th>
                                <th>Student Name</th>
                                <th style="width: 180px;">Obtained Marks (Max: <?= $maxMarks ?>)</th>
                                <th>Percentage</th>
                                <th>Computed Grade</th>
                                <th>GPA Point</th>
                                <th>Instructor Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($roster as $r): 
                                $eid = $r['enrollment_id'];
                                $obt = $r['obtained_marks'] !== null ? (float)$r['obtained_marks'] : '';
                                $pct = $r['percentage'] !== null ? number_format($r['percentage'], 2) . '%' : '-';
                                $grd = $r['grade'] ?? '-';
                                $gpa = $r['gpa_point'] !== null ? number_format($r['gpa_point'], 2) : '-';
                            ?>
                                <tr>
                                    <td><code><?= e($r['student_reg_no']) ?></code></td>
                                    <td><strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong></td>
                                    <td>
                                        <input type="number" step="0.5" min="0" max="<?= $maxMarks ?>" 
                                               name="obtained_marks[<?= $eid ?>]" 
                                               value="<?= $obt ?>" 
                                               class="form-control marks-input" 
                                               data-total-marks="<?= $maxMarks ?>" 
                                               placeholder="0 - <?= $maxMarks ?>">
                                    </td>
                                    <td class="calc-percentage" style="font-weight: 600; color: #1e3a8a;"><?= $pct ?></td>
                                    <td class="calc-grade">
                                        <?= !empty($r['grade']) ? get_grade_badge($r['grade']) : '<span style="color: #94a3b8;">-</span>' ?>
                                    </td>
                                    <td class="calc-gpa" style="font-weight: 600;"><?= $gpa ?></td>
                                    <td>
                                        <input type="text" name="remarks[<?= $eid ?>]" class="form-control" style="font-size: 0.85rem; padding: 6px;" 
                                               value="<?= e($r['remarks'] ?? '') ?>" placeholder="e.g. Good progress">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer" style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 0.9rem; cursor: pointer;">
                    <input type="checkbox" name="is_published" value="1" checked>
                    Publish to Student Portals immediately upon saving
                </label>
                <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                    <i class="fas fa-save me-1"></i> Calculate & Save Grades
                </button>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
