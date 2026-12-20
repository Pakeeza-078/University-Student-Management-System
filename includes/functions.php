<?php
/**
 * University Student Management System (USMS)
 * Core Helper Functions & Utilities
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize string for safe HTML rendering (XSS Protection)
 */
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate application base URL dynamically
 */
function base_url($path = '') {
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    // Detect base folder if in subfolder (e.g. /university-student-management/)
    $base = '';
    $pos = strpos($scriptName, '/university-student-management');
    if ($pos !== false) {
        $base = '/university-student-management';
    }
    
    $path = ltrim($path, '/');
    return ($base ? $base . '/' : '/') . $path;
}

/**
 * Safe redirect helper
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * CSRF Token Generation
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render CSRF hidden input field
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify CSRF Token
 */
function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            die("Security Error: CSRF token verification failed.");
        }
    }
}

/**
 * Flash messages helper
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function render_flash() {
    $flash = get_flash();
    if (!$flash) return '';

    $typeClass = 'alert-' . ($flash['type'] === 'error' ? 'danger' : $flash['type']);
    $icon = 'fa-info-circle';
    if ($flash['type'] === 'success') $icon = 'fa-check-circle';
    if ($flash['type'] === 'error') $icon = 'fa-exclamation-circle';
    if ($flash['type'] === 'warning') $icon = 'fa-exclamation-triangle';

    return '
    <div class="alert ' . e($typeClass) . ' alert-dismissible fade show" role="alert">
        <i class="fas ' . $icon . ' me-2"></i> ' . e($flash['message']) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
}

/**
 * Official Academic Grading Formula
 * Calculates Letter Grade and Grade Point (GPA scale 0.00 - 4.00) based on percentage
 */
function calculate_grade($percentage) {
    $p = round((float)$percentage, 2);

    if ($p >= 85.00) {
        return ['grade' => 'A', 'gpa' => 4.00, 'label' => 'Outstanding', 'badge' => 'badge-success'];
    } elseif ($p >= 80.00) {
        return ['grade' => 'A-', 'gpa' => 3.70, 'label' => 'Excellent', 'badge' => 'badge-success'];
    } elseif ($p >= 75.00) {
        return ['grade' => 'B+', 'gpa' => 3.30, 'label' => 'Very Good', 'badge' => 'badge-info'];
    } elseif ($p >= 70.00) {
        return ['grade' => 'B', 'gpa' => 3.00, 'label' => 'Good', 'badge' => 'badge-info'];
    } elseif ($p >= 65.00) {
        return ['grade' => 'B-', 'gpa' => 2.70, 'label' => 'Above Average', 'badge' => 'badge-primary'];
    } elseif ($p >= 61.00) {
        return ['grade' => 'C+', 'gpa' => 2.30, 'label' => 'Average', 'badge' => 'badge-warning'];
    } elseif ($p >= 58.00) {
        return ['grade' => 'C', 'gpa' => 2.00, 'label' => 'Satisfactory', 'badge' => 'badge-warning'];
    } elseif ($p >= 55.00) {
        return ['grade' => 'C-', 'gpa' => 1.70, 'label' => 'Pass', 'badge' => 'badge-warning'];
    } elseif ($p >= 50.00) {
        return ['grade' => 'D', 'gpa' => 1.00, 'label' => 'Marginal', 'badge' => 'badge-secondary'];
    } else {
        return ['grade' => 'F', 'gpa' => 0.00, 'label' => 'Fail', 'badge' => 'badge-danger'];
    }
}

/**
 * Format date for university display
 */
function format_date($dateStr, $format = 'M d, Y') {
    if (empty($dateStr)) return 'N/A';
    $time = strtotime($dateStr);
    return $time ? date($format, $time) : 'N/A';
}

/**
 * Attendance status badge HTML
 */
function get_attendance_badge($status) {
    switch ($status) {
        case 'Present':
            return '<span class="status-badge badge-present"><i class="fas fa-check me-1"></i>Present</span>';
        case 'Absent':
            return '<span class="status-badge badge-absent"><i class="fas fa-times me-1"></i>Absent</span>';
        case 'Late':
            return '<span class="status-badge badge-late"><i class="fas fa-clock me-1"></i>Late</span>';
        case 'Excused':
            return '<span class="status-badge badge-excused"><i class="fas fa-info-circle me-1"></i>Excused</span>';
        default:
            return '<span class="status-badge">' . e($status) . '</span>';
    }
}

/**
 * Grade status badge HTML
 */
function get_grade_badge($grade) {
    $class = 'badge-danger';
    if (in_array($grade, ['A', 'A-'])) $class = 'badge-present';
    elseif (in_array($grade, ['B+', 'B', 'B-'])) $class = 'badge-info';
    elseif (in_array($grade, ['C+', 'C', 'C-'])) $class = 'badge-warning';
    elseif ($grade === 'D') $class = 'badge-secondary';

    return '<span class="status-badge ' . $class . ' font-weight-bold">' . e($grade) . '</span>';
}
