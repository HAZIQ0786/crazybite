<?php
/**
 * api/cart.php  — AJAX Cart Operations
 */
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    jsonResponse(false, 'Please login to manage your cart.');
}

$action  = sanitize($_POST['action'] ?? $_GET['action'] ?? '');
$uid     = (int) $_SESSION['user_id'];
$foodId  = (int) ($_POST['food_id'] ?? $_GET['food_id'] ?? 0);
$qty     = (int) ($_POST['qty']     ?? 1);

switch ($action) {

    /* ───── ADD ───── */
    case 'add':
        if ($foodId <= 0) jsonResponse(false, 'Invalid item.');

        // Verify item exists and is available
        $chk = $conn->prepare("SELECT id FROM food_items WHERE id=? AND is_available=1");
        $chk->bind_param('i', $foodId);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows === 0) jsonResponse(false, 'Item not available.');
        $chk->close();

        // Insert or increment
        $stmt = $conn->prepare("INSERT INTO cart (user_id, food_item_id, quantity)
                                VALUES (?,?,1)
                                ON DUPLICATE KEY UPDATE quantity = quantity + 1");
        $stmt->bind_param('ii', $uid, $foodId);
        $stmt->execute();
        $stmt->close();

        jsonResponse(true, 'Item added to cart.', ['cart_count' => getCartCount()]);

    /* ───── UPDATE ───── */
    case 'update':
        if ($foodId <= 0) jsonResponse(false, 'Invalid item.');
        if ($qty <= 0) {
            $del = $conn->prepare("DELETE FROM cart WHERE user_id=? AND food_item_id=?");
            $del->bind_param('ii', $uid, $foodId);
            $del->execute();
            $del->close();
        } else {
            $upd = $conn->prepare("UPDATE cart SET quantity=? WHERE user_id=? AND food_item_id=?");
            $upd->bind_param('iii', $qty, $uid, $foodId);
            $upd->execute();
            $upd->close();
        }
        $subtotal = 0;
        $res = $conn->query("SELECT fi.price, c.quantity FROM cart c JOIN food_items fi ON c.food_item_id=fi.id WHERE c.user_id=$uid AND c.food_item_id=$foodId");
        if ($res && $row = $res->fetch_assoc()) $subtotal = $row['price'] * $row['quantity'];

        jsonResponse(true, 'Cart updated.', [
            'cart_count' => getCartCount(),
            'cart_total' => getCartTotal(),
            'subtotal'   => $subtotal,
            'formatted'  => formatPrice($subtotal)
        ]);

    /* ───── REMOVE ───── */
    case 'remove':
        if ($foodId <= 0) jsonResponse(false, 'Invalid item.');
        $del = $conn->prepare("DELETE FROM cart WHERE user_id=? AND food_item_id=?");
        $del->bind_param('ii', $uid, $foodId);
        $del->execute();
        $del->close();
        jsonResponse(true, 'Item removed.', [
            'cart_count' => getCartCount(),
            'cart_total' => getCartTotal()
        ]);

    /* ───── CLEAR ───── */
    case 'clear':
        $conn->query("DELETE FROM cart WHERE user_id=$uid");
        jsonResponse(true, 'Cart cleared.', ['cart_count' => 0, 'cart_total' => 0]);

    /* ───── COUNT ───── */
    case 'count':
        jsonResponse(true, 'OK', ['cart_count' => getCartCount()]);

    default:
        jsonResponse(false, 'Unknown action.');
}
