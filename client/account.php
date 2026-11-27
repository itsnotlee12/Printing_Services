    <?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch();
} catch(PDOException $e) {
    $error = "Error fetching user data: " . $e->getMessage();
}

// Update account information
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_account'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validate inputs
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "First name, last name, and email are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        try {
            // Check if email exists and is not owned by current user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email AND user_id != :id");
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':id', $user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error = "Email already in use by another account";
            } else {
                // Update user information
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET first_name = :first_name, last_name = :last_name, email = :email, 
                        phone = :phone, address = :address 
                    WHERE user_id = :id
                ");
                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
                
                // Update session variable
                $_SESSION['user_email'] = $email;
                
                $message = "Account information updated successfully!";
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
                $user = $stmt->fetch();
            }
        } catch(PDOException $e) {
            $error = "Error updating account: " . $e->getMessage();
        }
    }
}

// Change password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All password fields are required";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long";
    } else {
        try {
            // Verify current password
            if (password_verify($current_password, $user['password'])) {
                // Hash new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update password
                $stmt = $pdo->prepare("UPDATE users SET password = :password WHERE user_id = :id");
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
                
                $message = "Password changed successfully!";
            } else {
                $error = "Current password is incorrect";
            }
        } catch(PDOException $e) {
            $error = "Error changing password: " . $e->getMessage();
        }
    }
}

// Get order stats
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders FROM orders WHERE user_id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $totalOrders = $stmt->fetch()['total_orders'];
    
    $stmt = $pdo->prepare("SELECT SUM(total_amount) as total_spent FROM orders WHERE user_id = :id AND payment_status = 'paid'");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $totalSpent = $stmt->fetch()['total_spent'] ?: 0;
} catch(PDOException $e) {
    $error = "Error fetching stats: " . $e->getMessage();
}
?>

<div class="container" style="margin-bottom: 40px;">
    <h1>My Account</h1>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <!-- Account Overview -->
    <div style="background: white; padding: 20px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); margin: 20px 0; border: 1px solid var(--border-color);">
        <h3 style="color: var(--primary-color); margin-bottom: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 0.5rem;">
            <i class="fas fa-chart-bar"></i> Account Overview
        </h3>
        
        <div style="display: flex; flex-wrap: wrap; margin-top: 15px; gap: 1rem;">
            <div style="flex: 1; min-width: 200px; padding: 1.5rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); text-align: center; background: var(--bg-secondary);">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 0.5rem;">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <p style="font-size: 2rem; font-weight: 700; margin: 0; color: var(--text-primary);"><?php echo $totalOrders; ?></p>
                <p style="margin: 0; color: var(--text-secondary);">Orders</p>
            </div>
            
            <div style="flex: 1; min-width: 200px; padding: 1.5rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); text-align: center; background: var(--bg-secondary);">
                <div style="font-size: 2.5rem; color: var(--accent-color); margin-bottom: 0.5rem;">
                    <i class="fas fa-peso-sign"></i>
                </div>
                <p style="font-size: 2rem; font-weight: 700; margin: 0; color: var(--text-primary);">₱<?php echo number_format($totalSpent, 2); ?></p>
                <p style="margin: 0; color: var(--text-secondary);">Total Spent</p>
            </div>
            
            <div style="flex: 1; min-width: 200px; padding: 1.5rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); text-align: center; background: var(--bg-secondary);">
                <div style="font-size: 2.5rem; color: var(--secondary-color); margin-bottom: 0.5rem;">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <p style="font-size: 1.5rem; font-weight: 700; margin: 0; color: var(--text-primary);"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></p>
                <p style="margin: 0; color: var(--text-secondary);">Member Since</p>
            </div>
        </div>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="orders.php" class="btn">
                <i class="fas fa-list"></i> View My Orders
            </a>
        </div>
    </div>
    
    <!-- Account Information -->
    <div style="background: white; padding: 20px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); margin: 20px 0; border: 1px solid var(--border-color);">
        <h3 style="color: var(--primary-color); margin-bottom: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 0.5rem;">
            <i class="fas fa-user-edit"></i> Account Information
        </h3>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div style="display: flex; flex-wrap: wrap; gap: 20px;">
                <div style="flex: 1; min-width: 300px;">
                    <div class="form-group">
                        <label for="first_name">
                            <i class="fas fa-user"></i> First Name *
                        </label>
                        <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                </div>
                
                <div style="flex: 1; min-width: 300px;">
                    <div class="form-group">
                        <label for="last_name">
                            <i class="fas fa-user"></i> Last Name *
                        </label>
                        <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="email">
                    <i class="fas fa-envelope"></i> Email *
                </label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="phone">
                    <i class="fas fa-phone"></i> Phone Number
                </label>
                <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>">
            </div>
            
            <div class="form-group">
                <label for="address">
                    <i class="fas fa-map-marker-alt"></i> Address
                </label>
                <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>
            
            <div class="form-group">
                <button type="submit" name="update_account" class="btn">
                    <i class="fas fa-save"></i> Update Information
                </button>
            </div>
        </form>
    </div>
    
    <!-- Change Password -->
    <div style="background: white; padding: 20px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); margin: 20px 0; border: 1px solid var(--border-color);">
        <h3 style="color: var(--primary-color); margin-bottom: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 0.5rem;">
            <i class="fas fa-lock"></i> Change Password
        </h3>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="current_password">
                    <i class="fas fa-key"></i> Current Password *
                </label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="new_password">
                    <i class="fas fa-lock"></i> New Password *
                </label>
                <input type="password" id="new_password" name="new_password" class="form-control" required>
                <small style="color: var(--text-secondary);">
                    <i class="fas fa-info-circle"></i> Must be at least 6 characters long
                </small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">
                    <i class="fas fa-lock"></i> Confirm New Password *
                </label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <button type="submit" name="change_password" class="btn">
                    <i class="fas fa-check"></i> Change Password
                </button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>