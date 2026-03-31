<?php
require_once __DIR__ . '/includes/auth.php';

// Fetch categories and food items
$categories = [];
$catRes = $conn->query("SELECT * FROM categories ORDER BY id");
while ($row = $catRes->fetch_assoc()) $categories[] = $row;

// Active category filter
$activeCat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$search    = isset($_GET['q'])   ? sanitize($_GET['q']) : '';

// Build items query
$sql = "SELECT fi.*, c.name AS cat_name FROM food_items fi
        JOIN categories c ON fi.category_id = c.id
        WHERE fi.is_available = 1";
if ($activeCat > 0)  $sql .= " AND fi.category_id = $activeCat";
if ($search !== '')  $sql .= " AND (fi.name LIKE '%$search%' OR fi.description LIKE '%$search%')";
$sql .= " ORDER BY fi.category_id, fi.name";

$items    = [];
$itemsRes = $conn->query($sql);
while ($row = $itemsRes->fetch_assoc()) $items[] = $row;

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ══════════════════════ HERO SECTION ══════════════════════ -->
<section class="hero-section d-flex align-items-center" id="home">
    <div class="container">
        <div class="row align-items-center min-vh-85">
            <div class="col-lg-6 py-5">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-3 fs-6">
                    🍕 Free Home Delivery — Min. Rs.&nbsp;700 in Jauharabad City
                </span>
                <h1 class="hero-title fw-bold text-white mb-2">
                    Crazy Bite
                </h1>
                <h2 class="text-warning fw-semibold mb-3" style="font-size:1.25rem;letter-spacing:.04em">
                    Pizza Kitchen Live
                </h2>
                <p class="text-white fs-5 fw-semibold mb-1 fst-italic">
                    "The Best Option of The Day In Your Town"
                </p>
                <p class="text-white-50 mb-4">
                    Pizzas, Burgers, Shuwarma, Paratha Rolls, Pasta, Fries &amp; more —
                    hot, fresh and delivered free to your door.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#menu" class="btn btn-warning btn-lg fw-semibold px-4 rounded-pill scroll-to">
                        <i class="fa-solid fa-utensils me-2"></i>Explore Menu
                    </a>
                    <?php if (!isLoggedIn()): ?>
                    <a href="<?= SITE_URL ?>/register.php" class="btn btn-outline-light btn-lg px-4 rounded-pill">
                        <i class="fa-solid fa-user-plus me-2"></i>Sign Up Free
                    </a>
                    <?php endif; ?>
                </div>

                <!-- Stats -->
                <div class="d-flex gap-4 mt-5">
                    <div class="text-center">
                        <div class="fs-4 fw-bold text-warning">80+</div>
                        <div class="text-white-50 small">Menu Items</div>
                    </div>
                    <div class="vr bg-secondary opacity-50"></div>
                    <div class="text-center">
                        <div class="fs-4 fw-bold text-warning">FREE</div>
                        <div class="text-white-50 small">Delivery</div>
                    </div>
                    <div class="vr bg-secondary opacity-50"></div>
                    <div class="text-center">
                        <div class="fs-4 fw-bold text-warning">Live</div>
                        <div class="text-white-50 small">Kitchen</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-flex justify-content-center align-items-center">
                <div class="hero-photo-wrap">
                    <img src="https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?w=620&h=480&fit=crop&auto=format&q=85"
                         alt="Crazy Bite — Pizza Kitchen Live"
                         class="hero-photo"
                         loading="eager">
                    <!-- floating badge: top right -->
                    <div class="hero-badge hero-badge-tr">
                        <i class="fa-solid fa-pizza-slice text-warning me-1"></i><strong>Pizza</strong> Kitchen Live
                    </div>
                    <!-- floating badge: bottom left -->
                    <div class="hero-badge hero-badge-bl">
                        <i class="fa-solid fa-truck-fast text-success me-1"></i>Free Home Delivery
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════ FEATURES STRIP ══════════════════════ -->
<section class="py-4 bg-white shadow-sm">
    <div class="container">
        <div class="row g-3 text-center">
            <div class="col-6 col-md-3">
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <div class="feature-icon bg-warning-subtle text-warning rounded-circle p-2">
                        <i class="fa-solid fa-truck-fast"></i>
                    </div>
                    <div class="text-start">
                        <div class="fw-semibold small">Free Delivery</div>
                        <div class="text-muted" style="font-size:.75rem">Min. Rs.&nbsp;700 in Jauharabad</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <div class="feature-icon bg-success-subtle text-success rounded-circle p-2">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                    </div>
                    <div class="text-start">
                        <div class="fw-semibold small">Live Kitchen</div>
                        <div class="text-muted" style="font-size:.75rem">Fresh on every order</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <div class="feature-icon bg-info-subtle text-info rounded-circle p-2">
                        <i class="fa-solid fa-people-roof"></i>
                    </div>
                    <div class="text-start">
                        <div class="fw-semibold small">Family Hall</div>
                        <div class="text-muted" style="font-size:.75rem">Separate family section</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="d-flex align-items-center justify-content-center gap-2">
                    <div class="feature-icon bg-primary-subtle text-primary rounded-circle p-2">
                        <i class="fa-solid fa-snowflake"></i>
                    </div>
                    <div class="text-start">
                        <div class="fw-semibold small">Air Conditioned</div>
                        <div class="text-muted" style="font-size:.75rem">Fully air conditioned</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════ MENU SECTION ══════════════════════ -->
<section class="py-5 bg-light" id="menu">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-2">Our Menu</span>
            <h2 class="fw-bold display-6">What Would You Like?</h2>
            <p class="text-muted">Fresh, flavourful and delivered fast.</p>
        </div>

        <!-- Search Bar -->
        <div class="row justify-content-center mb-4">
            <div class="col-md-6">
                <form method="GET" action="" id="searchForm">
                    <?php if ($activeCat > 0): ?>
                    <input type="hidden" name="cat" value="<?= $activeCat ?>">
                    <?php endif; ?>
                    <div class="input-group shadow-sm rounded-pill overflow-hidden">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="fa-solid fa-magnifying-glass text-muted"></i>
                        </span>
                        <input type="text" name="q" class="form-control border-start-0 border-end-0"
                               placeholder="Search for dishes..."
                               value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-warning px-4" type="submit">Search</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Category tabs -->
        <div class="d-flex flex-nowrap overflow-auto gap-2 pb-3 mb-4 category-tabs">
            <a href="<?= SITE_URL ?>/index.php<?= $search ? '?q=' . urlencode($search) : '' ?>"
               class="btn btn-sm rounded-pill flex-shrink-0 <?= $activeCat === 0 ? 'btn-primary' : 'btn-outline-secondary' ?>">
                <i class="fa-solid fa-border-all me-1"></i>All
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="<?= SITE_URL ?>/index.php?cat=<?= $cat['id'] ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
               class="btn btn-sm rounded-pill flex-shrink-0 <?= $activeCat === (int)$cat['id'] ? 'btn-primary' : 'btn-outline-secondary' ?>">
                <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?> me-1"></i>
                <?= htmlspecialchars($cat['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Food Items Grid -->
        <?php if (empty($items)): ?>
        <div class="text-center py-5">
            <div class="empty-state-icon mx-auto mb-3">
                <i class="fa-solid fa-bowl-food fa-3x text-muted opacity-50"></i>
            </div>
            <p class="text-muted mt-2">No items found. Try a different search or category.</p>
            <a href="<?= SITE_URL ?>/index.php" class="btn btn-outline-primary btn-sm">View All Items</a>
        </div>
        <?php else: ?>
        <div class="row g-4" id="foodGrid">
            <?php foreach ($items as $item): ?>
            <div class="col-sm-6 col-md-4 col-xl-3 food-card-wrap">
                <div class="card h-100 border-0 shadow-sm food-card rounded-4 overflow-hidden">
                    <div class="food-img-wrap position-relative">
                        <?= getFoodPlaceholder($item['name'], $item['cat_name']) ?>
                        <span class="badge bg-dark bg-opacity-75 position-absolute top-0 end-0 m-2 rounded-pill">
                            <?= htmlspecialchars($item['cat_name']) ?>
                        </span>
                    </div>
                    <div class="card-body d-flex flex-column p-3">
                        <h6 class="card-title fw-bold mb-1"><?= htmlspecialchars($item['name']) ?></h6>
                        <p class="card-text text-muted small flex-grow-1 mb-2"
                           style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
                            <?= htmlspecialchars($item['description']) ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <span class="fw-bold fs-5 text-primary"><?= formatPrice((float)$item['price']) ?></span>
                            <?php if (isLoggedIn()): ?>
                            <button class="btn btn-warning btn-sm rounded-pill px-3 add-to-cart-btn"
                                    data-id="<?= $item['id'] ?>"
                                    data-name="<?= htmlspecialchars($item['name'], ENT_QUOTES) ?>"
                                    data-price="<?= $item['price'] ?>">
                                <i class="fa-solid fa-plus me-1"></i>Add
                            </button>
                            <?php else: ?>
                            <a href="<?= SITE_URL ?>/login.php" class="btn btn-outline-warning btn-sm rounded-pill px-3">
                                <i class="fa-solid fa-lock me-1"></i>Login
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ══════════════════════ TESTIMONIALS ══════════════════════ -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-2">Testimonials</span>
            <h2 class="fw-bold display-6">What Our Customers Say</h2>
        </div>
        <div class="row g-4">
            <?php
            $testimonials = [
                ['name'=>'Ahmed Raza',     'rating'=>5, 'text'=>'Crazy Bite ki pizza jabardast hai! Bar B.Q Pizza aur Zinger Burger dono bohot zyada pasand aaye. Delivery bhi free thi!', 'avatar'=>'AR'],
                ['name'=>'Fatima Aslam',   'rating'=>5, 'text'=>'Family hall bohot acha hai, fully air conditioned. Chicken Tikka Pizza aur Shuwarma really amazing tha. Recommended!', 'avatar'=>'FA'],
                ['name'=>'Usman Malik',    'rating'=>5, 'text'=>'Live kitchen dekh ke bohot acha laga. Ice cream double scoop aur Paratha Roll — bahut maza aaya. Jauharabad ka best!', 'avatar'=>'UM'],
            ];
            foreach ($testimonials as $t): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 h-100 p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar-circle bg-primary text-white fw-bold me-3">
                            <?= $t['avatar'] ?>
                        </div>
                        <div>
                            <div class="fw-semibold"><?= $t['name'] ?></div>
                            <div class="text-warning small">
                                <?= str_repeat('★',$t['rating']) . str_repeat('☆', 5-$t['rating']) ?>
                            </div>
                        </div>
                    </div>
                    <p class="text-muted mb-0 fst-italic">"<?= $t['text'] ?>"</p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Toast notification -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1100" id="toastContainer">
    <div id="cartToast" class="toast align-items-center text-bg-success border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="toastMsg">
                <i class="fa-solid fa-check-circle me-2"></i>Item added to cart!
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script>
// Add to Cart via AJAX
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const id   = this.dataset.id;
        const name = this.dataset.name;
        const orig = this.innerHTML;
        this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        this.disabled  = true;

        fetch('<?= SITE_URL ?>/api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=add&food_id=${id}`
        })
        .then(r => r.json())
        .then(data => {
            this.innerHTML = orig;
            this.disabled  = false;
            if (data.success) {
                document.getElementById('toastMsg').innerHTML =
                    `<i class="fa-solid fa-check-circle me-2"></i>${name} added to cart!`;
                const t = new bootstrap.Toast(document.getElementById('cartToast'));
                t.show();
                // Update badge
                const badge = document.getElementById('navCartCount');
                badge.textContent = data.cart_count;
                badge.style.display = 'inline';
            } else {
                alert(data.message);
            }
        })
        .catch(() => { this.innerHTML = orig; this.disabled = false; });
    });
});

// Smooth scroll
document.querySelectorAll('.scroll-to').forEach(a => {
    a.addEventListener('click', e => {
        const target = document.querySelector(a.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({ behavior:'smooth' }); }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
