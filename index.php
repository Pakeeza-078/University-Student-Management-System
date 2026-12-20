<?php
/**
 * University Student Management System (USMS)
 * Public Landing Page
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to respective role dashboard
if (is_logged_in()) {
    redirect(get_role_dashboard_url(current_user_role()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>University Student Management System (USMS) | Academic Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <style>
        .hero-banner {
            background: linear-gradient(135deg, #0e2439 0%, #1e3a8a 100%);
            color: #ffffff;
            padding: 60px 20px;
            text-align: center;
        }
        .hero-title {
            font-size: 2.4rem;
            font-weight: 800;
            margin-bottom: 12px;
            letter-spacing: -0.5px;
        }
        .hero-subtitle {
            font-size: 1.1rem;
            color: #93c5fd;
            max-width: 720px;
            margin: 0 auto 24px;
            line-height: 1.6;
        }
        .hero-badges {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 28px;
        }
        .hero-badge {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 0.82rem;
            font-weight: 500;
        }
        .landing-container {
            max-width: 1140px;
            margin: -40px auto 60px;
            padding: 0 20px;
        }
        .modules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .module-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .module-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
        }
        .module-icon {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 16px;
        }
        .module-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0e2439;
            margin-bottom: 8px;
        }
        .module-desc {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        .role-access-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 28px;
            margin-bottom: 40px;
        }
        .role-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .role-box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 18px;
            background: #f8fafc;
        }
    </style>
</head>
<body>

<div class="hero-banner">
    <div class="hero-badges">
        <span class="hero-badge"><i class="fas fa-university me-1"></i> SRS Group 2</span>
        <span class="hero-badge"><i class="fas fa-chalkboard-teacher me-1"></i> Instructor: Mr. Bilal Umar</span>
        <span class="hero-badge"><i class="fas fa-check-double me-1"></i> 6 Core Modules Complete</span>
        <span class="hero-badge"><i class="fas fa-database me-1"></i> 3NF Relational DB</span>
    </div>
    <h1 class="hero-title">University Student Management System</h1>
    <p class="hero-subtitle">
        A centralized, full-stack academic administration portal engineered with pure PHP, MySQL, and responsive HTML5/CSS3. Facilitating students, faculty, and administrators with strict Role-Based Access Control.
    </p>
    <a href="<?= base_url('login.php') ?>" class="btn btn-primary" style="padding: 12px 28px; font-size: 1rem; border-radius: 9999px;">
        <i class="fas fa-sign-in-alt me-2"></i> Enter Portal Login
    </a>
</div>

<div class="landing-container">
    <!-- 6 Confirmed Modules -->
    <h2 style="font-size: 1.4rem; color: #0e2439; margin-bottom: 20px; font-weight: 700;">
        <i class="fas fa-cubes me-2" style="color: #1d4ed8;"></i> Confirmed SRS Core Modules
    </h2>

    <div class="modules-grid">
        <!-- Module 1 -->
        <div class="module-card">
            <div class="module-icon" style="background: #dbeafe; color: #1d4ed8;">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="module-title">FR-01: Student Management</div>
            <p class="module-desc">
                Comprehensive directory with real-time AJAX/JS search, student profile records, registration codes, contact information, and automated student portal accounts.
            </p>
        </div>

        <!-- Module 2 -->
        <div class="module-card">
            <div class="module-icon" style="background: #e0e7ff; color: #4338ca;">
                <i class="fas fa-building"></i>
            </div>
            <div class="module-title">FR-02: Department Management</div>
            <p class="module-desc">
                Manage academic divisions (CS, IT, SE, BBA) with Head of Department assignments, department codes, and relational safety checks that prevent orphan records.
            </p>
        </div>

        <!-- Module 3 -->
        <div class="module-card">
            <div class="module-icon" style="background: #d1fae5; color: #059669;">
                <i class="fas fa-book-open"></i>
            </div>
            <div class="module-title">FR-03: Course Management</div>
            <p class="module-desc">
                Catalog course titles, unique course codes, credit hours, and semester allocations with faculty instructor roster assignments and course enrollment safety.
            </p>
        </div>

        <!-- Module 4 -->
        <div class="module-card">
            <div class="module-icon" style="background: #fef3c7; color: #d97706;">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <div class="module-title">FR-04: Course Enrollment</div>
            <p class="module-desc">
                Strict course registration system enforcing <code>UNIQUE(student_id, course_id, session_id)</code> to eliminate duplicate enrollments across semesters.
            </p>
        </div>

        <!-- Module 5 -->
        <div class="module-card">
            <div class="module-icon" style="background: #fee2e2; color: #dc2626;">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="module-title">FR-05: Attendance Management</div>
            <p class="module-desc">
                Faculty lecture attendance register with quick batch marking (Present, Absent, Late, Excused), duplicate prevention via upsert, and printable registers.
            </p>
        </div>

        <!-- Module 6 -->
        <div class="module-card">
            <div class="module-icon" style="background: #ede9fe; color: #7c3aed;">
                <i class="fas fa-award"></i>
            </div>
            <div class="module-title">FR-06: Results & Grading</div>
            <p class="module-desc">
                Evaluation engine with automatic grade calculation (A through F), GPA points (4.00 max), official class award lists, and individual student transcripts.
            </p>
        </div>
    </div>

    <!-- Quick Role Guide -->
    <div class="role-access-card">
        <h3 style="font-size: 1.2rem; color: #0e2439; margin-bottom: 6px; font-weight: 700;">
            <i class="fas fa-shield-alt me-2" style="color: #10b981;"></i> Pre-Configured Demo Credentials
        </h3>
        <p style="color: #64748b; font-size: 0.9rem;">
            All demo users are pre-seeded in MySQL with <code>Password@123</code> (Bcrypt hashed):
        </p>

        <div class="role-grid">
            <div class="role-box">
                <strong style="color: #1d4ed8; font-size: 1rem;"><i class="fas fa-user-shield me-2"></i>Administrator</strong>
                <div style="font-size: 0.85rem; color: #475569; margin-top: 8px;">
                    Username: <code>admin</code><br>
                    Email: <code>admin@usms.edu</code><br>
                    Scope: Total portal control, department, course & student CRUD.
                </div>
            </div>
            <div class="role-box">
                <strong style="color: #059669; font-size: 1rem;"><i class="fas fa-chalkboard-teacher me-2"></i>Faculty</strong>
                <div style="font-size: 0.85rem; color: #475569; margin-top: 8px;">
                    Username: <code>dr.bilal</code> or <code>faculty</code><br>
                    Email: <code>bilal.umar@usms.edu</code><br>
                    Scope: Course roster, mark attendance, enter examination marks.
                </div>
            </div>
            <div class="role-box">
                <strong style="color: #7c3aed; font-size: 1rem;"><i class="fas fa-user-graduate me-2"></i>Student</strong>
                <div style="font-size: 0.85rem; color: #475569; margin-top: 8px;">
                    Username: <code>student</code> or <code>mahnoor</code><br>
                    Email: <code>mahnoor@student.usms.edu</code><br>
                    Scope: Personal profile, registered courses, attendance %, transcript.
                </div>
            </div>
        </div>

        <div style="margin-top: 24px; text-align: center;">
            <a href="<?= base_url('login.php') ?>" class="btn btn-primary" style="padding: 10px 24px;">
                Proceed to Login Page &rarr;
            </a>
        </div>
    </div>
</div>

<footer style="background: #0e2439; color: #94a3b8; text-align: center; padding: 24px; font-size: 0.85rem;">
    University Student Management System &bull; SRS Group 2 Project (Course Instructor: Mr. Bilal Umar)
</footer>

</body>
</html>
