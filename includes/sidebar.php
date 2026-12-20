<?php
/**
 * Master Role-Aware Sidebar Navigation
 */
$role = current_user_role();
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
?>
<aside class="app-sidebar no-print">
    <div class="sidebar-header">
        <div class="sidebar-logo"><i class="fas fa-university"></i></div>
        <div class="sidebar-brand">
            USMS Portal
            <small>Academic Administration</small>
        </div>
    </div>

    <ul class="sidebar-menu">
        <?php if ($role === 'admin'): ?>
            <div class="menu-label">Main Administration</div>
            <li class="<?= strpos($currentUri, 'admin/dashboard') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('admin/dashboard.php') ?>"><i class="fas fa-th-large"></i> Dashboard</a>
            </li>

            <div class="menu-label">Core Modules</div>
            <li class="<?= strpos($currentUri, 'admin/students') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('admin/students/index.php') ?>"><i class="fas fa-user-graduate"></i> Students (FR-01)</a>
            </li>
            <li class="<?= strpos($currentUri, 'admin/departments') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('admin/departments/index.php') ?>"><i class="fas fa-building"></i> Departments (FR-02)</a>
            </li>
            <li class="<?= strpos($currentUri, 'admin/courses') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('admin/courses/index.php') ?>"><i class="fas fa-book-open"></i> Courses (FR-03)</a>
            </li>
            <li class="<?= strpos($currentUri, 'admin/faculty') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('admin/faculty/index.php') ?>"><i class="fas fa-chalkboard-teacher"></i> Faculty Roster</a>
            </li>
            <li class="<?= strpos($currentUri, 'admin/enrollments') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('admin/enrollments/index.php') ?>"><i class="fas fa-clipboard-check"></i> Enrollments (FR-04)</a>
            </li>

        <?php elseif ($role === 'faculty'): ?>
            <div class="menu-label">Faculty Portal</div>
            <li class="<?= strpos($currentUri, 'faculty/dashboard') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('faculty/dashboard.php') ?>"><i class="fas fa-th-large"></i> Dashboard</a>
            </li>
            <li class="<?= strpos($currentUri, 'faculty/courses') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('faculty/courses.php') ?>"><i class="fas fa-book-reader"></i> My Assigned Courses</a>
            </li>
            <div class="menu-label">Academic Records</div>
            <li class="<?= strpos($currentUri, 'faculty/attendance') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('faculty/attendance/index.php') ?>"><i class="fas fa-calendar-check"></i> Attendance (FR-05)</a>
            </li>
            <li class="<?= strpos($currentUri, 'faculty/results') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('faculty/results/index.php') ?>"><i class="fas fa-award"></i> Results & Grading (FR-06)</a>
            </li>

        <?php elseif ($role === 'student'): ?>
            <div class="menu-label">Student Portal</div>
            <li class="<?= strpos($currentUri, 'student/dashboard') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('student/dashboard.php') ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </li>
            <li class="<?= strpos($currentUri, 'student/profile') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('student/profile.php') ?>"><i class="fas fa-id-card"></i> Student Profile</a>
            </li>
            <li class="<?= strpos($currentUri, 'student/courses') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('student/courses.php') ?>"><i class="fas fa-book"></i> Enrolled Courses</a>
            </li>
            <li class="<?= strpos($currentUri, 'student/attendance') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('student/attendance.php') ?>"><i class="fas fa-user-check"></i> Attendance Progress</a>
            </li>
            <li class="<?= strpos($currentUri, 'student/results') !== false ? 'active' : '' ?>">
                <a href="<?= base_url('student/results.php') ?>"><i class="fas fa-graduation-cap"></i> Academic Results</a>
            </li>
        <?php endif; ?>

        <div class="menu-label">System</div>
        <li>
            <a href="<?= base_url('logout.php') ?>"><i class="fas fa-sign-out-alt"></i> Log Out</a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <small>SRS Group 2 &bull; Mr. Bilal Umar<br>USMS Framework v1.0</small>
    </div>
</aside>
