<?php
/**
 * EduCanvas Central Redirection Portal
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user session already exists
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'faculty') {
        header("Location: faculty/dashboard.php");
        exit();
    } else {
        header("Location: student/dashboard.php");
        exit();
    }
} else {
    // Redirect guests to the login portal
    header("Location: auth/login.php");
    exit();
}
