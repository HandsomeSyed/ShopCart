<?php
$page_title = 'Edit Category';
include __DIR__ . '/header.php';

$db = getDB();
$id = intval($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$category = $stmt->get_result()->fetch_assoc();

if (!$category) {
    redirect('categories.php?toast=' . urlencode('Category not found.') . '&type=error');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($name)) {
        $error = 'Category name is required.';
    } else {
        $slug = generateSlug($name);
        $slug_check = $db->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
        $slug_check->bind_param("si", $slug, $id);
        $slug_check->execute();
        if ($slug_check->get_result()->num_rows > 0) {
            $slug .= '-' . uniqid();
        }

        $stmt = $db->prepare("UPDATE categories SET name=?, slug=?, description=?, sort_order=?, is_featured=?, is_active=? WHERE id=?");
        $stmt->bind_param("sssiiii", $name, $slug, $description, $sort_order, $is_featured, $is_active, $id);

        if ($stmt->execute()) {
            redirect('categories.php?toast=' . urlencode('Category updated!') . '&type=success');
        } else {
            $error = 'Failed to update category.';
        }
    }
}
?>

<div class="content-card">
    <h5 class="fw-bold mb-4">Edit Category: <?= htmlspecialchars($category['name']) ?></h5>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($category['name']) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($category['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= $category['sort_order'] ?>">
                </div>
                <div class="mb-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1" <?= $category['is_featured'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_featured">Featured</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= $category['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </div>
            </div>
        </div>
        <hr>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-2"></i>Update Category</button>
            <a href="categories.php" class="btn btn-outline-secondary px-4">Cancel</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
