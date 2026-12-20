<?php
/**
 * Module 4: Course Enrollments Directory (FR-04)
 */
$pageTitle = 'Course Enrollments';
$breadcrumb = 'Enrollments (FR-04)';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();

$courseFilter = $_GET['course_id'] ?? '';
$sessionFilter = $_GET['session_id'] ?? '';
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT e.*, s.student_reg_no, s.first_name, s.last_name, s.email as student_email,
           c.course_code, c.course_title, c.credit_hours,
           sess.session_name, sess.is_current,
           d.department_code
    FROM enrollments e
    JOIN students s ON e.student_id = s.student_id
    JOIN departments d ON s.department_id = d.department_id
    JOIN courses c ON e.course_id = c.course_id
    JOIN academic_sessions sess ON e.session_id = sess.session_id
    WHERE 1=1
";
$params = [];

if (!empty($courseFilter)) {
    $sql .= " AND e.course_id = :cid";
    $params[':cid'] = $courseFilter;
}

if (!empty($sessionFilter)) {
    $sql .= " AND e.session_id = :sid";
    $params[':sid'] = $sessionFilter;
}

if (!empty($search)) {
    $sql .= " AND (s.student_reg_no LIKE :q OR s.first_name LIKE :q OR s.last_name LIKE :q)";
    $params[':q'] = "%$search%";
}

$sql .= " ORDER BY e.enrollment_id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$enrollments = $stmt->fetchAll();

// Dropdowns for filtering
$courses = $db->query("SELECT course_id, course_code, course_title FROM courses ORDER BY course_code")->fetchAll();
$sessions = $db->query("SELECT session_id, session_name, is_current FROM academic_sessions ORDER BY session_id DESC")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-clipboard-check me-2" style="color: #1d4ed8;"></i> Course Enrollments</h1>
        <p class="page-subtitle">Track course registrations, semester allocations, and student academic enrollments</p>
    </div>
    <a href="<?= base_url('admin/enrollments/add.php') ?>" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Enroll Student in Course
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="" class="filter-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search student name or Reg No..." data-table-search="#enrollTable">
            </div>

            <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <select name="course_id" class="form-control" style="width: 220px;" onchange="this.form.submit()">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= $c['course_id'] ?>" <?= $courseFilter == $c['course_id'] ? 'selected' : '' ?>>
                            <?= e($c['course_code'] . ' - ' . $c['course_title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="session_id" class="form-control" style="width: 180px;" onchange="this.form.submit()">
                    <option value="">All Academic Terms</option>
                    <?php foreach ($sessions as $s): ?>
                        <option value="<?= $s['session_id'] ?>" <?= $sessionFilter == $s['session_id'] ? 'selected' : '' ?>>
                            <?= e($s['session_name']) . ($s['is_current'] ? ' (Current)' : '') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if (!empty($search) || !empty($courseFilter) || !empty($sessionFilter)): ?>
                    <a href="<?= base_url('admin/enrollments/index.php') ?>" class="btn btn-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table" id="enrollTable">
                <thead>
                    <tr>
                        <th>Enroll ID</th>
                        <th>Student Details</th>
                        <th>Course Registered</th>
                        <th>Academic Term</th>
                        <th>Registration Date</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($enrollments)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 24px; color: #94a3b8;">No enrollments found matching criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($enrollments as $en): ?>
                            <tr>
                                <td>#<?= (int)$en['enrollment_id'] ?></td>
                                <td>
                                    <strong><?= e($en['first_name'] . ' ' . $en['last_name']) ?></strong><br>
                                    <code style="color: #1d4ed8;"><?= e($en['student_reg_no']) ?></code> &bull; <small><?= e($en['department_code']) ?></small>
                                </td>
                                <td>
                                    <span class="status-badge badge-info"><?= e($en['course_code']) ?></span><br>
                                    <strong><?= e($en['course_title']) ?></strong> (<?= (int)$en['credit_hours'] ?> Cr.)
                                </td>
                                <td>
                                    <?= e($en['session_name']) ?>
                                    <?= $en['is_current'] ? '<span class="status-badge badge-present" style="font-size: 0.7rem;">Active</span>' : '' ?>
                                </td>
                                <td><?= format_date($en['enrollment_date']) ?></td>
                                <td>
                                    <?php if ($en['status'] === 'enrolled'): ?>
                                        <span class="status-badge badge-present">Enrolled</span>
                                    <?php elseif ($en['status'] === 'completed'): ?>
                                        <span class="status-badge badge-info">Completed</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-absent">Dropped</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('admin/enrollments/edit.php?id=' . $en['enrollment_id']) ?>" class="btn btn-secondary btn-sm" title="Edit Status">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?= base_url('admin/enrollments/delete.php?id=' . $en['enrollment_id']) ?>" class="btn btn-danger btn-sm" title="Drop Enrollment">
                                        <i class="fas fa-trash"></i>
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
