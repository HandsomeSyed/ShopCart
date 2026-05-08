<?php
$page_title = 'Order Details';
include __DIR__ . '/header.php';

$db = getDB();
$id = intval($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT o.*, u.full_name as customer_name, u.email as customer_email
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    redirect('orders.php?toast=' . urlencode('Order not found.') . '&type=error');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_status = sanitize($_POST['order_status'] ?? '');
    $payment_status = sanitize($_POST['payment_status'] ?? '');

    if ($order_status) {
        $stmt = $db->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $order_status, $id);
        $stmt->execute();

        if ($order_status === 'delivered') {
            $db->query("UPDATE orders SET delivered_at = NOW() WHERE id = $id");
        }
    }

    if ($payment_status) {
        $stmt = $db->prepare("UPDATE orders SET payment_status = ?, is_paid = CASE WHEN ? = 'completed' THEN 1 ELSE 0 END WHERE id = ?");
        $stmt->bind_param("ssi", $payment_status, $payment_status, $id);
        $stmt->execute();
    }

    redirect('order-details.php?id=' . $id . '&toast=' . urlencode('Order updated!') . '&type=success');
}

$items = $db->query("SELECT * FROM order_items WHERE order_id = $id");
$payment = $db->query("SELECT * FROM payments WHERE order_id = $id ORDER BY created_at DESC LIMIT 1")->fetch_assoc();
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="content-card mb-4">
            <h5 class="fw-bold mb-4">Order Items</h5>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
                    <tbody>
                        <?php while ($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= getProductImageDirect($item['product_image']) ?>" alt="" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                    <span class="fw-semibold"><?= htmlspecialchars($item['product_name']) ?></span>
                                </div>
                            </td>
                            <td><?= formatPrice($item['price']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td class="fw-semibold"><?= formatPrice($item['total']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="content-card">
            <h5 class="fw-bold mb-4">Shipping Information</h5>
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong><?= htmlspecialchars($order['shipping_full_name']) ?></strong></p>
                    <p class="mb-1"><?= htmlspecialchars($order['shipping_address']) ?></p>
                    <p class="mb-1"><?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_state']) ?> <?= htmlspecialchars($order['shipping_zip_code']) ?></p>
                    <p class="mb-1">Phone: <?= htmlspecialchars($order['shipping_phone']) ?></p>
                    <p class="mb-0">Email: <?= htmlspecialchars($order['shipping_email']) ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Customer Account:</strong></p>
                    <?php if ($order['customer_name']): ?>
                    <p class="mb-1"><?= htmlspecialchars($order['customer_name']) ?></p>
                    <p class="mb-0"><?= htmlspecialchars($order['customer_email']) ?></p>
                    <?php else: ?>
                    <p class="text-muted">Guest checkout</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="content-card mb-4">
            <h5 class="fw-bold mb-4">Order Summary</h5>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Order #</span><span class="fw-semibold"><?= htmlspecialchars($order['order_number']) ?></span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Date</span><span><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span></div>
            <hr>
            <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span><?= formatPrice($order['subtotal']) ?></span></div>
            <div class="d-flex justify-content-between mb-1"><span>Shipping</span><span><?= $order['shipping_amount'] > 0 ? formatPrice($order['shipping_amount']) : 'Free' ?></span></div>
            <div class="d-flex justify-content-between mb-1"><span>Tax</span><span><?= formatPrice($order['tax_amount']) ?></span></div>
            <hr>
            <div class="d-flex justify-content-between"><strong>Total</strong><strong class="fs-5" style="color: var(--primary);"><?= formatPrice($order['total_amount']) ?></strong></div>
        </div>

        <div class="content-card mb-4">
            <h5 class="fw-bold mb-4">Payment Info</h5>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Method</span><span><?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?></span></div>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Status</span><span><?= getPaymentStatusBadge($order['payment_status']) ?></span></div>
            <?php if ($payment && $payment['transaction_id']): ?>
            <div class="d-flex justify-content-between mb-2"><span class="text-muted">Transaction</span><span class="small"><?= htmlspecialchars($payment['transaction_id']) ?></span></div>
            <?php endif; ?>
            <?php if ($payment && $payment['card_last_four']): ?>
            <div class="d-flex justify-content-between"><span class="text-muted">Card</span><span>**** <?= $payment['card_last_four'] ?></span></div>
            <?php endif; ?>
        </div>

        <div class="content-card">
            <h5 class="fw-bold mb-4">Update Status</h5>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Order Status</label>
                    <select name="order_status" class="form-select">
                        <option value="">-- Current: <?= ucfirst($order['order_status']) ?> --</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Payment Status</label>
                    <select name="payment_status" class="form-select">
                        <option value="">-- Current: <?= ucfirst($order['payment_status']) ?> --</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="refunded">Refunded</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-sync me-2"></i>Update Order</button>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
