<?php
/**
 * University Student Management System (USMS)
 * Authentication & RBAC Guard
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

/**
 * Check if a user is authenticated
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user details
 */
function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id'   => $_SESSION['user_id'] ?? null,
        'username'  => $_SESSION['username'] ?? '',
        'email'     => $_SESSION['email'] ?? '',
        'role'      => $_SESSION['role'] ?? '',
        'display_name' => $_SESSION['display_name'] ?? ($_SESSION['username'] ?? 'User'),
        'profile_id' => $_SESSION['profile_id'] ?? null, // student_id or faculty_id
        'department_name' => $_SESSION['department_name'] ?? ''
    ];
}

/**
 * Get current user role
 */
function current_user_role() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user ID
 */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Require user to be authenticated, redirect to login if not
 */
function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access this portal section.');
        redirect(base_url('login.php'));
    }
}

/**
 * Require specific role or array of roles
 * @param string|array $allowed_roles
 */
function require_role($allowed_roles) {
    require_login();

    if (is_string($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }

    $current_role = current_user_role();
    if (!in_array($current_role, $allowed_roles, true)) {
        set_flash('error', 'Access denied: You do not have permission to view that module.');
        redirect(get_role_dashboard_url($current_role));
    }
}

/**
 * Get dashboard URL corresponding to user role
 */
function get_role_dashboard_url($role) {
    switch ($role) {
        case 'admin':
            return base_url('admin/dashboard.php');
        case 'faculty':
            return base_url('faculty/dashboard.php');
        case 'student':
            return base_url('student/dashboard.php');
        default:
            return base_url('login.php');
    }
}
