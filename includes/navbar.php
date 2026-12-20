<?php
/**
 * Master Top Navbar Template
 */
$user = current_user();
?>
<header class="app-navbar no-print">
    <div class="nav-left">
        <button class="btn-toggle-sidebar" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div class="nav-breadcrumb">
            USMS Academic Portal &rsaquo; <strong><?= e($breadcrumb ?? 'Dashboard') ?></strong>
        </div>
    </div>
    <div class="nav-right">
        <span class="session-badge">
            <i class="fas fa-calendar-alt me-1"></i> Spring 2025 (Active)
        </span>
        <div class="user-dropdown">
            <div class="user-avatar">
                <?= strtoupper(substr($user['display_name'] ?? 'U', 0, 1)) ?>
            </div>
            <div style="font-size: 0.85rem; line-height: 1.2;">
                <div style="font-weight: 600; color: #0f172a;"><?= e($user['display_name'] ?? 'User') ?></div>
                <div style="color: #64748b; text-transform: capitalize; font-size: 0.75rem;"><?= e($user['role'] ?? '') ?></div>
            </div>
            <a href="<?= base_url('logout.php') ?>" class="btn btn-secondary btn-sm" title="Log Out" style="margin-left: 10px;">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</header>
<main class="app-main">
    <div class="page-container">
        <?= render_flash() ?>
