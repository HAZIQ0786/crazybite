<?php
// admin/partials/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
$adminPath   = SITE_URL . '/admin';

$menuItems = [
    ['href' => $adminPath . '/index.php',      'icon' => 'fa-gauge',        'label' => 'Dashboard'],
    ['href' => $adminPath . '/menu-items.php', 'icon' => 'fa-utensils',     'label' => 'Menu Items'],
    ['href' => $adminPath . '/orders.php',     'icon' => 'fa-receipt',      'label' => 'Orders'],
    ['href' => $adminPath . '/customers.php',  'icon' => 'fa-users',        'label' => 'Customers'],
    ['href' => SITE_URL   . '/index.php',      'icon' => 'fa-globe',        'label' => 'View Site'],
    ['href' => SITE_URL   . '/logout.php',     'icon' => 'fa-right-from-bracket', 'label' => 'Logout'],
];
?>
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand p-3 border-bottom">
        <a href="<?= $adminPath ?>/index.php" class="text-decoration-none text-white d-flex align-items-center gap-2">
            <i class="fa-solid fa-bowl-food text-warning fs-4"></i>
            <span class="fw-bold fs-5"><?= SITE_NAME ?></span>
        </a>
        <div class="text-white-50 small">Admin Panel</div>
    </div>
    <nav class="sidebar-nav p-2 mt-2">
        <?php foreach ($menuItems as $item):
            $active = ($currentPage === basename($item['href']));
        ?>
        <a href="<?= $item['href'] ?>"
           class="sidebar-link d-flex align-items-center gap-3 p-3 rounded-3 mb-1 text-decoration-none
                  <?= $active ? 'active' : '' ?>">
            <i class="fa-solid <?= $item['icon'] ?> sidebar-icon"></i>
            <span><?= $item['label'] ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
</aside>
