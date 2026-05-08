<?php
$page_title = 'Manage Products';
include __DIR__ . '/header.php';

$db = getDB();

$search = sanitize($_GET['search'] ?? '');
$stock_filter = $_GET['stock'] ?? '';

$where = "WHERE 1=1";
$params = [];
$types = '';

if ($search) {
    $where .= " AND (p.name LIKE ? OR p.sku LIKE ?)";
    $s = "%$search%";
    $params[] = &$s;
    $params[] = &$s;
    $types .= 'ss';
}

if ($stock_filter === 'low') {
    $where .= " AND p.stock_quantity < 10 AND p.stock_quantity > 0";
}

$sql = "SELECT p.*, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        $where
        ORDER BY p.created_at DESC";

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $refs = [];
    foreach ($params as $k => &$v) { $refs[$k] = &$v; }
    array_unshift($refs, $types);
    call_user_func_array([$stmt, 'bind_param'], $refs);
}
$stmt->execute();
$products = $stmt->get_result();
?>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h5 class="fw-bold mb-1">All Products</h5>
            <small class="text-muted"><?= $products->num_rows ?> products found</small>
        </div>
        <div class="d-flex gap-2">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control" placeholder="Search products..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
            </form>
            <a href="product-add.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Product</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th style="width: 60px;">Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th style="width: 120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($products && $products->num_rows > 0): ?>
                    <?php while ($p = $products->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <img src="<?= getProductImage($p) ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                        </td>
                        <td>
                            <span class="fw-semibold"><?= htmlspecialchars($p['name']) ?></span>
                            <?php if ($p['sku']): ?>
                            <br><small class="text-muted">SKU: <?= htmlspecialchars($p['sku']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($p['category_name'] ?? 'N/A') ?></td>
                        <td class="fw-semibold"><?= formatPrice($p['price']) ?></td>
                        <td>
                            <?php if ($p['stock_quantity'] == 0): ?>
                                <span class="badge bg-danger">Out of Stock</span>
                            <?php elseif ($p['stock_quantity'] < 10): ?>
                                <span class="badge bg-warning text-dark"><?= $p['stock_quantity'] ?></span>
                            <?php else: ?>
                                <span class="badge bg-success"><?= $p['stock_quantity'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($p['is_active']): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="product-edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                <a href="product-delete.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this product?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">No products found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
