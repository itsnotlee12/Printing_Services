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

// Handle remove from cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_item'])) {
    $cart_item_id = $_POST['cart_item_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE cart_item_id = :id");
        $stmt->bindParam(':id', $cart_item_id);
        $stmt->execute();
        
        $message = "Item removed from cart successfully!";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Handle update quantity
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_quantity'])) {
    $cart_item_id = $_POST['cart_item_id'];
    $quantity = $_POST['quantity'];
    
    try {
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :quantity WHERE cart_item_id = :id");
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':id', $cart_item_id);
        $stmt->execute();
        
        $message = "Cart updated successfully!";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Fetch cart items
try {
    $stmt = $pdo->prepare("
        SELECT ci.*, p.product_name, p.image_path 
        FROM cart_items ci
        JOIN cart c ON ci.cart_id = c.cart_id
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
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<div class="container">
    <h1>Your Shopping Cart</h1>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($cart_items) && count($cart_items) > 0): ?>
        <!-- Cart Items -->
        <?php foreach($cart_items as $item): ?>
            <div class="cart-item">
                <img src="<?php echo $item['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" alt="<?php echo $item['product_name']; ?>">
                
                <div class="cart-item-info">
                    <h3><?php echo $item['product_name']; ?></h3>
                    <p class="price">₱<?php echo number_format($item['unit_price'], 2); ?> x 
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" style="display: inline;">
                            <input type="hidden" name="cart_item_id" value="<?php echo $item['cart_item_id']; ?>">
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" style="width: 60px; padding: 5px; border: 1px solid var(--border-color); border-radius: var(--radius-sm);">
                            <button type="submit" name="update_quantity" class="btn" style="padding: 5px 12px; font-size: 0.8rem; margin-left: 5px;">
                                <i class="fas fa-sync-alt"></i> Update
                            </button>
                        </form>
                    </p>
                    <p><strong>Subtotal:</strong> ₱<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></p>
                    <?php if (!empty($item['customizations'])): ?>
                        <p><strong>Special Instructions:</strong> <?php echo $item['customizations']; ?></p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <input type="hidden" name="cart_item_id" value="<?php echo $item['cart_item_id']; ?>">
                        <button type="submit" name="remove_item" class="btn" style="background: #dc3545; border-color: #dc3545;">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Cart Total -->
        <div class="cart-total">
            <p style="margin-bottom: 0;"><strong>Total:</strong> <span style="color: var(--primary-color); font-size: 1.8rem;">₱<?php echo number_format($total, 2); ?></span></p>
        </div>
        
        <div style="text-align: right; margin: 20px 0; display: flex; gap: 1rem; justify-content: flex-end; flex-wrap: wrap;">
            <a href="products.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Continue Shopping
            </a>
            <a href="checkout.php" class="btn">
                <i class="fas fa-credit-card"></i> Proceed to Checkout
            </a>
        </div>
    <?php else: ?>
        <div style="background: white; padding: 40px; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); margin: 20px 0; text-align: center; border: 1px solid var(--border-color);">
            <div style="font-size: 4rem; color: var(--text-light); margin-bottom: 1rem;">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <h3 style="color: var(--text-primary);">Your cart is empty</h3>
            <p style="color: var(--text-secondary); margin-bottom: 2rem;">Looks like you haven't added any items to your cart yet.</p>
            <a href="products.php" class="btn">
                <i class="fas fa-shopping-bag"></i> Browse Products
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>