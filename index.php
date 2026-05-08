<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Home';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$db = getDB();

$featured_products = $db->query("
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1 AND p.is_featured = 1
    ORDER BY p.created_at DESC
    LIMIT 8
");

$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY c.sort_order
    LIMIT 6
");

$new_products = $db->query("
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1 AND p.is_new = 1
    ORDER BY p.created_at DESC
    LIMIT 4
");
?>

<div class="page-transition">
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <div class="hero-badge">
                            <i class="fas fa-bolt"></i>
                            New Season Arrivals
                        </div>
                        <h1 class="hero-title">
                            Discover Your <br>
                            <span class="highlight">Perfect Style</span>
                        </h1>
                        <p class="hero-subtitle">
                            Shop the latest trends with premium quality products.
                            Enjoy free shipping on orders over $100 and 30-day easy returns.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="<?= SITE_URL ?>/products.php" class="btn-gradient">
                                <i class="fas fa-shopping-bag"></i>
                                Shop Now
                            </a>
                            <a href="#featured" class="btn-outline-gradient">
                                <i class="fas fa-play-circle"></i>
                                Explore Products
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image-wrapper">
                        <img src="<?= IMAGES_URL ?>/hero-image.svg" alt="Shopping" class="img-fluid">
                        <div class="floating-card card-1">
                            <div class="icon" style="background: rgba(108,99,255,0.1); color: var(--primary);">
                                <i class="fas fa-truck"></i>
                            </div>
                            <div class="text">
                                <small>Free Shipping</small>
                                <strong>On Orders $100+</strong>
                            </div>
                        </div>
                        <div class="floating-card card-2">
                            <div class="icon" style="background: rgba(255,101,132,0.1); color: var(--secondary);">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <div class="text">
                                <small>Secure Payment</small>
                                <strong>100% Protected</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section-padding">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="icon-wrapper"><i class="fas fa-truck"></i></div>
                        <h5>Free Shipping</h5>
                        <p>Free shipping on all orders over $100</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="icon-wrapper"><i class="fas fa-shield-alt"></i></div>
                        <h5>Secure Payment</h5>
                        <p>100% secure payment processing</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="icon-wrapper"><i class="fas fa-undo"></i></div>
                        <h5>Easy Returns</h5>
                        <p>30-day hassle-free return policy</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="feature-card">
                        <div class="icon-wrapper"><i class="fas fa-headset"></i></div>
                        <h5>24/7 Support</h5>
                        <p>Dedicated customer support team</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <?php if ($categories && $categories->num_rows > 0): ?>
    <section class="section-padding pt-0">
        <div class="container">
            <div class="section-header">
                <div class="section-tag"><i class="fas fa-th-large"></i> Categories</div>
                <h2 class="section-title">Shop by Category</h2>
                <p class="section-subtitle">Browse our carefully curated categories to find exactly what you're looking for</p>
            </div>
            <div class="row g-4">
                <?php while ($cat = $categories->fetch_assoc()): ?>
                <div class="col-lg-4 col-md-6">
                    <a href="<?= SITE_URL ?>/products.php?category=<?= $cat['slug'] ?>" class="category-card">
                        <img src="<?= getCategoryImage($cat) ?>" alt="<?= htmlspecialchars($cat['name']) ?>" class="category-image">
                        <div class="category-overlay">
                            <h4 class="category-name"><?= htmlspecialchars($cat['name']) ?></h4>
                            <span class="category-count"><?= $cat['product_count'] ?> Products</span>
                        </div>
                    </a>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Featured Products -->
    <section id="featured" class="section-padding pt-0">
        <div class="container">
            <div class="section-header">
                <div class="section-tag"><i class="fas fa-star"></i> Featured</div>
                <h2 class="section-title">Featured Products</h2>
                <p class="section-subtitle">Handpicked favorites showcasing our best products</p>
            </div>
            <div class="row g-4">
                <?php if ($featured_products && $featured_products->num_rows > 0): ?>
                    <?php while ($product = $featured_products->fetch_assoc()): ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="product-card">
                            <div class="product-badge">
                                <?php if ($product['is_on_sale'] && $product['compare_price'] > 0): ?>
                                <span class="badge-sale">-<?= round((1 - $product['price'] / $product['compare_price']) * 100) ?>%</span>
                                <?php endif; ?>
                                <?php if ($product['is_new']): ?>
                                <span class="badge-new">New</span>
                                <?php endif; ?>
                            </div>
                            <div class="product-actions">
                                <button class="action-btn" onclick="addToCart(<?= $product['id'] ?>)" title="Add to Cart">
                                    <i class="fas fa-shopping-cart"></i>
                                </button>
                                <a href="<?= SITE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="action-btn" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                            <a href="<?= SITE_URL ?>/product.php?slug=<?= $product['slug'] ?>">
                                <div class="product-image-wrapper">
                                    <img src="<?= getProductImage($product) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">
                                </div>
                            </a>
                            <div class="product-body">
                                <div class="product-category"><?= htmlspecialchars($product['category_name']) ?></div>
                                <a href="<?= SITE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="product-title"><?= htmlspecialchars($product['name']) ?></a>
                                <div class="product-rating">
                                    <?= getStarRating($product['rating']) ?>
                                    <span class="rating-count">(<?= $product['review_count'] ?>)</span>
                                </div>
                                <div class="product-price">
                                    <span class="current-price"><?= formatPrice($product['price']) ?></span>
                                    <?php if ($product['compare_price'] > 0): ?>
                                    <span class="old-price"><?= formatPrice($product['compare_price']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <button class="add-to-cart-btn" onclick="addToCart(<?= $product['id'] ?>)">
                                    <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                    <p class="text-muted">No featured products yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- New Arrivals -->
    <?php if ($new_products && $new_products->num_rows > 0): ?>
    <section class="section-padding pt-0">
        <div class="container">
            <div class="section-header">
                <div class="section-tag"><i class="fas fa-clock"></i> New Arrivals</div>
                <h2 class="section-title">Just Dropped</h2>
                <p class="section-subtitle">The latest additions to our collection</p>
            </div>
            <div class="row g-4">
                <?php while ($product = $new_products->fetch_assoc()): ?>
                <div class="col-lg-3 col-md-6">
                    <div class="product-card">
                        <div class="product-badge">
                            <span class="badge-new">New</span>
                        </div>
                        <div class="product-actions">
                            <button class="action-btn" onclick="addToCart(<?= $product['id'] ?>)" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                            <a href="<?= SITE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="action-btn" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                        <a href="<?= SITE_URL ?>/product.php?slug=<?= $product['slug'] ?>">
                            <div class="product-image-wrapper">
                                <img src="<?= getProductImage($product) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">
                            </div>
                        </a>
                        <div class="product-body">
                            <div class="product-category"><?= htmlspecialchars($product['category_name']) ?></div>
                            <a href="<?= SITE_URL ?>/product.php?slug=<?= $product['slug'] ?>" class="product-title"><?= htmlspecialchars($product['name']) ?></a>
                            <div class="product-rating">
                                <?= getStarRating($product['rating']) ?>
                                <span class="rating-count">(<?= $product['review_count'] ?>)</span>
                            </div>
                            <div class="product-price">
                                <span class="current-price"><?= formatPrice($product['price']) ?></span>
                            </div>
                            <button class="add-to-cart-btn" onclick="addToCart(<?= $product['id'] ?>)">
                                <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</div>

<div id="toastContainer" class="toast-container"></div>

<?php
include __DIR__ . '/includes/footer.php';
?>
