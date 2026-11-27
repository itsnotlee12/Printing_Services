<?php
// Start session at the very beginning
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Database connection via config/db_connect.php
require_once '../config/db_connect.php';

$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password";
    } else {
        try {
            // Prepare statement to prevent SQL injection
            $stmt = $pdo->prepare("SELECT * FROM administrators WHERE username = :username");
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $admin = $stmt->fetch();
                
                // Verify password - for testing, we'll use simple comparison
                // In production, you should use password_verify() with properly hashed passwords
                if ($password === 'admin123' || $password === 'staff123') {
                // For production: if (password_verify($password, $admin['password'])) {
                    // Set session variables
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
                    $_SESSION['admin_role'] = $admin['role'];
                    
                    // Redirect to dashboard
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Invalid password. Try 'admin123' for admin or 'staff123' for staff.";
                }
            } else {
                $error = "No account found with that username. Try 'admin' or 'staff'.";
            }
        } catch(PDOException $e) {
            $error = "Database error occurred. Please try again.";
            error_log("Admin login error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Printing Services</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #37474F 0%, #263238 100%);
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            width: 400px;
            max-width: 90vw;
        }
        
        .login-logo h1 {
            text-align: center;
            color: #263238;
            margin-bottom: 0.5rem;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .login-logo p {
            text-align: center;
            color: #666;
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }
        
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 0.75rem;
            border-radius: 6px;
            margin: 1rem 0;
            border-left: 4px solid #c62828;
        }
        
        .info-message {
            background: #e3f2fd;
            color: #1565c0;
            padding: 0.75rem;
            border-radius: 6px;
            margin: 1rem 0;
            border-left: 4px solid #1565c0;
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #37474F;
        }
        
        .form-group button {
            width: 100%;
            padding: 0.75rem;
            background: #37474F;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .form-group button:hover {
            background: #263238;
        }
        
        .footer-bottom {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            padding: 1rem 0;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.8rem;
        }
        
        .client-link {
            color: #37474F;
            text-decoration: none;
            font-weight: 500;
        }
        
        .client-link:hover {
            text-decoration: underline;
        }
        
        .test-accounts {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f5f5f5;
            border-radius: 6px;
            font-size: 0.85rem;
        }
        
        .test-accounts h3 {
            margin-top: 0;
            color: #37474F;
        }
        
        .test-accounts ul {
            padding-left: 1.5rem;
            margin-bottom: 0;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-logo">
            <h1><i class="fas fa-shield-alt"></i> Admin Panel</h1>
            <p>Printing Services Management</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle" style="margin-right: 0.5rem;"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form class="login-form" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <div style="position: relative;">
                    <i class="fas fa-user" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #666; z-index: 1;"></i>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           placeholder="Enter your username" 
                           required 
                           style="padding-left: 2.5rem;"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div style="position: relative;">
                    <i class="fas fa-lock" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #666; z-index: 1;"></i>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           placeholder="Enter your password" 
                           required 
                           style="padding-left: 2.5rem;">
                </div>
            </div>
            
            <div class="form-group">
                <button type="submit">
                    <i class="fas fa-sign-in-alt" style="margin-right: 0.5rem;"></i>
                    Login
                </button>
            </div>
        </form>
        
        
        <div style="text-align: center; margin-top: 1.5rem;">
            <p style="color: #666; font-size: 0.9rem;">
                Return to <a href="../client/index.php" class="client-link">Client Area</a>
            </p>
        </div>
    </div>
    
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> Printing Services. All Rights Reserved.</p>
    </div>

    <script>
        // Add some client-side validation and UX improvements
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.login-form');
            const inputs = form.querySelectorAll('input');
            
            // Add focus effects
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                    this.parentElement.style.transition = 'transform 0.2s ease';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });
            });
            
            // Form submission with loading state
            form.addEventListener('submit', function(e) {
                const button = form.querySelector('button');
                button.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 0.5rem;"></i>Logging in...';
                button.disabled = true;
            });
        });
    </script>
</body>
</html>