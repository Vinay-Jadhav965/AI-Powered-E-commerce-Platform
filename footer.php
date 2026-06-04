</div>
    </main>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About Us</h3>
                    <p>AI-Powered E-commerce Platform providing personalized shopping experiences with intelligent product recommendations.</p>
                </div>
                
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="products.php">Products</a></li>
                        <li><a href="categories.php">Categories</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Customer Service</h3>
                    <ul>
                        <li><a href="help.php">Help Center</a></li>
                        <li><a href="shipping.php">Shipping Info</a></li>
                        <li><a href="returns.php">Returns</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                        <li><a href="terms.php">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>Contact Us</h3>
                    <ul>
                        <li>📧 support@ai-ecommerce.com</li>
                        <li>📞 1-800-AI-SHOP</li>
                        <li>📍 123 Tech Street, Silicon Valley, CA 94000</li>
                    </ul>
                    <div style="margin-top: 15px;">
                        <a href="#" style="color: #bdc3c7; margin-right: 10px;">📘 Facebook</a>
                        <a href="#" style="color: #bdc3c7; margin-right: 10px;">🐦 Twitter</a>
                        <a href="#" style="color: #bdc3c7; margin-right: 10px;">📷 Instagram</a>
                        <a href="#" style="color: #bdc3c7;">💼 LinkedIn</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> AI-Powered E-commerce Platform. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript for AI Recommendations -->
    <script src="js/recommendation.js"></script>
    
    <?php if (isset($extra_js)): ?>
        <?php echo $extra_js; ?>
    <?php endif; ?>
</body>
</html>
