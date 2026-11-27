<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';

// Get user information
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch();
} catch(PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Get cart items
try {
    $stmt = $pdo->prepare("
        SELECT c.cart_id, ci.*, p.product_name, p.image_path 
        FROM cart c
        JOIN cart_items ci ON c.cart_id = ci.cart_id
        JOIN products p ON ci.product_id = p.product_id
        WHERE c.user_id = :user_id
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $cart_items = $stmt->fetchAll();
    
    // Calculate total
    $total = 0;
    foreach ($cart_items as $item) {
        $total += $item['unit_price'] * $item['quantity'];
    }
    
    // If cart is empty, redirect to cart page
    if (count($cart_items) == 0) {
        header("Location: cart.php");
        exit();
    }
} catch(PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Generate available pickup dates (next 14 days, excluding Sundays)
$pickup_dates = [];
$current_date = new DateTime();
$current_date->modify('+1 day'); // Start from tomorrow

$count = 0;
while ($count < 14) {
    $day_of_week = (int)$current_date->format('w');
    
    // Skip Sundays (0) and optionally other days
    if ($day_of_week != 0) {
        $pickup_dates[] = [
            'value' => $current_date->format('Y-m-d'),
            'display' => $current_date->format('l, F j, Y'),
            'short' => $current_date->format('M j')
        ];
        $count++;
    }
    
    $current_date->modify('+1 day');
}

// Available pickup times
$pickup_times = [
    '09:00' => '9:00 AM',
    '10:00' => '10:00 AM',
    '11:00' => '11:00 AM',
    '13:00' => '1:00 PM',
    '14:00' => '2:00 PM',
    '15:00' => '3:00 PM',
    '16:00' => '4:00 PM',
    '17:00' => '5:00 PM'
];

// Process checkout form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $pickup_date = $_POST['pickup_date'];
    $pickup_time = $_POST['pickup_time'];
    $special_instructions = trim($_POST['special_instructions']);
    
    // Validate inputs
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($pickup_date) || empty($pickup_time)) {
        $error = "Please fill all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif (strtotime($pickup_date) < strtotime(date('Y-m-d'))) {
        $error = "Pickup date cannot be in the past";
    } elseif (strtotime($pickup_date . ' ' . $pickup_time) <= time()) {
        $error = "Pickup date and time must be in the future";
    } else {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Update user information if changed
            if ($first_name != $user['first_name'] || $last_name != $user['last_name'] || 
                $email != $user['email'] || $phone != $user['phone']) {
                
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET first_name = :first_name, last_name = :last_name, 
                        email = :email, phone = :phone 
                    WHERE user_id = :id
                ");
                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
            }
            
            // Create pickup datetime
            $pickup_datetime = $pickup_date . ' ' . $pickup_time;
            
            // Create new order - Fixed for MySQL compatibility
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, total_amount, order_status, payment_status, special_instructions, pickup_datetime) 
                VALUES (:user_id, :total, 'pending', 'pending', :instructions, :pickup_datetime)
            ");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':total', $total);
            $stmt->bindParam(':instructions', $special_instructions);
            $stmt->bindParam(':pickup_datetime', $pickup_datetime);
            $stmt->execute();
            $order_id = $pdo->lastInsertId(); // Use lastInsertId() for MySQL
            
            // Create order items
            foreach ($cart_items as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, unit_price, customizations) 
                    VALUES (:order_id, :product_id, :quantity, :unit_price, :customizations)
                ");
                $stmt->bindParam(':order_id', $order_id);
                $stmt->bindParam(':product_id', $item['product_id']);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->bindParam(':unit_price', $item['unit_price']);
                $stmt->bindParam(':customizations', $item['customizations']);
                $stmt->execute();
            }
            
            // Create payment record for cash payment
            $stmt = $pdo->prepare("
                INSERT INTO payment (order_id, user_id, payment_method, amount, status) 
                VALUES (:order_id, :user_id, 'cash', :amount, 'pending')
            ");
            $stmt->bindParam(':order_id', $order_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':amount', $total);
            $stmt->execute();
            
            // Clear cart
            $stmt = $pdo->prepare("DELETE FROM cart_items WHERE cart_id IN (SELECT cart_id FROM cart WHERE user_id = :user_id)");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            // Commit transaction
            $pdo->commit();
            
            // Redirect to order confirmation page
            header("Location: order_confirmation.php?id=$order_id");
            exit();
        } catch(PDOException $e) {
            // Rollback transaction on error
            $pdo->rollBack();
            $error = "Error processing order: " . $e->getMessage();
        }
    }
}
?>

<div class="container">
    <h1>Checkout</h1>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div style="display: flex; flex-wrap: wrap; gap: 2rem; margin: 2rem 0; margin-bottom: 40px;">
        <!-- Checkout Form -->
        <div style="flex: 2; min-width: 300px;">
            <div style="background: var(--bg-primary); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); border: 1px solid var(--border-color);">
                <h3 style="color: var(--primary-color); margin-bottom: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 0.5rem;">
                    <i class="fas fa-user-circle"></i> Contact Information
                </h3>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="checkout-form">
                    <div style="display: flex; flex-wrap: wrap; gap: 15px;">
                        <div style="flex: 1; min-width: 200px;">
                            <div class="form-group">
                                <label for="first_name">
                                    <i class="fas fa-user"></i> First Name *
                                </label>
                                <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                        </div>
                        
                        <div style="flex: 1; min-width: 200px;">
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
                            <i class="fas fa-phone"></i> Phone Number *
                        </label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required placeholder="+63 912 345 6789">
                    </div>
                    
                    <h3 style="margin-top: 2rem; color: var(--primary-color); margin-bottom: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 0.5rem;">
                        <i class="fas fa-calendar-check"></i> Pickup Schedule
                    </h3>
                    
                    <div style="background: var(--bg-tertiary); padding: 1.5rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; border-left: 4px solid var(--accent-color);">
                        <h4 style="margin-top: 0; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-store"></i> Pickup Location:
                        </h4>
                        <div style="margin-left: 1.5rem;">
                            <p style="margin: 5px 0; font-weight: bold;">Main Store</p>
                            <p style="margin: 5px 0;">123 Business Street</p>
                            <p style="margin: 5px 0;">Cebu City, Central Visayas 6000</p>
                            <p style="margin: 5px 0;"><i class="fas fa-phone"></i> Phone: (032) 123-4567</p>
                            <small style="color: var(--text-secondary);">
                                <i class="fas fa-clock"></i> Store Hours: Monday-Saturday 9:00 AM - 6:00 PM (Closed Sundays)
                            </small>
                        </div>
                    </div>
                    
                    <div style="display: flex; flex-wrap: wrap; gap: 15px;">
                        <div style="flex: 1; min-width: 200px;">
                            <div class="form-group">
                                <label for="pickup_date">
                                    <i class="fas fa-calendar-alt"></i> Pickup Date *
                                </label>
                                <select id="pickup_date" name="pickup_date" class="form-control" required>
                                    <option value="">Select pickup date</option>
                                    <?php foreach ($pickup_dates as $date): ?>
                                        <option value="<?php echo $date['value']; ?>"><?php echo $date['display']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div style="flex: 1; min-width: 200px;">
                            <div class="form-group">
                                <label for="pickup_time">
                                    <i class="fas fa-clock"></i> Pickup Time *
                                </label>
                                <select id="pickup_time" name="pickup_time" class="form-control" required>
                                    <option value="">Select pickup time</option>
                                    <?php foreach ($pickup_times as $value => $display): ?>
                                        <option value="<?php echo $value; ?>"><?php echo $display; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <h3 style="margin-top: 2rem; color: var(--primary-color); margin-bottom: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 0.5rem;">
                        <i class="fas fa-credit-card"></i> Payment Method
                    </h3>
                    
                    <div style="background: #e8f5e8; padding: 1.5rem; border-radius: var(--radius-md); border-left: 4px solid #28a745;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input type="radio" id="cash_payment" name="payment_method" value="cash" checked disabled>
                            <label for="cash_payment" style="font-weight: bold; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-money-bill-wave"></i> Cash Payment (Pay on Pickup)
                            </label>
                        </div>
                        <p style="margin: 10px 0 0 25px; color: var(--text-secondary); font-size: 14px;">
                            <i class="fas fa-info-circle"></i> Payment will be collected when you pick up your order. Please bring the exact amount or change will be provided.
                        </p>
                    </div>
                    
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <label for="special_instructions">
                            <i class="fas fa-sticky-note"></i> Special Instructions (Optional)
                        </label>
                        <textarea id="special_instructions" name="special_instructions" class="form-control" rows="3" placeholder="Any special requests or notes for your order..."></textarea>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Order Summary -->
        <div style="flex: 1; min-width: 300px;">
            <div style="background: var(--bg-primary); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); position: sticky; top: 20px; border: 1px solid var(--border-color);">
                <h3 style="color: var(--primary-color); margin-bottom: 1.5rem; border-bottom: 2px solid var(--primary-color); padding-bottom: 0.5rem;">
                    <i class="fas fa-receipt"></i> Order Summary
                </h3>
                
                <div style="max-height: 300px; overflow-y: auto; margin: 15px 0;">
                    <?php foreach ($cart_items as $item): ?>
                        <div style="display: flex; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid var(--border-light);">
                            <div style="width: 60px; height: 60px; margin-right: 10px;">
                                <img src="<?php echo $item['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" alt="<?php echo $item['product_name']; ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: var(--radius-sm);">
                            </div>
                            <div>
                                <h4 style="margin: 0; font-size: 16px;"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                <p style="margin: 5px 0; color: var(--text-secondary); font-size: 14px;">Qty: <?php echo $item['quantity']; ?></p>
                                <p style="margin: 0; font-weight: bold; color: var(--primary-color);">₱<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="border-top: 2px solid var(--border-color); padding-top: 15px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                        <span>Subtotal:</span>
                        <span>₱<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px; color: #28a745;">
                        <span><i class="fas fa-truck"></i> Pickup Fee:</span>
                        <span>FREE</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 20px; font-weight: bold; margin-top: 15px; border-top: 1px solid var(--border-color); padding-top: 15px; color: var(--primary-color);">
                        <span>Total:</span>
                        <span>₱<?php echo number_format($total, 2); ?></span>
                    </div>
                </div>
                
                <button type="submit" form="checkout-form" class="btn" style="width: 100%; margin-top: 20px; font-size: 16px; padding: 12px; background: #28a745; border-color: #28a745;">
                    <i class="fas fa-check-circle"></i> Confirm Order
                </button>
                
                <div style="margin-top: 20px; text-align: center;">
                    <a href="cart.php" style="color: var(--text-secondary); text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                        <i class="fas fa-arrow-left"></i> Return to Cart
                    </a>
                </div>
                
                <div style="margin-top: 20px; font-size: 12px; color: var(--text-secondary); text-align: center; padding: 10px; background: var(--bg-tertiary); border-radius: var(--radius-sm);">
                    <p style="margin: 0;"><i class="fas fa-shield-alt"></i> By placing this order, you agree to our terms and conditions.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>