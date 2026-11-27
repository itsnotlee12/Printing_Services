<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Check if product ID is set
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$product_id = $_GET['id'];
$message = '';

// Fetch product details
try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = :id AND is_active = true");
    $stmt->bindParam(':id', $product_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $product = $stmt->fetch();
    } else {
        header("Location: products.php");
        exit();
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) {
        // Redirect to login if not logged in
        header("Location: login.php");
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $customizations = isset($_POST['customizations']) ? $_POST['customizations'] : '';
    
    try {
        // Check if user has a cart
        $stmt = $pdo->prepare("SELECT cart_id FROM cart WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $cart = $stmt->fetch();
            $cart_id = $cart['cart_id'];
        } else {
            // Create a new cart
            $stmt = $pdo->prepare("INSERT INTO cart (user_id) VALUES (:user_id) RETURNING cart_id");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $cart_id = $stmt->fetchColumn();
        }
        
        // Check if product already in cart
        $stmt = $pdo->prepare("SELECT * FROM cart_items WHERE cart_id = :cart_id AND product_id = :product_id");
        $stmt->bindParam(':cart_id', $cart_id);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // Update existing cart item
            $cart_item = $stmt->fetch();
            $new_quantity = $cart_item['quantity'] + $quantity;
            
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :quantity, customizations = :customizations WHERE cart_item_id = :id");
            $stmt->bindParam(':quantity', $new_quantity);
            $stmt->bindParam(':customizations', $customizations);
            $stmt->bindParam(':id', $cart_item['cart_item_id']);
            $stmt->execute();
        } else {
            // Add new cart item
            $stmt = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity, unit_price, customizations) VALUES (:cart_id, :product_id, :quantity, :unit_price, :customizations)");
            $stmt->bindParam(':cart_id', $cart_id);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->bindParam(':quantity', $quantity);
            $stmt->bindParam(':unit_price', $product['base_price']);
            $stmt->bindParam(':customizations', $customizations);
            $stmt->execute();
        }
        
        // Update cart last_updated time
        $stmt = $pdo->prepare("UPDATE cart SET last_updated = CURRENT_TIMESTAMP WHERE cart_id = :cart_id");
        $stmt->bindParam(':cart_id', $cart_id);
        $stmt->execute();
        
        $message = "Product added to cart successfully!";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// Get related products
try {
    $stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE category = :category 
        AND product_id != :product_id 
        AND is_active = true 
        LIMIT 3
    ");
    $stmt->bindParam(':category', $product['category']);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    $related_products = $stmt->fetchAll();
} catch(PDOException $e) {
    $related_products = [];
}
?>

<div class="container">
    <?php if (!empty($message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            <div style="margin-top: 10px; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="cart.php" class="btn" style="padding: 0.5rem 1rem; font-size: 0.9rem;">
                    <i class="fas fa-shopping-cart"></i> View Cart
                </a>
                <a href="products.php" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.9rem;">
                    <i class="fas fa-arrow-right"></i> Continue Shopping
                </a>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Product Details Card -->
    <div style="background: var(--bg-primary); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); margin-top: 3rem; margin-bottom: 2rem; border: 1px solid var(--border-color);">
        <div style="display: flex; flex-wrap: wrap;">
            <!-- Product Image -->
            <div style="flex: 1; min-width: 300px; padding: 2rem; display: flex; align-items: center; justify-content: center; background: var(--bg-tertiary);">
                <img src="<?php echo $product['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($product['product_name']); ?>" 
                     style="max-width: 100%; max-height: 400px; object-fit: contain; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
            </div>
            
            <!-- Product Info -->
            <div style="flex: 1; min-width: 300px; padding: 2.5rem;">
                <div style="display: inline-block; background: var(--bg-tertiary); color: var(--primary-color); padding: 0.5rem 1rem; border-radius: var(--radius-md); font-size: 0.875rem; margin-bottom: 1rem; font-weight: 600; border: 1px solid var(--primary-light);">
                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category']); ?>
                </div>
                
                <h1 style="font-size: 2rem; margin-bottom: 1rem; color: var(--text-primary);"><?php echo htmlspecialchars($product['product_name']); ?></h1>
                
                <div style="margin-bottom: 1.5rem;">
                    <div style="font-size: 2.5rem; font-weight: 700; color: var(--primary-color); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-peso-sign" style="font-size: 2rem;"></i><?php echo number_format($product['base_price'], 2); ?>
                    </div>
                    <?php if (isset($product['original_price']) && $product['original_price'] > $product['base_price']): ?>
                        <div style="font-size: 1rem; color: var(--text-secondary); text-decoration: line-through; margin-top: 0.5rem;">
                            ₱<?php echo number_format($product['original_price'], 2); ?>
                        </div>
                        <div style="font-size: 0.875rem; color: white; background: var(--primary-color); padding: 0.25rem 0.75rem; border-radius: var(--radius-md); display: inline-block; margin-top: 0.5rem;">
                            <i class="fas fa-percentage"></i> Save <?php echo number_format(($product['original_price'] - $product['base_price']) / $product['original_price'] * 100, 0); ?>%
                        </div>
                    <?php endif; ?>
                </div>
                
                <div style="margin-bottom: 1.5rem; padding: 1rem; background: var(--bg-secondary); border-radius: var(--radius-md);">
                    <p style="line-height: 1.7; margin: 0;"><?php echo htmlspecialchars($product['description']); ?></p>
                </div>
                
                <?php if (!empty($product['dimensions'])): ?>
                <div style="margin-bottom: 1.5rem; padding: 1rem; background: var(--bg-tertiary); border-radius: var(--radius-md); border-left: 4px solid var(--accent-color);">
                    <h3 style="font-size: 1.1rem; margin-bottom: 1rem; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-ruler-combined"></i> Specifications
                    </h3>
                    <div style="display: grid; gap: 0.5rem;">
                        <div style="display: flex;">
                            <span style="min-width: 120px; color: var(--text-secondary); font-weight: 500;"><i class="fas fa-expand-arrows-alt"></i> Dimensions:</span>
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($product['dimensions']); ?></span>
                        </div>
                        <?php if (!empty($product['weight'])): ?>
                        <div style="display: flex;">
                            <span style="min-width: 120px; color: var(--text-secondary); font-weight: 500;"><i class="fas fa-weight-hanging"></i> Weight:</span>
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($product['weight']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($product['material'])): ?>
                        <div style="display: flex;">
                            <span style="min-width: 120px; color: var(--text-secondary); font-weight: 500;"><i class="fas fa-cube"></i> Material:</span>
                            <span style="font-weight: 600;"><?php echo htmlspecialchars($product['material']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Add to Cart Form -->
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $product_id; ?>" method="post" style="background: var(--bg-secondary); padding: 1.5rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                    <div style="margin-bottom: 1.5rem;">
                        <label for="quantity" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--text-primary);">
                            <i class="fas fa-sort-numeric-up"></i> Quantity:
                        </label>
                        <div style="display: flex; align-items: center; gap: 0;">
                        <button type="button" class="quantity-btn" data-action="decrease" style="-webkit-appearance: none; width: 45px; height: 45px; background: var(--bg-tertiary); border: 2px solid var(--border-color); border-right: none; border-radius: var(--radius-md) 0 0 var(--radius-md); cursor: pointer; font-size: 1rem; display: flex; align-items: center; justify-content: center; transition: all var(--transition-fast);">
                            <i class="fas fa-minus"></i>
                        </button>
                        <input type="text" id="quantity" name="quantity" value="1" min="1" style="width: 80px; text-align: center; border: 2px solid var(--border-color); border-left: none; border-right: none; height: 45px; font-weight: 600; background: white; -webkit-appearance: none; -moz-appearance: textfield;">
                        <button type="button" class="quantity-btn" data-action="increase" style="-webkit-appearance: none; width: 45px; height: 45px; background: var(--bg-tertiary); border: 2px solid var(--border-color); border-left: none; border-radius: 0 var(--radius-md) var(--radius-md) 0; cursor: pointer; font-size: 1rem; display: flex; align-items: center; justify-content: center; transition: all var(--transition-fast);">
                            <i class="fas fa-plus"></i>
                        </button>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 1.5rem;">
                        <label for="customizations" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: var(--text-primary);">
                            <i class="fas fa-edit"></i> Special Instructions:
                        </label>
                        <textarea id="customizations" name="customizations" rows="3" style="width: 100%; padding: 0.875rem 1rem; border: 2px solid var(--border-color); border-radius: var(--radius-md); resize: vertical; font-family: inherit;" placeholder="Add any special requirements or customizations..."></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <button type="submit" name="add_to_cart" class="btn" style="flex: 2; min-width: 200px; font-size: 1.1rem; padding: 0.875rem 1.5rem;">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Product Features Tabs -->
    <div style="margin-bottom: 3rem;">
        <div class="product-tabs" style="display: flex; border-bottom: 1px solid var(--border-color); background: var(--bg-primary); border-radius: var(--radius-md) var(--radius-md) 0 0; overflow: hidden;">
            <button class="tab-btn active" data-target="details" style="padding: 1rem 2rem; background: var(--primary-color); color: white; border: none; font-weight: 600; cursor: pointer; transition: all var(--transition-fast); flex: 1;">
                <i class="fas fa-info-circle"></i> Details
            </button>
            <button class="tab-btn" data-target="shipping" style="padding: 1rem 2rem; background: var(--bg-primary); color: var(--text-primary); border: none; font-weight: 600; cursor: pointer; transition: all var(--transition-fast); flex: 1;">
                <i class="fas fa-store"></i> Pickup
            </button>
            <button class="tab-btn" data-target="reviews" style="padding: 1rem 2rem; background: var(--bg-primary); color: var(--text-primary); border: none; font-weight: 600; cursor: pointer; transition: all var(--transition-fast); flex: 1;">
                <i class="fas fa-star"></i> Reviews
            </button>
        </div>
        
        <div class="tab-content">
            <div id="details" class="tab-pane active" style="padding: 2rem; background: var(--bg-primary); border-radius: 0 0 var(--radius-md) var(--radius-md); border-top: none;">
                <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Product Details</h3>
                <p style="line-height: 1.7; margin-bottom: 1.5rem;"><?php echo htmlspecialchars($product['description']); ?></p>
                
                <h4 style="margin-top: 1.5rem; color: var(--text-primary);">Features & Benefits</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-top: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: var(--bg-secondary); border-radius: var(--radius-md);">
                        <i class="fas fa-palette" style="color: var(--primary-color); font-size: 1.5rem;"></i>
                        <span>High-quality printing with vibrant colors</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: var(--bg-secondary); border-radius: var(--radius-md);">
                        <i class="fas fa-medal" style="color: var(--accent-color); font-size: 1.5rem;"></i>
                        <span>Professional finishing options</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: var(--bg-secondary); border-radius: var(--radius-md);">
                        <i class="fas fa-clock" style="color: var(--secondary-color); font-size: 1.5rem;"></i>
                        <span>Fast turnaround time</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 1rem; background: var(--bg-secondary); border-radius: var(--radius-md);">
                        <i class="fas fa-cogs" style="color: var(--primary-color); font-size: 1.5rem;"></i>
                        <span>Customizable design options</span>
                    </div>
                </div>
            </div>
            
            <div id="shipping" class="tab-pane" style="display: none; padding: 2rem; background: var(--bg-primary); border-radius: 0 0 var(--radius-md) var(--radius-md); border-top: none;">
                <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Pickup Information</h3>
                <p style="margin-bottom: 1.5rem;">We offer both pickup and delivery options for your convenience.</p>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                    <div style="padding: 1.5rem; background: var(--bg-secondary); border-radius: var(--radius-md); border-left: 4px solid var(--primary-color);">
                        <h4 style="margin-top: 0; color: var(--primary-color); display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-store"></i> Pickup
                        </h4>
                        <p>You can pick up your order at our main store:</p>
                        <address style="margin: 1rem 0; padding-left: 1rem; border-left: 3px solid var(--primary-color); line-height: 1.6; font-style: normal;">
                            <strong>Main Store</strong><br>
                            123 Business Street<br>
                            Cebu City, Central Visayas 6000<br>
                            <i class="fas fa-phone"></i> Phone: (032) 123-4567<br>
                            <i class="fas fa-clock"></i> Hours: Monday-Saturday, 9:00 AM - 6:00 PM
                        </address>
                    </div>
                </div>
            </div>
            
            <div id="reviews" class="tab-pane" style="display: none; padding: 2rem; background: var(--bg-primary); border-radius: 0 0 var(--radius-md) var(--radius-md); border-top: none;">
                <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Customer Reviews</h3>
                
                <div style="display: flex; align-items: center; margin-bottom: 2rem; padding: 1.5rem; background: var(--bg-secondary); border-radius: var(--radius-md);">
                    <div style="font-size: 3rem; font-weight: 700; margin-right: 1.5rem; color: var(--primary-color);">4.8</div>
                    <div>
                        <div style="color: #FFC107; font-size: 1.5rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <div style="color: var(--text-secondary);">Based on 24 reviews</div>
                    </div>
                </div>
                
                <!-- Sample Reviews -->
                <div style="space-y: 1.5rem;">
                    <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div style="width: 40px; height: 40px; background: var(--primary-light); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary-dark);">JD</div>
                                <div style="font-weight: 600;">Juan Dela Cruz</div>
                            </div>
                            <div style="color: #FFC107;">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                        <div style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: 0.5rem;">2 weeks ago</div>
                        <p style="margin: 0; line-height: 1.6;">Great quality printing! The colors are vibrant and the paper quality is excellent. Will order again.</p>
                    </div>
                    
                    <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <div style="width: 40px; height: 40px; background: var(--primary-light); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--primary-dark);">MS</div>
                                <div style="font-weight: 600;">Maria Santos</div>
                            </div>
                            <div style="color: #FFC107;">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="far fa-star"></i>
                            </div>
                        </div>
                        <div style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: 0.5rem;">1 month ago</div>
                        <p style="margin: 0; line-height: 1.6;">Fast service and good quality prints. The only reason for 4 stars is that there was a slight delay in delivery.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
    <div style="margin-bottom: 3rem;">
        <h2 style="color: var(--primary-color); margin-bottom: 2rem;">You May Also Like</h2>
        <div class="products-container" style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
            <?php foreach($related_products as $related): ?>
                <div class="product-card">
                    <img src="<?php echo $related['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($related['product_name']); ?>">
                    <div class="details">
                        <h3><?php echo htmlspecialchars($related['product_name']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($related['description'], 0, 80)) . '...'; ?></p>
                        <p class="price">₱<?php echo number_format($related['base_price'], 2); ?></p>
                        <a href="product_details.php?id=<?php echo $related['product_id']; ?>" class="btn">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Back to Products Button -->
    <div style="margin-bottom: 3rem; text-align: center;">
        <a href="products.php" class="btn btn-outline" style="padding: 1rem 2rem; font-size: 1.1rem;">
            <i class="fas fa-arrow-left"></i> Back to Products
        </a>
    </div>
</div>

<script>
// Enhanced functionality for product details page
document.addEventListener('DOMContentLoaded', function() {
    // Quantity buttons functionality with animations
    const quantityInput = document.getElementById('quantity');
    const decreaseBtn = document.querySelector('.quantity-btn[data-action="decrease"]');
    const increaseBtn = document.querySelector('.quantity-btn[data-action="increase"]');
    
    if (decreaseBtn && increaseBtn && quantityInput) {
        decreaseBtn.addEventListener('click', function() {
            let value = parseInt(quantityInput.value);
            if (value > 1) {
                quantityInput.value = value - 1;
                animateQuantityChange(quantityInput);
            }
            createRippleEffect(this);
        });
        
        increaseBtn.addEventListener('click', function() {
            let value = parseInt(quantityInput.value);
            quantityInput.value = value + 1;
            animateQuantityChange(quantityInput);
            createRippleEffect(this);
        });
        
        // Button hover effects
        [decreaseBtn, increaseBtn].forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.background = 'var(--primary-light)';
                this.style.borderColor = 'var(--primary-color)';
                this.style.color = 'var(--primary-color)';
                this.style.transform = 'scale(1.05)';
            });
            
            btn.addEventListener('mouseleave', function() {
                this.style.background = 'var(--bg-tertiary)';
                this.style.borderColor = 'var(--border-color)';
                this.style.color = 'var(--text-primary)';
                this.style.transform = 'scale(1)';
            });
        });
    }
    
    // Tab functionality with smooth transitions
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabPanes = document.querySelectorAll('.tab-pane');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Remove active class from all buttons and panes
            tabButtons.forEach(btn => {
                btn.classList.remove('active');
                btn.style.background = 'var(--bg-primary)';
                btn.style.color = 'var(--text-primary)';
            });
            
            tabPanes.forEach(pane => {
                pane.classList.remove('active');
                pane.style.display = 'none';
            });
            
            // Add active class to clicked button
            this.classList.add('active');
            this.style.background = 'var(--primary-color)';
            this.style.color = 'white';
            
            // Show corresponding pane with animation
            const target = this.getAttribute('data-target');
            const targetPane = document.getElementById(target);
            targetPane.classList.add('active');
            targetPane.style.display = 'block';
            targetPane.style.opacity = '0';
            targetPane.style.transform = 'translateY(10px)';
            
            setTimeout(() => {
                targetPane.style.transition = 'all 0.3s ease';
                targetPane.style.opacity = '1';
                targetPane.style.transform = 'translateY(0)';
            }, 10);
        });
    });
    
    // Image zoom functionality
    const productImage = document.querySelector('img[alt*="<?php echo htmlspecialchars($product['product_name']); ?>"]');
    if (productImage) {
        productImage.style.cursor = 'zoom-in';
        productImage.addEventListener('click', function() {
            // Create modal for image zoom
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.9);
                z-index: 10000;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: zoom-out;
            `;
            
            const zoomedImage = this.cloneNode();
            zoomedImage.style.cssText = `
                max-width: 90%;
                max-height: 90%;
                object-fit: contain;
                border-radius: var(--radius-lg);
                box-shadow: var(--shadow-xl);
            `;
            
            modal.appendChild(zoomedImage);
            document.body.appendChild(modal);
            
            modal.addEventListener('click', function() {
                document.body.removeChild(modal);
            });
        });
    }
});

// Wishlist functionality
function toggleWishlist() {
    const icon = document.getElementById('wishlist-icon');
    const text = document.getElementById('wishlist-text');
    
    if (icon.classList.contains('far')) {
        icon.classList.remove('far');
        icon.classList.add('fas');
        icon.style.color = '#e74c3c';
        text.textContent = 'Wishlisted';
        // Here you would typically make an AJAX call to add to wishlist
    } else {
        icon.classList.remove('fas');
        icon.classList.add('far');
        icon.style.color = '';
        text.textContent = 'Wishlist';
        // Here you would typically make an AJAX call to remove from wishlist
    }
}

function animateQuantityChange(input) {
    input.style.transform = 'scale(1.1)';
    input.style.backgroundColor = 'var(--primary-light)';
    input.style.color = 'var(--primary-dark)';
    
    setTimeout(() => {
        input.style.transform = 'scale(1)';
        input.style.backgroundColor = 'white';
        input.style.color = 'var(--text-primary)';
    }, 200);
}

function createRippleEffect(element) {
    const ripple = document.createElement('span');
    const rect = element.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = rect.width / 2 - size / 2;
    const y = rect.height / 2 - size / 2;

    ripple.style.cssText = `
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.6);
        width: ${size}px;
        height: ${size}px;
        left: ${x}px;
        top: ${y}px;
        animation: ripple 0.6s linear;
        pointer-events: none;
    `;

    element.style.position = 'relative';
    element.style.overflow = 'hidden';
    element.appendChild(ripple);

    setTimeout(() => {
        if (ripple.parentNode) {
            ripple.parentNode.removeChild(ripple);
        }
    }, 600);
}
</script>

<?php include '../includes/footer.php'; ?>