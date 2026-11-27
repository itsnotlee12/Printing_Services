<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Include PHPMailer
require_once '../vendor/autoload.php'; // If installed via Composer
// OR if you downloaded PHPMailer manually:
// require_once '../phpmailer/src/PHPMailer.php';
// require_once '../phpmailer/src/SMTP.php';
// require_once '../phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if order ID is set
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Verify this order belongs to the user and get order details
try {
    $stmt = $pdo->prepare("
        SELECT o.*, u.first_name, u.last_name, u.email, u.phone 
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        WHERE o.order_id = :id AND o.user_id = :user_id
    ");
    $stmt->bindParam(':id', $order_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        header("Location: orders.php");
        exit();
    }
    
    $order = $stmt->fetch();
    
    // Get order items
    $stmt = $pdo->prepare("
        SELECT oi.*, p.product_name, p.image_path 
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_id = :order_id
    ");
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();
    $order_items = $stmt->fetchAll();
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit();
}

// Function to send order confirmation email using PHPMailer
function sendOrderConfirmationEmail($order, $order_items) {
    $mail = new PHPMailer(true);
    
    try {
        // Get email configuration from environment
        $emailConfig = getEmailConfig();
        
        // Validate required email settings
        if (empty($emailConfig['username']) || empty($emailConfig['password'])) {
            throw new Exception("Email configuration is incomplete. Please check your .env file.");
        }
        
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $emailConfig['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $emailConfig['username'];
        $mail->Password   = $emailConfig['password'];
        $mail->SMTPSecure = $emailConfig['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = intval($emailConfig['port']);
        
        // Set timeout to prevent hanging
        $mail->Timeout = 30;
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients - Validate email before sending
        if (!filter_var($order['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email address: " . $order['email']);
        }
        
        $mail->setFrom($emailConfig['from_email'], $emailConfig['from_name']);
        $mail->addAddress($order['email'], trim($order['first_name'] . ' ' . $order['last_name']));
        $mail->addReplyTo($emailConfig['reply_to'], $emailConfig['from_name']);
        
        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = "Order Confirmation - Order #" . $order['order_id'];
        
        // Format pickup date and time with proper timezone handling
        try {
            $pickup_datetime = new DateTime($order['pickup_datetime']);
            $pickup_datetime->setTimezone(new DateTimeZone(env('APP_TIMEZONE', 'Asia/Manila')));

            $pickup_date = $pickup_datetime->format('l, F j, Y');
            $pickup_time = $pickup_datetime->format('g:i A');
            $pickup_day = $pickup_datetime->format('l');
            $pickup_date_short = $pickup_datetime->format('M j');

            // Add relative date info
            $now = new DateTime();
            $now->setTimezone(new DateTimeZone(env('APP_TIMEZONE', 'Asia/Manila')));
            
            if ($pickup_datetime > $now) {
                $interval = $now->diff($pickup_datetime);
                $days_until = $interval->days;

                $relative_date = '';
                if ($days_until == 1) {
                    $relative_date = ' (Tomorrow)';
                } elseif ($days_until == 0) {
                    $relative_date = ' (Today)';
                } elseif ($days_until <= 7) {
                    $relative_date = " (In {$days_until} days)";
                }
            } else {
                $relative_date = ' (Past Date - Please Contact Us)';
            }
        } catch (Exception $e) {
            // Fallback if date parsing fails
            $pickup_date = 'Invalid Date';
            $pickup_time = 'Invalid Time';
            $relative_date = '';
            error_log("Date parsing error: " . $e->getMessage());
        }
        
        // Build order items HTML with proper validation
        $items_html = '';
        $calculated_total = 0;
        
        foreach ($order_items as $item) {
            // Validate item data
            $product_name = htmlspecialchars($item['product_name'] ?? 'Unknown Product');
            $quantity = intval($item['quantity'] ?? 0);
            $unit_price = floatval($item['unit_price'] ?? 0);
            $item_total = $unit_price * $quantity;
            $calculated_total += $item_total;
            
            $items_html .= "
                <tr>
                    <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . $product_name . "</td>
                    <td style='padding: 10px; border-bottom: 1px solid #ddd; text-align: center;'>" . $quantity . "</td>
                    <td style='padding: 10px; border-bottom: 1px solid #ddd; text-align: right;'>₱" . number_format($unit_price, 2) . "</td>
                    <td style='padding: 10px; border-bottom: 1px solid #ddd; text-align: right;'>₱" . number_format($item_total, 2) . "</td>
                </tr>";
        }
        
        // Validate total amount
        $order_total = floatval($order['total_amount'] ?? 0);
        if (abs($calculated_total - $order_total) > 0.01) {
            error_log("Warning: Order total mismatch. Calculated: {$calculated_total}, Stored: {$order_total}");
        }
        
        // Sanitize and validate order data
        $order_id_safe = htmlspecialchars($order['order_id'] ?? 'Unknown');
        $customer_name = htmlspecialchars(trim($order['first_name'] ?? '') . ' ' . trim($order['last_name'] ?? ''));
        $order_date = isset($order['order_date']) ? date('F j, Y g:i A', strtotime($order['order_date'])) : 'Unknown Date';
        $special_instructions = !empty($order['special_instructions']) ? htmlspecialchars($order['special_instructions']) : '';
        
        // Get store information from environment
        $store_name = env('STORE_NAME', 'Main Store');
        $store_address = env('STORE_ADDRESS', '123 Business Street');
        $store_city = env('STORE_CITY', 'Cebu City, Central Visayas 6000');
        $store_phone = env('STORE_PHONE', '(032) 123-4567');
        $store_email = env('STORE_EMAIL', 'info@yourstore.com');
        
        // Email HTML content
        $message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Order Confirmation</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f4f4f4;'>
            <div style='background: #ffffff; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1);'>
                <div style='background: linear-gradient(135deg, #28a745, #20c997); padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center;'>
                    <h1 style='color: white; margin: 0; font-size: 28px;'>Order Confirmed!</h1>
                    <p style='margin: 10px 0 0 0; font-size: 18px; color: #f8f9fa;'>Thank you for your order, " . $customer_name . "!</p>
                </div>
                
                <div style='background: white; padding: 20px; border: 1px solid #e9ecef; border-radius: 8px; margin-bottom: 20px;'>
                    <h2 style='color: #495057; border-bottom: 2px solid #28a745; padding-bottom: 10px; margin-top: 0;'>Order Details</h2>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr>
                            <td style='padding: 8px 0; font-weight: bold;'>Order Number:</td>
                            <td style='padding: 8px 0;'>#" . $order_id_safe . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; font-weight: bold;'>Order Date:</td>
                            <td style='padding: 8px 0;'>" . $order_date . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; font-weight: bold;'>Total Amount:</td>
                            <td style='padding: 8px 0; color: #28a745; font-weight: bold; font-size: 18px;'>₱" . number_format($order_total, 2) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; font-weight: bold;'>Payment Method:</td>
                            <td style='padding: 8px 0;'>Cash on Pickup</td>
                        </tr>
                    </table>
                </div>
                
                <div style='background: #e8f5e8; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745;'>
                    <h2 style='color: #155724; margin-top: 0; margin-bottom: 15px;'>📍 Pickup Information</h2>
                    <div style='background: #ffffff; padding: 15px; border-radius: 5px; margin-bottom: 15px;'>
                        <h3 style='margin-top: 0; color: #28a745; margin-bottom: 10px;'>Pickup Location:</h3>
                        <p style='margin: 5px 0; font-weight: bold;'>" . $store_name . "</p>
                        <p style='margin: 5px 0;'>" . $store_address . "</p>
                        <p style='margin: 5px 0;'>" . $store_city . "</p>
                        <p style='margin: 5px 0;'>📞 Phone: " . $store_phone . "</p>
                    </div>
                    <div style='background: #fff3cd; padding: 15px; border-radius: 5px; border-left: 4px solid #ffc107;'>
                        <h3 style='margin-top: 0; color: #856404; margin-bottom: 10px;'>📅 Scheduled Pickup:</h3>
                        <p style='margin: 5px 0; font-size: 18px; font-weight: bold; color: #856404;'>" . $pickup_date . $relative_date . "</p>
                        <p style='margin: 5px 0; font-size: 16px;'>🕐 Time: " . $pickup_time . "</p>
                        <p style='margin: 10px 0 0 0; font-size: 14px; color: #856404;'>
                            Please arrive within 15 minutes of your scheduled time
                        </p>
                    </div>
                </div>
                
                <div style='background: white; padding: 20px; border: 1px solid #e9ecef; border-radius: 8px; margin-bottom: 20px;'>
                    <h2 style='color: #495057; border-bottom: 2px solid #28a745; padding-bottom: 10px; margin-top: 0;'>📋 Order Summary</h2>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <thead>
                            <tr style='background: #f8f9fa;'>
                                <th style='padding: 12px 8px; text-align: left; border-bottom: 2px solid #dee2e6;'>Product</th>
                                <th style='padding: 12px 8px; text-align: center; border-bottom: 2px solid #dee2e6;'>Qty</th>
                                <th style='padding: 12px 8px; text-align: right; border-bottom: 2px solid #dee2e6;'>Price</th>
                                <th style='padding: 12px 8px; text-align: right; border-bottom: 2px solid #dee2e6;'>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            " . $items_html . "
                        </tbody>
                        <tfoot>
                            <tr style='background: #f8f9fa;'>
                                <td colspan='3' style='padding: 15px 8px; text-align: right; font-weight: bold; border-top: 2px solid #28a745;'>Total Amount:</td>
                                <td style='padding: 15px 8px; text-align: right; font-weight: bold; font-size: 18px; border-top: 2px solid #28a745; color: #28a745;'>₱" . number_format($order_total, 2) . "</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                " . (!empty($special_instructions) ? "
                <div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #ffc107;'>
                    <h2 style='color: #856404; margin-top: 0;'>📝 Special Instructions</h2>
                    <p style='margin: 0; font-style: italic; color: #856404;'>" . $special_instructions . "</p>
                </div>
                " : "") . "
                
                <div style='background: #d1ecf1; padding: 20px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #17a2b8;'>
                    <h3 style='margin-top: 0; color: #0c5460;'>⚠️ Important Reminders:</h3>
                    <ul style='margin: 10px 0; padding-left: 20px; color: #0c5460;'>
                        <li>Please bring this email confirmation or mention Order #" . $order_id_safe . " when you arrive</li>
                        <li>Payment will be collected upon pickup (Cash only)</li>
                        <li>Store hours: Monday-Saturday 9:00 AM - 6:00 PM (Closed Sundays)</li>
                        <li>If you need to reschedule, please call us at " . $store_phone . "</li>
                        <li>Please arrive within 15 minutes of your scheduled pickup time</li>
                    </ul>
                </div>
                
                <div style='text-align: center; margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;'>
                    <p style='margin: 0; color: #28a745; font-size: 18px; font-weight: bold;'>Thank you for choosing us!</p>
                    <p style='margin: 10px 0 0 0; font-size: 14px; color: #6c757d;'>
                        If you have any questions, please contact us at:<br>
                        📞 " . $store_phone . " | 📧 " . $store_email . "
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->Body = $message;
        
        // Add text version for better compatibility
        $text_message = "Order Confirmation - Order #" . $order_id_safe . "\n\n";
        $text_message .= "Thank you for your order, " . $customer_name . "!\n\n";
        $text_message .= "Order Details:\n";
        $text_message .= "Order Number: #" . $order_id_safe . "\n";
        $text_message .= "Order Date: " . $order_date . "\n";
        $text_message .= "Total Amount: ₱" . number_format($order_total, 2) . "\n";
        $text_message .= "Payment Method: Cash on Pickup\n\n";
        $text_message .= "Pickup Information:\n";
        $text_message .= "Location: " . $store_name . ", " . $store_address . ", " . $store_city . "\n";
        $text_message .= "Date: " . $pickup_date . $relative_date . "\n";
        $text_message .= "Time: " . $pickup_time . "\n";
        $text_message .= "Phone: " . $store_phone . "\n\n";
        $text_message .= "Thank you for choosing us!";
        
        $mail->AltBody = $text_message;
        
        // Send the email
        if ($mail->send()) {
            return true;
        } else {
            error_log("PHPMailer send failed: " . $mail->ErrorInfo);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("PHPMailer Exception: " . $e->getMessage());
        return false;
    }
}

// Send confirmation email
$email_sent = false;
try {
    $email_sent = sendOrderConfirmationEmail($order, $order_items);
} catch (Exception $e) {
    error_log("Failed to send order confirmation email: " . $e->getMessage());
}

// Format pickup date and time for display with timezone and relative info
$pickup_datetime = new DateTime($order['pickup_datetime']);
$pickup_datetime->setTimezone(new DateTimeZone('Asia/Manila'));

$pickup_date = $pickup_datetime->format('l, F j, Y');
$pickup_time = $pickup_datetime->format('g:i A');
$pickup_day = $pickup_datetime->format('l');

// Calculate relative date
$now = new DateTime();
$now->setTimezone(new DateTimeZone('Asia/Manila'));
$interval = $now->diff($pickup_datetime);
$days_until = $interval->days;

$relative_info = '';
$urgency_class = '';
if ($days_until == 0) {
    $relative_info = ' (Today!)';
    $urgency_class = 'style="color: #dc3545; font-weight: bold;"';
} elseif ($days_until == 1) {
    $relative_info = ' (Tomorrow)';
    $urgency_class = 'style="color: #fd7e14; font-weight: bold;"';
} elseif ($days_until <= 3) {
    $relative_info = " (In {$days_until} days)";
    $urgency_class = 'style="color: #ffc107; font-weight: bold;"';
} elseif ($days_until <= 7) {
    $relative_info = " (In {$days_until} days)";
}
?>

<div class="container">
    <div style="background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin: 40px auto; max-width: 800px;">
        <!-- Success Header -->
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="color: #28a745; margin-bottom: 20px;">
                <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <h1 style="color: #28a745; margin-bottom: 10px;">Order Confirmed!</h1>
            <p style="font-size: 18px; color: #495057;">Thank you, <?php echo htmlspecialchars($order['first_name']); ?>! Your order has been successfully placed.</p>
            <p style="font-size: 16px; color: #6c757d;">Order Number: <strong>#<?php echo $order['order_id']; ?></strong></p>
        </div>
        
        <!-- Email Confirmation Status -->
        <div style="background: <?php echo $email_sent ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $email_sent ? '#155724' : '#721c24'; ?>; padding: 15px; border-radius: 5px; margin-bottom: 30px; border-left: 4px solid <?php echo $email_sent ? '#28a745' : '#dc3545'; ?>;">
            <?php if ($email_sent): ?>
                <strong>✓ Email Confirmation Sent!</strong>
                <p style="margin: 5px 0 0 0;">We've sent a detailed confirmation email to <strong><?php echo htmlspecialchars($order['email']); ?></strong></p>
            <?php else: ?>
                <strong>⚠ Email Notification Issue</strong>
                <p style="margin: 5px 0 0 0;">We couldn't send the confirmation email, but your order is confirmed. Please save this page for your records.</p>
            <?php endif; ?>
        </div>
        
        <!-- Pickup Information -->
        <div style="background: #e8f5e8; padding: 20px; border-radius: 8px; margin-bottom: 30px; border-left: 4px solid #28a745;">
            <h2 style="color: #155724; margin-top: 0;">📍 Pickup Information</h2>
            <div style="display: flex; flex-wrap: wrap; gap: 20px;">
                <div style="flex: 1; min-width: 250px;">
                    <h3 style="color: #28a745; margin-bottom: 10px;">Location:</h3>
                    <p style="margin: 5px 0; font-weight: bold;">Main Store</p>
                    <p style="margin: 5px 0;">123 Business Street</p>
                    <p style="margin: 5px 0;">Cebu City, Central Visayas 6000</p>
                    <p style="margin: 5px 0;">📞 Phone: (032) 123-4567</p>
                </div>
                <div style="flex: 1; min-width: 250px;">
                    <h3 style="color: #28a745; margin-bottom: 10px;">Scheduled Pickup:</h3>
                    <p style="margin: 5px 0; font-size: 18px; font-weight: bold;"><?php echo $pickup_date; ?><span <?php echo $urgency_class; ?>><?php echo $relative_info; ?></span></p>
                    <p style="margin: 5px 0; font-size: 16px;">🕐 Time: <?php echo $pickup_time; ?></p>
                    <p style="margin: 10px 0 0 0; font-size: 14px; color: #6c757d;">Store Hours: Monday-Saturday 9:00 AM - 6:00 PM</p>
                </div>
            </div>
        </div>
        
        <!-- Order Summary -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
            <h2 style="color: #495057; margin-top: 0; border-bottom: 2px solid #28a745; padding-bottom: 10px;">📋 Order Summary</h2>
            
            <div style="margin-bottom: 20px;">
                <?php foreach ($order_items as $item): ?>
                    <div style="display: flex; align-items: center; padding: 15px; background: white; border-radius: 5px; margin-bottom: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="width: 60px; height: 60px; margin-right: 15px;">
                            <img src="<?php echo $item['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;">
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin: 0 0 5px 0; font-size: 16px;"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <p style="margin: 0; color: #6c757d;">Quantity: <?php echo $item['quantity']; ?> × ₱<?php echo number_format($item['unit_price'], 2); ?></p>
                        </div>
                        <div style="text-align: right;">
                            <p style="margin: 0; font-weight: bold; font-size: 16px;">₱<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div style="border-top: 2px solid #dee2e6; padding-top: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 20px; font-weight: bold;">Total Amount:</span>
                    <span style="font-size: 24px; font-weight: bold; color: #28a745;">₱<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <p style="margin: 10px 0 0 0; color: #6c757d; text-align: right;">Payment: Cash on Pickup</p>
            </div>
        </div>
        
        <?php if (!empty($order['special_instructions'])): ?>
        <!-- Special Instructions -->
        <div style="background: #fff3cd; padding: 20px; border-radius: 8px; margin-bottom: 30px; border-left: 4px solid #ffc107;">
            <h3 style="color: #856404; margin-top: 0;">📝 Special Instructions</h3>
            <p style="margin: 0; font-style: italic;"><?php echo htmlspecialchars($order['special_instructions']); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Important Reminders -->
        <div style="background: #d1ecf1; padding: 20px; border-radius: 8px; margin-bottom: 30px; border-left: 4px solid #17a2b8;">
            <h3 style="color: #0c5460; margin-top: 0;">⚠️ Important Reminders</h3>
            <ul style="margin: 10px 0; padding-left: 20px; color: #0c5460;">
                <li>Please bring this confirmation or mention Order #<?php echo $order['order_id']; ?> when you arrive</li>
                <li>Payment will be collected upon pickup (Cash only)</li>
                <li>If you need to reschedule, please call us at (032) 123-4567</li>
                <li>Please arrive within 15 minutes of your scheduled time</li>
            </ul>
        </div>
        
        <!-- Action Buttons -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="orders.php" class="btn" style="background: #007cba; color: white; text-decoration: none; padding: 12px 24px; border-radius: 5px; margin: 0 10px; display: inline-block;">
                View My Orders
            </a>
            <a href="products.php" class="btn" style="background: #28a745; color: white; text-decoration: none; padding: 12px 24px; border-radius: 5px; margin: 0 10px; display: inline-block;">
                Continue Shopping
            </a>
        </div>
        
        <!-- Print Button -->
        <div style="text-align: center; margin-top: 20px;">
            <button onclick="window.print()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">
                🖨️ Print This Page
            </button>
        </div>
        
        <!-- Contact Information -->
        <div style="text-align: center; margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
            <p style="margin: 0; color: #6c757d; font-size: 16px;">Thank you for choosing us!</p>
            <p style="margin: 10px 0 0 0; font-size: 14px; color: #6c757d;">
                Questions? Contact us at (032) 123-4567 or email info@yourstore.com
            </p>
        </div>
    </div>
</div>

<script>
// Add some JavaScript for better user experience
document.addEventListener('DOMContentLoaded', function() {
    // Auto-scroll to top
    window.scrollTo(0, 0);
    
    // Add print styles
    const printStyles = `
        <style media="print">
            .container { max-width: none !important; margin: 0 !important; }
            body { font-size: 12px !important; }
            button { display: none !important; }
            .btn { display: none !important; }
        </style>
    `;
    document.head.insertAdjacentHTML('beforeend', printStyles);
});
</script>

<?php include '../includes/footer.php'; ?>