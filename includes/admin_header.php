<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get current page for active menu highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printing Services Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <!-- Add Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Add favicon -->
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="logo">
                <h2>Admin Dashboard</h2>
            </div>
            <ul>
                <li <?php echo ($currentPage == 'dashboard.php') ? 'class="active"' : ''; ?>>
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li <?php echo ($currentPage == 'orders.php') ? 'class="active"' : ''; ?>>
                    <a href="orders.php">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </li>
                <li <?php echo ($currentPage == 'products.php') ? 'class="active"' : ''; ?>>
                    <a href="products.php">
                        <i class="fas fa-box-open"></i>
                        <span>Products</span>
                    </a>
                </li>
                <li <?php echo ($currentPage == 'print_jobs.php') ? 'class="active"' : ''; ?>>
                    <a href="print_jobs.php">
                        <i class="fas fa-print"></i>
                        <span>Print Jobs</span>
                    </a>
                </li>
                <li>
                    <a href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h2><?php echo ucfirst(str_replace('.php', '', $currentPage)); ?></h2>
                <div class="admin-user">
                    <span><i class="fas fa-user-circle"></i> Welcome, <?php echo $_SESSION['admin_name']; ?></span>
                </div>
            </div>