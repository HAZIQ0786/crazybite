<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $oid    = (int) $_POST['order_id'];
    $status = sanitize($_POST['status']);
    $allowed = ['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'];
    if (in_array($status, $allowed)) {
        $stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $oid);
        $stmt->execute();
        $stmt->close();
    }
    // AJAX response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        jsonResponse(true, 'Status updated.');
    }
    redirect(SITE_URL . '/admin/orders.php');
}

// Filters
$filterStatus = sanitize($_GET['status'] ?? '');
$viewOrderId  = (int) ($_GET['view'] ?? 0);
$page         = max(1, (int) ($_GET['page'] ?? 1));
$perPage      = 15;
$offset       = ($page - 1) * $perPage;

$where = $filterStatus ? "WHERE o.status='$filterStatus'" : '';
$total = (int) $conn->query("SELECT COUNT(*) FROM orders o $where")->fetch_row()[0];
$pages = (int) ceil($total / $perPage);

$orders = [];
$res = $conn->query(
    "SELECT o.*, u.name AS user_name, u.email,
     (SELECT COUNT(*) FROM order_items WHERE order_id=o.id) AS item_count
     FROM orders o JOIN users u ON o.user_id=u.id $where
     ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset"
);
while ($r = $res->fetch_assoc()) $orders[] = $r;

// Order detail view
$viewOrder = null;
$viewItems = [];
if ($viewOrderId > 0) {
    $stmt = $conn->prepare("SELECT o.*, u.name, u.email, u.phone FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=?");
    $stmt->bind_param('i', $viewOrderId);
    $stmt->execute();
    $viewOrder = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($viewOrder) {
        $vr = $conn->query("SELECT oi.*, fi.name AS item_name FROM order_items oi JOIN food_items fi ON oi.food_item_id=fi.id WHERE oi.order_id=$viewOrderId");
        while ($r = $vr->fetch_assoc()) $viewItems[] = $r;
    }
}

$statusColors = ['pending'=>'warning','confirmed'=>'info','preparing'=>'primary','out_for_delivery'=>'indigo','delivered'=>'success','cancelled'=>'danger'];
$allStatuses  = ['pending','confirmed','preparing','out_for_delivery','delivered','cancelled'];

$pageTitle = 'Manage Orders';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $pageTitle ?> | <?= SITE_NAME ?> Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
    <?php include __DIR__ . '/partials/topbar.php'; ?>

    <div class="admin-content p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-0"><i class="fa-solid fa-receipt me-2 text-primary"></i>Orders</h4>
                <small class="text-muted"><?= $total ?> order(s) <?= $filterStatus ? "with status: $filterStatus" : 'total' ?></small>
            </div>
        </div>

        <!-- Status filter tabs -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="?" class="btn btn-sm rounded-pill <?= !$filterStatus ? 'btn-primary' : 'btn-outline-secondary' ?>">All (<?= $total ?>)</a>
            <?php foreach ($allStatuses as $s):
                $cnt = (int)$conn->query("SELECT COUNT(*) FROM orders WHERE status='$s'")->fetch_row()[0];
            ?>
            <a href="?status=<?= $s ?>"
               class="btn btn-sm rounded-pill <?= $filterStatus===$s ? 'btn-'.$statusColors[$s] : 'btn-outline-secondary' ?>">
                <?= ucwords(str_replace('_',' ',$s)) ?> (<?= $cnt ?>)
            </a>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <!-- Orders Table -->
            <div class="<?= $viewOrder ? 'col-lg-7' : 'col-12' ?>">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">#</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-5">No orders found.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($orders as $o): ?>
                                <tr class="<?= $viewOrderId===(int)$o['id'] ? 'table-active' : '' ?>">
                                    <td class="ps-4 fw-semibold text-primary">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($o['user_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($o['email']) ?></small>
                                    </td>
                                    <td><?= $o['item_count'] ?> item(s)</td>
                                    <td class="fw-bold"><?= formatPrice((float)$o['total_amount']) ?></td>
                                    <td>
                                        <select class="form-select form-select-sm status-select rounded-pill border-0 bg-<?= $statusColors[$o['status']] ?? 'secondary' ?> bg-opacity-25"
                                                style="width:150px"
                                                data-order="<?= $o['id'] ?>">
                                            <?php foreach ($allStatuses as $s): ?>
                                            <option value="<?= $s ?>" <?= $o['status']===$s ? 'selected' : '' ?>>
                                                <?= ucwords(str_replace('_',' ',$s)) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="text-muted small"><?= date('d M, H:i', strtotime($o['created_at'])) ?></td>
                                    <td class="text-end pe-4">
                                        <a href="?view=<?= $o['id'] ?><?= $filterStatus ? '&status='.$filterStatus : '' ?>"
                                           class="btn btn-sm btn-outline-primary rounded-pill">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pagination -->
                <?php if ($pages > 1): ?>
                <nav class="mt-3">
                    <ul class="pagination justify-content-center mb-0">
                        <?php for ($p=1; $p<=$pages; $p++): ?>
                        <li class="page-item <?= $p===$page ? 'active' : '' ?>">
                            <a class="page-link rounded-circle mx-1" href="?page=<?= $p ?><?= $filterStatus ? '&status='.$filterStatus : '' ?>"><?= $p ?></a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>

            <!-- Order Detail Panel -->
            <?php if ($viewOrder): ?>
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top:80px">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between p-3">
                        <h6 class="fw-bold mb-0">
                            Order #<?= str_pad($viewOrder['id'],6,'0',STR_PAD_LEFT) ?>
                        </h6>
                        <a href="?" class="btn btn-sm btn-outline-secondary rounded-pill">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <div class="fw-semibold"><?= htmlspecialchars($viewOrder['name']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($viewOrder['email']) ?></div>
                            <?php if ($viewOrder['phone']): ?>
                            <div class="text-muted small"><?= htmlspecialchars($viewOrder['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3 p-3 bg-light rounded-3 small">
                            <strong><i class="fa-solid fa-location-dot me-1 text-danger"></i>Delivery:</strong><br>
                            <?= nl2br(htmlspecialchars($viewOrder['delivery_address'])) ?>
                        </div>

                        <?php if ($viewOrder['notes']): ?>
                        <div class="mb-3 p-3 bg-warning bg-opacity-10 rounded-3 small">
                            <strong><i class="fa-solid fa-note-sticky me-1"></i>Notes:</strong><br>
                            <?= htmlspecialchars($viewOrder['notes']) ?>
                        </div>
                        <?php endif; ?>

                        <hr>
                        <?php foreach ($viewItems as $it): ?>
                        <div class="d-flex justify-content-between small py-1 border-bottom">
                            <span><?= $it['quantity'] ?>× <?= htmlspecialchars($it['item_name']) ?></span>
                            <span class="fw-semibold"><?= formatPrice($it['price'] * $it['quantity']) ?></span>
                        </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between mt-3 fw-bold">
                            <span>Total</span>
                            <span class="text-primary"><?= formatPrice((float)$viewOrder['total_amount']) ?></span>
                        </div>

                        <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
                            <span class="text-muted small">Payment:</span>
                            <span class="badge bg-secondary"><?= ucwords(str_replace('_',' ',$viewOrder['payment_method'])) ?></span>
                            <span class="badge <?= $viewOrder['payment_status']==='paid' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                <?= ucfirst($viewOrder['payment_status']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
<script>
// AJAX status update
document.querySelectorAll('.status-select').forEach(sel => {
    sel.addEventListener('change', function () {
        const orderId = this.dataset.order;
        const status  = this.value;
        fetch(window.location.pathname, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `order_id=${orderId}&status=${status}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = this.closest('tr');
                row.style.transition = 'background .4s';
                row.style.background = '#d1f2eb';
                setTimeout(() => row.style.background = '', 1200);
            }
        });
    });
});
</script>
</body>
</html>
