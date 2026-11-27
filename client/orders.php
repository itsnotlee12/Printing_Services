<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check if viewing specific order
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $order_id = $_GET['id'];
    
    // Verify this order belongs to the user
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :id AND user_id = :user_id");
        $stmt->bindParam(':id', $order_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $order = $stmt->fetch();
            
            // Fetch order items
            $stmt = $pdo->prepare("
                SELECT oi.*, p.product_name, p.image_path 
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
    
    <div class="container">
        <h1>Order #<?php echo $order['order_id']; ?></h1>
        
        <div style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin: 20px 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div>
                    <p><strong>Order Date:</strong> <?php echo date('M d, Y', strtotime($order['order_date'])); ?></p>
                    <p><strong>Total Amount:</strong> ₱<?php echo number_format($order['total_amount'], 2); ?></p>
                </div>
                <div>
                    <span style="display: inline-block; padding: 8px 15px; background-color: 
                        <?php 
                        switch($order['order_status']) {
                            case 'pending': echo '#ffeeba'; break;
                            case 'processing': echo '#b8daff'; break;
                            case 'completed': echo '#c3e6cb'; break;
                            case 'cancelled': echo '#f5c6cb'; break;
                            default: echo '#f8f9fa';
                        }
                        ?>; 
                        color: 
                        <?php 
                        switch($order['order_status']) {
                            case 'pending': echo '#856404'; break;
                            case 'processing': echo '#004085'; break;
                            case 'completed': echo '#155724'; break;
                            case 'cancelled': echo '#721c24'; break;
                            default: echo '#333';
                        }
                        ?>; 
                        border-radius: 3px; font-weight: bold;">
                        <?php echo ucfirst($order['order_status']); ?>
                    </span>
                </div>
            </div>
            
            <h3>Order Items</h3>
            <div style="margin: 15px 0;">
                <?php foreach ($orderItems as $item): ?>
                    <div style="display: flex; border-bottom: 1px solid #eee; padding: 15px 0;">
                        <div style="width: 80px; height: 80px; margin-right: 15px;">
                            <img src="<?php echo $item['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" alt="<?php echo $item['product_name']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div style="flex-grow: 1;">
                            <h4 style="margin: 0 0 5px 0;"><?php echo $item['product_name']; ?></h4>
                            <p><strong>Quantity:</strong> <?php echo $item['quantity']; ?></p>
                            <p><strong>Price:</strong> ₱<?php echo number_format($item['unit_price'], 2); ?></p>
                            <?php if (!empty($item['customizations'])): ?>
                                <p><strong>Special Instructions:</strong> <?php echo $item['customizations']; ?></p>
                            <?php endif; ?>
                            
                            <?php
                            // Check if files are uploaded for this item
                            $hasFiles = false;
                            if (isset($files)) {
                                foreach ($files as $file) {
                                    if ($file['order_item_id'] == $item['order_item_id']) {
                                        $hasFiles = true;
                                        break;
                                    }
                                }
                            }
                            ?>
                            
                            <div style="margin-top: 10px;">
                                <?php if ($hasFiles): ?>
                                    <span style="display: inline-block; padding: 5px 10px; background-color: #c3e6cb; color: #155724; border-radius: 3px; font-size: 12px;">
                                        Files Uploaded
                                    </span>
                                <?php else: ?>
                                    <a href="upload.php?order_item_id=<?php echo $item['order_item_id']; ?>" class="btn" style="font-size: 12px; padding: 5px 10px;">Upload Files</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (isset($files) && count($files) > 0): ?>
                <h3>Uploaded Files</h3>
                <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                    <thead>
                        <tr style="background-color: #f4f4f4;">
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">File Name</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">File Type</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Size</th>
                            <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Upload Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($files as $file): ?>
                            <tr>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo $file['file_name']; ?></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo $file['file_type']; ?></td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo round($file['file_size'] / 1024, 2); ?> KB</td>
                                <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo date('M d, Y H:i', strtotime($file['upload_date'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            
            <?php if (!empty($order['special_instructions'])): ?>
                <div style="margin-top: 20px;">
                    <h3>Special Instructions</h3>
                    <p><?php echo $order['special_instructions']; ?></p>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 20px;">
                <a href="orders.php" class="btn" style="background-color: #35424a;">&larr; Back to Orders</a>
            </div>
        </div>
    </div>
    
<?php } else {
    // List all orders
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = :user_id ORDER BY order_date DESC");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $orders = $stmt->fetchAll();
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
    ?>
    
    <div class="container">
        <h1>My Orders</h1>
        
        <?php if(isset($orders) && count($orders) > 0): ?>
            <div style="margin: 20px 0;">
                <?php foreach($orders as $order): ?>
                    <div style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h3 style="margin: 0;">Order #<?php echo $order['order_id']; ?></h3>
                            <span style="display: inline-block; padding: 5px 10px; background-color: 
                                <?php 
                                switch($order['order_status']) {
                                    case 'pending': echo '#ffeeba'; break;
                                    case 'processing': echo '#b8daff'; break;
                                    case 'completed': echo '#c3e6cb'; break;
                                    case 'cancelled': echo '#f5c6cb'; break;
                                    default: echo '#f8f9fa';
                                }
                                ?>; 
                                color: 
                                <?php 
                                switch($order['order_status']) {
                                    case 'pending': echo '#856404'; break;
                                    case 'processing': echo '#004085'; break;
                                    case 'completed': echo '#155724'; break;
                                    case 'cancelled': echo '#721c24'; break;
                                    default: echo '#333';
                                }
                                ?>; 
                                border-radius: 3px;">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </div>
                        
                        <p><strong>Date:</strong> <?php echo date('M d, Y', strtotime($order['order_date'])); ?></p>
                        <p><strong>Total:</strong> ₱<?php echo number_format($order['total_amount'], 2); ?></p>
                        
                        <div style="margin-top: 15px;">
                            <a href="orders.php?id=<?php echo $order['order_id']; ?>" class="btn">View Details</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin: 20px 0; text-align: center;">
                <p>You have no orders yet.</p>
                <a href="products.php" class="btn" style="margin-top: 10px;">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
<?php } ?>

<?php include '../includes/footer.php'; ?>