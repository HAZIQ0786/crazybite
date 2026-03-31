<?php
// admin/partials/topbar.php
$pendingCount = (int) $conn->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetch_row()[0];
?>
<header class="admin-topbar d-flex align-items-center justify-content-between px-4 py-2 border-bottom">
    <button class="btn btn-sm btn-outline-secondary" id="sidebarToggle">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="d-flex align-items-center gap-3">
        <!-- Dark Mode Toggle -->
        <button id="themeToggle" class="btn btn-sm btn-outline-secondary rounded-circle p-0 d-flex align-items-center justify-content-center"
                title="Toggle dark mode" style="width:34px;height:34px">
            <i class="fa-solid fa-moon" id="themeIcon"></i>
        </button>

        <!-- Pending orders alert -->
        <?php if ($pendingCount > 0): ?>
        <a href="<?= SITE_URL ?>/admin/orders.php?status=pending" class="btn btn-sm btn-warning rounded-pill">
            <i class="fa-solid fa-bell me-1"></i><?= $pendingCount ?> Pending
        </a>
        <?php endif; ?>

        <!-- Admin dropdown -->
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                <div class="admin-avatar"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></div>
                <?= htmlspecialchars($_SESSION['user_name']) ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow rounded-3">
                <li><a class="dropdown-item" href="<?= SITE_URL ?>/index.php"><i class="fa-solid fa-globe me-2"></i>View Site</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</header>
