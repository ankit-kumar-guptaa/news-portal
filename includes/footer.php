    <!-- Footer -->
    <footer class="bg-dark text-light py-5 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5 class="text-primary">
                        <i class="fas fa-newspaper"></i> NewsPortal
                    </h5>
                    <p class="text-muted">
                        Your trusted source for latest news and updates from around the world. 
                        Stay informed with breaking news, politics, technology, sports and more.
                    </p>
                    <div class="social-links">
                        <a href="#" class="text-light me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="text-uppercase mb-3">Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-muted text-decoration-none">Home</a></li>
                        <li><a href="about.php" class="text-muted text-decoration-none">About Us</a></li>
                        <li><a href="contact.php" class="text-muted text-decoration-none">Contact</a></li>
                        <li><a href="privacy.php" class="text-muted text-decoration-none">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h6 class="text-uppercase mb-3">Categories</h6>
                    <ul class="list-unstyled">
                        <?php
                        // Footer categories
                        try {
                            if(!isset($conn)) {
                                $db = new Database();
                                $conn = $db->connect();
                            }
                            $stmt = $conn->prepare("SELECT * FROM categories WHERE status = 'active' LIMIT 4");
                            $stmt->execute();
                            $footerCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            foreach($footerCategories as $category) {
                                echo '<li><a href="category.php?slug=' . $category['slug'] . '" class="text-muted text-decoration-none">' . ucfirst($category['name']) . '</a></li>';
                            }
                        } catch(Exception $e) {
                            echo '<li><a href="#" class="text-muted text-decoration-none">Technology</a></li>';
                            echo '<li><a href="#" class="text-muted text-decoration-none">Sports</a></li>';
                        }
                        ?>
                    </ul>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <h6 class="text-uppercase mb-3">Newsletter</h6>
                    <p class="text-muted">Subscribe to get the latest news updates delivered to your inbox.</p>
                    <form class="newsletter-form">
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="Your email address" required>
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">
                        &copy; <?php echo date('Y'); ?> NewsPortal. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="text-muted mb-0">
                        Made with <i class="fas fa-heart text-danger"></i> by <strong>Developer</strong>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/script.js"></script>
    
    <!-- Page specific JS -->
    <?php if(isset($additionalJS)) echo $additionalJS; ?>
</body>
</html>
