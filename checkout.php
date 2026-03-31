<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$uid = (int) $_SESSION['user_id'];

// Fetch cart
$cartItems = [];
$res = $conn->query(
    "SELECT c.quantity, fi.id AS food_id, fi.name, fi.price
     FROM cart c JOIN food_items fi ON c.food_item_id = fi.id
     WHERE c.user_id = $uid"
);
while ($row = $res->fetch_assoc()) $cartItems[] = $row;

if (empty($cartItems)) {
    $_SESSION['error'] = 'Your cart is empty.';
    redirect(SITE_URL . '/index.php');
}

$subtotal    = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cartItems));
$deliveryFee = $subtotal < FREE_DELIVERY_ABOVE ? DELIVERY_FEE : 0.0;
$tax         = $subtotal * TAX_RATE;
$total       = $subtotal + $deliveryFee + $tax;

// Fetch user details for pre-fill
$user = currentUser();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = sanitize($_POST['address'] ?? '');
    $payment = sanitize($_POST['payment'] ?? 'cash_on_delivery');
    $notes   = sanitize($_POST['notes']   ?? '');

    $validPayments = ['cash_on_delivery', 'credit_card', 'debit_card', 'upi'];
    if (empty($address))                       $errors[] = 'Delivery address is required.';
    if (!in_array($payment, $validPayments))   $errors[] = 'Invalid payment method.';

    // Dummy card validation
    if (in_array($payment, ['credit_card', 'debit_card'])) {
        $cardNum = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
        $cardExp = sanitize($_POST['card_expiry'] ?? '');
        $cardCvv = sanitize($_POST['card_cvv']    ?? '');
        if (!preg_match('/^\d{16}$/', $cardNum))    $errors[] = 'Enter a valid 16-digit card number.';
        if (!preg_match('/^\d{2}\/\d{2}$/', $cardExp)) $errors[] = 'Card expiry format: MM/YY.';
        if (!preg_match('/^\d{3,4}$/', $cardCvv))   $errors[] = 'Enter a valid CVV.';
    }

    if (empty($errors)) {
        // Determine payment status
        $payStatus = $payment === 'cash_on_delivery' ? 'pending' : 'paid';

        // Insert order
        $stmt = $conn->prepare(
            "INSERT INTO orders (user_id, total_amount, payment_method, payment_status, delivery_address, notes)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->bind_param('idssss', $uid, $total, $payment, $payStatus, $address, $notes);
        $stmt->execute();
        $orderId = $conn->insert_id;
        $stmt->close();

        // Insert order items
        $ins = $conn->prepare("INSERT INTO order_items (order_id, food_item_id, quantity, price) VALUES (?,?,?,?)");
        foreach ($cartItems as $item) {
            $ins->bind_param('iiid', $orderId, $item['food_id'], $item['quantity'], $item['price']);
            $ins->execute();
        }
        $ins->close();

        // Clear cart
        $conn->query("DELETE FROM cart WHERE user_id = $uid");

        $_SESSION['last_order_id'] = $orderId;
        redirect(SITE_URL . '/order-confirmation.php');
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<main class="py-5 bg-light min-vh-100">
    <div class="container">
        <div class="d-flex align-items-center mb-4">
            <a href="<?= SITE_URL ?>/cart.php" class="btn btn-sm btn-outline-secondary me-3">
                <i class="fa-solid fa-arrow-left me-1"></i>Back to Cart
            </a>
            <h3 class="fw-bold mb-0"><i class="fa-solid fa-credit-card me-2 text-primary"></i>Checkout</h3>
        </div>

        <!-- Progress Steps -->
        <div class="d-flex align-items-center justify-content-center mb-5 checkout-steps">
            <div class="step completed"><div class="step-circle"><i class="fa-solid fa-cart-shopping"></i></div><div class="step-label">Cart</div></div>
            <div class="step-line"></div>
            <div class="step active"><div class="step-circle"><i class="fa-solid fa-credit-card"></i></div><div class="step-label">Checkout</div></div>
            <div class="step-line"></div>
            <div class="step"><div class="step-circle"><i class="fa-solid fa-check"></i></div><div class="step-label">Confirmed</div></div>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger rounded-3">
            <?php foreach ($errors as $e): ?>
                <div><i class="fa-solid fa-circle-exclamation me-1"></i><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="checkoutForm" novalidate>
            <div class="row g-4">
                <!-- Left: Delivery & Payment -->
                <div class="col-lg-7">
                    <!-- Delivery Details -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4">
                                <i class="fa-solid fa-location-dot text-primary me-2"></i>Delivery Details
                            </h5>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Delivery Address <span class="text-danger">*</span></label>
                                <textarea name="address" class="form-control" rows="3" required
                                          placeholder="Enter your full delivery address..."><?= htmlspecialchars($_POST['address'] ?? $user['address'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Order Notes <span class="text-muted fw-normal">(optional)</span></label>
                                <textarea name="notes" class="form-control" rows="2"
                                          placeholder="Any special instructions? (e.g., extra napkins, ring bell)"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Method -->
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4">
                                <i class="fa-solid fa-wallet text-primary me-2"></i>Payment Method
                            </h5>
                            <div class="row g-3" id="paymentOptions">
                                <?php
                                $payMethods = [
                                    ['cash_on_delivery', 'fa-money-bill-wave',  'Cash on Delivery',  'Pay when your food arrives.'],
                                    ['credit_card',      'fa-credit-card',       'Credit Card',       'Visa, Mastercard, Amex.'],
                                    ['debit_card',       'fa-credit-card',       'Debit Card',        'All major banks.'],
                                    ['upi',              'fa-mobile-screen-button','UPI',             'GPay, PhonePe, Paytm.'],
                                ];
                                $selectedPay = $_POST['payment'] ?? 'cash_on_delivery';
                                foreach ($payMethods as $m): ?>
                                <div class="col-6">
                                    <label class="payment-option w-100 p-3 rounded-3 border cursor-pointer
                                           <?= $selectedPay === $m[0] ? 'border-primary bg-primary bg-opacity-10' : '' ?>"
                                           for="pay_<?= $m[0] ?>">
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="radio" name="payment" id="pay_<?= $m[0] ?>"
                                                   value="<?= $m[0] ?>" class="form-check-input payment-radio mt-0"
                                                   <?= $selectedPay === $m[0] ? 'checked' : '' ?>>
                                            <i class="fa-solid <?= $m[1] ?> text-primary fs-5"></i>
                                            <div>
                                                <div class="fw-semibold small"><?= $m[2] ?></div>
                                                <div class="text-muted" style="font-size:.75rem"><?= $m[3] ?></div>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Card details (shown for credit/debit) -->
                            <div id="cardDetails" class="mt-4"
                                 style="display:<?= in_array($selectedPay, ['credit_card','debit_card']) ? 'block' : 'none' ?>">
                                <div class="card bg-gradient-card text-white rounded-4 p-4 mb-3"
                                     style="background:linear-gradient(135deg,#667eea,#764ba2)">
                                    <div class="d-flex justify-content-between mb-4">
                                        <i class="fa-solid fa-credit-card fs-3 opacity-75"></i>
                                        <i class="fab fa-cc-visa fs-3 opacity-75"></i>
                                    </div>
                                    <div class="fs-5 fw-semibold tracking-widest" id="cardPreview">•••• •••• •••• ••••</div>
                                    <div class="d-flex justify-content-between mt-3">
                                        <small id="cardExpPreview">MM/YY</small>
                                        <small><?= htmlspecialchars($user['name']) ?></small>
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">Card Number</label>
                                        <input type="text" name="card_number" id="cardNumInput"
                                               class="form-control" placeholder="1234 5678 9012 3456"
                                               maxlength="19">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">Expiry (MM/YY)</label>
                                        <input type="text" name="card_expiry" id="cardExpInput"
                                               class="form-control" placeholder="12/25" maxlength="5">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold">CVV</label>
                                        <input type="password" name="card_cvv"
                                               class="form-control" placeholder="•••" maxlength="4">
                                    </div>
                                </div>
                            </div>

                            <!-- UPI field -->
                            <div id="upiDetails" class="mt-4"
                                 style="display:<?= $selectedPay === 'upi' ? 'block' : 'none' ?>">
                                <label class="form-label fw-semibold">UPI ID</label>
                                <input type="text" name="upi_id" class="form-control"
                                       placeholder="yourname@upi">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Order Summary -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top:80px">
                        <div class="card-body p-4">
                            <h5 class="fw-bold mb-4">Order Summary</h5>

                            <!-- Items list -->
                            <div class="order-items-list mb-4" style="max-height:250px;overflow-y:auto">
                                <?php foreach ($cartItems as $item): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary rounded-pill"><?= $item['quantity'] ?>×</span>
                                        <span class="small fw-semibold"><?= htmlspecialchars($item['name']) ?></span>
                                    </div>
                                    <span class="small fw-semibold"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <hr>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Subtotal (<?= count($cartItems) ?> items)</span>
                                <span class="fw-semibold"><?= formatPrice($subtotal) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Delivery</span>
                                <span class="fw-semibold"><?= $deliveryFee > 0 ? formatPrice($deliveryFee) : '<span class="text-success">FREE</span>' ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span class="text-muted">Tax (<?= TAX_RATE * 100 ?>%)</span>
                                <span class="fw-semibold"><?= formatPrice($tax) ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-4">
                                <span class="fw-bold fs-5">Total</span>
                                <span class="fw-bold fs-5 text-primary"><?= formatPrice($total) ?></span>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-semibold" id="placeOrderBtn">
                                    <i class="fa-solid fa-check-circle me-2"></i>Place Order
                                </button>
                            </div>
                            <p class="text-muted text-center small mt-3 mb-0">
                                <i class="fa-solid fa-shield-halved me-1 text-success"></i>
                                Secure & encrypted payment
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
// Toggle payment detail sections
document.querySelectorAll('.payment-radio').forEach(radio => {
    radio.addEventListener('change', function () {
        // Highlight label
        document.querySelectorAll('.payment-option').forEach(l => l.classList.remove('border-primary','bg-primary','bg-opacity-10'));
        this.closest('.payment-option').classList.add('border-primary','bg-primary','bg-opacity-10');
        // Show/hide extras
        const v = this.value;
        document.getElementById('cardDetails').style.display = ['credit_card','debit_card'].includes(v) ? 'block' : 'none';
        document.getElementById('upiDetails').style.display  = v === 'upi' ? 'block' : 'none';
    });
});

// Card number formatter
const cardInput = document.getElementById('cardNumInput');
if (cardInput) {
    cardInput.addEventListener('input', function () {
        let v = this.value.replace(/\D/g,'').slice(0,16);
        this.value = v.replace(/(.{4})/g,'$1 ').trim();
        document.getElementById('cardPreview').textContent = (v.padEnd(16,'•')).replace(/(.{4})/g,'$1 ').trim();
    });
}
const expInput = document.getElementById('cardExpInput');
if (expInput) {
    expInput.addEventListener('input', function () {
        let v = this.value.replace(/\D/g,'');
        if (v.length >= 2) v = v.slice(0,2) + '/' + v.slice(2,4);
        this.value = v;
        document.getElementById('cardExpPreview').textContent = v || 'MM/YY';
    });
}

// Place order button loading
document.getElementById('checkoutForm').addEventListener('submit', function () {
    const btn = document.getElementById('placeOrderBtn');
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Processing…';
    btn.disabled  = true;
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
