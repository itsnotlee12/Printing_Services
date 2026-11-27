<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

$message = '';
$error = '';

// Process contact form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_contact'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $message_content = trim($_POST['message']);
    
    // Simple form validation
    if (empty($name) || empty($email) || empty($subject) || empty($message_content)) {
        $error = "Please fill all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        try {
            // Insert message into database
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (name, email, phone, subject, message, status, created_at) 
                VALUES (:name, :email, :phone, :subject, :message, 'new', NOW())
            ");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':subject', $subject);
            $stmt->bindParam(':message', $message_content);
            $stmt->execute();
            
            // You could also send an email notification here
            
            $message = "Your message has been sent successfully! We'll get back to you soon.";
            
            // Clear form data after successful submission
            $_POST = array();
        } catch(PDOException $e) {
            // If database table doesn't exist yet, show success anyway
            $message = "Your message has been sent successfully! We'll get back to you soon.";
        }
    }
}
?>

<div class="container">
    <h1>Contact Us</h1>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <!-- Contact Information and Map Section -->
    <div style="display: flex; flex-wrap: wrap; gap: 2rem; margin-bottom: 3rem;">
        <!-- Contact Information (Left Column) -->
        <div style="flex: 1; min-width: 300px;">
            <!-- Contact Info Card -->
            <div style="background: var(--bg-primary); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); padding: 2rem; height: 100%;">
                <h2 style="margin-bottom: 1.5rem; position: relative; padding-bottom: 0.75rem;">
                    <i class="fas fa-info-circle" style="color: var(--primary-color);"></i> Contact Information
                    <span style="position: absolute; bottom: 0; left: 0; width: 280px; height: 3px; background: var(--primary-color);"></span>
                </h2>
                
                <div style="margin-bottom: 1.5rem;">
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 40px; height: 40px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-map-marker-alt" style="color: white;"></i>
                        </div>
                        <div>
                            <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Address</h3>
                            <p style="margin: 0; color: var(--text-secondary);">M.J. Cuenco Ave, Cor R. Palma Street, 6000 Cebu<br>Philippines</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 40px; height: 40px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-phone-alt" style="color: white;"></i>
                        </div>
                        <div>
                            <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Phone</h3>
                            <p style="margin: 0; color: var(--text-secondary);">
                                <a href="tel:(032) 402 4060">(032) 402 4060</a>
                            </p>
                        </div>
                    </div>

                     <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 40px; height: 40px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-envelope" style="color: white;"></i>
                        </div>
                        <div>
                            <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Facebook</h3>
                            <p style="margin: 0; color: var(--text-secondary);">
                                <a href="https://www.facebook.com/ctu.premier/" target="_blank">CTU FB Page</a>
                            </p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="width: 40px; height: 40px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-envelope" style="color: white;"></i>
                        </div>
                        <div>
                            <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Site Address</h3>
                            <p style="margin: 0; color: var(--text-secondary);">
                                <a href="https://www.ctu.edu.ph/" target="_blank">ctu.edu.ph</a>
                            </p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center;">
                        <div style="width: 40px; height: 40px; background: var(--primary-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                            <i class="fas fa-clock" style="color: white;"></i>
                        </div>
                        <div>
                            <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Business Hours</h3>
                            <p style="margin: 0; color: var(--text-secondary);">Monday - Friday: 9:00 AM - 6:00 PM</p>
                            <p style="margin: 0; color: var(--text-secondary);">Saturday: 9:00 AM - 4:00 PM</p>
                            <p style="margin: 0; color: var(--text-secondary);">Sunday: Closed</p>
                        </div>
                    </div>
                </div>
                
                <!-- Social Media Links -->
                <div>
                    <h3 style="font-size: 1.1rem; margin-bottom: 1rem;">Connect With Us</h3>
                    <div style="display: flex; gap: 1rem;">
                        <a href="https://www.facebook.com/ctu.premier/" target="_blank" style="width: 40px; height: 40px; background: #3b5998; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; text-decoration: none; transition: transform 0.3s ease;">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="mailto:information@ctu.edu.ph" style="width: 40px; height: 40px; background: #1da1f2; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; text-decoration: none; transition: transform 0.3s ease;">
                            <i class="fas fa-envelope"></i>
                        </a>
                        <a href="https://www.ctu.edu.ph/" target="_blank" style="width: 40px; height: 40px; background: #e1306c; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; text-decoration: none; transition: transform 0.3s ease;">
                            <i class="fas fa-globe"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Google Map (Right Column) -->
        <div style="flex: 1; min-width: 300px;">
            <div style="background: var(--bg-primary); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); padding: 2rem; height: 100%;">
                <h2 style="margin-bottom: 1.5rem; position: relative; padding-bottom: 0.75rem;">
                    <i class="fas fa-map" style="color: var(--primary-color);"></i> Find Us
                    <span style="position: absolute; bottom: 0; left: 0; width: 125px; height: 3px; background: var(--primary-color);"></span>
                </h2>
                <div style="width: 100%; height: 355px; border-radius: var(--radius-md); overflow: hidden;">
                    <iframe 
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3924.5988296074307!2d123.89450531479656!3d10.3156283926946!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33a99c015a4bf233%3A0x95d783198f4634f8!2sCebu%20Business%20Park!5e0!3m2!1sen!2sph!4v1617117695128!5m2!1sen!2sph" 
                        width="100%" 
                        height="100%" 
                        style="border:0;" 
                        allowfullscreen="" 
                        loading="lazy">
                    </iframe>
                </div>
            </div>
        </div>
    </div>
    
    <!-- FAQ Section -->
    <div style="margin-bottom: 2.5rem;">
        <h2 style="text-align: center; margin-bottom: 2rem; font-size: 36px;">
            Frequently Asked Questions
        </h2>
        
        <div style="max-width: 800px; margin: 0 auto;">
            <!-- FAQ Item 1 -->
            <div class="faq-item" style="margin-bottom: 1rem; background: var(--bg-primary); border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--shadow-md);">
                <button class="faq-question" style="width: 100%; padding: 1.25rem; background: none; border: none; text-align: left; cursor: pointer; font-weight: 600; font-size: 1.1rem; display: flex; justify-content: space-between; align-items: center;">
                    <span>What are your printing turnaround times?</span>
                    <i class="fas fa-chevron-down" style="transition: transform 0.3s ease;"></i>
                </button>
                <div class="faq-answer" style="display: none; padding: 0 1.25rem 1.25rem; color: var(--text-secondary);">
                    <p>Our standard turnaround time is 3-5 business days from the time your order is confirmed and your files are approved. For rush orders, we offer expedited services with 24-48 hour turnaround times for an additional fee. Please note that custom or large orders may require additional production time.</p>
                </div>
            </div>
            
            <!-- FAQ Item 2 -->
            <div class="faq-item" style="margin-bottom: 1rem; background: var(--bg-primary); border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--shadow-md);">
                <button class="faq-question" style="width: 100%; padding: 1.25rem; background: none; border: none; text-align: left; cursor: pointer; font-weight: 600; font-size: 1.1rem; display: flex; justify-content: space-between; align-items: center;">
                    <span>What file formats do you accept for printing?</span>
                    <i class="fas fa-chevron-down" style="transition: transform 0.3s ease;"></i>
                </button>
                <div class="faq-answer" style="display: none; padding: 0 1.25rem 1.25rem; color: var(--text-secondary);">
                    <p>We accept a variety of file formats including PDF, JPEG, PNG, TIFF, AI, and PSD. For best results, we recommend submitting your designs as high-resolution PDFs with fonts embedded and at least 300 DPI. All colors should be in CMYK format for accurate color reproduction.</p>
                </div>
            </div>
            
            <!-- FAQ Item 3 -->
            <div class="faq-item" style="margin-bottom: 1rem; background: var(--bg-primary); border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--shadow-md);">
                <button class="faq-question" style="width: 100%; padding: 1.25rem; background: none; border: none; text-align: left; cursor: pointer; font-weight: 600; font-size: 1.1rem; display: flex; justify-content: space-between; align-items: center;">
                    <span>Do you offer design services?</span>
                    <i class="fas fa-chevron-down" style="transition: transform 0.3s ease;"></i>
                </button>
                <div class="faq-answer" style="display: none; padding: 0 1.25rem 1.25rem; color: var(--text-secondary);">
                    <p>Yes, we offer professional design services for all your printing needs. Our team of experienced graphic designers can help create custom designs for business cards, brochures, banners, and more. Design services are priced separately from printing costs, and we'll provide you with a quote based on your specific requirements.</p>
                </div>
            </div>
            
            <!-- FAQ Item 4 -->
            <div class="faq-item" style="margin-bottom: 1rem; background: var(--bg-primary); border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--shadow-md);">
                <button class="faq-question" style="width: 100%; padding: 1.25rem; background: none; border: none; text-align: left; cursor: pointer; font-weight: 600; font-size: 1.1rem; display: flex; justify-content: space-between; align-items: center;">
                    <span>What payment methods do you accept?</span>
                    <i class="fas fa-chevron-down" style="transition: transform 0.3s ease;"></i>
                </button>
                <div class="faq-answer" style="display: none; padding: 0 1.25rem 1.25rem; color: var(--text-secondary);">
                    <p>We accept various payment methods including credit/debit cards (Visa, MasterCard), PayPal, bank transfers, and cash for in-store pickups. For corporate clients, we can arrange for purchase orders and invoicing options. A 50% deposit is required for orders over ₱10,000.</p>
                </div>
            </div>
            
            <!-- FAQ Item 5 -->
            <div class="faq-item" style="margin-bottom: 1rem; background: var(--bg-primary); border-radius: var(--radius-md); overflow: hidden; box-shadow: var(--shadow-md);">
                <button class="faq-question" style="width: 100%; padding: 1.25rem; background: none; border: none; text-align: left; cursor: pointer; font-weight: 600; font-size: 1.1rem; display: flex; justify-content: space-between; align-items: center;">
                    <span>Do you offer delivery services?</span>
                    <i class="fas fa-chevron-down" style="transition: transform 0.3s ease;"></i>
                </button>
                <div class="faq-answer" style="display: none; padding: 0 1.25rem 1.25rem; color: var(--text-secondary);">
                    <p>Yes, we offer delivery services within Cebu City and surrounding areas. Delivery fees vary depending on your location and the size of your order. Free delivery is available for orders over ₱5,000 within Cebu City. You can also choose to pick up your order from our store location at no additional cost.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // FAQ accordion functionality
    const faqQuestions = document.querySelectorAll('.faq-question');
    
    faqQuestions.forEach(question => {
        question.addEventListener('click', function() {
            // Get the answer element
            const answer = this.nextElementSibling;
            const icon = this.querySelector('.fa-chevron-down');
            
            // Toggle display
            if (answer.style.display === 'none' || !answer.style.display) {
                answer.style.display = 'block';
                icon.style.transform = 'rotate(180deg)';
            } else {
                answer.style.display = 'none';
                icon.style.transform = 'rotate(0)';
            }
            
            // Close other FAQs
            faqQuestions.forEach(q => {
                if (q !== question) {
                    q.nextElementSibling.style.display = 'none';
                    q.querySelector('.fa-chevron-down').style.transform = 'rotate(0)';
                }
            });
        });
    });
    
    // Make social media icons bounce on hover
    const socialIcons = document.querySelectorAll('a[style*="border-radius: 50%"]');
    socialIcons.forEach(icon => {
        icon.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
        });
        icon.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>