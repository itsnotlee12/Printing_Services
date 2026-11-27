<?php
require_once '../config/db_connect.php';
include '../includes/admin_header.php';

$message = '';
$message_type = '';

// Check if viewing specific product details
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $product_id = $_GET['id'];
    
    // Fetch product details
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = :id");
        $stmt->bindParam(':id', $product_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $product = $stmt->fetch();
            
            // Get product usage statistics
            $stats_stmt = $pdo->prepare("
                SELECT 
                    COUNT(oi.order_item_id) as total_orders,
                    SUM(oi.quantity) as total_quantity_sold,
                    SUM(oi.unit_price * oi.quantity) as total_revenue,
                    AVG(oi.unit_price) as average_price
                FROM order_items oi
                WHERE oi.product_id = :id
            ");
            $stats_stmt->bindParam(':id', $product_id);
            $stats_stmt->execute();
            $product_stats = $stats_stmt->fetch();
        } else {
            header("Location: products.php");
            exit();
        }
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
    ?>
    
    <!-- Product Details View -->
    <div class="admin-header">
        <h2><i class="fas fa-box"></i> Product Details - <?php echo htmlspecialchars($product['product_name']); ?></h2>
        <div class="admin-user">
            <span class="status status-<?php echo $product['is_active'] ? 'completed' : 'cancelled'; ?>">
                <?php echo $product['is_active'] ? 'Active' : 'Inactive'; ?>
            </span>
        </div>
    </div>

    <!-- Product Statistics Cards -->
    <div class="summary-cards">
        <div class="summary-card orders">
            <h3><?php echo $product_stats['total_orders'] ?: 0; ?></h3>
            <p>Total Orders</p>
        </div>
        <div class="summary-card revenue">
            <h3>$<?php echo number_format($product_stats['total_revenue'] ?: 0, 2); ?></h3>
            <p>Total Revenue</p>
        </div>
        <div class="summary-card users">
            <h3><?php echo $product_stats['total_quantity_sold'] ?: 0; ?></h3>
            <p>Units Sold</p>
        </div>
        <div class="summary-card jobs">
            <h3>$<?php echo number_format($product_stats['average_price'] ?: $product['base_price'], 2); ?></h3>
            <p>Average Price</p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
        <!-- Product Information Card -->
        <div class="admin-card">
            <h3><i class="fas fa-info-circle"></i> Product Information</h3>
            <div class="product-info">
                <div class="info-item">
                    <strong><i class="fas fa-tag"></i> Product ID:</strong>
                    <span>#<?php echo $product['product_id']; ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-box"></i> Product Name:</strong>
                    <span><?php echo htmlspecialchars($product['product_name']); ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-folder"></i> Category:</strong>
                    <span><?php echo htmlspecialchars($product['category']); ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-dollar-sign"></i> Base Price:</strong>
                    <span>$<?php echo number_format($product['base_price'], 2); ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-ruler"></i> Dimensions:</strong>
                    <span><?php echo $product['dimensions'] ? htmlspecialchars($product['dimensions']) : 'Not specified'; ?></span>
                </div>
                <div class="info-item">
                    <strong><i class="fas fa-toggle-on"></i> Status:</strong>
                    <span class="status status-<?php echo $product['is_active'] ? 'completed' : 'cancelled'; ?>">
                        <?php echo $product['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                </div>
                <?php if (!empty($product['description'])): ?>
                <div class="info-item" style="flex-direction: column; align-items: flex-start;">
                    <strong><i class="fas fa-align-left"></i> Description:</strong>
                    <div style="margin-top: 0.5rem; padding: 0.75rem; background: var(--bg-tertiary); border-radius: var(--radius-sm); width: 100%;">
                        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Product Image Card -->
        <div class="admin-card">
            <h3><i class="fas fa-image"></i> Product Image</h3>
            <div class="product-image-container">
                <?php if (!empty($product['image_path']) && file_exists($product['image_path'])): ?>
                    <img src="<?php echo htmlspecialchars($product['image_path']); ?>" 
                         alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                         class="product-detail-image">
                    <div class="image-info">
                        <i class="fas fa-file-image"></i>
                        <span><?php echo basename($product['image_path']); ?></span>
                    </div>
                <?php else: ?>
                    <div class="no-image-placeholder">
                        <i class="fas fa-image"></i>
                        <p>No image available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="admin-card">
        <div class="action-buttons" style="justify-content: space-between;">
            <a href="products.php" class="admin-btn">
                <i class="fas fa-arrow-left"></i> Back to Products
            </a>
            
            <div class="action-buttons">
                <a href="products.php?edit=<?php echo $product['product_id']; ?>" class="admin-btn admin-btn-edit">
                    <i class="fas fa-edit"></i> Edit Product
                </a>
                <a href="javascript:void(0);" onclick="toggleProductStatus(<?php echo $product['product_id']; ?>, <?php echo $product['is_active'] ? 'false' : 'true'; ?>)" 
                   class="admin-btn <?php echo $product['is_active'] ? 'admin-btn-delete' : 'admin-btn-success'; ?>">
                    <i class="fas fa-toggle-<?php echo $product['is_active'] ? 'off' : 'on'; ?>"></i> 
                    <?php echo $product['is_active'] ? 'Deactivate' : 'Activate'; ?>
                </a>
            </div>
        </div>
    </div>
    
<?php } else { 
    // Handle form submissions and other operations
    
    // Check if editing a product
    $editing = false;
    $product = null;

    if (isset($_GET['edit']) && !empty($_GET['edit'])) {
        $editing = true;
        $product_id = $_GET['edit'];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = :id");
            $stmt->bindParam(':id', $product_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $product = $stmt->fetch();
            } else {
                header("Location: products.php");
                exit();
            }
        } catch(PDOException $e) {
            $message = "Error loading product: " . $e->getMessage();
            $message_type = 'error';
        }
    }

    // Handle form submission for adding/editing product
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_product'])) {
        $product_name = trim($_POST['product_name']);
        $description = trim($_POST['description']);
        $category = trim($_POST['category']);
        $base_price = floatval($_POST['base_price']);
        $dimensions = trim($_POST['dimensions']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate inputs
        if (empty($product_name) || empty($category) || $base_price <= 0) {
            $message = "Please fill all required fields with valid values";
            $message_type = 'error';
        } else {
            try {
                // Handle image upload if file is selected
                $image_path = isset($product['image_path']) ? $product['image_path'] : null;
                
                if (!empty($_FILES['image']['name'])) {
                    $upload_dir = "../assets/images/products/";
                    
                    // Create directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_name = $_FILES['image']['name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    
                    if (in_array($file_ext, $allowed_ext)) {
                        // Check file size (max 5MB)
                        if ($_FILES['image']['size'] <= 5000000) {
                            $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
                            $upload_path = $upload_dir . $new_file_name;
                            
                            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                                // Delete old image if updating
                                if ($editing && !empty($product['image_path']) && file_exists($product['image_path'])) {
                                    unlink($product['image_path']);
                                }
                                $image_path = $upload_path;
                            } else {
                                $message = "Failed to upload image. Please try again.";
                                $message_type = 'error';
                            }
                        } else {
                            $message = "Image size must be less than 5MB";
                            $message_type = 'error';
                        }
                    } else {
                        $message = "Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP";
                        $message_type = 'error';
                    }
                }
                
                if (empty($message)) {
                    if ($editing) {
                        // Update existing product - Fixed SQL query (removed updated_at = NOW())
                        $stmt = $pdo->prepare("
                            UPDATE products 
                            SET product_name = :name, description = :description, category = :category, 
                                base_price = :price, dimensions = :dimensions, is_active = :active, 
                                image_path = :image
                            WHERE product_id = :id
                        ");
                        $stmt->bindParam(':id', $product_id);
                    } else {
                        // Add new product - Fixed SQL query (removed created_at = NOW())
                        $stmt = $pdo->prepare("
                            INSERT INTO products (product_name, description, category, base_price, dimensions, is_active, image_path) 
                            VALUES (:name, :description, :category, :price, :dimensions, :active, :image)
                        ");
                    }
                    
                    $stmt->bindParam(':name', $product_name);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':category', $category);
                    $stmt->bindParam(':price', $base_price);
                    $stmt->bindParam(':dimensions', $dimensions);
                    $stmt->bindParam(':active', $is_active);
                    $stmt->bindParam(':image', $image_path);
                    $stmt->execute();
                    
                    $message = $editing ? "Product updated successfully!" : "Product added successfully!";
                    $message_type = 'success';
                    
                    if (!$editing) {
                        // Redirect to clear form if adding new product
                        header("Location: products.php?message=" . urlencode($message));
                        exit();
                    }
                }
            } catch(PDOException $e) {
                $message = "Database error: " . $e->getMessage();
                $message_type = 'error';
                error_log("Product save error: " . $e->getMessage());
            }
        }
    }

    // Handle product deletion/status toggle
    if (isset($_GET['delete']) && !empty($_GET['delete'])) {
        $product_id = $_GET['delete'];
        
        try {
            // Check if product is used in any orders before deleting
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id = :id");
            $stmt->bindParam(':id', $product_id);
            $stmt->execute();
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                // Set product to inactive instead of deleting
                $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE product_id = :id");
                $stmt->bindParam(':id', $product_id);
                $stmt->execute();
                $message = "Product has been deactivated since it's used in existing orders.";
            } else {
                // Delete the product and its image
                $stmt = $pdo->prepare("SELECT image_path FROM products WHERE product_id = :id");
                $stmt->bindParam(':id', $product_id);
                $stmt->execute();
                $prod = $stmt->fetch();
                
                if ($prod && !empty($prod['image_path']) && file_exists($prod['image_path'])) {
                    unlink($prod['image_path']);
                }
                
                $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = :id");
                $stmt->bindParam(':id', $product_id);
                $stmt->execute();
                $message = "Product deleted successfully!";
            }
            
            header("Location: products.php?message=" . urlencode($message));
            exit();
        } catch(PDOException $e) {
            $message = "Error: Please try again.";
            $message_type = 'error';
            error_log("Product delete error: " . $e->getMessage());
        }
    }

    // Handle status toggle
    if (isset($_GET['toggle_status']) && !empty($_GET['toggle_status'])) {
        $product_id = $_GET['toggle_status'];
        $new_status = isset($_GET['status']) ? ($_GET['status'] === 'true' ? 1 : 0) : 0;
        
        try {
            $stmt = $pdo->prepare("UPDATE products SET is_active = :status WHERE product_id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $product_id);
            $stmt->execute();
            
            $message = "Product status updated successfully!";
            header("Location: products.php?message=" . urlencode($message));
            exit();
        } catch(PDOException $e) {
            $message = "Error updating product status.";
            $message_type = 'error';
        }
    }

    // Get message from URL if redirected
    if (isset($_GET['message'])) {
        $message = $_GET['message'];
        $message_type = 'success';
    }

    // Filter by category and status
    $category_filter = isset($_GET['category']) ? $_GET['category'] : '';
    $status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : '';

    // Get product statistics
    try {
        $stats_stmt = $pdo->query("
            SELECT 
                COUNT(*) as total_products,
                COUNT(CASE WHEN is_active = true THEN 1 END) as active_products,
                COUNT(CASE WHEN is_active = false THEN 1 END) as inactive_products,
                COUNT(DISTINCT category) as total_categories,
                AVG(base_price) as avg_price,
                SUM(CASE WHEN is_active = true THEN base_price ELSE 0 END) as active_inventory_value
            FROM products
        ");
        $stats = $stats_stmt->fetch();
    } catch(PDOException $e) {
        $stats = ['total_products' => 0, 'active_products' => 0, 'inactive_products' => 0, 'total_categories' => 0, 'avg_price' => 0, 'active_inventory_value' => 0];
    }

    // Build query based on filters
    $where_conditions = [];
    $params = [];

    if (!empty($category_filter)) {
        $where_conditions[] = "category = :category";
        $params[':category'] = $category_filter;
    }

    if (!empty($status_filter)) {
        $where_conditions[] = "is_active = :status";
        $params[':status'] = ($status_filter === 'active') ? true : false;
    }

    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

    try {
        $stmt = $pdo->prepare("SELECT * FROM products $where_clause ORDER BY product_name");
        foreach ($params as $param => $value) {
            $stmt->bindValue($param, $value);
        }
        $stmt->execute();
        $products = $stmt->fetchAll();
        
        // Get distinct categories for filter
        $catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
        $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
    } catch(PDOException $e) {
        $message = "Error loading products: " . $e->getMessage();
        $message_type = 'error';
        $products = [];
        $categories = [];
    }
    ?>
    
    <!-- Products List View -->
    <div class="admin-header">
        <h2><i class="fas fa-box-open"></i> Products Management</h2>
        <div class="admin-user">
            <span><?php echo count($products); ?> Products Found</span>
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

    <!-- Statistics Cards -->
    <div class="summary-cards">
        <div class="summary-card orders">
            <h3><?php echo $stats['total_products']; ?></h3>
            <p>Total Products</p>
            <small><?php echo $stats['total_categories']; ?> categories</small>
        </div>
        <div class="summary-card revenue">
            <h3>₱<?php echo number_format($stats['active_inventory_value'], 2); ?></h3>
            <p>Active Inventory Value</p>
            <small>Avg: ₱<?php echo number_format($stats['avg_price'], 2); ?></small>
        </div>
        <div class="summary-card users">
            <h3><?php echo $stats['active_products']; ?></h3>
            <p>Active Products</p>
        </div>
        <div class="summary-card jobs">
            <h3><?php echo $stats['inactive_products']; ?></h3>
            <p>Inactive Products</p>
        </div>
    </div>

    <!-- Add/Edit Product Form -->
    <?php if ($editing || isset($_GET['add'])): ?>
        <div class="admin-card">
            <h3><i class="fas fa-<?php echo $editing ? 'edit' : 'plus'; ?>"></i> <?php echo $editing ? 'Edit Product' : 'Add New Product'; ?></h3>
            
            <form class="admin-form" action="<?php echo $editing ? htmlspecialchars($_SERVER["PHP_SELF"]) . '?edit=' . $product_id : htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div>
                        <div class="form-group">
                            <label for="product_name"><i class="fas fa-box"></i> Product Name *</label>
                            <input type="text" id="product_name" name="product_name" class="form-control" 
                                   value="<?php echo $editing ? htmlspecialchars($product['product_name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="category"><i class="fas fa-folder"></i> Category *</label>
                            <input type="text" id="category" name="category" class="form-control" list="categories" 
                                   value="<?php echo $editing ? htmlspecialchars($product['category']) : ''; ?>" required>
                            <datalist id="categories">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        
                        <div class="form-group">
                            <label for="base_price"><i class="fas fa-dollar-sign"></i> Base Price ($) *</label>
                            <input type="number" id="base_price" name="base_price" class="form-control" 
                                   step="0.01" min="0" value="<?php echo $editing ? $product['base_price'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="dimensions"><i class="fas fa-ruler"></i> Dimensions</label>
                            <input type="text" id="dimensions" name="dimensions" class="form-control" 
                                   value="<?php echo $editing ? htmlspecialchars($product['dimensions']) : ''; ?>" 
                                   placeholder="e.g., 8.5x11 inches">
                        </div>
                    </div>
                    
                    <div>
                        <div class="form-group">
                            <label for="description"><i class="fas fa-align-left"></i> Description</label>
                            <textarea id="description" name="description" class="form-control" rows="4"><?php echo $editing ? htmlspecialchars($product['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="image"><i class="fas fa-image"></i> Product Image</label>
                            <input type="file" id="image" name="image" class="form-control" accept="image/*">
                            <small class="form-text">Allowed formats: JPG, JPEG, PNG, GIF, WEBP (Max: 5MB)</small>
                            <?php if ($editing && !empty($product['image_path'])): ?>
                                <div class="current-image-preview">
                                    <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="Current product image" style="max-width: 150px; max-height: 150px; object-fit: cover; border-radius: 4px; margin-top: 10px;">
                                    <span style="display: block; margin-top: 5px; font-size: 0.9em; color: #666;">Current: <?php echo basename($product['image_path']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" id="is_active" name="is_active" 
                                       <?php echo (!$editing || ($editing && $product['is_active'])) ? 'checked' : ''; ?>>
                                <span class="checkmark"></span>
                                <i class="fas fa-toggle-on"></i> Active Product
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="save_product" class="admin-btn admin-btn-success">
                        <i class="fas fa-save"></i> <?php echo $editing ? 'Update Product' : 'Add Product'; ?>
                    </button>
                    <a href="products.php" class="admin-btn">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Add Product Button -->
        <div class="admin-card">
            <div class="action-buttons" style="justify-content: center;">
                <a href="products.php?add=1" class="admin-btn admin-btn-success">
                    <i class="fas fa-plus"></i> Add New Product
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Products Grid/List -->
    <div class="admin-card">
        <h3><i class="fas fa-th-large"></i> Products List</h3>
        
        <?php if (count($products) > 0): ?>
            <div class="products-grid">
                <?php foreach($products as $prod): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if (!empty($prod['image_path']) && file_exists($prod['image_path'])): ?>
                                <img src="<?php echo htmlspecialchars($prod['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($prod['product_name']); ?>">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="fas fa-image"></i>
                                    <span>No Image</span>
                                </div>
                            <?php endif; ?>
                            <div class="product-status">
                                <span class="status status-<?php echo $prod['is_active'] ? 'completed' : 'cancelled'; ?>">
                                    <?php echo $prod['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="product-info">
                            <h4><?php echo htmlspecialchars($prod['product_name']); ?></h4>
                            <p class="product-category">
                                <i class="fas fa-folder"></i> <?php echo htmlspecialchars($prod['category']); ?>
                            </p>
                            <p class="product-price">
                                <i class="fas fa-peso-sign"></i> <?php echo number_format($prod['base_price'], 2); ?>
                            </p>
                            <?php if (!empty($prod['dimensions'])): ?>
                                <p class="product-dimensions">
                                    <i class="fas fa-ruler"></i> <?php echo htmlspecialchars($prod['dimensions']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="product-actions">
                            <a href="products.php?id=<?php echo $prod['product_id']; ?>" 
                               class="admin-btn admin-btn-view" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="products.php?edit=<?php echo $prod['product_id']; ?>" 
                               class="admin-btn admin-btn-edit" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="javascript:void(0);" 
                               onclick="toggleProductStatus(<?php echo $prod['product_id']; ?>, <?php echo $prod['is_active'] ? 'false' : 'true'; ?>)" 
                               class="admin-btn <?php echo $prod['is_active'] ? 'admin-btn-delete' : 'admin-btn-success'; ?>" 
                               title="<?php echo $prod['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                <i class="fas fa-toggle-<?php echo $prod['is_active'] ? 'off' : 'on'; ?>"></i>
                            </a>
                            <a href="javascript:void(0);" 
                               onclick="deleteProduct(<?php echo $prod['product_id']; ?>)" 
                               class="admin-btn admin-btn-delete" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-products">
                <div class="no-products-content">
                    <i class="fas fa-box-open"></i>
                    <h3>No products found</h3>
                    <p>
                        <?php if (!empty($search) || !empty($category_filter) || !empty($status_filter)): ?>
                            No products match your current filters. Try adjusting your search criteria.
                        <?php else: ?>
                            Start by adding your first product to the inventory.
                        <?php endif; ?>
                    </p>
                    <?php if (empty($search) && empty($category_filter) && empty($status_filter)): ?>
                        <a href="products.php?add=1" class="admin-btn admin-btn-success">
                            <i class="fas fa-plus"></i> Add Your First Product
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php } ?>

<!-- JavaScript for Product Management -->
<script>
function toggleProductStatus(productId, newStatus) {
    const action = newStatus === 'true' ? 'activate' : 'deactivate';
    
    if (confirm(`Are you sure you want to ${action} this product?`)) {
        window.location.href = `products.php?toggle_status=${productId}&status=${newStatus}`;
    }
}

function deleteProduct(productId) {
    if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
        window.location.href = `products.php?delete=${productId}`;
    }
}

function toggleView() {
    const gridView = document.querySelector('.products-grid').parentElement;
    const tableView = document.getElementById('productsTable');
    const toggleBtn = document.getElementById('toggleViewBtn');
    
    if (tableView.style.display === 'none') {
        // Show table, hide grid
        tableView.style.display = 'block';
        gridView.style.display = 'none';
        toggleBtn.innerHTML = '<i class="fas fa-th-large"></i> Switch to Grid';
    } else {
        // Show grid, hide table
        tableView.style.display = 'none';
        gridView.style.display = 'block';
        toggleBtn.innerHTML = '<i class="fas fa-table"></i> Switch to Table';
    }
}

// Image preview for file upload
document.getElementById('image')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            let preview = document.getElementById('imagePreview');
            if (!preview) {
                preview = document.createElement('div');
                preview.id = 'imagePreview';
                preview.style.marginTop = '10px';
                e.target.parentElement.appendChild(preview);
            }
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Preview" style="max-width: 150px; max-height: 150px; object-fit: cover; border-radius: 4px;">
                <p style="margin-top: 5px; font-size: 0.9em; color: #666;">Preview: ${file.name}</p>
            `;
        };
        reader.readAsDataURL(file);
    }
});

// Confirmation before leaving unsaved form
let formChanged = false;
document.querySelectorAll('.admin-form input, .admin-form textarea, .admin-form select').forEach(input => {
    input.addEventListener('change', () => formChanged = true);
});

window.addEventListener('beforeunload', function(e) {
    if (formChanged) {
        e.preventDefault();
        e.returnValue = '';
    }
});

// Reset form changed flag on submit
document.querySelector('.admin-form')?.addEventListener('submit', () => formChanged = false);
</script>

<style>
/* Additional CSS for Products Management */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.product-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
}

.product-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.product-image {
    position: relative;
    height: 200px;
    overflow: hidden;
    background: #f8f9fa;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-image {
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #6c757d;
}

.no-image i {
    font-size: 3rem;
    margin-bottom: 0.5rem;
}

.product-status {
    position: absolute;
    top: 10px;
    right: 10px;
}

.product-info {
    padding: 1rem;
}

.product-info h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1.1rem;
    color: #333;
}

.product-info p {
    margin: 0.25rem 0;
    font-size: 0.9rem;
    color: #666;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.product-price {
    font-weight: bold;
    color: #28a745 !important;
}

.product-actions {
    padding: 1rem;
    border-top: 1px solid #eee;
    display: flex;
    gap: 0.5rem;
    justify-content: center;
}

.no-products {
    text-align: center;
    padding: 4rem 2rem;
}

.no-products-content i {
    font-size: 4rem;
    color: #dee2e6;
    margin-bottom: 1rem;
}

.no-products-content h3 {
    margin: 0 0 1rem 0;
    color: #6c757d;
}

.no-products-content p {
    color: #6c757d;
    margin-bottom: 2rem;
}

.product-detail-image {
    width: 100%;
    max-height: 300px;
    object-fit: cover;
    border-radius: 8px;
}

.product-image-container {
    text-align: center;
}

.image-info {
    margin-top: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    color: #6c757d;
    font-size: 0.9rem;
}

.no-image-placeholder {
    height: 200px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    color: #6c757d;
}

.no-image-placeholder i {
    font-size: 3rem;
    margin-bottom: 1rem;
}

.info-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid #f1f3f4;
}

.info-item:last-child {
    border-bottom: none;
}

.info-item strong {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #495057;
    font-weight: 600;
}

.table-actions {
    display: flex;
    gap: 0.25rem;
}

.admin-btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.8rem;
}

.current-image-preview {
    margin-top: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 4px;
}

.success-message {
    background-color: #d4edda;
    color: #155724;
    padding: 12px;
    border-radius: 4px;
    border: 1px solid #c3e6cb;
    display: flex;
    align-items: center;
    gap: 8px;
}

.error-message {
    background-color: #f8d7da;
    color: #721c24;
    padding: 12px;
    border-radius: 4px;
    border: 1px solid #f5c6cb;
    display: flex;
    align-items: center;
    gap: 8px;
}

@media (max-width: 768px) {
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .product-actions {
        flex-wrap: wrap;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
}
</style>

<?php include '../includes/admin_footer.php'; ?>