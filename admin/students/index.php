<?php
/**
 * Module 1: Student Directory & Search (FR-01)
 */
$pageTitle = 'Students Directory';
$breadcrumb = 'Students (FR-01)';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$db = getDB();

// Department filter
$deptFilter = $_GET['department_id'] ?? '';
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT s.*, d.department_name, d.department_code, u.username
    FROM students s
    JOIN departments d ON s.department_id = d.department_id
    JOIN users u ON s.user_id = u.user_id
    WHERE 1=1
";
$params = [];

if (!empty($deptFilter)) {
    $sql .= " AND s.department_id = :dept_id";
    $params[':dept_id'] = $deptFilter;
}

if (!empty($search)) {
    $sql .= " AND (s.student_reg_no LIKE :q OR s.first_name LIKE :q OR s.last_name LIKE :q OR s.email LIKE :q)";
    $params[':q'] = "%$search%";
}

$sql .= " ORDER BY s.student_id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Fetch departments for filter dropdown
$departments = $db->query("SELECT department_id, department_name, department_code FROM departments ORDER BY department_name")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-user-graduate me-2" style="color: #1d4ed8;"></i> Student Management</h1>
        <p class="page-subtitle">Add, inspect, edit, and search enrolled student records across all departments</p>
    </div>
    <div>
        <a href="<?= base_url('admin/students/add.php') ?>" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Add New Student
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="" class="filter-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by Reg No, Name or Email..." data-table-search="#studentsTable">
            </div>

            <div style="display: flex; gap: 10px; align-items: center;">
                <select name="department_id" class="form-control" style="width: 220px;" onchange="this.form.submit()">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['department_id'] ?>" <?= $deptFilter == $d['department_id'] ? 'selected' : '' ?>>
                            <?= e($d['department_code'] . ' - ' . $d['department_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($search) || !empty($deptFilter)): ?>
                    <a href="<?= base_url('admin/students/index.php') ?>" class="btn btn-secondary btn-sm" title="Clear Filters">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table" id="studentsTable">
                <thead>
                    <tr>
                        <th>Reg No</th>
                        <th>Student Name</th>
                        <th>Department</th>
                        <th>Semester</th>
                        <th>Contact Email & Phone</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="7" class="text-center" style="padding: 30px; color: #94a3b8;">No student records found matching the criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td>
                                    <strong style="color: #1d4ed8; font-family: Consolas, monospace;"><?= e($s['student_reg_no']) ?></strong>
                                </td>
                                <td>
                                    <strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong><br>
                                    <small style="color: #64748b;">Username: <?= e($s['username']) ?></small>
                                </td>
                                <td>
                                    <span class="status-badge badge-info"><?= e($s['department_code']) ?></span><br>
                                    <small style="color: #64748b;"><?= e($s['department_name']) ?></small>
                                </td>
                                <td>
                                    <span class="status-badge badge-secondary">Semester <?= (int)$s['current_semester'] ?></span>
                                </td>
                                <td>
                                    <div><i class="fas fa-envelope me-1" style="color: #94a3b8;"></i> <?= e($s['email']) ?></div>
                                    <small style="color: #64748b;"><i class="fas fa-phone me-1"></i> <?= e($s['phone'] ?? 'N/A') ?></small>
                                </td>
                                <td>
                                    <?php if ($s['status'] === 'active'): ?>
                                        <span class="status-badge badge-present">Active</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-absent"><?= e(ucfirst($s['status'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="<?= base_url('admin/students/view.php?id=' . $s['student_id']) ?>" class="btn btn-secondary btn-sm" title="View Profile">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?= base_url('admin/students/edit.php?id=' . $s['student_id']) ?>" class="btn btn-secondary btn-sm" title="Edit Student">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="<?= base_url('admin/students/delete.php?id=' . $s['student_id']) ?>" class="btn btn-danger btn-sm" title="Delete Student">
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
