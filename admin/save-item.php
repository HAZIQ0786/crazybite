<?php
/**
 * admin/save-item.php — handles add/update food items (POST only)
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(SITE_URL . '/admin/menu-items.php');

$action     = sanitize($_POST['action']      ?? '');
$name       = sanitize($_POST['name']        ?? '');
$catId      = (int)   ($_POST['category_id'] ?? 0);
$price      = (float) ($_POST['price']       ?? 0);
$desc       = sanitize($_POST['description'] ?? '');
$available  = isset($_POST['is_available']) ? 1 : 0;
$itemId     = (int)   ($_POST['item_id']     ?? 0);

if (empty($name) || $catId <= 0 || $price <= 0) {
    $_SESSION['error'] = 'Name, category and price are required.';
    redirect(SITE_URL . '/admin/menu-items.php');
}

if ($action === 'add') {
    $stmt = $conn->prepare(
        "INSERT INTO food_items (category_id, name, description, price, is_available) VALUES (?,?,?,?,?)"
    );
    $stmt->bind_param('issdi', $catId, $name, $desc, $price, $available);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = "\"$name\" added successfully!";
} elseif ($action === 'edit' && $itemId > 0) {
    $stmt = $conn->prepare(
        "UPDATE food_items SET category_id=?, name=?, description=?, price=?, is_available=? WHERE id=?"
    );
    $stmt->bind_param('issdii', $catId, $name, $desc, $price, $available, $itemId);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = "\"$name\" updated successfully!";
} else {
    $_SESSION['error'] = 'Invalid operation.';
}

redirect(SITE_URL . '/admin/menu-items.php');
