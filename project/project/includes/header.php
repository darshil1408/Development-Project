<?php
/**
 * EduCanvas Premium Shared Header & Sidebar
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security Check: Enforce authentication
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$userEmail = $_SESSION['user_email'];
$role = $_SESSION['role']; // 'faculty' or 'student'

// Helper to determine active class in sidebar
function isActive($pageName) {
    $currentFile = basename($_SERVER['PHP_SELF']);
    return ($currentFile === $pageName) ? 'active' : '';
}

// Get initials of user for avatar
$nameParts = explode(' ', $userName);
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en" data-role="<?= htmlspecialchars($role) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . " - EduCanvas" : "EduCanvas LMS" ?></title>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="../css/main.css">
    <?php if (isset($extraCss)): ?>
        <?php foreach ($extraCss as $cssPath): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($cssPath) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="sidebar-logo">
                    <!-- Premium Canvas Logo SVG -->
                    <svg viewBox="0 0 24 24">
                        <path d="M12 2L1 21h22L12 2zm0 3.99L19.53 19H4.47L12 5.99zM11 10h2v4h-2zm0 6h2v2h-2z"/>
                    </svg>
                </div>
                <span class="brand-text">EduCanvas</span>
            </div>
            
            <ul class="sidebar-menu">
                <?php if ($role === 'faculty'): ?>
                    <!-- Faculty Menu -->
                    <li class="menu-item <?= isActive('dashboard.php') ?>">
                        <a href="../faculty/dashboard.php">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="14" y="14" width="7" height="7"></rect>
                                <rect x="3" y="14" width="7" height="7"></rect>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="menu-item <?= isActive('gradebook.php') ?>">
                        <a href="../faculty/gradebook.php">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                            <span>Gradebook</span>
                        </a>
                    </li>
                <?php else: ?>
                    <!-- Student Menu -->
                    <li class="menu-item <?= isActive('dashboard.php') ?>">
                        <a href="../student/dashboard.php">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="14" y="14" width="7" height="7"></rect>
                                <rect x="3" y="14" width="7" height="7"></rect>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="menu-item <?= isActive('grades.php') ?>">
                        <a href="../student/grades.php">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 20h9"></path>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                            </svg>
                            <span>My Grades</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <!-- Universal Logout Link -->
                <li class="menu-item">
                    <a href="../auth/logout.php" style="color: var(--accent-danger);">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
            
            <!-- Sidebar User Profile Info Card -->
            <div class="sidebar-user">
                <div class="user-avatar"><?= $initials ?></div>
                <div class="user-info">
                    <div class="user-name" title="<?= htmlspecialchars($userName) ?>"><?= htmlspecialchars($userName) ?></div>
                    <div class="user-role"><?= htmlspecialchars($role) ?></div>
                </div>
            </div>
        </aside>
        
        <!-- Main Content Shell -->
        <div class="main-wrapper">
            <!-- Header bar -->
            <header class="main-header">
                <div class="page-title"><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : "LMS Hub" ?></div>
                <div class="header-actions">
                    <!-- Standard modern clock/date tracker -->
                    <span style="font-size: 0.9rem; color: var(--text-secondary); font-weight: 500;">
                        <?= date('l, M d') ?>
                    </span>
                </div>
            </header>
            
            <!-- Dynamic Content Area begins -->
            <main class="content-body">
