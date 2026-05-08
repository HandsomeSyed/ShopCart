<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = SITE_URL . '/cart.php';
    redirect(SITE_URL . '/login.php');
}

$page_title = 'Shopping Cart';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $cart_id = intval($_POST['cart_id'] ?? 0);
        $quantity = max(1, intval($_POST['quantity'] ?? 1));
        $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $quantity, $cart_id, $_SESSION['user_id']);
        $stmt->execute();
    } elseif ($action === 'remove') {
        $cart_id = intval($_POST['cart_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cart_id, $_SESSION['user_id']);
        $stmt->execute();
    }
    redirect(SITE_URL . '/cart.php');
}

$cart_items = $db->prepare("
    SELECT c.id as cart_id, c.quantity, p.*
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.added_at DESC
");
$cart_items->bind_param("i", $_SESSION['user_id']);
$cart_items->execute();
$cart_result = $cart_items->get_result();

$subtotal = 0;
$items = [];
while ($item = $cart_result->fetch_assoc()) {
    $item['line_total'] = $item['price'] * $item['quantity'];
    $subtotal += $item['line_total'];
    $items[] = $item;
}

$shipping = $subtotal >= FREE_SHIPPING_MIN ? 0 : SHIPPING_FEE;
$tax = $subtotal * TAX_RATE;
$total = $subtotal + $shipping + $tax;
?>

<div class="page-transition">
    <div class="page-header">
        <div class="container">
            <h1>Shopping Cart</h1>
            <p class="mb-0"><?= count($items) ?> item<?= count($items) != 1 ? 's' : '' ?> in your cart</p>
        </div>
    </div>

    <div class="breadcrumb-section">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>">Home</a></li>
                    <li class="breadcrumb-item active">Cart</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="cart-section">
        <div class="container">
            <?php if (empty($items)): ?>
            <div class="text-center py-5">
                <i class="fas fa-shopping-cart fa-5x text-muted mb-4"></i>
                <h3 class="fw-bold mb-2">Your Cart is Empty</h3>
                <p class="text-muted mb-4">Looks like you haven't added any items yet.</p>
                <a href="<?= SITE_URL ?>/products.php" class="btn-gradient">
                    <i class="fas fa-shopping-bag me-2"></i>Start Shopping
                </a>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <?php foreach ($items as $item): ?>
                    <div class="cart-item">
                        <div class="row align-items-center">
                            <div class="col-md-2 col-4">
                                <a href="<?= SITE_URL ?>/product.php?slug=<?= $item['slug'] ?>">
                                    <img src="<?= getProductImage($item) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-image w-100">
                                </a>
                            </div>
                            <div class="col-md-4 col-8">
                                <a href="<?= SITE_URL ?>/product.php?slug=<?= $item['slug'] ?>" class="cart-item-title"><?= htmlspecialchars($item['name']) ?></a>
                                <div class="text-muted small mt-1"><?= formatPrice($item['price']) ?> each</div>
                            </div>
                            <div class="col-md-3 col-6 mt-3 mt-md-0">
                                <form method="POST" action="" class="d-flex align-items-center gap-2">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                    <div class="quantity-selector" style="border-color: #dee2e6;">
                                        <button type="button" class="qty-minus"><i class="fas fa-minus"></i></button>
                                        <input type="number" name="quantity" class="qty-input" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock_quantity'] ?: 99 ?>">
                                        <button type="button" class="qty-plus"><i class="fas fa-plus"></i></button>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-2 col-3 mt-3 mt-md-0 text-center">
                                <span class="cart-item-price"><?= formatPrice($item['line_total']) ?></span>
                            </div>
                            <div class="col-md-1 col-3 mt-3 mt-md-0 text-end">
                                <form method="POST" action="" onsubmit="return confirm('Remove this item?')">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <div class="mt-3">
                        <a href="<?= SITE_URL ?>/products.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                        </a>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="cart-summary">
                        <h5>Order Summary</h5>
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span class="fw-semibold"><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span class="fw-semibold"><?= $shipping > 0 ? formatPrice($shipping) : 'Free' ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Tax (8%)</span>
                            <span class="fw-semibold"><?= formatPrice($tax) ?></span>
                        </div>
                        <?php if ($subtotal < FREE_SHIPPING_MIN): ?>
                        <div class="alert alert-info alert-custom py-2 small">
                            <i class="fas fa-info-circle me-1"></i>
                            Add <?= formatPrice(FREE_SHIPPING_MIN - $subtotal) ?> more for free shipping!
                        </div>
                        <?php endif; ?>
                        <div class="summary-total d-flex justify-content-between">
                            <span>Total</span>
                            <span><?= formatPrice($total) ?></span>
                        </div>
                        <a href="<?= SITE_URL ?>/checkout.php" class="btn-gradient w-100 justify-content-center mt-3">
                            <i class="fas fa-lock me-2"></i>Proceed to Checkout
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php
include __DIR__ . '/includes/footer.php';
?>
