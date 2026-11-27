<?php
require_once '../config/db_connect.php';
include '../includes/admin_header.php';

$message = '';
$message_type = '';

// Check if viewing specific order
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $order_id = $_GET['id'];
    
    // Update order status if form submitted
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
        $new_status = $_POST['order_status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE orders SET order_status = :status WHERE order_id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $order_id);
            $stmt->execute();
            
            $message = "Order status updated successfully!";
            $message_type = 'success';
        } catch(PDOException $e) {
            $message = "Error updating order status. Please try again.";
            $message_type = 'error';
            error_log("Order status update error: " . $e->getMessage());
        }
    }
    
    // Update payment status if form submitted
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_payment'])) {
        $new_payment_status = $_POST['payment_status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = :payment_status WHERE order_id = :id");
            $stmt->bindParam(':payment_status', $new_payment_status);
            $stmt->bindParam(':id', $order_id);
            $stmt->execute();
            
            $message = "Payment status updated successfully!";
            $message_type = 'success';
        } catch(PDOException $e) {
            $message = "Error updating payment status. Please try again.";
            $message_type = 'error';
            error_log("Payment status update error: " . $e->getMessage());
        }
    }
    
    // Fetch order details
    try {
        $stmt = $pdo->prepare("
            SELECT o.*, u.username, u.email, u.phone, u.address, u.first_name, u.last_name
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            WHERE o.order_id = :id
        ");
        $stmt->bindParam(':id', $order_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $order = $stmt->fetch();
            
            // Fetch order items
            $stmt = $pdo->prepare("
                SELECT oi.*, p.product_name 
                FROM order_items oi
                JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = :id
            ");
            $stmt->bindParam(':id', $order_id);
            $stmt->execute();
            $orderItems = $stmt->fetchAll();
            
            // Fetch uploaded files
            $stmt = $pdo->prepare("
                SELECT f.* 
                FROM files f
                JOIN order_items oi ON f.order_item_id = oi.order_item_id
                WHERE oi.order_id = :id
            ");
            $stmt->bindParam(':id', $order_id);
            $stmt->execute();
            $files = $stmt->fetchAll();
        } else {
            header("Location: orders.php");
            exit();
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
    ?>
    
    <!-- Order Details View -->
    <div class="admin-header">
        <h2><i class="fas fa-receipt"></i> Order Details #<?php echo $order['order_id']; ?></h2>
        <div class="admin-user">
            <span>Customer: <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="admin-card" style="margin-bottom: 1rem;">
            <div class="<?php echo $message_type == 'success' ? 'success-message' : 'error-message'; ?>">
                <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="summary-cards">
        <div class="summary-card orders">
            <h3><i class="fas fa-calendar-alt"></i></h3>
            <p>Order Date</p>
            <small><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></small>
        </div>
        <div class="summary-card revenue">
            <h3>₱<?php echo number_format($order['total_amount'], 2); ?></h3>
            <p>Total Amount</p>
        </div>
        <div class="summary-card users">
            <h3><i class="fas fa-credit-card"></i></h3>
            <p>Payment Status</p>
            <small><?php echo ucfirst($order['payment_status']); ?></small>
        </div>
        <div class="summary-card jobs">
            <h3><?php echo count($orderItems); ?></h3>
            <p>Order Items</p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
        <!-- Order Information Card -->
        <div class="admin-card">
            <h3><i class="fas fa-info-circle"></i> Order Information</h3>
            <div class="admin-form">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $order_id; ?>" method="post">
                    <div class="form-group">
                        <label>Order Status</label>
                        <select name="order_status" class="form-control">
                            <option value="pending" <?php echo ($order['order_status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing" <?php echo ($order['order_status'] == 'processing') ? 'selected' : ''; ?>>Processing</option>
                            <option value="completed" <?php echo ($order['order_status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo ($order['order_status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        <button type="submit" name="update_status" class="admin-btn admin-btn-view" style="margin-top: 0.5rem; width: 100%;">
                            <i class="fas fa-clipboard-check"></i> Update Order Status
                        </button>
                    </div>
                </form>
                
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $order_id; ?>" method="post">
                    <div class="form-group">
                        <label>Payment Status</label>
                        <select name="payment_status" class="form-control">
                            <option value="pending" <?php echo ($order['payment_status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo ($order['payment_status'] == 'paid') ? 'selected' : ''; ?>>Paid</option>
                            <option value="failed" <?php echo ($order['payment_status'] == 'failed') ? 'selected' : ''; ?>>Failed</option>
                            <option value="refunded" <?php echo ($order['payment_status'] == 'refunded') ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                        <button type="submit" name="update_payment" class="admin-btn admin-btn-edit" style="margin-top: 0.5rem; width: 100%;">
                            <i class="fas fa-credit-card"></i> Update Payment Status
                        </button>
                    </div>
                </form>
                
                <?php if (!empty($order['special_instructions'])): ?>
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label>Special Instructions</label>
                    <textarea readonly style="background: var(--bg-tertiary); border: none;"><?php echo htmlspecialchars($order['special_instructions']); ?></textarea>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Customer Information Card -->
        <div class="admin-card">
            <h3><i class="fas fa-user"></i> Customer Information</h3>
            <div class="customer-info">
                <div class="info-item">
                    <strong><i class="fas fa-user-circle"></i> Name:</strong>
                    <span><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-at"></i> Username:</strong>
                    <span><?php echo htmlspecialchars($order['username']); ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-envelope"></i> Email:</strong>
                    <span><a href="mailto:<?php echo htmlspecialchars($order['email']); ?>"><?php echo htmlspecialchars($order['email']); ?></a></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-phone"></i> Phone:</strong>
                    <span><?php echo $order['phone'] ? htmlspecialchars($order['phone']) : 'Not provided'; ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-map-marker-alt"></i> Address:</strong>
                    <span><?php echo $order['address'] ? htmlspecialchars($order['address']) : 'Not provided'; ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Order Items Card -->
    <div class="admin-card">
        <h3><i class="fas fa-shopping-cart"></i> Order Items</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th><i class="fas fa-box"></i> Product</th>
                    <th><i class="fas fa-sort-numeric-up"></i> Quantity</th>
                    <th><i class="fas fa-peso-sign"></i> Unit Price</th>
                    <th><i class="fas fa-calculator"></i> Subtotal</th>
                    <th><i class="fas fa-cog"></i> Customizations</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orderItems as $item): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                        </td>
                        <td>
                            <span class="quantity-badge"><?php echo $item['quantity']; ?></span>
                        </td>
                        <td>₱<?php echo number_format($item['unit_price'], 2); ?></td>
                        <td><strong>₱<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></strong></td>
                        <td>
                            <?php if (!empty($item['customizations'])): ?>
                                <div class="customizations">
                                    <?php echo htmlspecialchars($item['customizations']); ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted">None</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background: var(--bg-tertiary); font-weight: bold;">
                    <td colspan="3" style="text-align: right;">Total Amount:</td>
                    <td colspan="2" style="color: var(--primary-color); font-size: 1.1rem;">
                        ₱<?php echo number_format($order['total_amount'], 2); ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    
    <!-- Files Card -->
    <?php if (isset($files) && count($files) > 0): ?>
        <div class="admin-card">
            <h3><i class="fas fa-file-alt"></i> Uploaded Files</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><i class="fas fa-file"></i> File Name</th>
                        <th><i class="fas fa-tag"></i> Type</th>
                        <th><i class="fas fa-weight-hanging"></i> Size</th>
                        <th><i class="fas fa-clock"></i> Upload Date</th>
                        <th><i class="fas fa-tools"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($files as $file): ?>
                        <tr>
                            <td>
                                <div class="file-info">
                                    <i class="fas fa-file-<?php echo strpos($file['file_type'], 'image') !== false ? 'image' : 'alt'; ?>"></i>
                                    <?php echo htmlspecialchars($file['file_name']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="file-type-badge"><?php echo htmlspecialchars($file['file_type']); ?></span>
                            </td>
                            <td><?php echo round($file['file_size'] / 1024, 2); ?> KB</td>
                            <td><?php echo date('M d, Y H:i', strtotime($file['upload_date'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                       class="admin-btn admin-btn-view" 
                                       target="_blank">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                       class="admin-btn" 
                                       download>
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    
    <!-- Action Buttons -->
    <div class="admin-card">
        <div class="action-buttons" style="justify-content: space-between;">
            <a href="orders.php" class="admin-btn">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
            
            <div class="action-buttons">
                <?php if ($order['order_status'] == 'processing'): ?>
                    <a href="print_jobs.php?create=<?php echo $order_id; ?>" class="admin-btn admin-btn-edit">
                        <i class="fas fa-print"></i> Create Print Jobs
                    </a>
                <?php endif; ?>
                
                <a href="javascript:window.print()" class="admin-btn admin-btn-view">
                    <i class="fas fa-print"></i> Print Order
                </a>
            </div>
        </div>
    </div>
    
<?php } else { 
    // List all orders - Sort by status priority: pending, processing, completed, cancelled
    
    // Filter by status if set
    $status_filter = isset($_GET['status']) ? $_GET['status'] : '';
    
    // Get order statistics
    try {
        $stats_stmt = $pdo->query("
            SELECT 
                COUNT(*) as total_orders,
                COUNT(CASE WHEN order_status = 'pending' THEN 1 END) as pending_orders,
                COUNT(CASE WHEN order_status = 'processing' THEN 1 END) as processing_orders,
                COUNT(CASE WHEN order_status = 'completed' THEN 1 END) as completed_orders,
                COUNT(CASE WHEN order_status = 'cancelled' THEN 1 END) as cancelled_orders,
                SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_revenue,
                COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) as paid_orders
            FROM orders
        ");
        $stats = $stats_stmt->fetch();
    } catch(PDOException $e) {
        $stats = ['total_orders' => 0, 'pending_orders' => 0, 'processing_orders' => 0, 'completed_orders' => 0, 'cancelled_orders' => 0, 'total_revenue' => 0, 'paid_orders' => 0];
    }
    
    // Build query based on filters
    $where_conditions = [];
    $params = [];

    if (!empty($status_filter)) {
        $where_conditions[] = "o.order_status = :status";
        $params[':status'] = $status_filter;
    }


    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Prepare query with sorting by status priority
    $query = "
        SELECT o.*, u.username, u.email, u.first_name, u.last_name
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        $where_clause
        ORDER BY 
            CASE o.order_status
                WHEN 'pending' THEN 1
                WHEN 'processing' THEN 2
                WHEN 'completed' THEN 3
                WHEN 'cancelled' THEN 4
                ELSE 5
            END,
            o.order_date DESC
    ";
    
    // Execute query
    try {
        $stmt = $pdo->prepare($query);
        foreach ($params as $param => $value) {
            $stmt->bindValue($param, $value);
        }
        $stmt->execute();
        $orders = $stmt->fetchAll();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        $orders = [];
    }
    ?>
    
    <!-- Orders List View -->
    <div class="admin-header">
        <h2><i class="fas fa-shopping-cart"></i> Orders Management</h2>
        <div class="admin-user">
            <span><?php echo count($orders); ?> <?php echo !empty($status_filter) ? ucfirst($status_filter) : 'Total'; ?> Orders</span>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="summary-cards">
        <div class="summary-card orders">
            <h3><?php echo $stats['total_orders']; ?></h3>
            <p>Total Orders</p>
        </div>
        <div class="summary-card revenue">
            <h3>₱<?php echo number_format($stats['total_revenue'], 2); ?></h3>
            <p>Paid Revenue</p>
            <small><?php echo $stats['paid_orders']; ?> paid orders</small>
        </div>
        <div class="summary-card users">
            <h3><?php echo $stats['pending_orders']; ?></h3>
            <p>Pending Orders</p>
        </div>
        <div class="summary-card jobs">
            <h3><?php echo $stats['processing_orders']; ?></h3>
            <p>Processing Orders</p>
        </div>
    </div>

    <!-- Filter Buttons -->
    <div class="admin-card">
        <div class="filter-buttons">
            <a href="orders.php" class="admin-btn <?php echo empty($status_filter) ? 'admin-btn-edit' : ''; ?>">
                <i class="fas fa-list"></i> All Orders
            </a>
            <a href="orders.php?status=pending" class="admin-btn <?php echo ($status_filter == 'pending') ? 'admin-btn-edit' : ''; ?>">
                <i class="fas fa-clock"></i> Pending (<?php echo $stats['pending_orders']; ?>)
            </a>
            <a href="orders.php?status=processing" class="admin-btn <?php echo ($status_filter == 'processing') ? 'admin-btn-edit' : ''; ?>">
                <i class="fas fa-cog"></i> Processing (<?php echo $stats['processing_orders']; ?>)
            </a>
            <a href="orders.php?status=completed" class="admin-btn <?php echo ($status_filter == 'completed') ? 'admin-btn-edit' : ''; ?>">
                <i class="fas fa-check"></i> Completed (<?php echo $stats['completed_orders']; ?>)
            </a>
            <a href="orders.php?status=cancelled" class="admin-btn <?php echo ($status_filter == 'cancelled') ? 'admin-btn-edit' : ''; ?>">
                <i class="fas fa-times"></i> Cancelled (<?php echo $stats['cancelled_orders']; ?>)
            </a>
        </div>
    </div>
    
    <!-- Orders Table -->
    <div class="admin-card">
        <h3><i class="fas fa-table"></i> Orders List <small style="color: #666; font-weight: normal;">(Sorted by Priority)</small></h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i> Order ID</th>
                    <th><i class="fas fa-user"></i> Customer</th>
                    <th><i class="fas fa-calendar"></i> Date</th>
                    <th><i class="fas fa-peso-sign"></i> Amount</th>
                    <th><i class="fas fa-info-circle"></i> Status</th>
                    <th><i class="fas fa-credit-card"></i> Payment</th>
                    <th><i class="fas fa-tools"></i> Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(isset($orders) && count($orders) > 0): ?>
                    <?php foreach($orders as $order): ?>
                        <tr class="order-row order-<?php echo strtolower($order['order_status']); ?>">
                            <td>
                                <strong style="color: var(--primary-color);">#<?php echo $order['order_id']; ?></strong>
                            </td>
                            <td>
                                <div class="customer-info">
                                    <div style="font-weight: 500; color: var(--text-primary);">
                                        <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                    </div>
                                    <div style="font-size: 0.85rem; color: var(--text-secondary);">
                                        <i class="fas fa-envelope" style="margin-right: 4px;"></i>
                                        <?php echo htmlspecialchars($order['email']); ?>
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 2px;">
                                        @<?php echo htmlspecialchars($order['username']); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="date-cell">
                                    <strong><?php echo date('M d, Y', strtotime($order['order_date'])); ?></strong>
                                    <small><?php echo date('H:i', strtotime($order['order_date'])); ?></small>
                                </div>
                            </td>
                            <td>
                                <strong style="color: var(--primary-color);">
                                    ₱<?php echo number_format($order['total_amount'], 2); ?>
                                </strong>
                            </td>
                            <td>
                                <span class="status status-<?php echo strtolower($order['order_status']); ?>">
                                    <i class="fas fa-<?php 
                                        switch(strtolower($order['order_status'])) {
                                            case 'pending': echo 'clock'; break;
                                            case 'processing': echo 'cog fa-spin'; break;
                                            case 'completed': echo 'check-circle'; break;
                                            case 'cancelled': echo 'times-circle'; break;
                                            default: echo 'question-circle';
                                        }
                                    ?>"></i>
                                    <?php echo ucfirst($order['order_status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status status-<?php echo $order['payment_status'] == 'paid' ? 'completed' : 'pending'; ?>">
                                    <i class="fas fa-<?php echo $order['payment_status'] == 'paid' ? 'check-circle' : ($order['payment_status'] == 'pending' ? 'clock' : 'times-circle'); ?>"></i>
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="orders.php?id=<?php echo $order['order_id']; ?>" 
                                       class="admin-btn admin-btn-view admin-btn-sm" 
                                       title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($order['order_status'] == 'processing'): ?>
                                        <a href="print_jobs.php?create=<?php echo $order['order_id']; ?>" 
                                           class="admin-btn admin-btn-edit admin-btn-sm" 
                                           title="Create Print Job">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                            <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem; display: block;"></i>
                            <strong>No orders found</strong>
                            <?php if (!empty($status_filter)): ?>
                                <br><small>No <?php echo $status_filter; ?> orders at the moment.</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if(count($orders) > 0): ?>
        <div class="admin-card" style="margin-top: 1rem;">
            <div style="padding: 1rem; background: #f8f9fa; border-radius: 4px; border-left: 4px solid var(--primary-color);">
                <div style="display: flex; align-items: center; gap: 1rem; font-size: 0.9rem; color: var(--text-secondary);">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-info-circle"></i>
                        <strong>Status Priority:</strong>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.25rem;">
                        <span class="status status-pending" style="font-size: 0.8rem; padding: 2px 6px;">Pending</span>
                        <i class="fas fa-arrow-right" style="font-size: 0.7rem; color: #ccc;"></i>
                        <span class="status status-processing" style="font-size: 0.8rem; padding: 2px 6px;">Processing</span>
                        <i class="fas fa-arrow-right" style="font-size: 0.7rem; color: #ccc;"></i>
                        <span class="status status-completed" style="font-size: 0.8rem; padding: 2px 6px;">Completed</span>
                        <i class="fas fa-arrow-right" style="font-size: 0.7rem; color: #ccc;"></i>
                        <span class="status status-cancelled" style="font-size: 0.8rem; padding: 2px 6px;">Cancelled</span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php } ?>

<style>
/* Additional styles specific to orders page */
.success-message {
    background-color: #d1e7dd;
    color: #0f5132;
    padding: 1rem;
    border-radius: var(--radius-md);
    border-left: 4px solid #198754;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.error-message {
    background-color: #f8d7da;
    color: #721c24;
    padding: 1rem;
    border-radius: var(--radius-md);
    border-left: 4px solid #dc3545;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.customer-info .info-item {
    display: flex;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border-light);
}

.customer-info .info-item:last-child {
    border-bottom: none;
}

.customer-info .info-item strong {
    min-width: 120px;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.customer-info .info-item span {
    flex: 1;
}

.customer-info .info-item a {
    color: var(--primary-color);
    text-decoration: none;
}

.customer-info .info-item a:hover {
    text-decoration: underline;
}

.quantity-badge {
    background: var(--primary-color);
    color: white;
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-weight: 600;
    font-size: 0.8rem;
}

.customizations {
    background: var(--bg-tertiary);
    padding: 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.85rem;
    border-left: 3px solid var(--primary-color);
}

.text-muted {
    color: var(--text-light);
    font-style: italic;
}

.file-info {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.file-type-badge {
    background: var(--bg-tertiary);
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    color: var(--text-secondary);
}

.filter-buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    justify-content: center;
}

.customer-cell {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.date-cell {
    display: flex;
    flex-direction: column;
}

.date-cell small {
    color: var(--text-light);
    font-size: 0.8rem;
}
.order-row {
    transition: background-color 0.2s ease;
}

.order-row:hover {
    background-color: #f8f9fa;
}

.order-pending {
    border-left: 4px solid #856404;
}

.order-processing {
    border-left: 4px solid #004085;
}

.order-completed {
    border-left: 4px solid #155724;
}

.order-cancelled {
    border-left: 4px solid #721c24;
}

/* Status badges */
.status {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.85rem;
    font-weight: 500;
}

.status-pending {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.status-processing {
    background-color: #cce5ff;
    color: #004085;
    border: 1px solid #b3d9ff;
}

.status-completed {
    background-color: #d1e7dd;
    color: #0f5132;
    border: 1px solid #a3d9a5;
}

.status-cancelled {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f1aeb5;
}

.admin-btn-sm {
    padding: 4px 8px;
    font-size: 0.8rem;
    min-width: auto;
}

.action-buttons {
    display: flex;
    gap: 4px;
}

.data-table td {
    vertical-align: middle;
    padding: 12px 8px;
}

.data-table th {
    background-color: #f8f9fa;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}

@media (max-width: 768px) {
    .customer-info {
        min-width: auto;
    }
    
    .data-table {
        font-size: 0.9rem;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 2px;
    }
    
    .filter-buttons {
        flex-direction: column;
    }
    
    .summary-cards {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .admin-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    div[style*="grid-template-columns: 1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
    
}

/* Print styles */
@media print {
    .admin-sidebar,
    .filter-buttons,
    .action-buttons,
    .admin-btn
    
    .admin-content {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    
    .admin-card {
        box-shadow: none !important;
        border: 1px solid #ddd;
        margin-bottom: 1rem;
    }
}
</style>

<?php include '../includes/admin_footer.php'; ?>