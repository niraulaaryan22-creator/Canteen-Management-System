<?php
/**
 * cart_action.php
 * -------------------------------------------------------------
 * Handles all shopping cart actions (add, update, remove, clear).
 * Uses PHP $_SESSION['cart'] formatted as: [food_item_id => quantity].
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireStudent();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Security token expired. Please try again.');
    redirect('menu.php');
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_POST['action'] ?? '';
$foodId = (int)($_POST['food_id'] ?? 0);
$allowedRedirects = ['menu.php', 'cart.php', 'index.php', 'student_dashboard.php'];
$redirectTo = $_POST['redirect_to'] ?? 'cart.php';
if (!in_array($redirectTo, $allowedRedirects, true)) {
    $redirectTo = 'cart.php';
}

if ($action === 'add' && $foodId > 0) {
    $qty = max(1, min(20, (int)($_POST['quantity'] ?? 1)));

    // Confirm the dish exists and is currently available
    $stmt = $conn->prepare("SELECT id, name, is_available FROM food_items WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $foodId);
    $stmt->execute();
    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) {
        setFlash('error', 'That food item could not be found.');
    } elseif (!(int)$item['is_available']) {
        setFlash('warning', $item['name'] . ' is currently out of stock.');
    } else {
        $currentQty = (int)($_SESSION['cart'][$foodId] ?? 0);
        $_SESSION['cart'][$foodId] = min(20, $currentQty + $qty);
        setFlash('success', $item['name'] . ' added to your cart.');
    }
    redirect($redirectTo);
}

if ($action === 'update' && $foodId > 0) {
    $qty = (int)($_POST['quantity'] ?? 1);
    if ($qty <= 0) {
        unset($_SESSION['cart'][$foodId]);
        setFlash('info', 'Item removed from your cart.');
    } else {
        $_SESSION['cart'][$foodId] = min(20, $qty);
        setFlash('success', 'Cart quantity updated.');
    }
    redirect('cart.php');
}

if ($action === 'remove' && $foodId > 0) {
    unset($_SESSION['cart'][$foodId]);
    setFlash('info', 'Item removed from your cart.');
    redirect('cart.php');
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    setFlash('info', 'Your cart has been cleared.');
    redirect('cart.php');
}

redirect('cart.php');
