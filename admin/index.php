<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

// Dashboard stats
$stats = [];
$stats['total_orders']    = $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0];
$stats['total_revenue']   = $conn->query("SELECT SUM(total_amount) FROM orders WHERE status != 'cancelled'")->fetch_row()[0] ?? 0;
$stats['total_items']     = $conn->query("SELECT COUNT(*) FROM food_items")->fetch_row()[0];
$stats['total_users']     = $conn->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetch_row()[0];
$stats['pending_orders']  = $conn->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetch_row()[0];
$stats['today_orders']    = $conn->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_row()[0];

// Recent orders (last 10)
$recentOrders = [];
$res = $conn->query(
    "SELECT o.*, u.name AS user_name FROM orders o JOIN users u ON o.user_id=u.id
     ORDER BY o.created_at DESC LIMIT 10"
);
while ($row = $res->fetch_assoc()) $recentOrders[] = $row;

// Top selling items
$topItems = [];
$res2 = $conn->query(
    "SELECT fi.name, SUM(oi.quantity) AS total_sold, SUM(oi.price*oi.quantity) AS revenue
     FROM order_items oi JOIN food_items fi ON oi.food_item_id=fi.id
     GROUP BY oi.food_item_id ORDER BY total_sold DESC LIMIT 5"
);
while ($row = $res2->fetch_assoc()) $topItems[] = $row;

$pageTitle = 'Admin Dashboard';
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0">Dashboard</h4>
                <small class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</small>
            </div>
            <div class="text-muted small"><i class="fa-solid fa-calendar me-1"></i><?= date('l, d M Y') ?></div>
        </div>

        <!-- Stat Cards -->
        <div class="row g-4 mb-4">
            <?php
            $cards = [
                ['icon'=>'fa-receipt',    'color'=>'primary', 'label'=>'Total Orders',    'value'=>$stats['total_orders'],  'sub'=>$stats['today_orders'].' today'],
                ['icon'=>'fa-dollar-sign','color'=>'success', 'label'=>'Total Revenue',   'value'=>formatPrice((float)$stats['total_revenue']), 'sub'=>'All time'],
                ['icon'=>'fa-utensils',   'color'=>'warning', 'label'=>'Menu Items',      'value'=>$stats['total_items'],   'sub'=>'Active items'],
                ['icon'=>'fa-users',      'color'=>'info',    'label'=>'Customers',       'value'=>$stats['total_users'],   'sub'=>'Registered'],
            ];
            foreach ($cards as $c): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted small mb-1"><?= $c['label'] ?></div>
                                <div class="fs-3 fw-bold text-<?= $c['color'] ?>"><?= $c['value'] ?></div>
                                <div class="text-muted" style="font-size:.75rem"><?= $c['sub'] ?></div>
                            </div>
                            <div class="stat-icon bg-<?= $c['color'] ?>-subtle text-<?= $c['color'] ?> rounded-circle">
                                <i class="fa-solid <?= $c['icon'] ?> fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($stats['pending_orders'] > 0): ?>
        <div class="alert alert-warning rounded-3 d-flex align-items-center gap-3 mb-4">
            <i class="fa-solid fa-bell fa-lg"></i>
            <div>
                <strong><?= $stats['pending_orders'] ?> pending order(s)</strong> need your attention.
                <a href="<?= SITE_URL ?>/admin/orders.php?status=pending" class="alert-link ms-2">Review now →</a>
            </div>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Recent Orders -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center p-3">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-receipt me-2 text-primary"></i>Recent Orders</h6>
                        <a href="<?= SITE_URL ?>/admin/orders.php" class="btn btn-sm btn-outline-primary rounded-pill">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">#</th>
                                        <th>Customer</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th class="pe-3">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $statusColors = ['pending'=>'warning','confirmed'=>'info','preparing'=>'primary','out_for_delivery'=>'indigo','delivered'=>'success','cancelled'=>'danger'];
                                    foreach ($recentOrders as $o):
                                    ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold text-primary">#<?= str_pad($o['id'],6,'0',STR_PAD_LEFT) ?></td>
                                        <td><?= htmlspecialchars($o['user_name']) ?></td>
                                        <td class="fw-semibold"><?= formatPrice((float)$o['total_amount']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $statusColors[$o['status']] ?? 'secondary' ?> rounded-pill">
                                                <?= ucwords(str_replace('_',' ',$o['status'])) ?>
                                            </span>
                                        </td>
                                        <td class="text-muted small"><?= date('d M, H:i', strtotime($o['created_at'])) ?></td>
                                        <td class="pe-3">
                                            <a href="<?= SITE_URL ?>/admin/orders.php?view=<?= $o['id'] ?>"
                                               class="btn btn-sm btn-outline-primary rounded-pill">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($recentOrders)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4">No orders yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Selling Items -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom p-3">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-fire me-2 text-danger"></i>Top Selling</h6>
                    </div>
                    <div class="card-body p-3">
                        <?php if (empty($topItems)): ?>
                        <div class="text-center text-muted py-3 small">No sales data yet.</div>
                        <?php endif; ?>
                        <?php foreach ($topItems as $idx => $ti): ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="fw-bold text-muted" style="width:20px"><?= $idx+1 ?></div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small"><?= htmlspecialchars($ti['name']) ?></div>
                                <div class="text-muted" style="font-size:.75rem"><?= $ti['total_sold'] ?> sold</div>
                            </div>
                            <div class="fw-bold small text-success"><?= formatPrice((float)$ti['revenue']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
