<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Products';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$db = getDB();

$search = sanitize($_GET['search'] ?? '');
$category_slug = sanitize($_GET['category'] ?? '');
$min_price = floatval($_GET['min_price'] ?? 0);
$max_price = floatval($_GET['max_price'] ?? 0);
$sort = sanitize($_GET['sort'] ?? 'newest');
$page = max(1, intval($_GET['page'] ?? 1));

$where = "WHERE p.is_active = 1";
$params = [];
$types = '';

if ($search) {
    $where .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.short_description LIKE ?)";
    $search_param = "%$search%";
    $params[] = &$search_param;
    $params[] = &$search_param;
    $params[] = &$search_param;
    $types .= 'sss';
}

if ($category_slug) {
    $where .= " AND c.slug = ?";
    $params[] = &$category_slug;
    $types .= 's';
}

if ($min_price > 0) {
    $where .= " AND p.price >= ?";
    $params[] = &$min_price;
    $types .= 'd';
}

if ($max_price > 0) {
    $where .= " AND p.price <= ?";
    $params[] = &$max_price;
    $types .= 'd';
}

$count_sql = "SELECT COUNT(*) as total FROM products p JOIN categories c ON p.category_id = c.id $where";
$count_stmt = $db->prepare($count_sql);
if (!empty($params)) {
    $refs = [];
    foreach ($params as $key => &$value) {
        $refs[$key] = &$value;
    }
    array_unshift($refs, $types);
    call_user_func_array([$count_stmt, 'bind_param'], $refs);
}
$count_stmt->execute();
$total_items = $count_stmt->get_result()->fetch_assoc()['total'];

$paginate = paginate($total_items, $page);
$offset = $paginate['offset'];

$order_by = 'p.created_at DESC';
switch ($sort) {
    case 'price_low':
        $order_by = 'p.price ASC';
        break;
    case 'price_high':
        $order_by = 'p.price DESC';
        break;
    case 'name':
        $order_by = 'p.name ASC';
        break;
    case 'rating':
        $order_by = 'p.rating DESC';
        break;
    default:
        $order_by = 'p.created_at DESC';
}

$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p
        JOIN categories c ON p.category_id = c.id
        $where
        ORDER BY $order_by
        LIMIT ? OFFSET ?";
$params[] = &$paginate['items_per_page'];
$params[] = &$offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
$refs = [];
foreach ($params as $key => &$value) {
    $refs[$key] = &$value;
}
array_unshift($refs, $types);
call_user_func_array([$stmt, 'bind_param'], $refs);
$stmt->execute();
$products = $stmt->get_result();

$categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order");
?>

<div class="page-transition">
    <div class="page-header">
        <div class="container">
            <h1>Our Products</h1>
            <p class="mb-0">
                <?php if ($search): ?>
                    Search results for "<?= htmlspecialchars($search) ?>"
                <?php elseif ($category_slug): ?>
                    <?= htmlspecialchars(getCategoryName($db->query("SELECT id FROM categories WHERE slug = '$category_slug'")->fetch_assoc()['id'] ?? 0)) ?>
                <?php else: ?>
                    Discover amazing products at great prices
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div class="breadcrumb-section">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>"><i class="fas fa-home me-1"></i>Home</a></li>
                    <li class="breadcrumb-item active">Products</li>
                    <?php if ($category_slug): ?>
                    <li class="breadcrumb-item active"><?= htmlspecialchars(getCategoryName($db->query("SELECT id FROM categories WHERE slug = '$category_slug'")->fetch_assoc()['id'] ?? 0)) ?></li>
                    <?php endif; ?>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section-padding">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 mb-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h5 class="fw-bold mb-3">Filter By</h5>

                        <form method="GET" action="">
                            <?php if ($search): ?>
                            <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                            <?php endif; ?>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Category</label>
                                <select name="category" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Categories</option>
                                    <?php while ($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?= $cat['slug'] ?>" <?= $category_slug == $cat['slug'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Price Range</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="min_price" class="form-control" placeholder="Min" value="<?= $min_price ?: '' ?>" min="0">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="max_price" class="form-control" placeholder="Max" value="<?= $max_price ?: '' ?>" min="0">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Sort By</label>
                                <select name="sort" class="form-select" onchange="this.form.submit()">
                                    <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                                    <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                                    <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                                    <option value="name" <?= $sort == 'name' ? 'selected' : '' ?>>Name: A-Z</option>
                                    <option value="rating" <?= $sort == 'rating' ? 'selected' : '' ?>>Highest Rated</option>
                                </select>
                            </div>

                            <button type="submit" class="btn-gradient w-100 justify-content-center">
                                <i class="fas fa-filter me-2"></i>Apply Filters
                            </button>

                            <a href="<?= SITE_URL ?>/products.php" class="btn btn-outline-secondary w-100 mt-2">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </a>
                        </form>
                    </div>
                </div>
                <div class="col-lg-9">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="text-muted">
                            Showing <?= $total_items ?> product<?= $total_items != 1 ? 's' : '' ?>
                        </span>
                    </div>

                    <div class="row g-4">
                        <?php if ($products && $products->num_rows > 0): ?>
                            <?php while ($product = $products->fetch_assoc()): ?>
                            <div class="col-lg-4 col-md-6">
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
                                <h5 class="text-muted">No products found</h5>
                                <p class="text-muted">Try adjusting your filters or search terms.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php
                    $params = [];
                    if ($search) $params['search'] = $search;
                    if ($category_slug) $params['category'] = $category_slug;
                    if ($min_price) $params['min_price'] = $min_price;
                    if ($max_price) $params['max_price'] = $max_price;
                    if ($sort && $sort != 'newest') $params['sort'] = $sort;
                    echo displayPagination($paginate, SITE_URL . '/products.php', $params);
                    ?>
                </div>
            </div>
        </div>
    </section>
</div>

<div id="toastContainer" class="toast-container"></div>

<?php
include __DIR__ . '/includes/footer.php';
?>
