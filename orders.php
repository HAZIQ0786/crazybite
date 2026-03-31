<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$uid = (int) $_SESSION['user_id'];

// Fetch all orders for this user
$orders = [];
$res = $conn->query(
    "SELECT o.*, 
     (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) AS item_count
     FROM orders o WHERE o.user_id = $uid ORDER BY o.created_at DESC"
);
while ($row = $res->fetch_assoc()) $orders[] = $row;

$statusColors = [
    'pending'          => 'warning',
    'confirmed'        => 'info',
    'preparing'        => 'primary',
    'out_for_delivery' => 'indigo',
    'delivered'        => 'success',
    'cancelled'        => 'danger',
];
$statusLabels = [
    'pending'          => 'Pending',
    'confirmed'        => 'Confirmed',
    'preparing'        => 'Preparing',
    'out_for_delivery' => 'On The Way',
    'delivered'        => 'Delivered',
    'cancelled'        => 'Cancelled',
];

$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/header.php';
?>

<main class="py-5 bg-light min-vh-100">
    <div class="container">
        <div class="d-flex align-items-center mb-4">
            <a href="<?= SITE_URL ?>/index.php" class="btn btn-sm btn-outline-secondary me-3">
                <i class="fa-solid fa-arrow-left me-1"></i>Back
            </a>
            <h3 class="fw-bold mb-0"><i class="fa-solid fa-box me-2 text-primary"></i>My Orders</h3>
        </div>

        <?php if (empty($orders)): ?>
        <div class="text-center py-5">
            <div class="empty-state-icon mx-auto mb-3">
                <i class="fa-solid fa-box-open fa-3x text-muted opacity-50"></i>
            </div>
            <h4 class="mt-2 text-muted">No orders yet</h4>
            <p class="text-muted">You haven't placed any orders yet. Start exploring our menu!</p>
            <a href="<?= SITE_URL ?>/index.php#menu" class="btn btn-primary rounded-pill px-4">
                <i class="fa-solid fa-utensils me-2"></i>Browse Menu
            </a>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($orders as $order): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 p-3">
                        <div>
                            <span class="fw-bold text-primary me-3">Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></span>
                            <span class="text-muted small">
                                <i class="fa-solid fa-clock me-1"></i>
                                <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-<?= $statusColors[$order['status']] ?? 'secondary' ?> rounded-pill px-3 py-2">
                                <?= $statusLabels[$order['status']] ?? ucfirst($order['status']) ?>
                            </span>
                            <button class="btn btn-sm btn-outline-primary rounded-pill"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#orderItems<?= $order['id'] ?>">
                                <i class="fa-solid fa-eye me-1"></i>Details
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Items</div>
                                <div class="fw-semibold"><?= $order['item_count'] ?> item(s)</div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Total</div>
                                <div class="fw-bold text-primary"><?= formatPrice((float)$order['total_amount']) ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Payment</div>
                                <div class="fw-semibold"><?= ucwords(str_replace('_',' ', $order['payment_method'])) ?></div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="text-muted small">Payment Status</div>
                                <span class="badge <?= $order['payment_status']==='paid' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= ucfirst($order['payment_status']) ?>
                                </span>
                            </div>
                        </div>

                        <!-- Collapsed items -->
                        <div class="collapse mt-3" id="orderItems<?= $order['id'] ?>">
                            <hr>
                            <?php
                            $ires = $conn->query("SELECT oi.*, fi.name FROM order_items oi JOIN food_items fi ON oi.food_item_id=fi.id WHERE oi.order_id={$order['id']}");
                            while ($it = $ires->fetch_assoc()):
                            ?>
                            <div class="d-flex justify-content-between small py-1 border-bottom">
                                <span><?= $it['quantity'] ?>× <?= htmlspecialchars($it['name']) ?></span>
                                <span class="fw-semibold"><?= formatPrice($it['price'] * $it['quantity']) ?></span>
                            </div>
                            <?php endwhile; ?>
                            <div class="mt-2 small text-muted">
                                <i class="fa-solid fa-location-dot me-1"></i>
                                <?= htmlspecialchars($order['delivery_address']) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
