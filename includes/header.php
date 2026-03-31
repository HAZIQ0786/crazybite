<?php
// includes/header.php  — Call AFTER session_start() / auth.php
$cartCount = isLoggedIn() ? getCartCount() : 0;
$pageTitle = $pageTitle ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | <?= SITE_NAME ?></title>

    <!-- Preconnect to CDNs for faster loading -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Google Fonts (non-blocking) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet"></noscript>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/style.css">
</head>
<body>

<!-- ═══════════════════════════════════════ NAVBAR ══ -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top" id="mainNav">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4" href="<?= SITE_URL ?>/index.php">
            <i class="fa-solid fa-pizza-slice me-2 text-warning"></i><?= SITE_NAME ?>
            <small class="d-none d-md-inline text-warning-emphasis fw-normal" style="font-size:.6em;letter-spacing:.04em">Pizza Kitchen Live</small>
        </a>

        <button class="navbar-toggler border-0" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?= SITE_URL ?>/index.php">
                        <i class="fa-solid fa-house me-1"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= SITE_URL ?>/index.php#menu">
                        <i class="fa-solid fa-utensils me-1"></i>Menu
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav align-items-center gap-2">
                <!-- Dark Mode Toggle -->
                <li class="nav-item">
                    <button id="themeToggle" class="btn btn-sm btn-outline-light rounded-circle p-0 d-flex align-items-center justify-content-center"
                            title="Toggle dark mode" style="width:36px;height:36px;border-color:rgba(255,255,255,.3)">
                        <i class="fa-solid fa-moon" id="themeIcon"></i>
                    </button>
                </li>
                <!-- Cart icon -->
                <li class="nav-item">
                    <a class="nav-link position-relative" href="<?= SITE_URL ?>/cart.php">
                        <i class="fa-solid fa-cart-shopping fs-5"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark cart-badge"
                              id="navCartCount" style="<?= $cartCount === 0 ? 'display:none' : '' ?>">
                            <?= $cartCount ?>
                        </span>
                    </a>
                </li>

                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/admin/index.php">
                            <i class="fa-solid fa-gauge me-1"></i>Admin
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-circle-user me-1"></i>
                            <?= htmlspecialchars($_SESSION['user_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/cart.php">
                                <i class="fa-solid fa-cart-shopping me-2 text-primary"></i>My Cart
                            </a></li>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/orders.php">
                                <i class="fa-solid fa-box me-2 text-success"></i>My Orders
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>/logout.php">
                                <i class="fa-solid fa-right-from-bracket me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3" href="<?= SITE_URL ?>/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm px-3 fw-semibold" href="<?= SITE_URL ?>/register.php">Sign Up</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<!-- ═══════════════════════════════════════ /NAVBAR ══ -->

<!-- Flash messages -->
<?php if (!empty($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show m-0 rounded-0 text-center" role="alert">
    <i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($_SESSION['success']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show m-0 rounded-0 text-center" role="alert">
    <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($_SESSION['error']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['error']); ?>
<?php endif; ?>
