<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Get the directory name (client or admin)
$dir = basename(dirname($_SERVER['PHP_SELF']));

// Redirect based on directory
if ($dir == 'admin') {
    header("Location: login.php");
} else {
    header("Location: ../client/index.php");
}
exit();