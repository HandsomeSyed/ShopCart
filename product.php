<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) {
    redirect(SITE_URL . '/products.php');
}

$db = getDB();
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.slug = ? AND p.is_active = 1
");
$stmt->bind_param("s", $slug);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    redirect(SITE_URL . '/products.php');
}

$page_title = $product['name'];
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$related = $db->prepare("
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
    ORDER BY RAND() LIMIT 4
");
$related->bind_param("ii", $product['category_id'], $product['id']);
$related->execute();
$related_products = $related->get_result();
?>

<div class="page-transition">
    <div class="breadcrumb-section">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/products.php">Products</a></li>
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/products.php?category=<?= $product['category_slug'] ?>"><?= htmlspecialchars($product['category_name']) ?></a></li>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($product['name']) ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="product-detail-section">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-6">
                    <div class="product-gallery">
                        <img src="<?= getProductImage($product, 0) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="main-image" id="mainProductImage">
                        <div class="thumb-images">
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <?php $img = getProductImage($product, $i); ?>
                                <img src="<?= $img ?>" alt="View <?= $i + 1 ?>" class="thumb-image <?= $i === 0 ? 'active' : '' ?>" data-image="<?= $img ?>">
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product-info">
                        <div class="product-category mb-2 fw-semibold" style="color: var(--primary); text-transform: uppercase; letter-spacing: 0.5px; font-size: 0.85rem;">
                            <?= htmlspecialchars($product['category_name']) ?>
                        </div>
                        <h1 class="product-title"><?= htmlspecialchars($product['name']) ?></h1>

                        <div class="product-meta">
                            <div class="product-rating d-flex align-items-center gap-2">
                                <?= getStarRating($product['rating']) ?>
                                <span class="fw-semibold"><?= number_format($product['rating'], 1) ?></span>
                                <span class="text-muted">(<?= $product['review_count'] ?> reviews)</span>
                            </div>
                            <?php if ($product['sku']): ?>
                            <span class="text-muted">SKU: <?= htmlspecialchars($product['sku']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="product-price">
                            <span class="current-price"><?= formatPrice($product['price']) ?></span>
                            <?php if ($product['compare_price'] > 0): ?>
                            <span class="old-price"><?= formatPrice($product['compare_price']) ?></span>
                            <span class="discount-badge">Save <?= formatPrice($product['compare_price'] - $product['price']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="product-description">
                            <?= nl2br(htmlspecialchars($product['description'])) ?>
                        </div>

                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="quantity-selector">
                                <button class="qty-minus"><i class="fas fa-minus"></i></button>
                                <input type="number" class="qty-input" value="1" min="1" max="<?= $product['stock_quantity'] ?: 99 ?>" id="productQty">
                                <button class="qty-plus"><i class="fas fa-plus"></i></button>
                            </div>
                            <span class="text-muted">
                                <i class="fas fa-box me-1"></i>
                                <?= $product['stock_quantity'] > 0 ? $product['stock_quantity'] . ' in stock' : 'Out of stock' ?>
                            </span>
                        </div>

                        <div class="d-flex gap-3">
                            <button class="btn-gradient" onclick="addToCart(<?= $product['id'] ?>, document.getElementById('productQty').value)" <?= $product['stock_quantity'] < 1 ? 'disabled' : '' ?>>
                                <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                            </button>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex gap-4 flex-wrap">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-truck fa-lg" style="color: var(--primary);"></i>
                                <small class="text-muted">Free shipping on orders over $100</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-undo fa-lg" style="color: var(--primary);"></i>
                                <small class="text-muted">30-day easy returns</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-shield-alt fa-lg" style="color: var(--primary);"></i>
                                <small class="text-muted">Secure checkout</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($related_products && $related_products->num_rows > 0): ?>
    <section class="section-padding pt-0">
        <div class="container">
            <div class="section-header">
                <div class="section-tag"><i class="fas fa-tags"></i> Related</div>
                <h2 class="section-title">You May Also Like</h2>
            </div>
            <div class="row g-4">
                <?php while ($rp = $related_products->fetch_assoc()): ?>
                <div class="col-lg-3 col-md-6">
                    <div class="product-card">
                        <div class="product-actions">
                            <button class="action-btn" onclick="addToCart(<?= $rp['id'] ?>)" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                            <a href="<?= SITE_URL ?>/product.php?slug=<?= $rp['slug'] ?>" class="action-btn" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                        <a href="<?= SITE_URL ?>/product.php?slug=<?= $rp['slug'] ?>">
                            <div class="product-image-wrapper">
                                <img src="<?= getProductImage($rp) ?>" alt="<?= htmlspecialchars($rp['name']) ?>" class="product-image">
                            </div>
                        </a>
                        <div class="product-body">
                            <div class="product-category"><?= htmlspecialchars($rp['category_name']) ?></div>
                            <a href="<?= SITE_URL ?>/product.php?slug=<?= $rp['slug'] ?>" class="product-title"><?= htmlspecialchars($rp['name']) ?></a>
                            <div class="product-rating">
                                <?= getStarRating($rp['rating']) ?>
                                <span class="rating-count">(<?= $rp['review_count'] ?>)</span>
                            </div>
                            <div class="product-price">
                                <span class="current-price"><?= formatPrice($rp['price']) ?></span>
                                <?php if ($rp['compare_price'] > 0): ?>
                                <span class="old-price"><?= formatPrice($rp['compare_price']) ?></span>
                                <?php endif; ?>
                            </div>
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
