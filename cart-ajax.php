<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to add items to cart.']);
    exit;
}

$db = getDB();
$action = $_POST['action'] ?? 'add';

if ($action === 'remove') {
    $cart_id = intval($_POST['cart_id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Item removed from cart.', 'cart_count' => getCartCount()]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove item.']);
    }
    exit;
}

$product_id = intval($_POST['product_id'] ?? 0);
$quantity = max(1, intval($_POST['quantity'] ?? 1));

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product.']);
    exit;
}

$stmt = $db->prepare("SELECT id, stock_quantity, is_active FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product || !$product['is_active']) {
    echo json_encode(['success' => false, 'message' => 'Product not found.']);
    exit;
}

if ($product['stock_quantity'] < $quantity) {
    echo json_encode(['success' => false, 'message' => 'Not enough stock available.']);
    exit;
}

$stmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
$stmt->bind_param("ii", $_SESSION['user_id'], $product_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();

if ($existing) {
    $new_qty = $existing['quantity'] + $quantity;
    if ($new_qty > $product['stock_quantity']) {
        $new_qty = $product['stock_quantity'];
    }
    $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_qty, $existing['id']);
    $stmt->execute();
    $message = 'Cart updated successfully!';
} else {
    $stmt = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $_SESSION['user_id'], $product_id, $quantity);
    $stmt->execute();
    $message = 'Item added to cart!';
}

echo json_encode([
    'success' => true,
    'message' => $message,
    'cart_count' => getCartCount()
]);
