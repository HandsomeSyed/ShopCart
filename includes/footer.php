<footer class="footer">
    <div class="footer-top">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="footer-widget">
                        <h5 class="footer-brand"><i class="fas fa-shopping-bag me-2"></i><?= SITE_NAME ?></h5>
                        <p class="footer-text">Your premium online shopping destination. Discover amazing products at unbeatable prices with fast, reliable delivery worldwide.</p>
                        <div class="footer-social">
                            <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <div class="footer-widget">
                        <h6>Quick Links</h6>
                        <ul class="footer-links">
                            <li><a href="<?= SITE_URL ?>">Home</a></li>
                            <li><a href="<?= SITE_URL ?>/products.php">Products</a></li>
                            <li><a href="<?= SITE_URL ?>/cart.php">Cart</a></li>
                            <li><a href="<?= SITE_URL ?>/orders.php">My Orders</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="footer-widget">
                        <h6>Categories</h6>
                        <ul class="footer-links">
                            <?php
                            $db = getDB();
                            $cat_result = $db->query("SELECT name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order LIMIT 6");
                            while ($cat = $cat_result->fetch_assoc()):
                            ?>
                            <li><a href="<?= SITE_URL ?>/products.php?category=<?= $cat['slug'] ?>"><?= htmlspecialchars($cat['name']) ?></a></li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="footer-widget">
                        <h6>Contact Info</h6>
                        <ul class="footer-contact">
                            <li><i class="fas fa-map-marker-alt"></i> 123 Commerce Street, New York, NY 10001</li>
                            <li><i class="fas fa-envelope"></i> support@shopcart.com</li>
                            <li><i class="fas fa-phone"></i> +1 (555) 123-4567</li>
                            <li><i class="fas fa-clock"></i> Mon - Sat: 9:00 AM - 6:00 PM</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <img src="<?= IMAGES_URL ?>/payment-methods.svg" alt="Payment Methods" class="payment-methods-img">
                </div>
            </div>
        </div>
    </div>
</footer>

<div class="scroll-to-top" id="scrollTop">
    <i class="fas fa-arrow-up"></i>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= ASSETS_URL ?>/js/script.js"></script>
<?php if (isset($extra_js)): ?>
    <?= $extra_js ?>
<?php endif; ?>
</body>
</html>
