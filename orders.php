<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = SITE_URL . '/orders.php';
    redirect(SITE_URL . '/login.php');
}

$page_title = 'My Orders';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$db = getDB();

$stmt = $db->prepare("
    SELECT * FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$orders = $stmt->get_result();
?>

<div class="page-transition">
    <div class="page-header">
        <div class="container">
            <h1>My Orders</h1>
            <p class="mb-0">View and track your orders</p>
        </div>
    </div>

    <div class="breadcrumb-section">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>">Home</a></li>
                    <li class="breadcrumb-item active">My Orders</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section-padding">
        <div class="container">
            <?php if ($orders && $orders->num_rows > 0): ?>
                <?php while ($order = $orders->fetch_assoc()): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h6 class="fw-bold mb-1">Order #<?= htmlspecialchars($order['order_number']) ?></h6>
                            <small class="text-muted">Placed on <?= date('F j, Y \a\t g:i A', strtotime($order['created_at'])) ?></small>
                        </div>
                        <div class="text-end">
                            <div class="mb-1"><?= getOrderStatusBadge($order['order_status']) ?></div>
                            <small class="text-muted"><?= getPaymentStatusBadge($order['payment_status']) ?></small>
                        </div>
                    </div>
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center gap-3">
                                <?php
                                $items_stmt = $db->prepare("SELECT product_image, product_name FROM order_items WHERE order_id = ? LIMIT 1");
                                $items_stmt->bind_param("i", $order['id']);
                                $items_stmt->execute();
                                $first_item = $items_stmt->get_result()->fetch_assoc();
                                ?>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($first_item): ?>
                                    <img src="<?= getProductImageDirect($first_item['product_image']) ?>" alt="" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                                    <?php endif; ?>
                                    <div>
                                        <strong class="d-block"><?= formatPrice($order['total_amount']) ?></strong>
                                        <small class="text-muted"><?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card Payment' ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end mt-3 mt-md-0">
                            <a href="<?= SITE_URL ?>/order-details.php?order=<?= $order['order_number'] ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-eye me-1"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-box-open fa-5x text-muted mb-4"></i>
                <h3 class="fw-bold mb-2">No Orders Yet</h3>
                <p class="text-muted mb-4">You haven't placed any orders yet.</p>
                <a href="<?= SITE_URL ?>/products.php" class="btn-gradient">
                    <i class="fas fa-shopping-bag me-2"></i>Start Shopping
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php
include __DIR__ . '/includes/footer.php';
?>
