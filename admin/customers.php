<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$customers = [];
$res = $conn->query(
    "SELECT u.*, 
     COUNT(DISTINCT o.id) AS order_count,
     COALESCE(SUM(o.total_amount),0) AS total_spent
     FROM users u LEFT JOIN orders o ON u.id=o.user_id AND o.status != 'cancelled'
     WHERE u.role='customer'
     GROUP BY u.id ORDER BY u.created_at DESC"
);
while ($r = $res->fetch_assoc()) $customers[] = $r;

$pageTitle = 'Customers';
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
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-0"><i class="fa-solid fa-users me-2 text-primary"></i>Customers</h4>
                <small class="text-muted"><?= count($customers) ?> registered customer(s)</small>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="customersTable">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Orders</th>
                            <th>Total Spent</th>
                            <th>Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-5">No customers yet.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($customers as $idx => $c): ?>
                        <tr>
                            <td class="ps-4 text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle-sm bg-primary text-white fw-bold">
                                        <?= strtoupper(substr($c['name'],0,1)) ?>
                                    </div>
                                    <span class="fw-semibold"><?= htmlspecialchars($c['name']) ?></span>
                                </div>
                            </td>
                            <td class="text-muted"><?= htmlspecialchars($c['email']) ?></td>
                            <td class="text-muted"><?= htmlspecialchars($c['phone'] ?: '—') ?></td>
                            <td>
                                <span class="badge bg-primary rounded-pill"><?= $c['order_count'] ?></span>
                            </td>
                            <td class="fw-bold text-success"><?= formatPrice((float)$c['total_spent']) ?></td>
                            <td class="text-muted small"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
</body>
</html>
