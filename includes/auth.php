<?php
/**
 * Authentication helper functions
 */

session_start();

require_once __DIR__ . '/../config/database.php';

/* ── Session helpers ────────────────────────────────── */

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        redirect(SITE_URL . '/login.php');
    }
}

function requireAdmin(): void {
    requireLogin();          // redirect to /login.php if not logged in at all
    if (!isAdmin()) {
        redirect(SITE_URL . '/index.php');
    }
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    global $conn;
    $id   = (int) $_SESSION['user_id'];
    $res  = $conn->query("SELECT id, name, email, phone, address, role FROM users WHERE id = $id LIMIT 1");
    return $res ? $res->fetch_assoc() : null;
}

/* ── Cart helpers ───────────────────────────────────── */

function getCartCount(): int {
    if (!isLoggedIn()) return 0;
    global $conn;
    $uid = (int) $_SESSION['user_id'];
    $res = $conn->query("SELECT SUM(quantity) AS cnt FROM cart WHERE user_id = $uid");
    if (!$res) return 0;
    $row = $res->fetch_assoc();
    return (int) ($row['cnt'] ?? 0);
}

function getCartTotal(): float {
    if (!isLoggedIn()) return 0.0;
    global $conn;
    $uid = (int) $_SESSION['user_id'];
    $res = $conn->query(
        "SELECT SUM(fi.price * c.quantity) AS total
         FROM cart c JOIN food_items fi ON c.food_item_id = fi.id
         WHERE c.user_id = $uid"
    );
    if (!$res) return 0.0;
    $row = $res->fetch_assoc();
    return (float) ($row['total'] ?? 0.0);
}
