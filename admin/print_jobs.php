<?php
require_once '../config/db_connect.php';
include '../includes/admin_header.php';

$message = '';
$error = '';

// Create print jobs for an order
if (isset($_GET['create']) && !empty($_GET['create'])) {
    $order_id = $_GET['create'];
    $admin_id = $_SESSION['admin_id'];
    
    try {
        // Check if order exists and is in processing status
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :id AND order_status = 'processing'");
        $stmt->bindParam(':id', $order_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // Get all order items for this order
            $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = :id");
            $stmt->bindParam(':id', $order_id);
            $stmt->execute();
            $orderItems = $stmt->fetchAll();
            
            // Create print job for each order item
            $jobsCreated = 0;
            
            foreach ($orderItems as $item) {
                // Check if print job already exists for this order item
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM print_jobs WHERE order_item_id = :id");
                $stmt->bindParam(':id', $item['order_item_id']);
                $stmt->execute();
                $result = $stmt->fetch();
                
                if ($result['count'] == 0) {
                    // Create new print job
                    $stmt = $pdo->prepare("
                        INSERT INTO print_jobs (order_item_id, admin_id, status) 
                        VALUES (:order_item_id, :admin_id, 'pending')
                    ");
                    $stmt->bindParam(':order_item_id', $item['order_item_id']);
                    $stmt->bindParam(':admin_id', $admin_id);
                    $stmt->execute();
                    
                    $jobsCreated++;
                }
            }
            
            if ($jobsCreated > 0) {
                $message = "$jobsCreated print jobs created successfully!";
            } else {
                $message = "No new print jobs were created. Jobs may already exist for this order.";
            }
        } else {
            $error = "Order not found or not in processing status.";
        }
    } catch(PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Update print job status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_job'])) {
    $job_id = $_POST['job_id'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE print_jobs SET status = :status WHERE job_id = :id");
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $job_id);
        $stmt->execute();
        
        // If status is 'processing', set start time
        if ($status == 'processing') {
            $stmt = $pdo->prepare("UPDATE print_jobs SET start_time = CURRENT_TIMESTAMP WHERE job_id = :id");
            $stmt->bindParam(':id', $job_id);
            $stmt->execute();
        }
        
        // If status is 'completed', set end time
        if ($status == 'completed') {
            $stmt = $pdo->prepare("UPDATE print_jobs SET end_time = CURRENT_TIMESTAMP WHERE job_id = :id");
            $stmt->bindParam(':id', $job_id);
            $stmt->execute();
        }
        
        $message = "Print job status updated successfully!";
    } catch(PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Filter by status if set
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Prepare query based on filter
if (!empty($status_filter)) {
    $stmt = $pdo->prepare("
        SELECT pj.*, oi.order_id, p.product_name, a.username as admin_name
        FROM print_jobs pj
        JOIN order_items oi ON pj.order_item_id = oi.order_item_id
        JOIN products p ON oi.product_id = p.product_id
        JOIN administrators a ON pj.admin_id = a.admin_id
        WHERE pj.status = :status
        ORDER BY 
            CASE 
                WHEN pj.status = 'pending' THEN 1
                WHEN pj.status = 'processing' THEN 2
                ELSE 3
            END,
            pj.job_id DESC
    ");
    $stmt->bindParam(':status', $status_filter);
} else {
    $stmt = $pdo->query("
        SELECT pj.*, oi.order_id, p.product_name, a.username as admin_name
        FROM print_jobs pj
        JOIN order_items oi ON pj.order_item_id = oi.order_item_id
        JOIN products p ON oi.product_id = p.product_id
        JOIN administrators a ON pj.admin_id = a.admin_id
        ORDER BY 
            CASE 
                WHEN pj.status = 'pending' THEN 1
                WHEN pj.status = 'processing' THEN 2
                ELSE 3
            END,
            pj.job_id DESC
    ");
}

// Execute query
try {
    if (!empty($status_filter)) {
        $stmt->execute();
    }
    $printJobs = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error: " . $e->getMessage();
}
?>

<!-- Display messages -->
<?php if (!empty($message)): ?>
    <div style="padding: 15px; background-color: #d4edda; color: #155724; margin-bottom: 20px; border-radius: 3px;">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div style="padding: 15px; background-color: #f8d7da; color: #721c24; margin-bottom: 20px; border-radius: 3px;">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<!-- Print Jobs List -->
<div class="admin-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3>Print Jobs Management</h3>
        <div>
            <a href="print_jobs.php" class="admin-btn <?php echo empty($status_filter) ? 'admin-btn-view' : ''; ?>">All</a>
            <a href="print_jobs.php?status=pending" class="admin-btn <?php echo ($status_filter == 'pending') ? 'admin-btn-view' : ''; ?>">Pending</a>
            <a href="print_jobs.php?status=processing" class="admin-btn <?php echo ($status_filter == 'processing') ? 'admin-btn-view' : ''; ?>">Processing</a>
            <a href="print_jobs.php?status=completed" class="admin-btn <?php echo ($status_filter == 'completed') ? 'admin-btn-view' : ''; ?>">Completed</a>
            <a href="print_jobs.php?status=cancelled" class="admin-btn <?php echo ($status_filter == 'cancelled') ? 'admin-btn-view' : ''; ?>">Cancelled</a>
        </div>
    </div>
    
    <table class="data-table">
        <thead>
            <tr>
                <th>Job ID</th>
                <th>Order ID</th>
                <th>Product</th>
                <th>Assigned To</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(isset($printJobs) && count($printJobs) > 0): ?>
                <?php foreach($printJobs as $job): ?>
                    <tr>
                        <td>#<?php echo $job['job_id']; ?></td>
                        <td><a href="orders.php?id=<?php echo $job['order_id']; ?>">#<?php echo $job['order_id']; ?></a></td>
                        <td><?php echo $job['product_name']; ?></td>
                        <td><?php echo $job['admin_name']; ?></td>
                        <td><?php echo $job['start_time'] ? date('M d, Y H:i', strtotime($job['start_time'])) : '-'; ?></td>
                        <td><?php echo $job['end_time'] ? date('M d, Y H:i', strtotime($job['end_time'])) : '-'; ?></td>
                        <td>
                            <span class="status status-<?php echo strtolower($job['status']); ?>">
                                <?php echo ucfirst($job['status']); ?>
                            </span>
                        </td>
                        <td>
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" style="display: flex; gap: 5px;">
                                <input type="hidden" name="job_id" value="<?php echo $job['job_id']; ?>">
                                <select name="status" style="padding: 5px; border: 1px solid #ddd; border-radius: 3px;">
                                    <option value="pending" <?php echo ($job['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo ($job['status'] == 'processing') ? 'selected' : ''; ?>>Processing</option>
                                    <option value="completed" <?php echo ($job['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo ($job['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <button type="submit" name="update_job" class="admin-btn admin-btn-edit">Update</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">No print jobs found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Job Statistics -->
<div class="admin-card">
    <h3>Print Job Statistics</h3>
    
    <div style="display: flex; flex-wrap: wrap; gap: 20px; margin-top: 20px;">
        <!-- Job Status Distribution -->
        <div style="flex: 1; min-width: 300px;">
            <h4>Status Distribution</h4>
            <table style="width: 100%; margin-top: 10px;">
                <tr>
                    <td style="padding: 5px;"><span class="status status-pending">Pending</span></td>
                    <td style="padding: 5px;">
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM print_jobs WHERE status = 'pending'");
                            $result = $stmt->fetch();
                            echo $result['count'];
                        } catch(PDOException $e) {
                            echo "Error";
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px;"><span class="status status-processing">Processing</span></td>
                    <td style="padding: 5px;">
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM print_jobs WHERE status = 'processing'");
                            $result = $stmt->fetch();
                            echo $result['count'];
                        } catch(PDOException $e) {
                            echo "Error";
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px;"><span class="status status-completed">Completed</span></td>
                    <td style="padding: 5px;">
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM print_jobs WHERE status = 'completed'");
                            $result = $stmt->fetch();
                            echo $result['count'];
                        } catch(PDOException $e) {
                            echo "Error";
                        }
                        ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 5px;"><span class="status status-cancelled">Cancelled</span></td>
                    <td style="padding: 5px;">
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT COUNT(*) as count FROM print_jobs WHERE status = 'cancelled'");
                            $result = $stmt->fetch();
                            echo $result['count'];
                        } catch(PDOException $e) {
                            echo "Error";
                        }
                        ?>
                    </td>
                </tr>
            </table>
        </div>
        
        <!-- Jobs by Product -->
        <div style="flex: 1; min-width: 300px;">
            <h4>Jobs by Product</h4>
            <table style="width: 100%; margin-top: 10px;">
                <?php
                try {
                    $stmt = $pdo->query("
                        SELECT p.product_name, COUNT(pj.job_id) as job_count 
                        FROM print_jobs pj
                        JOIN order_items oi ON pj.order_item_id = oi.order_item_id
                        JOIN products p ON oi.product_id = p.product_id
                        GROUP BY p.product_name
                        ORDER BY job_count DESC
                        LIMIT 5
                    ");
                    while ($row = $stmt->fetch()) {
                        echo "<tr>";
                        echo "<td style='padding: 5px;'>{$row['product_name']}</td>";
                        echo "<td style='padding: 5px;'>{$row['job_count']}</td>";
                        echo "</tr>";
                    }
                } catch(PDOException $e) {
                    echo "<tr><td colspan='2'>Error retrieving data</td></tr>";
                }
                ?>
            </table>
        </div>
        
        <!-- Staff Performance -->
        <div style="flex: 1; min-width: 300px;">
            <h4>Staff Performance</h4>
            <table style="width: 100%; margin-top: 10px;">
                <?php
                try {
                    $stmt = $pdo->query("
                        SELECT a.username, COUNT(pj.job_id) as total_jobs, 
                               COUNT(CASE WHEN pj.status = 'completed' THEN 1 END) as completed_jobs
                        FROM print_jobs pj
                        JOIN administrators a ON pj.admin_id = a.admin_id
                        GROUP BY a.username
                        ORDER BY completed_jobs DESC
                    ");
                    while ($row = $stmt->fetch()) {
                        $completion_rate = ($row['total_jobs'] > 0) ? round(($row['completed_jobs'] / $row['total_jobs']) * 100) : 0;
                        
                        echo "<tr>";
                        echo "<td style='padding: 5px;'>{$row['username']}</td>";
                        echo "<td style='padding: 5px;'>{$row['completed_jobs']} / {$row['total_jobs']}</td>";
                        echo "<td style='padding: 5px;'>{$completion_rate}%</td>";
                        echo "</tr>";
                    }
                } catch(PDOException $e) {
                    echo "<tr><td colspan='3'>Error retrieving data</td></tr>";
                }
                ?>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/admin_footer.php'; ?>