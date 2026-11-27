<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Fetch featured products
try {
    $stmt = $pdo->query("SELECT * FROM products WHERE is_active = true LIMIT 6");
    $products = $stmt->fetchAll();
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<!-- Hero Section with Video Background -->
<section id="showcase">
    <video autoplay muted loop>
        <source src="../assets/videos/landing-page-video.mp4" type="video/mp4">
        <!-- Fallback for older browsers -->
    </video>
    
    <div class="container">
        <h1 class="fade-in-up">Premium Printing Services</h1>
        <p class="fade-in-up">High-quality printing solutions for businesses and individuals</p>
        <div class="cta-buttons fade-in-up">
            <a href="#services" class="btn btn-secondary">
                <i class="fas fa-info-circle"></i> Learn More
            </a>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section style="padding: 3rem 0; background-color: var(--bg-primary);">
    <div class="container">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-around; text-align: center;">
            <div style="flex: 1; min-width: 200px; padding: 1.5rem;">
                <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                    <i class="fas fa-users"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0;">2,500+</p>
                <p style="color: var(--text-secondary);">Happy Customers</p>
            </div>
            
            <div style="flex: 1; min-width: 200px; padding: 1.5rem;">
                <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                    <i class="fas fa-print"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0;">10,000+</p>
                <p style="color: var(--text-secondary);">Projects Completed</p>
            </div>
            
            <div style="flex: 1; min-width: 200px; padding: 1.5rem;">
                <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                    <i class="fas fa-star"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0;">4.9</p>
                <p style="color: var(--text-secondary);">Customer Rating</p>
            </div>
            
            <div style="flex: 1; min-width: 200px; padding: 1.5rem;">
                <div style="font-size: 3rem; font-weight: 700; color: var(--primary-color); margin-bottom: 0.5rem;">
                    <i class="fas fa-clock"></i>
                </div>
                <p style="font-size: 2.5rem; font-weight: 700; margin: 0;">10+</p>
                <p style="color: var(--text-secondary);">Years Experience</p>
            </div>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section id="featured-products">
    <div class="container">
        <h2>Featured Products</h2>
        <div class="products-container">
            <?php if(isset($products) && count($products) > 0): ?>
                <?php foreach($products as $product): ?>
                    <div class="product-card">
                        <img src="<?php echo $product['image_path'] ?: '../assets/images/product-placeholder.jpg'; ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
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
                <p>No products available at the moment.</p>
            <?php endif; ?>
        </div>
        <div class="text-center mt-4">
            <a href="products.php" class="btn btn-outline">View All Products <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>

<!-- Services Section with Modern Cards -->
<section id="services" style="background-color: var(--bg-tertiary);">
    <div class="container">
        <h2>Our Services</h2>
        <div class="services-grid">
            <div class="service-card">
                <div class="icon">
                    <i class="fas fa-building"></i>
                </div>
                <h3>Business Printing</h3>
                <p>Professional printing solutions for your business needs including business cards, letterheads, and marketing materials.</p>
                <a href="products.php?category=Business" class="btn btn-outline" style="margin-top: 1rem;">Learn More</a>
            </div>
            
            <div class="service-card">
                <div class="icon">
                    <i class="fas fa-expand"></i>
                </div>
                <h3>Large Format</h3>
                <p>High-quality large format printing for posters, banners, and signage that make a big impact.</p><br>
                <a href="products.php?category=LargeFormat" class="btn btn-outline" style="margin-top: 1rem;">Learn More</a>
            </div>
            
            <div class="service-card">
                <div class="icon">
                    <i class="fas fa-paint-brush"></i>
                </div>
                <h3>Custom Solutions</h3>
                <p>Personalized printing services tailored to your specific requirements and specifications.</p><br>
                <a href="products.php?category=Custom" class="btn btn-outline" style="margin-top: 1rem;">Learn More</a>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section with Timeline -->
<section id="how-it-works">
    <div class="container">
        <h2>How It Works</h2>
        
        <div style="max-width: 800px; margin: 0 auto; position: relative;">
            <!-- Timeline Line -->
            <div style="position: absolute; top: 0; bottom: 0; left: 50%; width: 4px; background-color: var(--primary-color); transform: translateX(-50%);"></div>
            
            <!-- Step 1 -->
            <div style="display: flex; margin-bottom: 3rem; position: relative;">
                <div style="flex: 1; padding-right: 2rem; text-align: right;">
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">Choose Products</h3>
                    <p>Browse our range of high-quality printing products and select what you need.</p>
                </div>
                <div style="width: 50px; height: 50px; background-color: var(--primary-color); border-radius: 50%; display: flex; justify-content: center; align-items: center; color: white; font-weight: bold; z-index: 1; position: relative;">1</div>
                <div style="flex: 1; padding-left: 2rem;"></div>
            </div>
            
            <!-- Step 2 -->
            <div style="display: flex; margin-bottom: 3rem; position: relative;">
                <div style="flex: 1; padding-right: 2rem;"></div>
                <div style="width: 50px; height: 50px; background-color: var(--primary-color); border-radius: 50%; display: flex; justify-content: center; align-items: center; color: white; font-weight: bold; z-index: 1; position: relative;">2</div>
                <div style="flex: 1; padding-left: 2rem;">
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">Upload Files</h3>
                    <p>Upload your design files or use our templates to create your perfect print.</p>
                </div>
            </div>
            
            <!-- Step 3 -->
            <div style="display: flex; margin-bottom: 3rem; position: relative;">
                <div style="flex: 1; padding-right: 2rem; text-align: right;">
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">Place Order</h3>
                    <p>Complete your order, make payment, and we'll handle the rest.</p>
                </div>
                <div style="width: 50px; height: 50px; background-color: var(--primary-color); border-radius: 50%; display: flex; justify-content: center; align-items: center; color: white; font-weight: bold; z-index: 1; position: relative;">3</div>
                <div style="flex: 1; padding-left: 2rem;"></div>
            </div>
            
            <!-- Step 4 -->
            <div style="display: flex; position: relative;">
                <div style="flex: 1; padding-right: 2rem;"></div>
                <div style="width: 50px; height: 50px; background-color: var(--primary-color); border-radius: 50%; display: flex; justify-content: center; align-items: center; color: white; font-weight: bold; z-index: 1; position: relative;">4</div>
                <div style="flex: 1; padding-left: 2rem;">
                    <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">Pickup</h3>
                    <p>Your printed products will be ready for pickup at our stores.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section style="background-color: var(--bg-tertiary);">
    <div class="container">
        <h2>What Our Customers Say</h2>
        
        <div style="display: flex; flex-wrap: wrap; gap: 2rem; justify-content: center;">
            <!-- Testimonial 1 -->
            <div style="flex: 1; min-width: 300px; max-width: 400px; background: var(--bg-primary); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); position: relative;">
                <div style="color: var(--primary-color); font-size: 3rem; position: absolute; top: -1.5rem; left: 1.5rem; opacity: 0.2;">❝</div>
                <p style="margin-bottom: 1.5rem; font-style: italic;">Printing Services has been our go-to printing partner for all our marketing materials. Their quality and service are consistently outstanding!</p>
                <div style="display: flex; align-items: flex-end;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background-color: var(--primary-light); margin-right: 1rem; display: flex; justify-content: center; align-items: center; color: var(--primary-dark); font-weight: bold;">JD</div>
                    <div>
                        <p style="margin: 0; font-weight: 600;">Juan Dela Cruz</p>
                        <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">Marketing Director, ABC Company</p>
                    </div>
                </div>
            </div>
            
            <!-- Testimonial 2 -->
            <div style="flex: 1; min-width: 300px; max-width: 400px; background: var(--bg-primary); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); position: relative;">
                <div style="color: var(--primary-color); font-size: 3rem; position: absolute; top: -1.5rem; left: 1.5rem; opacity: 0.2;">❝</div>
                <p style="margin-bottom: 1.5rem; font-style: italic;">I needed urgent business cards for a conference, and PrintHub delivered them in record time without compromising on quality. Highly recommended!</p>
                <div style="display: flex; align-items: flex-end;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background-color: var(--primary-light); margin-right: 1rem; display: flex; justify-content: center; align-items: center; color: var(--primary-dark); font-weight: bold;">MR</div>
                    <div>
                        <p style="margin: 0; font-weight: 600;">Maria Reyes</p>
                        <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">Small Business Owner</p>
                    </div>
                </div>
            </div>
            
            <!-- Testimonial 3 -->
            <div style="flex: 1; min-width: 300px; max-width: 400px; background: var(--bg-primary); padding: 2rem; border-radius: var(--radius-lg); box-shadow: var(--shadow-md); position: relative;">
                <div style="color: var(--primary-color); font-size: 3rem; position: absolute; top: -1.5rem; left: 1.5rem; opacity: 0.2;">❝</div>
                <p style="margin-bottom: 1.5rem; font-style: italic;">The quality of my wedding invitations exceeded my expectations. The team was patient with my revisions and delivered a perfect result. Thank you!</p>
                <div style="display: flex; align-items: flex-end;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background-color: var(--primary-light); margin-right: 1rem; display: flex; justify-content: center; align-items: center; color: var(--primary-dark); font-weight: bold;">AP</div>
                    <div>
                        <p style="margin: 0; font-weight: 600;">Anna Pascual</p>
                        <p style="margin: 0; font-size: 0.9rem; color: var(--text-secondary);">Event Planner</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Section -->
<section style="background: var(--gradient-primary); color: white; text-align: center; padding: 4rem 0;">
    <div class="container">
        <h2 style="color: white;">Ready to Get Started?</h2>
        <p style="max-width: 600px; margin: 1.5rem auto; margin-top: -1.5rem;">Experience high-quality printing services for your business or personal needs. Our team is ready to bring your ideas to life.</p>
        <div style="margin-top: 2rem;">
            <a href="products.php" class="btn" style="background: white; color: var(--primary-color); margin-right: 1rem;">
                <i class="fas fa-shopping-cart"></i> Shop Now
            </a>
            <a href="contact.php" class="btn btn-secondary">
                <i class="fas fa-envelope"></i> Contact Us
            </a>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>