<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = SITE_URL . '/checkout.php';
    redirect(SITE_URL . '/login.php');
}

$page_title = 'Checkout';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$db = getDB();

$cart_items = $db->prepare("
    SELECT c.id as cart_id, c.quantity, p.*
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$cart_items->bind_param("i", $_SESSION['user_id']);
$cart_items->execute();
$cart_result = $cart_items->get_result();

$items = [];
$subtotal = 0;
while ($item = $cart_result->fetch_assoc()) {
    $item['line_total'] = $item['price'] * $item['quantity'];
    $subtotal += $item['line_total'];
    $items[] = $item;
}

if (empty($items)) {
    redirect(SITE_URL . '/cart.php');
}

$shipping = $subtotal >= FREE_SHIPPING_MIN ? 0 : SHIPPING_FEE;
$tax = $subtotal * TAX_RATE;
$total = $subtotal + $shipping + $tax;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $zip_code = sanitize($_POST['zip_code'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cod');
    $card_holder = sanitize($_POST['card_holder'] ?? '');
    $card_number = sanitize($_POST['card_number'] ?? '');
    $card_expiry = sanitize($_POST['card_expiry'] ?? '');
    $card_cvv = $_POST['card_cvv'] ?? '';

    if (empty($full_name) || empty($email) || empty($phone) || empty($address) || empty($city) || empty($state) || empty($zip_code)) {
        $error = 'Please fill in all shipping fields.';
    } elseif (!validateEmail($email)) {
        $error = 'Please enter a valid email address.';
    } elseif (!validatePhone($phone)) {
        $error = 'Please enter a valid phone number.';
    } elseif ($payment_method === 'card' && (empty($card_holder) || empty($card_number) || empty($card_expiry) || empty($card_cvv))) {
        $error = 'Please fill in all payment details.';
    } else {
        $db->begin_transaction();
        try {
            $order_number = generateOrderNumber();
            $payment_status = $payment_method === 'cod' ? 'pending' : 'completed';

            $stmt = $db->prepare("
                INSERT INTO orders (user_id, order_number, total_amount, subtotal, tax_amount, shipping_amount,
                    shipping_full_name, shipping_email, shipping_phone, shipping_address, shipping_city,
                    shipping_state, shipping_zip_code, payment_method, payment_status, order_status, is_paid)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
            ");
            $is_paid = $payment_method !== 'cod' ? 1 : 0;
            $stmt->bind_param("issdddsssssssssi",
                $_SESSION['user_id'], $order_number, $total, $subtotal, $tax, $shipping,
                $full_name, $email, $phone, $address, $city, $state, $zip_code,
                $payment_method, $payment_status, $is_paid
            );
            $stmt->execute();
            $order_id = $db->insert_id;

            foreach ($items as $item) {
                $stmt = $db->prepare("
                    INSERT INTO order_items (order_id, product_id, product_name, product_image, product_sku, quantity, price, total)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $image = $item['image'] ?? '';
                $sku = $item['sku'] ?? '';
                $total_line = $item['price'] * $item['quantity'];
                $stmt->bind_param("iisssidd", $order_id, $item['id'], $item['name'], $image, $sku, $item['quantity'], $item['price'], $total_line);
                $stmt->execute();

                $stmt = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                $stmt->bind_param("ii", $item['quantity'], $item['id']);
                $stmt->execute();
            }

            // Simulated payment processing
            if ($payment_method === 'card') {
                $transaction_id = 'TXN' . strtoupper(uniqid());
                $card_last_four = substr(preg_replace('/\D/', '', $card_number), -4);
                $stmt = $db->prepare("
                    INSERT INTO payments (order_id, user_id, payment_method, payment_status, transaction_id,
                        amount, currency, card_last_four, card_holder_name, paid_at)
                    VALUES (?, ?, ?, 'completed', ?, ?, 'USD', ?, ?, NOW())
                ");
                $stmt->bind_param("iissdss", $order_id, $_SESSION['user_id'], $payment_method, $transaction_id, $total, $card_last_four, $card_holder);
                $stmt->execute();
            } else {
                $stmt = $db->prepare("
                    INSERT INTO payments (order_id, user_id, payment_method, payment_status, amount, currency)
                    VALUES (?, ?, ?, 'pending', ?, 'USD')
                ");
                $stmt->bind_param("iisd", $order_id, $_SESSION['user_id'], $payment_method, $total);
                $stmt->execute();
            }

            $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();

            $db->commit();

            redirect(SITE_URL . '/order-details.php?order=' . $order_number . '&toast=' . urlencode('Order placed successfully!') . '&type=success');
        } catch (Exception $e) {
            $db->rollback();
            $error = 'An error occurred while processing your order. Please try again.';
        }
    }
}

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<div class="page-transition">
    <div class="page-header">
        <div class="container">
            <h1>Checkout</h1>
            <p class="mb-0">Complete your order</p>
        </div>
    </div>

    <div class="breadcrumb-section">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/cart.php">Cart</a></li>
                    <li class="breadcrumb-item active">Checkout</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="checkout-section">
        <div class="container">
            <?php if ($error): ?>
            <div class="alert alert-danger alert-custom">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="checkoutForm">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                            <h5 class="fw-bold mb-4"><i class="fas fa-shipping-fast me-2" style="color: var(--primary);"></i>Shipping Information</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" required value="<?= htmlspecialchars($user['full_name'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Email</label>
                                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($user['email'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Phone</label>
                                    <input type="text" name="phone" class="form-control" required value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">ZIP Code</label>
                                    <input type="text" name="zip_code" class="form-control" required value="<?= htmlspecialchars($user['zip_code'] ?? '') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold">Address</label>
                                    <textarea name="address" class="form-control" rows="2" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">City</label>
                                    <input type="text" name="city" class="form-control" required value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">State</label>
                                    <input type="text" name="state" class="form-control" required value="<?= htmlspecialchars($user['state'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm rounded-4 p-4">
                            <h5 class="fw-bold mb-4"><i class="fas fa-credit-card me-2" style="color: var(--primary);"></i>Payment Method</h5>
                            <div class="mb-3">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="payment_method" id="payCod" value="cod" checked onchange="toggleCardFields()">
                                    <label class="form-check-label fw-semibold" for="payCod">
                                        <i class="fas fa-money-bill-wave me-2 text-success"></i>Cash on Delivery
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="payCard" value="card" onchange="toggleCardFields()">
                                    <label class="form-check-label fw-semibold" for="payCard">
                                        <i class="fas fa-credit-card me-2 text-primary"></i>Credit / Debit Card
                                    </label>
                                </div>
                            </div>
                            <div id="cardFields" style="display: none;">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Cardholder Name</label>
                                        <input type="text" name="card_holder" class="form-control" placeholder="John Doe">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Card Number</label>
                                        <input type="text" name="card_number" class="form-control" placeholder="1234 5678 9012 3456" maxlength="19">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">Expiry Date</label>
                                        <input type="text" name="card_expiry" class="form-control" placeholder="MM/YY" maxlength="5">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">CVV</label>
                                        <input type="text" name="card_cvv" class="form-control" placeholder="123" maxlength="4">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="cart-summary">
                            <h5>Order Summary</h5>
                            <?php foreach ($items as $item): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="small">
                                    <span class="fw-semibold"><?= htmlspecialchars($item['name']) ?></span>
                                    <br><span class="text-muted">Qty: <?= $item['quantity'] ?></span>
                                </div>
                                <span class="fw-semibold"><?= formatPrice($item['line_total']) ?></span>
                            </div>
                            <?php endforeach; ?>
                            <hr>
                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span class="fw-semibold"><?= formatPrice($subtotal) ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Shipping</span>
                                <span class="fw-semibold"><?= $shipping > 0 ? formatPrice($shipping) : 'Free' ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Tax</span>
                                <span class="fw-semibold"><?= formatPrice($tax) ?></span>
                            </div>
                            <div class="summary-total d-flex justify-content-between">
                                <span>Total</span>
                                <span><?= formatPrice($total) ?></span>
                            </div>
                            <button type="submit" class="btn-gradient w-100 justify-content-center mt-3">
                                <i class="fas fa-check-circle me-2"></i>Place Order
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
function toggleCardFields() {
    document.getElementById('cardFields').style.display =
        document.getElementById('payCard').checked ? 'block' : 'none';
}
</script>

<?php
include __DIR__ . '/includes/footer.php';
?>
