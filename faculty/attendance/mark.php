<?php
/**
 * Module 5: Mark & Update Lecture Attendance (FR-05)
 * Handles Batch Shortcuts and ON DUPLICATE KEY UPDATE upsert logic
 */
$pageTitle = 'Mark Attendance';
$breadcrumb = 'Attendance &rsaquo; Mark Register';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('faculty');

$db = getDB();
$user = current_user();
$facultyId = $user['profile_id'];

// Get faculty's assigned courses
$coursesStmt = $db->prepare("SELECT course_id, course_code, course_title FROM courses WHERE faculty_id = :fid AND status = 'active' ORDER BY course_code ASC");
$coursesStmt->execute([':fid' => $facultyId]);
$courses = $coursesStmt->fetchAll();

$selectedCourseId = (int)($_GET['course_id'] ?? ($courses[0]['course_id'] ?? 0));
$attendanceDate = $_GET['date'] ?? date('Y-m-d');

// Load Enrolled Students for the course
$roster = [];
if ($selectedCourseId > 0) {
    $rStmt = $db->prepare("
        SELECT e.enrollment_id, s.student_id, s.student_reg_no, s.first_name, s.last_name,
               a.status as attendance_status, a.remarks
        FROM enrollments e
        JOIN students s ON e.student_id = s.student_id
        LEFT JOIN attendance a ON a.enrollment_id = e.enrollment_id AND a.attendance_date = :adate
        WHERE e.course_id = :cid AND e.status = 'enrolled'
        ORDER BY s.student_reg_no ASC
    ");
    $rStmt->execute([':cid' => $selectedCourseId, ':adate' => $attendanceDate]);
    $roster = $rStmt->fetchAll();
}

// Process Attendance Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $postCourseId = (int)($_POST['course_id'] ?? 0);
    $postDate     = $_POST['attendance_date'] ?? date('Y-m-d');
    $statuses     = $_POST['status'] ?? []; // enrollment_id => status
    $remarks      = $_POST['remarks'] ?? []; // enrollment_id => text

    if (empty($postCourseId) || empty($postDate) || empty($statuses)) {
        set_flash('error', 'Incomplete data submitted.');
    } else {
        try {
            $db->beginTransaction();

            $upsertStmt = $db->prepare("
                INSERT INTO attendance (enrollment_id, attendance_date, status, remarks, marked_by)
                VALUES (:eid, :adate, :st, :rmk, :mb)
                ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    remarks = VALUES(remarks),
                    marked_by = VALUES(marked_by),
                    updated_at = NOW()
            ");

            foreach ($statuses as $enrollmentId => $status) {
                $rmk = trim($remarks[$enrollmentId] ?? '');
                $upsertStmt->execute([
                    ':eid'   => $enrollmentId,
                    ':adate' => $postDate,
                    ':st'    => $status,
                    ':rmk'   => $rmk ?: null,
                    ':mb'    => $facultyId
                ]);
            }

            $db->commit();
            set_flash('success', 'Attendance for ' . count($statuses) . ' students recorded successfully for ' . format_date($postDate) . '!');
            redirect(base_url('faculty/attendance/index.php'));
        } catch (Exception $e) {
            $db->rollBack();
            set_flash('error', 'Error recording attendance: ' . $e->getMessage());
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-calendar-check me-2" style="color: #1d4ed8;"></i> Mark Lecture Attendance</h1>
        <p class="page-subtitle">Batch record lecture presence with automatic duplicate prevention and upsert support</p>
    </div>
    <a href="<?= base_url('faculty/attendance/index.php') ?>" class="btn btn-secondary">
        <i class="fas fa-history me-1"></i> Attendance Logs
    </a>
</div>

<!-- Course & Date Selection Card -->
<div class="card">
    <div class="card-body">
        <form method="GET" action="" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin: 0; flex: 2; min-width: 250px;">
                <label>Select Course *</label>
                <select name="course_id" class="form-control" required onchange="this.form.submit()">
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['course_id'] ?>" <?= $selectedCourseId == $c['course_id'] ? 'selected' : '' ?>>
                            <?= e($c['course_code'] . ' - ' . $c['course_title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin: 0; flex: 1; min-width: 180px;">
                <label>Lecture Date *</label>
                <input type="date" name="date" class="form-control" value="<?= e($attendanceDate) ?>" onchange="this.form.submit()">
            </div>
            <div>
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-sync-alt me-1"></i> Load Class Roster
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Attendance Register Form -->
<?php if (empty($roster)): ?>
    <div class="card">
        <div class="card-body text-center" style="padding: 40px; color: #94a3b8;">
            <i class="fas fa-user-slash" style="font-size: 2.5rem; margin-bottom: 12px; display: block;"></i>
            No active students enrolled in this course for the selected date.
        </div>
    </div>
<?php else: ?>
    <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
        <input type="hidden" name="attendance_date" value="<?= e($attendanceDate) ?>">

        <div class="card">
            <div class="card-header">
                <div>
                    <strong>Class Attendance Register:</strong> <?= format_date($attendanceDate) ?> (<?= count($roster) ?> Students)
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" class="btn btn-success btn-sm" id="markAllPresent">
                        <i class="fas fa-check-double me-1"></i> All Present
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" id="markAllAbsent">
                        <i class="fas fa-times-circle me-1"></i> All Absent
                    </button>
                </div>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Reg No</th>
                                <th>Student Name</th>
                                <th style="text-align: center;">Status (Present / Absent / Late / Excused)</th>
                                <th>Remarks (Optional)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($roster as $s): 
                                $currentStatus = $s['attendance_status'] ?? 'Present';
                                $eid = $s['enrollment_id'];
                            ?>
                                <tr>
                                    <td><code style="color: #1d4ed8; font-weight: 600;"><?= e($s['student_reg_no']) ?></code></td>
                                    <td><strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong></td>
                                    <td style="text-align: center;">
                                        <div style="display: inline-flex; gap: 14px; align-items: center;">
                                            <label style="cursor: pointer; display: flex; align-items: center; gap: 4px; font-weight: 500;">
                                                <input type="radio" name="status[<?= $eid ?>]" value="Present" <?= $currentStatus === 'Present' ? 'checked' : '' ?>>
                                                <span style="color: #059669;">Present</span>
                                            </label>
                                            <label style="cursor: pointer; display: flex; align-items: center; gap: 4px; font-weight: 500;">
                                                <input type="radio" name="status[<?= $eid ?>]" value="Absent" <?= $currentStatus === 'Absent' ? 'checked' : '' ?>>
                                                <span style="color: #dc2626;">Absent</span>
                                            </label>
                                            <label style="cursor: pointer; display: flex; align-items: center; gap: 4px; font-weight: 500;">
                                                <input type="radio" name="status[<?= $eid ?>]" value="Late" <?= $currentStatus === 'Late' ? 'checked' : '' ?>>
                                                <span style="color: #d97706;">Late</span>
                                            </label>
                                            <label style="cursor: pointer; display: flex; align-items: center; gap: 4px; font-weight: 500;">
                                                <input type="radio" name="status[<?= $eid ?>]" value="Excused" <?= $currentStatus === 'Excused' ? 'checked' : '' ?>>
                                                <span style="color: #0284c7;">Excused</span>
                                            </label>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" name="remarks[<?= $eid ?>]" class="form-control" style="padding: 4px 8px; font-size: 0.85rem;" 
                                               value="<?= e($s['remarks'] ?? '') ?>" placeholder="e.g. Leave note">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer" style="text-align: right;">
                <button type="submit" class="btn btn-primary" style="padding: 10px 24px;">
                    <i class="fas fa-save me-1"></i> Save Class Attendance
                </button>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
