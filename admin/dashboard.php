<?php
require_once '../config/db_connect.php';
include '../includes/admin_header.php';

// Get summary statistics
try {
    // Total Orders
    $orderStmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $totalOrders = $orderStmt->fetch()['total'];
    
    // Pending Orders
    $pendingStmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE order_status = 'pending'");
    $pendingOrders = $pendingStmt->fetch()['total'];
    
    // Total Revenue
    $revenueStmt = $pdo->query("SELECT SUM(total_amount) as total FROM orders WHERE payment_status = 'paid'");
    $totalRevenue = $revenueStmt->fetch()['total'] ?: 0;
    
    // Total Users
    $userStmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $totalUsers = $userStmt->fetch()['total'];
    
    // Active Print Jobs
    $jobsStmt = $pdo->query("SELECT COUNT(*) as total FROM print_jobs WHERE status = 'processing'");
    $activeJobs = $jobsStmt->fetch()['total'];
    
    // Recent Orders - Sorted by status priority: pending, processing, completed, cancelled
    $recentStmt = $pdo->query("
        SELECT o.*, u.username, u.email, u.first_name, u.last_name
        FROM orders o 
        JOIN users u ON o.user_id = u.user_id 
        ORDER BY 
            CASE o.order_status
                WHEN 'pending' THEN 1
                WHEN 'processing' THEN 2
                WHEN 'completed' THEN 3
                WHEN 'cancelled' THEN 4
                ELSE 5
            END,
            o.order_date DESC
        LIMIT 10
    ");
    $recentOrders = $recentStmt->fetchAll();
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!-- Welcome Banner -->
<div class="admin-card" style="background: var(--gradient-primary); color: white; box-shadow: var(--shadow-lg); margin-bottom: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h3 style="color: black; border: none; padding: 0; margin-bottom: 0.5rem;">Welcome to Your Dashboard</h3>
            <p style="margin: 0; color: black;">Here's what's happening with your printing services today.</p>
        </div>
        <div>
            <span style="font-size: 0.9rem; background: rgba(255,255,255,0.2); padding: 0.5rem 0.75rem; border-radius: var(--radius-md); color: black;">
                <i class="fas fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?>
            </span>
        </div>
    </div>
</div>

<!-- Dashboard Summary Cards -->
<div class="summary-cards">
    <div class="summary-card orders">
        <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 0.5rem;">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <h3><?php echo $totalOrders; ?></h3>
        <p>Total Orders</p>
    </div>
    
    <div class="summary-card orders">
        <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 0.5rem;">
            <i class="fas fa-clock"></i>
        </div>
        <h3><?php echo $pendingOrders; ?></h3>
        <p>Pending Orders</p>
    </div>
    
    <div class="summary-card revenue">
        <div style="font-size: 2rem; color: var(--accent-color); margin-bottom: 0.5rem;">
            <i class="fas fa-dollar-sign"></i>
        </div>
        <h3>₱<?php echo number_format($totalRevenue, 2); ?></h3>
        <p>Total Revenue</p>
    </div>
    
    <div class="summary-card users">
        <div style="font-size: 2rem; color: #26A69A; margin-bottom: 0.5rem;">
            <i class="fas fa-users"></i>
        </div>
        <h3><?php echo $totalUsers; ?></h3>
        <p>Registered Users</p>
    </div>
    
    <div class="summary-card jobs">
        <div style="font-size: 2rem; color: #5C6BC0; margin-bottom: 0.5rem;">
            <i class="fas fa-print"></i>
        </div>
        <h3><?php echo $activeJobs; ?></h3>
        <p>Active Print Jobs</p>
    </div>
</div>

<!-- Recent Orders -->
<div class="admin-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
        <h3 style="margin-bottom: 0;">Recent Orders</h3>
        <a href="orders.php" class="admin-btn">
            <i class="fas fa-eye"></i> View All
        </a>
    </div>
    
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(isset($recentOrders) && count($recentOrders) > 0): ?>
                    <?php foreach($recentOrders as $order): ?>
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
                                <div style="font-weight: 500;">
                                    <?php echo date('M d, Y', strtotime($order['order_date'])); ?>
                                </div>
                                <div style="font-size: 0.85rem; color: var(--text-secondary);">
                                    <?php echo date('h:i A', strtotime($order['order_date'])); ?>
                                </div>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: var(--accent-color);">
                                    ₱<?php echo number_format($order['total_amount'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <span class="status status-<?php echo strtolower($order['payment_status']); ?>">
                                    <i class="fas fa-<?php echo $order['payment_status'] == 'paid' ? 'check-circle' : ($order['payment_status'] == 'pending' ? 'clock' : 'times-circle'); ?>"></i>
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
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
                                <div class="action-buttons">
                                    <a href="orders.php?id=<?php echo $order['order_id']; ?>" class="admin-btn admin-btn-view admin-btn-sm" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if($order['order_status'] == 'pending'): ?>
                                        <a href="orders.php?action=process&id=<?php echo $order['order_id']; ?>" class="admin-btn admin-btn-edit admin-btn-sm" title="Process Order">
                                            <i class="fas fa-play"></i>
                                        </a>
                                    <?php elseif($order['order_status'] == 'processing'): ?>
                                        <a href="orders.php?action=complete&id=<?php echo $order['order_id']; ?>" class="admin-btn admin-btn-success admin-btn-sm" title="Complete Order">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem;">
                            <div style="color: var(--text-secondary);">
                                <i class="fas fa-inbox fa-3x" style="margin-bottom: 1rem;"></i>
                                <p>No recent orders found.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if(count($recentOrders) > 0): ?>
        <div style="margin-top: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 4px; border-left: 4px solid var(--primary-color);">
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
    <?php endif; ?>
</div>

<!-- Quick Stats -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
    <!-- Order Status -->
    <div class="admin-card">
        <h3>Order Status Overview</h3>
        
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <?php
            try {
                // Get status counts in priority order
                $stmt = $pdo->query("
                    SELECT order_status, COUNT(*) as count 
                    FROM orders 
                    GROUP BY order_status 
                    ORDER BY 
                        CASE order_status
                            WHEN 'pending' THEN 1
                            WHEN 'processing' THEN 2
                            WHEN 'completed' THEN 3
                            WHEN 'cancelled' THEN 4
                            ELSE 5
                        END
                ");
                $statuses = $stmt->fetchAll();
                
                $totalOrdersCount = array_sum(array_column($statuses, 'count'));
                
                foreach ($statuses as $status) {
                    $percentage = $totalOrdersCount > 0 ? round(($status['count'] / $totalOrdersCount) * 100) : 0;
                    $statusColor = '';
                    $statusIcon = '';
                    
                    switch(strtolower($status['order_status'])) {
                        case 'pending': 
                            $statusColor = '#856404'; 
                            $statusIcon = 'clock';
                            break;
                        case 'processing': 
                            $statusColor = '#004085'; 
                            $statusIcon = 'cog';
                            break;
                        case 'completed': 
                            $statusColor = '#155724'; 
                            $statusIcon = 'check-circle';
                            break;
                        case 'cancelled': 
                            $statusColor = '#721c24'; 
                            $statusIcon = 'times-circle';
                            break;
                        default: 
                            $statusColor = '#6c757d';
                            $statusIcon = 'question-circle';
                    }
                    
                    echo '<div>';
                    echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">';
                    echo '<span style="font-weight: 500; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">';
                    echo '<i class="fas fa-' . $statusIcon . '" style="color: ' . $statusColor . ';"></i>';
                    echo ucfirst($status['order_status']);
                    echo '</span>';
                    echo '<span style="font-weight: 600;">' . $status['count'] . ' <small style="color: var(--text-secondary);">(' . $percentage . '%)</small></span>';
                    echo '</div>';
                    echo '<div style="height: 8px; background: #e9ecef; border-radius: 4px; overflow: hidden;">';
                    echo '<div style="height: 100%; width: ' . $percentage . '%; background-color: ' . $statusColor . '; transition: width 0.3s ease;"></div>';
                    echo '</div>';
                    echo '</div>';
                }
            } catch(PDOException $e) {
                echo "Error: " . $e->getMessage();
            }
            ?>
        </div>
    </div>
    
    <!-- Popular Products -->
    <div class="admin-card">
        <h3>Popular Products</h3>
        
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <?php
            try {
                $stmt = $pdo->query("
                    SELECT p.product_name, COUNT(oi.order_item_id) as count 
                    FROM order_items oi
                    JOIN products p ON oi.product_id = p.product_id
                    GROUP BY p.product_name
                    ORDER BY count DESC
                    LIMIT 5
                ");
                
                $products = $stmt->fetchAll();
                
                if (count($products) > 0) {
                    $maxCount = max(array_column($products, 'count'));
                    
                    foreach ($products as $product) {
                        $percentage = $maxCount > 0 ? round(($product['count'] / $maxCount) * 100) : 0;
                        
                        echo '<div>';
                        echo '<div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">';
                        echo '<span style="font-weight: 500; color: var(--text-primary);">' . htmlspecialchars($product['product_name']) . '</span>';
                        echo '<span style="font-weight: 600;">' . $product['count'] . ' orders</span>';
                        echo '</div>';
                        echo '<div style="height: 8px; background: #e9ecef; border-radius: 4px; overflow: hidden;">';
                        echo '<div style="height: 100%; width: ' . $percentage . '%; background-color: var(--primary-color); transition: width 0.3s ease;"></div>';
                        echo '</div>';
                        echo '</div>';
                    }
                } else {
                    echo '<div style="text-align: center; padding: 2rem; color: var(--text-secondary);">';
                    echo '<i class="fas fa-box-open fa-3x" style="margin-bottom: 1rem;"></i>';
                    echo '<p>No product data available yet.</p>';
                    echo '</div>';
                }
            } catch(PDOException $e) {
                echo "Error: " . $e->getMessage();
            }
            ?>
        </div>
    </div>
</div>

<style>
/* Additional styles for improved order display */
.customer-info {
    min-width: 200px;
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
    border: 1px solid #99d6ff;
}

.status-completed {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-cancelled {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.status-paid {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-unpaid {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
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
}
</style>

<?php include '../includes/admin_footer.php'; ?>