<?php
$page_title = 'Manage Orders';
include __DIR__ . '/header.php';

$db = getDB();
$status_filter = sanitize($_GET['status'] ?? '');

$where = "WHERE 1=1";
if ($status_filter) {
    $where .= " AND o.order_status = '" . $db->real_escape_string($status_filter) . "'";
}

$orders = $db->query("
    SELECT o.*, u.full_name as customer_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    $where
    ORDER BY o.created_at DESC
");
?>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h5 class="fw-bold mb-0">All Orders</h5>
        <div class="d-flex gap-2">
            <a href="orders.php" class="btn btn-sm <?= !$status_filter ? 'btn-dark' : 'btn-outline-secondary' ?>">All</a>
            <a href="orders.php?status=pending" class="btn btn-sm <?= $status_filter === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>">Pending</a>
            <a href="orders.php?status=processing" class="btn btn-sm <?= $status_filter === 'processing' ? 'btn-info' : 'btn-outline-info' ?>">Processing</a>
            <a href="orders.php?status=shipped" class="btn btn-sm <?= $status_filter === 'shipped' ? 'btn-primary' : 'btn-outline-primary' ?>">Shipped</a>
            <a href="orders.php?status=delivered" class="btn btn-sm <?= $status_filter === 'delivered' ? 'btn-success' : 'btn-outline-success' ?>">Delivered</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders && $orders->num_rows > 0): ?>
                    <?php while ($order = $orders->fetch_assoc()):
                        $item_count = $db->query("SELECT SUM(quantity) as cnt FROM order_items WHERE order_id = {$order['id']}")->fetch_assoc()['cnt'];
                    ?>
                    <tr>
                        <td><span class="fw-semibold">#<?= htmlspecialchars($order['order_number']) ?></span></td>
                        <td><?= htmlspecialchars($order['customer_name'] ?: $order['shipping_full_name']) ?></td>
                        <td><?= $item_count ?></td>
                        <td class="fw-semibold"><?= formatPrice($order['total_amount']) ?></td>
                        <td><?= getPaymentStatusBadge($order['payment_status']) ?></td>
                        <td><?= getOrderStatusBadge($order['order_status']) ?></td>
                        <td><small class="text-muted"><?= date('M j, Y', strtotime($order['created_at'])) ?></small></td>
                        <td><a href="order-details.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">No orders found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
