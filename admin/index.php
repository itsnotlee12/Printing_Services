<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect to dashboard if already logged in
if (isset($_SESSION['admin_id']) || (isset($_SESSION['role']) && $_SESSION['role'] === 'admin')) {
    header("Location: dashboard.php");
    exit();
} else {
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit();
}
?>