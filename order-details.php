<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = SITE_URL . '/orders.php';
    redirect(SITE_URL . '/login.php');
}

$order_number = sanitize($_GET['order'] ?? '');
if (!$order_number) {
    redirect(SITE_URL . '/orders.php');
}

$db = getDB();

$stmt = $db->prepare("SELECT * FROM orders WHERE order_number = ? AND user_id = ?");
$stmt->bind_param("si", $order_number, $_SESSION['user_id']);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    redirect(SITE_URL . '/orders.php');
}

$stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt->bind_param("i", $order['id']);
$stmt->execute();
$items = $stmt->get_result();

$page_title = 'Order #' . $order_number;
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="page-transition">
    <div class="page-header">
        <div class="container">
            <h1>Order Details</h1>
            <p class="mb-0">Order #<?= htmlspecialchars($order_number) ?></p>
        </div>
    </div>

    <div class="breadcrumb-section">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/orders.php">My Orders</a></li>
                    <li class="breadcrumb-item active">#<?= htmlspecialchars($order_number) ?></li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section-padding">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                        <h5 class="fw-bold mb-4"><i class="fas fa-box me-2" style="color: var(--primary);"></i>Order Items</h5>
                        <div class="table-responsive">
                            <table class="table">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Qty</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($item = $items->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= getProductImageDirect($item['product_image']) ?>" alt="" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                                                <div>
                                                    <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                                    <?php if ($item['product_sku']): ?>
                                                    <br><small class="text-muted">SKU: <?= htmlspecialchars($item['product_sku']) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= formatPrice($item['price']) ?></td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td><strong><?= formatPrice($item['total']) ?></strong></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h5 class="fw-bold mb-4"><i class="fas fa-truck me-2" style="color: var(--primary);"></i>Shipping Address</h5>
                        <p class="mb-1"><strong><?= htmlspecialchars($order['shipping_full_name']) ?></strong></p>
                        <p class="mb-1"><?= htmlspecialchars($order['shipping_address']) ?></p>
                        <p class="mb-1"><?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_state']) ?> <?= htmlspecialchars($order['shipping_zip_code']) ?></p>
                        <p class="mb-0">Phone: <?= htmlspecialchars($order['shipping_phone']) ?></p>
                        <p class="mb-0">Email: <?= htmlspecialchars($order['shipping_email']) ?></p>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h5 class="fw-bold mb-4"><i class="fas fa-info-circle me-2" style="color: var(--primary);"></i>Order Summary</h5>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Order Number</span>
                            <span class="fw-semibold">#<?= htmlspecialchars($order['order_number']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Order Date</span>
                            <span class="fw-semibold"><?= date('M j, Y', strtotime($order['created_at'])) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Order Status</span>
                            <span><?= getOrderStatusBadge($order['order_status']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Payment</span>
                            <span><?= getPaymentStatusBadge($order['payment_status']) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Subtotal</span>
                            <span><?= formatPrice($order['subtotal']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Shipping</span>
                            <span><?= $order['shipping_amount'] > 0 ? formatPrice($order['shipping_amount']) : 'Free' ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Tax</span>
                            <span><?= formatPrice($order['tax_amount']) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total</strong>
                            <strong class="fs-5" style="color: var(--primary);"><?= formatPrice($order['total_amount']) ?></strong>
                        </div>
                    </div>

                    <?php if ($order['order_status'] === 'pending'): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
                        <p class="text-muted small mb-3">Your order is being processed. You will receive a confirmation email once it ships.</p>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: 25%"></div>
                        </div>
                        <small class="text-muted mt-2 d-block">Processing</small>
                    </div>
                    <?php elseif ($order['order_status'] === 'shipped'): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
                        <p class="text-muted small mb-3">Your order has been shipped and is on its way!</p>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: 75%"></div>
                        </div>
                        <small class="text-muted mt-2 d-block">In Transit</small>
                    </div>
                    <?php elseif ($order['order_status'] === 'delivered'): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 mt-4">
                        <p class="text-success fw-semibold mb-2"><i class="fas fa-check-circle me-1"></i> Delivered</p>
                        <p class="text-muted small mb-0">Delivered on <?= date('F j, Y', strtotime($order['delivered_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<?php
include __DIR__ . '/includes/footer.php';
?>
