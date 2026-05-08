<?php
$page_title = 'Dashboard';
include __DIR__ . '/header.php';

$db = getDB();

// Stats
$total_revenue = $db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE order_status != 'cancelled'")->fetch_assoc()['total'];
$month_revenue = $db->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE order_status != 'cancelled' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())")->fetch_assoc()['total'];
$total_products = $db->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$total_orders = $db->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$total_users = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$pending_orders = $db->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending'")->fetch_assoc()['count'];
$processing_orders = $db->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'processing'")->fetch_assoc()['count'];
$delivered_orders = $db->query("SELECT COUNT(*) as count FROM orders WHERE order_status = 'delivered'")->fetch_assoc()['count'];
$out_of_stock = $db->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity = 0")->fetch_assoc()['count'];

$recent_orders = $db->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
$top_products = $db->query("
    SELECT oi.product_name, SUM(oi.quantity) as total_qty, SUM(oi.total) as total_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.order_status != 'cancelled'
    GROUP BY oi.product_id, oi.product_name
    ORDER BY total_qty DESC LIMIT 5
");
?>

<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-number"><?= formatPrice($total_revenue) ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-icon" style="background: rgba(108,99,255,0.1); color: #6C63FF;">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
            <div class="small text-muted">
                <i class="fas fa-arrow-up text-success me-1"></i>
                $<?= number_format($month_revenue, 0) ?> this month
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-number"><?= $total_orders ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-icon" style="background: rgba(40,167,69,0.1); color: #28a745;">
                    <i class="fas fa-shopping-cart"></i>
                </div>
            </div>
            <div class="small text-muted">
                <span class="text-warning fw-semibold"><?= $pending_orders ?></span> pending,
                <span class="text-info fw-semibold"><?= $processing_orders ?></span> processing
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-number"><?= $total_products ?></div>
                    <div class="stat-label">Products</div>
                </div>
                <div class="stat-icon" style="background: rgba(23,162,184,0.1); color: #17a2b8;">
                    <i class="fas fa-box"></i>
                </div>
            </div>
            <div class="small text-muted">
                <span class="text-danger fw-semibold"><?= $out_of_stock ?></span> out of stock
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-number"><?= $total_users ?></div>
                    <div class="stat-label">Registered Users</div>
                </div>
                <div class="stat-icon" style="background: rgba(255,193,7,0.1); color: #ffc107;">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="small text-muted">
                <i class="fas fa-check-circle text-success me-1"></i>Active members
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0">Recent Orders</h5>
                <a href="orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
                            <?php while ($order = $recent_orders->fetch_assoc()): ?>
                            <tr>
                                <td><span class="fw-semibold">#<?= htmlspecialchars($order['order_number']) ?></span></td>
                                <td><?= htmlspecialchars($order['shipping_full_name']) ?></td>
                                <td class="fw-semibold"><?= formatPrice($order['total_amount']) ?></td>
                                <td><?= getOrderStatusBadge($order['order_status']) ?></td>
                                <td><small class="text-muted"><?= date('M j, Y', strtotime($order['created_at'])) ?></small></td>
                                <td><a href="order-details.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-eye"></i></a></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No orders yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="content-card">
            <h5 class="fw-bold mb-4">Top Products</h5>
            <?php if ($top_products && $top_products->num_rows > 0): ?>
                <?php while ($tp = $top_products->fetch_assoc()): ?>
                <div class="d-flex justify-content-between align-items-center mb-3 pb-3" style="border-bottom: 1px solid #f0f0f0;">
                    <div>
                        <strong class="d-block"><?= htmlspecialchars($tp['product_name']) ?></strong>
                        <small class="text-muted"><?= $tp['total_qty'] ?> sold</small>
                    </div>
                    <span class="fw-semibold"><?= formatPrice($tp['total_revenue']) ?></span>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted mb-0">No sales data yet.</p>
            <?php endif; ?>
        </div>

        <div class="content-card mt-4">
            <h5 class="fw-bold mb-3">Quick Actions</h5>
            <div class="d-grid gap-2">
                <a href="product-add.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add Product</a>
                <a href="orders.php" class="btn btn-warning"><i class="fas fa-truck me-2"></i>View Pending Orders</a>
                <a href="<?= SITE_URL ?>/products.php" class="btn btn-outline-secondary"><i class="fas fa-eye me-2"></i>View Store</a>
            </div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Order Status Overview</h5>
    </div>
    <div class="row g-3 text-center">
        <div class="col-3">
            <div class="p-3 rounded-3 bg-warning bg-opacity-10">
                <div class="fw-bold fs-4 text-warning"><?= $pending_orders ?></div>
                <small class="text-muted">Pending</small>
            </div>
        </div>
        <div class="col-3">
            <div class="p-3 rounded-3 bg-info bg-opacity-10">
                <div class="fw-bold fs-4 text-info"><?= $processing_orders ?></div>
                <small class="text-muted">Processing</small>
            </div>
        </div>
        <div class="col-3">
            <div class="p-3 rounded-3 bg-primary bg-opacity-10">
                <div class="fw-bold fs-4 text-primary"><?= $total_orders - $pending_orders - $processing_orders - $delivered_orders ?></div>
                <small class="text-muted">Shipped</small>
            </div>
        </div>
        <div class="col-3">
            <div class="p-3 rounded-3 bg-success bg-opacity-10">
                <div class="fw-bold fs-4 text-success"><?= $delivered_orders ?></div>
                <small class="text-muted">Delivered</small>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
