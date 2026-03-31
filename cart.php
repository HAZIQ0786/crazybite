<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$uid = (int) $_SESSION['user_id'];

// Fetch cart items (join categories to get emoji placeholder)
$cartItems = [];
$res = $conn->query(
    "SELECT c.quantity, fi.id AS food_id, fi.name, fi.description, fi.price, fi.image,
            ca.name AS cat_name
     FROM cart c
     JOIN food_items fi ON c.food_item_id = fi.id
     JOIN categories ca ON fi.category_id = ca.id
     WHERE c.user_id = $uid ORDER BY c.added_at DESC"
);
while ($row = $res->fetch_assoc()) $cartItems[] = $row;

$subtotal     = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cartItems));
$deliveryFee  = ($subtotal > 0 && $subtotal < FREE_DELIVERY_ABOVE) ? DELIVERY_FEE : 0.0;
$tax          = $subtotal * TAX_RATE;
$total        = $subtotal + $deliveryFee + $tax;

$pageTitle = 'My Cart';
require_once __DIR__ . '/includes/header.php';
?>

<main class="py-5 bg-light min-vh-100">
    <div class="container">
        <div class="d-flex align-items-center mb-4">
            <a href="<?= SITE_URL ?>/index.php" class="btn btn-sm btn-outline-secondary me-3">
                <i class="fa-solid fa-arrow-left me-1"></i>Continue Shopping
            </a>
            <h3 class="fw-bold mb-0">
                <i class="fa-solid fa-cart-shopping me-2 text-primary"></i>My Cart
                <span class="badge bg-primary ms-2" id="itemCountBadge"><?= count($cartItems) ?></span>
            </h3>
        </div>

        <?php if (empty($cartItems)): ?>
        <!-- Empty Cart -->
        <div class="text-center py-5">
            <div class="empty-state-icon mx-auto mb-3">
                <i class="fa-solid fa-cart-shopping fa-3x text-muted opacity-50"></i>
            </div>
            <h4 class="mt-2 text-muted">Your cart is empty</h4>
            <p class="text-muted">Looks like you haven't added anything yet!</p>
            <a href="<?= SITE_URL ?>/index.php#menu" class="btn btn-primary rounded-pill px-4">
                <i class="fa-solid fa-utensils me-2"></i>Browse Menu
            </a>
        </div>
        <?php else: ?>

        <div class="row g-4">
            <!-- Cart Items -->
            <div class="col-lg-8" id="cartItemsContainer">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body p-0">
                        <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item d-flex align-items-center p-3 border-bottom gap-3" id="cartRow-<?= $item['food_id'] ?>">
                            <div class="rounded-3 flex-shrink-0 overflow-hidden" style="width:80px;height:80px;min-width:80px">
                                <?= getFoodPlaceholder($item['name'], $item['cat_name'] ?? '', 80, 80, true) ?>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($item['name']) ?></h6>
                                <small class="text-muted d-block mb-2"><?= htmlspecialchars(substr($item['description'],0,60)) ?>…</small>
                                <div class="fw-semibold text-primary"><?= formatPrice((float)$item['price']) ?></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button class="btn btn-sm btn-outline-secondary rounded-circle qty-btn"
                                        data-id="<?= $item['food_id'] ?>" data-action="dec">
                                    <i class="fa-solid fa-minus"></i>
                                </button>
                                <input type="number" class="form-control text-center fw-bold qty-input"
                                       style="width:55px;" min="1" max="20"
                                       value="<?= $item['quantity'] ?>"
                                       data-id="<?= $item['food_id'] ?>"
                                       data-price="<?= $item['price'] ?>">
                                <button class="btn btn-sm btn-outline-secondary rounded-circle qty-btn"
                                        data-id="<?= $item['food_id'] ?>" data-action="inc">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>
                            <div class="fw-bold text-dark text-end" style="min-width:70px"
                                 id="subtotal-<?= $item['food_id'] ?>">
                                <?= formatPrice($item['price'] * $item['quantity']) ?>
                            </div>
                            <button class="btn btn-sm btn-outline-danger rounded-circle remove-btn flex-shrink-0"
                                    data-id="<?= $item['food_id'] ?>"
                                    title="Remove item">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Clear cart -->
                <div class="mt-3 text-end">
                    <button class="btn btn-sm btn-outline-danger" id="clearCartBtn">
                        <i class="fa-solid fa-trash me-1"></i>Clear Cart
                    </button>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top:80px">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4">Order Summary</h5>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold" id="summSubtotal"><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Delivery Fee</span>
                            <span class="fw-semibold" id="summDelivery">
                                <?= $deliveryFee > 0 ? formatPrice($deliveryFee) : '<span class="text-success">FREE</span>' ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Tax (<?= (TAX_RATE * 100) ?>%)</span>
                            <span class="fw-semibold" id="summTax"><?= formatPrice($tax) ?></span>
                        </div>

                        <?php if ($subtotal < FREE_DELIVERY_ABOVE && $subtotal > 0): ?>
                        <div class="alert alert-info small rounded-3 py-2 mb-3" id="freeDeliveryMsg">
                            <i class="fa-solid fa-truck me-1"></i>
                            Add <strong><?= formatPrice(FREE_DELIVERY_ABOVE - $subtotal) ?></strong> more for
                            <strong>FREE delivery</strong>!
                        </div>
                        <?php endif; ?>

                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold fs-5">Total</span>
                            <span class="fw-bold fs-5 text-primary" id="summTotal"><?= formatPrice($total) ?></span>
                        </div>

                        <a href="<?= SITE_URL ?>/checkout.php" class="btn btn-primary btn-lg w-100 rounded-pill fw-semibold">
                            <i class="fa-solid fa-credit-card me-2"></i>Proceed to Checkout
                        </a>
                        <a href="<?= SITE_URL ?>/index.php#menu" class="btn btn-outline-secondary w-100 mt-2 rounded-pill">
                            <i class="fa-solid fa-plus me-2"></i>Add More Items
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
const API = '<?= SITE_URL ?>/api/cart.php';
const CUR = '<?= CURRENCY ?>';
const TAX = <?= TAX_RATE ?>;
const FREE_DEL_ABOVE = <?= FREE_DELIVERY_ABOVE ?>;
const DEL_FEE = <?= DELIVERY_FEE ?>;

function fmt(n) { return CUR + parseFloat(n).toFixed(2); }

function updateSummary() {
    let sub = 0;
    document.querySelectorAll('.qty-input').forEach(inp => {
        sub += parseFloat(inp.dataset.price) * parseInt(inp.value || 0);
    });
    const del  = (sub > 0 && sub < FREE_DEL_ABOVE) ? DEL_FEE : 0;
    const tax  = sub * TAX;
    const tot  = sub + del + tax;

    document.getElementById('summSubtotal').textContent  = fmt(sub);
    document.getElementById('summTax').textContent       = fmt(tax);
    document.getElementById('summTotal').textContent     = fmt(tot);
    const delEl = document.getElementById('summDelivery');
    if (delEl) delEl.innerHTML = del > 0 ? fmt(del) : '<span class="text-success">FREE</span>';

    const badge = document.getElementById('itemCountBadge');
    if (badge) badge.textContent = document.querySelectorAll('.cart-item').length;
}

function updateQty(foodId, newQty) {
    fetch(API, {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `action=update&food_id=${foodId}&qty=${newQty}`
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) return;
        const badge = document.getElementById('navCartCount');
        if (badge) { badge.textContent = data.cart_count; badge.style.display = data.cart_count > 0 ? 'inline' : 'none'; }
        const sub = document.getElementById(`subtotal-${foodId}`);
        if (sub) sub.textContent = data.formatted;
        updateSummary();
    });
}

// Qty buttons
document.querySelectorAll('.qty-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const id  = this.dataset.id;
        const inp = document.querySelector(`.qty-input[data-id="${id}"]`);
        let qty = parseInt(inp.value);
        if (this.dataset.action === 'inc') qty++;
        else qty = Math.max(1, qty - 1);
        inp.value = qty;
        updateQty(id, qty);
    });
});

// Manual qty input
document.querySelectorAll('.qty-input').forEach(inp => {
    inp.addEventListener('change', function () {
        let qty = parseInt(this.value);
        if (isNaN(qty) || qty < 1) { qty = 1; this.value = 1; }
        if (qty > 20)              { qty = 20; this.value = 20; }
        updateQty(this.dataset.id, qty);
    });
});

// Remove buttons
document.querySelectorAll('.remove-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const id  = this.dataset.id;
        const row = document.getElementById(`cartRow-${id}`);
        fetch(API, {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: `action=remove&food_id=${id}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                row.style.transition = 'opacity .3s';
                row.style.opacity = '0';
                setTimeout(() => {
                    row.remove();
                    updateSummary();
                    const badge = document.getElementById('navCartCount');
                    if (badge) { badge.textContent = data.cart_count; badge.style.display = data.cart_count > 0 ? 'inline' : 'none'; }
                    if (document.querySelectorAll('.cart-item').length === 0) location.reload();
                }, 300);
            }
        });
    });
});

// Clear cart
const clearBtn = document.getElementById('clearCartBtn');
if (clearBtn) {
    clearBtn.addEventListener('click', function () {
        if (!confirm('Remove all items from cart?')) return;
        fetch(API, {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'action=clear'
        })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); });
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
