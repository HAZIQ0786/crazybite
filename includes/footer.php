<!-- ═══════════════════════════════════════ FOOTER ══ -->
<footer class="footer mt-auto py-5 text-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h5 class="fw-bold mb-1">
                    <i class="fa-solid fa-pizza-slice me-2 text-warning"></i><?= SITE_NAME ?>
                </h5>
                <p class="text-warning-emphasis small mb-2" style="font-size:.8rem">Pizza Kitchen Live</p>
                <p class="text-white-50 small">
                    <em>"The Best Option of The Day In Your Town"</em><br>
                    Free home delivery in Jauharabad City on orders of Rs.&nbsp;700 or more.
                    Separate Family Hall &bull; Live Kitchen &bull; Party Hall &bull; Fully Air Conditioned.
                </p>
                <div class="d-flex gap-2 mt-3">
                    <a href="tel:03032000354" class="btn btn-sm btn-warning rounded-circle" title="Call us"><i class="fa-solid fa-phone"></i></a>
                    <a href="https://wa.me/923032000354" target="_blank" class="btn btn-sm btn-success rounded-circle" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    <a href="mailto:crazybitejbd@gmail.com" class="btn btn-sm btn-outline-light rounded-circle" title="Email us"><i class="fab fa-google"></i></a>
                </div>
            </div>
            <div class="col-lg-2 col-6">
                <h6 class="fw-semibold text-warning mb-3">Quick Links</h6>
                <ul class="list-unstyled small">
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php" class="text-white-50 text-decoration-none hover-white">Home</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php#menu" class="text-white-50 text-decoration-none hover-white">Menu</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/cart.php" class="text-white-50 text-decoration-none hover-white">Cart</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/orders.php" class="text-white-50 text-decoration-none hover-white">My Orders</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-6">
                <h6 class="fw-semibold text-warning mb-3">Categories</h6>
                <ul class="list-unstyled small">
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=1" class="text-white-50 text-decoration-none"><i class="fa-solid fa-pizza-slice me-1"></i>Regular Pizza</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=2" class="text-white-50 text-decoration-none"><i class="fa-solid fa-star me-1"></i>Crazy Bite Special</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=3" class="text-white-50 text-decoration-none"><i class="fa-solid fa-burger me-1"></i>Burgers</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=4" class="text-white-50 text-decoration-none"><i class="fa-solid fa-bread-slice me-1"></i>Shuwarma</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=5" class="text-white-50 text-decoration-none"><i class="fa-solid fa-utensils me-1"></i>Paratha Roll</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=6" class="text-white-50 text-decoration-none"><i class="fa-solid fa-plate-wheat me-1"></i>Fries &amp; Wings</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=7" class="text-white-50 text-decoration-none"><i class="fa-solid fa-bowl-food me-1"></i>Pasta</a></li>
                    <li class="mb-1"><a href="<?= SITE_URL ?>/index.php?cat=8" class="text-white-50 text-decoration-none"><i class="fa-solid fa-ice-cream me-1"></i>Ice Cream &amp; Desserts</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="fw-semibold text-warning mb-3">Contact Us</h6>
                <ul class="list-unstyled small text-white-50">
                    <li class="mb-2"><i class="fa-solid fa-location-dot me-2 text-warning"></i>Burhan Plaza, Block&nbsp;#4,<br><span class="ms-4">Near Mobilink Bank, Jauharabad</span></li>
                    <li class="mb-2"><a href="tel:03032000354" class="text-white-50 text-decoration-none"><i class="fa-solid fa-phone me-2 text-warning"></i>0303-2000354</a></li>
                    <li class="mb-2"><a href="tel:03272000354" class="text-white-50 text-decoration-none"><i class="fa-solid fa-phone me-2 text-warning"></i>0327-2000354</a></li>
                    <li class="mb-2"><a href="tel:03016778488" class="text-white-50 text-decoration-none"><i class="fa-solid fa-phone me-2 text-warning"></i>0301-6778488</a></li>
                    <li class="mb-2"><a href="mailto:crazybitejbd@gmail.com" class="text-white-50 text-decoration-none"><i class="fa-solid fa-envelope me-2 text-warning"></i>crazybitejbd@gmail.com</a></li>
                    <li class="mb-2"><i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i>Complaints: <a href="tel:03014964166" class="text-white-50 text-decoration-none">0301-4964166</a></li>
                    <li><i class="fa-solid fa-truck-fast me-2 text-success"></i>Free Delivery · Min. Rs.&nbsp;700</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary mt-4">
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start small text-white-50">
                &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
            </div>
            <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
                <span class="badge bg-success me-1"><i class="fa-solid fa-money-bill-wave me-1"></i>Cash on Delivery</span>
                <span class="badge bg-warning text-dark me-1"><i class="fa-solid fa-truck-fast me-1"></i>Free Home Delivery</span>
                <span class="badge bg-info text-dark"><i class="fa-solid fa-location-dot me-1"></i>Jauharabad City</span>
            </div>
        </div>
    </div>
</footer>
<!-- ═══════════════════════════════════════ /FOOTER ══ -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
