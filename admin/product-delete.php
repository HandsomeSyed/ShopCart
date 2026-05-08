<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    redirect(SITE_URL . '/admin/login.php');
}

$id = intval($_GET['id'] ?? 0);
$db = getDB();

$stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if ($product) {
    if ($product['image']) {
        $path = $_SERVER['DOCUMENT_ROOT'] . '/ecommerce/uploads/products/' . $product['image'];
        if (file_exists($path)) unlink($path);
    }
    $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

redirect('products.php?toast=' . urlencode('Product deleted.') . '&type=success');
