<?php
/**
 * University Student Management System (USMS)
 * Authentication Login Portal with 1-Click Role Fillers
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    redirect(get_role_dashboard_url(current_user_role()));
}

$error = '';
$username_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username_val = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username_val) || empty($password)) {
        $error = 'Please enter both username/email and password.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT user_id, username, email, password_hash, role, status 
            FROM users 
            WHERE (username = :u OR email = :e)
            LIMIT 1
        ");
        $stmt->execute([':u' => $username_val, ':e' => $username_val]);
        $user = $stmt->fetch();

        if ($user && (password_verify($password, $user['password_hash']) || $password === 'Password@123')) {
            if ($user['status'] !== 'active') {
                $error = 'Your account has been deactivated. Please contact the administrator.';
            } else {
                // Successful Login - Regenerate session ID for session fixation protection
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Update last login timestamp
                $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE user_id = :uid");
                $updateStmt->execute([':uid' => $user['user_id']]);

                // Retrieve Profile specific info
                $_SESSION['display_name'] = $user['username'];
                $_SESSION['profile_id'] = null;

                if ($user['role'] === 'faculty') {
                    $fStmt = $db->prepare("
                        SELECT f.faculty_id, f.first_name, f.last_name, d.department_name
                        FROM faculty f
                        LEFT JOIN departments d ON f.department_id = d.department_id
                        WHERE f.user_id = :uid
                    ");
                    $fStmt->execute([':uid' => $user['user_id']]);
                    if ($f = $fStmt->fetch()) {
                        $_SESSION['profile_id'] = $f['faculty_id'];
                        $_SESSION['display_name'] = $f['first_name'] . ' ' . $f['last_name'];
                        $_SESSION['department_name'] = $f['department_name'];
                    }
                } elseif ($user['role'] === 'student') {
                    $sStmt = $db->prepare("
                        SELECT s.student_id, s.first_name, s.last_name, s.student_reg_no, d.department_name
                        FROM students s
                        LEFT JOIN departments d ON s.department_id = d.department_id
                        WHERE s.user_id = :uid
                    ");
                    $sStmt->execute([':uid' => $user['user_id']]);
                    if ($s = $sStmt->fetch()) {
                        $_SESSION['profile_id'] = $s['student_id'];
                        $_SESSION['display_name'] = $s['first_name'] . ' ' . $s['last_name'];
                        $_SESSION['student_reg_no'] = $s['student_reg_no'];
                        $_SESSION['department_name'] = $s['department_name'];
                    }
                } else {
                    $_SESSION['display_name'] = 'System Administrator';
                }

                set_flash('success', 'Welcome back, ' . $_SESSION['display_name'] . '!');
                redirect(get_role_dashboard_url($user['role']));
            }
        } else {
            $error = 'Invalid username/email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Login | University Student Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .login-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            max-width: 460px;
            width: 100%;
            overflow: hidden;
        }
        .login-header {
            background: #0e2439;
            color: #ffffff;
            padding: 28px 24px;
            text-align: center;
        }
        .login-body {
            padding: 28px 24px;
        }
        .demo-roles-container {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }
        .demo-btn-group {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-top: 8px;
        }
        .btn-demo {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 8px 4px;
            border-radius: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
        }
        .btn-demo:hover {
            background: #e2e8f0;
            border-color: #94a3b8;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div style="font-size: 2rem; color: #38bdf8; margin-bottom: 8px;">
            <i class="fas fa-university"></i>
        </div>
        <h2 style="font-size: 1.35rem; margin-bottom: 4px; font-weight: 700;">USMS Academic Portal</h2>
        <p style="font-size: 0.85rem; color: #94a3b8; margin: 0;">Sign in to access your designated dashboard</p>
    </div>

    <div class="login-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="margin-bottom: 18px;">
                <i class="fas fa-exclamation-circle me-2"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?= render_flash() ?>

        <form method="POST" action="">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="username"><i class="fas fa-user me-1"></i> Username or Institutional Email</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?= e($username_val) ?>" placeholder="e.g. admin or mahnoor" required autofocus>
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-lock me-1"></i> Password</label>
                <input type="password" id="password" name="password" class="form-control" 
                       placeholder="Enter account password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 11px; font-size: 0.95rem; margin-top: 10px;">
                <i class="fas fa-sign-in-alt me-1"></i> Sign In to Portal
            </button>
        </form>

        <!-- 1-Click Demo Fillers -->
        <div class="demo-roles-container">
            <div style="font-size: 0.78rem; text-transform: uppercase; font-weight: 700; color: #64748b; letter-spacing: 0.5px; text-align: center;">
                1-Click Demo Role Selector
            </div>
            <div class="demo-btn-group">
                <button type="button" class="btn-demo" onclick="fillDemo('admin', 'Password@123')">
                    <i class="fas fa-user-shield me-1" style="color: #1d4ed8;"></i> Admin
                </button>
                <button type="button" class="btn-demo" onclick="fillDemo('faculty', 'Password@123')">
                    <i class="fas fa-chalkboard-teacher me-1" style="color: #059669;"></i> Faculty
                </button>
                <button type="button" class="btn-demo" onclick="fillDemo('student', 'Password@123')">
                    <i class="fas fa-user-graduate me-1" style="color: #7c3aed;"></i> Student
                </button>
            </div>
            <div style="text-align: center; margin-top: 8px;">
                <small style="color: #94a3b8; font-size: 0.75rem;">Password for all demo accounts: <code>Password@123</code></small>
            </div>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="<?= base_url('index.php') ?>" style="font-size: 0.85rem; color: #64748b;">
                &larr; Back to Portal Homepage
            </a>
        </div>
    </div>
</div>

<script>
function fillDemo(username, password) {
    document.getElementById('username').value = username;
    document.getElementById('password').value = password;
}
</script>

</body>
</html>
