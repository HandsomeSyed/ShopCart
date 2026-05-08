<?php
$page_title = 'Add Product';
include __DIR__ . '/header.php';

$db = getDB();
$categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $description = $_POST['description'] ?? '';
    $short_description = sanitize($_POST['short_description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $compare_price = floatval($_POST['compare_price'] ?? 0);
    $sku = sanitize($_POST['sku'] ?? '');
    $stock_quantity = intval($_POST['stock_quantity'] ?? 0);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $is_on_sale = isset($_POST['is_on_sale']) ? 1 : 0;

    if (empty($name) || empty($description) || $price <= 0) {
        $error = 'Please fill in all required fields.';
    } else {
        $slug = generateSlug($name);

        $stmt = $db->prepare("SELECT id FROM products WHERE slug = ?");
        $stmt->bind_param("s", $slug);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $slug .= '-' . uniqid();
        }

        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/ecommerce/uploads/products/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $image = uploadImage($_FILES['image'], $upload_dir);
        }

        $stmt = $db->prepare("
            INSERT INTO products (category_id, name, slug, description, short_description, price, compare_price,
                sku, stock_quantity, image, is_featured, is_new, is_on_sale)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("issssddsisiii", $category_id, $name, $slug, $description, $short_description,
            $price, $compare_price, $sku, $stock_quantity, $image, $is_featured, $is_new, $is_on_sale);

        if ($stmt->execute()) {
            redirect('products.php?toast=' . urlencode('Product added successfully!') . '&type=success');
        } else {
            $error = 'Failed to add product. Please try again.';
        }
    }
}
?>

<div class="content-card">
    <h5 class="fw-bold mb-4">Add New Product</h5>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="row g-4">
            <div class="col-md-8">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="6" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Short Description</label>
                    <textarea name="short_description" class="form-control" rows="2" maxlength="500"><?= htmlspecialchars($_POST['short_description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Price <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="price" class="form-control" step="0.01" min="0" required value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Compare Price (was)</label>
                    <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" name="compare_price" class="form-control" step="0.01" min="0" value="<?= htmlspecialchars($_POST['compare_price'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">SKU</label>
                    <input type="text" name="sku" class="form-control" value="<?= htmlspecialchars($_POST['sku'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Stock Quantity</label>
                    <input type="number" name="stock_quantity" class="form-control" min="0" value="<?= htmlspecialchars($_POST['stock_quantity'] ?? '0') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Product Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
                <div class="mb-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1">
                        <label class="form-check-label" for="is_featured">Featured Product</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_new" id="is_new" value="1">
                        <label class="form-check-label" for="is_new">New Arrival</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_on_sale" id="is_on_sale" value="1">
                        <label class="form-check-label" for="is_on_sale">On Sale</label>
                    </div>
                </div>
            </div>
        </div>
        <hr>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-2"></i>Save Product</button>
            <a href="products.php" class="btn btn-outline-secondary px-4">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
