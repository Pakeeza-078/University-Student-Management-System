<?php
/**
 * Student Registered Courses
 */
$pageTitle = 'My Enrolled Courses';
$breadcrumb = 'Student &rsaquo; Courses';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$db = getDB();
$user = current_user();
$studentId = $user['profile_id'];

$stmt = $db->prepare("
    SELECT c.*, d.department_name, d.department_code,
           CONCAT(f.first_name, ' ', f.last_name) as instructor_name,
           f.email as instructor_email,
           sess.session_name, e.enrollment_date, e.status as enroll_status
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    JOIN departments d ON c.department_id = d.department_id
    JOIN academic_sessions sess ON e.session_id = sess.session_id
    LEFT JOIN faculty f ON c.faculty_id = f.faculty_id
    WHERE e.student_id = :sid
    ORDER BY sess.session_id DESC, c.course_code ASC
");
$stmt->execute([':sid' => $studentId]);
$courses = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-book me-2" style="color: #1d4ed8;"></i> My Enrolled Courses</h1>
        <p class="page-subtitle">Curriculum syllabus, instructor details, and registered credit hours</p>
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
                        <th>Credits</th>
                        <th>Course Instructor</th>
                        <th>Academic Term</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="6" class="text-center" style="padding: 24px; color: #94a3b8;">No registered courses found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><span class="status-badge badge-info"><?= e($c['course_code']) ?></span></td>
                                <td>
                                    <strong><?= e($c['course_title']) ?></strong><br>
                                    <small style="color: #64748b;"><?= e($c['description'] ?? '') ?></small>
                                </td>
                                <td><?= (int)$c['credit_hours'] ?> Cr.</td>
                                <td>
                                    <?php if (!empty($c['instructor_name'])): ?>
                                        <i class="fas fa-chalkboard-teacher me-1" style="color: #059669;"></i> <?= e($c['instructor_name']) ?><br>
                                        <small style="color: #64748b;"><?= e($c['instructor_email']) ?></small>
                                    <?php else: ?>
                                        <span style="color: #94a3b8;">TBA</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($c['session_name']) ?></td>
                                <td><span class="status-badge badge-present"><?= ucfirst(e($c['enroll_status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
