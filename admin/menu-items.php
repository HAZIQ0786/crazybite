<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$message = '';
$msgType = 'success';

// Handle DELETE
if (isset($_GET['delete'])) {
    $did = (int) $_GET['delete'];
    $conn->query("DELETE FROM food_items WHERE id=$did");
    $_SESSION['success'] = 'Food item deleted.';
    redirect(SITE_URL . '/admin/menu-items.php');
}

// Handle TOGGLE availability
if (isset($_GET['toggle'])) {
    $tid = (int) $_GET['toggle'];
    $conn->query("UPDATE food_items SET is_available = NOT is_available WHERE id=$tid");
    redirect(SITE_URL . '/admin/menu-items.php');
}

// Fetch categories for add/edit form
$categories = [];
$res = $conn->query("SELECT * FROM categories ORDER BY name");
while ($r = $res->fetch_assoc()) $categories[] = $r;

// Fetch food items with category filter
$filterCat = (int) ($_GET['cat'] ?? 0);
$sql       = "SELECT fi.*, c.name AS cat_name
              FROM food_items fi JOIN categories c ON fi.category_id = c.id";
if ($filterCat > 0) $sql .= " WHERE fi.category_id = $filterCat";
$sql .= " ORDER BY c.name, fi.name";
$items = [];
$res2  = $conn->query($sql);
while ($r = $res2->fetch_assoc()) $items[] = $r;

$pageTitle = 'Manage Menu Items';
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
        <!-- Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-0"><i class="fa-solid fa-utensils me-2 text-primary"></i>Menu Items</h4>
                <small class="text-muted"><?= count($items) ?> item(s) found</small>
            </div>
            <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="fa-solid fa-plus me-2"></i>Add New Item
            </button>
        </div>

        <!-- Flash messages -->
        <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success rounded-3 d-flex align-items-center gap-2">
            <i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); endif; ?>

        <!-- Filter by category -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="<?= SITE_URL ?>/admin/menu-items.php"
               class="btn btn-sm rounded-pill <?= $filterCat===0 ? 'btn-primary' : 'btn-outline-secondary' ?>">
               All
            </a>
            <?php foreach ($categories as $cat): ?>
            <a href="?cat=<?= $cat['id'] ?>"
               class="btn btn-sm rounded-pill <?= $filterCat===$cat['id'] ? 'btn-primary' : 'btn-outline-secondary' ?>">
               <?= htmlspecialchars($cat['name']) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Items Table -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width:50px">#</th>
                            <th>Item</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Available</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($items)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-5">No items found.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="ps-4 text-muted small"><?= $item['id'] ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 flex-shrink-0 overflow-hidden" style="width:50px;height:50px">
                                        <?= getFoodPlaceholder($item['name'], $item['cat_name'], 50, 50, true) ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold"><?= htmlspecialchars($item['name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars(substr($item['description'],0,50)) ?>…</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary rounded-pill"><?= htmlspecialchars($item['cat_name']) ?></span>
                            </td>
                            <td class="fw-bold text-primary"><?= formatPrice((float)$item['price']) ?></td>
                            <td>
                                <a href="?toggle=<?= $item['id'] ?><?= $filterCat ? '&cat='.$filterCat : '' ?>"
                                   class="badge <?= $item['is_available'] ? 'bg-success' : 'bg-danger' ?> text-decoration-none">
                                    <?= $item['is_available'] ? 'Available' : 'Unavailable' ?>
                                </a>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-outline-warning rounded-pill me-1 edit-btn"
                                        data-id="<?= $item['id'] ?>"
                                        data-name="<?= htmlspecialchars($item['name'],ENT_QUOTES) ?>"
                                        data-cat="<?= $item['category_id'] ?>"
                                        data-price="<?= $item['price'] ?>"
                                        data-desc="<?= htmlspecialchars($item['description'],ENT_QUOTES) ?>"
                                        data-avail="<?= $item['is_available'] ?>"
                                        data-bs-toggle="modal" data-bs-target="#editItemModal">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <a href="?delete=<?= $item['id'] ?><?= $filterCat ? '&cat='.$filterCat : '' ?>"
                                   class="btn btn-sm btn-outline-danger rounded-pill"
                                   onclick="return confirm('Delete \'<?= addslashes($item['name']) ?>\'?')">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ═══ ADD ITEM MODAL ═══ -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form method="POST" action="<?= SITE_URL ?>/admin/save-item.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-2 text-primary"></i>Add New Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <?php include __DIR__ . '/partials/item-form.php'; ?>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                        <i class="fa-solid fa-save me-2"></i>Save Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══ EDIT ITEM MODAL ═══ -->
<div class="modal fade" id="editItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form method="POST" action="<?= SITE_URL ?>/admin/save-item.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="item_id" id="editItemId">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen me-2 text-warning"></i>Edit Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="editFormBody">
                    <?php include __DIR__ . '/partials/item-form.php'; ?>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 fw-semibold">
                        <i class="fa-solid fa-save me-2"></i>Update Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/admin.js"></script>
<script>
// Populate Edit Modal
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const f = document.querySelector('#editItemModal form');
        document.getElementById('editItemId').value = this.dataset.id;
        f.querySelector('[name="name"]').value        = this.dataset.name;
        f.querySelector('[name="category_id"]').value = this.dataset.cat;
        f.querySelector('[name="price"]').value        = this.dataset.price;
        f.querySelector('[name="description"]').value  = this.dataset.desc;
        const av = f.querySelector('[name="is_available"]');
        if (av) av.checked = this.dataset.avail === '1';
    });
});
</script>
</body>
</html>
