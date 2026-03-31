<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

if (empty($_SESSION['last_order_id'])) {
    redirect(SITE_URL . '/index.php');
}
$orderId = (int) $_SESSION['last_order_id'];
unset($_SESSION['last_order_id']);

$uid = (int) $_SESSION['user_id'];

// Fetch order details
$stmt = $conn->prepare(
    "SELECT o.*, u.name AS user_name, u.email, u.phone
     FROM orders o JOIN users u ON o.user_id = u.id
     WHERE o.id = ? AND o.user_id = ?"
);
$stmt->bind_param('ii', $orderId, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) redirect(SITE_URL . '/index.php');

// Fetch order items
$items = [];
$res   = $conn->query(
    "SELECT oi.*, fi.name, fi.image
     FROM order_items oi JOIN food_items fi ON oi.food_item_id = fi.id
     WHERE oi.order_id = $orderId"
);
while ($row = $res->fetch_assoc()) $items[] = $row;

$paymentLabels = [
    'cash_on_delivery' => 'Cash on Delivery',
    'credit_card'      => 'Credit Card',
    'debit_card'       => 'Debit Card',
    'upi'              => 'UPI',
];

$pageTitle = 'Order Confirmed!';
require_once __DIR__ . '/includes/header.php';
?>

<main class="py-5 min-vh-100 bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Success Banner -->
                <div class="card border-0 rounded-4 text-white text-center mb-4 overflow-hidden"
                     style="background:linear-gradient(135deg,#43e97b,#38f9d7)">
                    <div class="card-body py-5">
                        <div class="success-checkmark mx-auto mb-3">
                            <i class="fa-solid fa-circle-check fa-4x"></i>
                        </div>
                        <h2 class="fw-bold">Order Confirmed!</h2>
                        <p class="fs-5 mb-2 opacity-90">Thank you, <?= htmlspecialchars($order['user_name']) ?>!</p>
                        <p class="mb-0 opacity-75">
                            Order <strong>#<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></strong> is being processed.
                        </p>
                    </div>
                </div>

                <!-- Order Tracking -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4"><i class="fa-solid fa-truck me-2 text-primary"></i>Order Status</h5>
                        <?php
                        $statuses = ['pending','confirmed','preparing','out_for_delivery','delivered'];
                        $currentIdx = array_search($order['status'], $statuses);
                        ?>
                        <div class="d-flex justify-content-between position-relative order-tracker">
                            <div class="tracker-line"></div>
                            <?php
                            $statusLabels = ['Placed','Confirmed','Preparing','On the Way','Delivered'];
                            $statusIcons  = ['fa-receipt','fa-check','fa-fire-burner','fa-truck','fa-house-chimney'];
                            foreach ($statuses as $idx => $s):
                                $done   = $idx <= $currentIdx;
                                $active = $idx === $currentIdx;
                            ?>
                            <div class="tracker-step text-center <?= $active ? 'active' : ($done ? 'done' : '') ?>">
                                <div class="tracker-icon mx-auto mb-1">
                                    <i class="fa-solid <?= $statusIcons[$idx] ?>"></i>
                                </div>
                                <div class="small fw-semibold"><?= $statusLabels[$idx] ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Order Details -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4"><i class="fa-solid fa-receipt me-2 text-primary"></i>Order Details</h5>

                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Order ID</div>
                                <div class="fw-semibold">#<?= str_pad($orderId, 6, '0', STR_PAD_LEFT) ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Date</div>
                                <div class="fw-semibold"><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Payment</div>
                                <div class="fw-semibold"><?= $paymentLabels[$order['payment_method']] ?? $order['payment_method'] ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Payment Status</div>
                                <span class="badge <?= $order['payment_status']==='paid' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= ucfirst($order['payment_status']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Items -->
                        <?php foreach ($items as $item): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary rounded-pill"><?= $item['quantity'] ?>×</span>
                                <span class="fw-semibold"><?= htmlspecialchars($item['name']) ?></span>
                            </div>
                            <span class="fw-semibold"><?= formatPrice($item['price'] * $item['quantity']) ?></span>
                        </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between mt-3 fs-5">
                            <span class="fw-bold">Total</span>
                            <span class="fw-bold text-primary"><?= formatPrice((float)$order['total_amount']) ?></span>
                        </div>

                        <div class="mt-3 p-3 bg-light rounded-3">
                            <div class="text-muted small mb-1"><i class="fa-solid fa-location-dot me-1"></i>Delivery Address</div>
                            <div><?= nl2br(htmlspecialchars($order['delivery_address'])) ?></div>
                        </div>
                    </div>
                </div>

                <!-- CTA Buttons -->
                <div class="d-flex flex-wrap gap-3 justify-content-center">
                    <a href="<?= SITE_URL ?>/index.php" class="btn btn-primary rounded-pill px-4">
                        <i class="fa-solid fa-utensils me-2"></i>Order More Food
                    </a>
                    <a href="<?= SITE_URL ?>/orders.php" class="btn btn-outline-primary rounded-pill px-4">
                        <i class="fa-solid fa-box me-2"></i>View My Orders
                    </a>
                    <button class="btn btn-outline-secondary rounded-pill px-4" onclick="window.print()">
                        <i class="fa-solid fa-print me-2"></i>Print Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
@media print {
    .navbar, footer, .btn, .order-tracker { display: none !important; }
}
.tracker-line { position:absolute;top:20px;left:10%;right:10%;height:3px;background:#dee2e6;z-index:0; }
.tracker-step { position:relative;z-index:1;flex:1; }
.tracker-icon { width:42px;height:42px;border-radius:50%;background:#dee2e6;display:flex;align-items:center;justify-content:center;color:#999;font-size:.9rem; }
.tracker-step.done .tracker-icon  { background:#e8f5e9;color:#28a745; }
.tracker-step.active .tracker-icon { background:#0d6efd;color:white;box-shadow:0 0 0 4px rgba(13,110,253,.2); }
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
