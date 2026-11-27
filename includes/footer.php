</main>
    
    <footer>
        <div class="footer-bottom">
            <p style="margin: 0;">&copy; <?php echo date('Y'); ?> Printing Services. All Rights Reserved.</p>
        </div>
    </footer>
    
    <!-- Back to Top Button -->
    <a href="#" id="back-to-top" style="position: fixed; bottom: 20px; right: 20px; background: var(--primary-color); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; justify-content: center; align-items: center; box-shadow: var(--shadow-md); opacity: 0; visibility: hidden; transition: all 0.3s ease;">
        <i class="fas fa-arrow-up"></i>
    </a>
    
    <script>
        // Back to Top Button
        document.addEventListener('DOMContentLoaded', function() {
            var backToTopBtn = document.getElementById('back-to-top');
            
            if (backToTopBtn) {
                // Show/hide button based on scroll position
                window.addEventListener('scroll', function() {
                    if (window.pageYOffset > 300) {
                        backToTopBtn.style.opacity = '1';
                        backToTopBtn.style.visibility = 'visible';
                    } else {
                        backToTopBtn.style.opacity = '0';
                        backToTopBtn.style.visibility = 'hidden';
                    }
                });
                
                // Smooth scroll to top when clicked
                backToTopBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.scrollTo({top: 0, behavior: 'smooth'});
                });
            }
        });
    </script>
    
    <!-- Main JavaScript -->
    <script src="../assets/js/main.js"></script>
</body>
</html>