<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printing Services System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Add Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Add favicon -->
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">
</head>
<body>
    <header>
        <div class="container">
            <a href="index.php" class="logo">
                <h1>
                    <span class="printing">Printing</span>
                    <span class="services">SERVICES</span>
                </h1>
            </a>
            
            <button class="mobile-menu-btn" id="mobile-menu-toggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <nav id="main-nav">
                <ul>
                    <li><a href="index.php" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="current"' : ''; ?>>
                        <i class="fas fa-home"></i> Home
                    </a></li>
                    <li><a href="products.php" <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'class="current"' : ''; ?>>
                        <i class="fas fa-print"></i> Products
                    </a></li>
                    <li><a href="contact.php" <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'class="current"' : ''; ?>>
                        <i class="fas fa-envelope"></i> Contact
                    </a></li>
                    <li><a href="cart.php" <?php echo basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'class="current"' : ''; ?>>
                        <i class="fas fa-shopping-cart"></i> Cart
                    </a></li>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="account.php" <?php echo basename($_SERVER['PHP_SELF']) == 'account.php' ? 'class="current"' : ''; ?>>
                            <i class="fas fa-user"></i> My Account
                        </a></li>
                        <li><a href="orders.php" <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'class="current"' : ''; ?>>
                            <i class="fas fa-file-invoice"></i> My Orders
                        </a></li>
                        <li><a href="logout.php" class="btn btn-secondary">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a></li>
                    <?php else: ?>
                        <li><a href="login.php" <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'class="current"' : ''; ?>>
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a></li>
                        <li><a href="register.php" class="btn">
                            <i class="fas fa-user-plus"></i> Register
                        </a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
    
    <main>
    
    <script>
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobile-menu-toggle');
            const mainNav = document.getElementById('main-nav');
            
            if (mobileMenuBtn && mainNav) {
                mobileMenuBtn.addEventListener('click', function() {
                    mainNav.classList.toggle('active');
                    mobileMenuBtn.innerHTML = mainNav.classList.contains('active') 
                        ? '<i class="fas fa-times"></i>' 
                        : '<i class="fas fa-bars"></i>';
                });
            }

            // Dynamic underline width for h2 elements
            const h2Elements = document.querySelectorAll('section h2');
            h2Elements.forEach(function(h2) {
                const textWidth = h2.scrollWidth;
                const afterElement = window.getComputedStyle(h2, '::after');
                h2.style.setProperty('--text-width', textWidth + 'px');
                h2.classList.add('dynamic-underline');
            });
        });
    </script>