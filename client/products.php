<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Get filters
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query based on filters
$whereConditions = ["is_active = true"];
$params = [];

if (!empty($category)) {
    $whereConditions[] = "category = :category";
    $params[':category'] = $category;
}

if (!empty($search)) {
    $whereConditions[] = "(product_name LIKE :search OR description LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$whereClause = implode(' AND ', $whereConditions);
$sql = "SELECT * FROM products WHERE " . $whereClause . " ORDER BY product_name";

// Execute query
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    
    // Get all unique categories for dropdown
    $catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE is_active = true ORDER BY category");
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<main>
    <div class="container">
        <h1>Our Products</h1>
        
        <!-- Search and Filter Form -->
        <form method="GET" action="products.php" class="filter-form">
            <div class="filter-group">
                <label for="search">
                    <i class="fas fa-search"></i> Search Products
                </label>
                <input type="text" 
                       id="search" 
                       name="search" 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Search by name or description..." 
                       class="form-control">
            </div>
            
            <div class="filter-group">
                <label for="category">
                    <i class="fas fa-filter"></i> Category
                </label>
                <select id="category" 
                        name="category" 
                        class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" 
                                <?php echo ($category == $cat) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-actions">
                <button type="submit" class="btn">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="products.php" class="btn clear-filters">
                    <i class="fas fa-times"></i> Clear
                </a>
            </div>
        </form>
        
        <!-- Results Summary -->
        <?php if (!empty($search) || !empty($category)): ?>
            <div class="alert alert-info">
                <strong><i class="fas fa-info-circle"></i> Showing results for:</strong>
                <?php if (!empty($search)): ?>
                    Search: "<?php echo htmlspecialchars($search); ?>"
                <?php endif; ?>
                <?php if (!empty($category)): ?>
                    <?php echo !empty($search) ? ' | ' : ''; ?>Category: "<?php echo htmlspecialchars($category); ?>"
                <?php endif; ?>
                (<?php echo count($products); ?> product<?php echo count($products) != 1 ? 's' : ''; ?> found)
            </div>
        <?php endif; ?>
        
        <!-- Products Display -->
        <div class="products-container" style="margin-bottom: 24px;">
            <?php if(isset($products) && count($products) > 0): ?>
                <?php foreach($products as $product): ?>
                    <div class="product-card">
                        <img src="<?php echo $product['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                        <div class="details">
                            <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($product['description'], 0, 80)) . '...'; ?></p>
                            <p class="price">₱<?php echo number_format($product['base_price'], 2); ?></p>
                            <a href="product_details.php?id=<?php echo $product['product_id']; ?>" class="btn">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666; grid-column: 1 / -1;">
                    <div style="font-size: 4rem; color: var(--text-light); margin-bottom: 1rem;">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>No products found</h3>
                    <?php if (!empty($search) || !empty($category)): ?>
                        <p>Try adjusting your search criteria or <a href="products.php" style="color: var(--primary-color);">view all products</a>.</p>
                    <?php else: ?>
                        <p>No products are currently available.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>