<?php
/**
 * place_order.php
 * -------------------------------------------------------------
 * Saves the student's cart as a permanent order inside MySQL
 * using a transaction so both `orders` and `order_items` succeed
 * together or roll back cleanly. Always calculates prices from the
 * database on the server (never trusts client-submitted prices).
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireStudent();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Security token expired. Please try placing your order again.');
    redirect('cart.php');
}

$cart = $_SESSION['cart'] ?? [];
if (empty($cart) || !is_array($cart)) {
    setFlash('warning', 'Your cart is empty. Add food items before placing an order.');
    redirect('menu.php');
}

$userId = (int)$_SESSION['user_id'];
$notes = trim($_POST['notes'] ?? '');
if (mb_strlen($notes) > 255) {
    $notes = mb_substr($notes, 0, 255);
}
$notesParam = $notes !== '' ? $notes : null;

$ids = array_values(array_filter(array_map('intval', array_keys($cart)), fn($id) => $id > 0));
if (empty($ids)) {
    $_SESSION['cart'] = [];
    setFlash('warning', 'Your cart has no valid items.');
    redirect('menu.php');
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));
$stmt = $conn->prepare("
    SELECT id, name, price, is_available
    FROM food_items
    WHERE id IN ($placeholders)
");
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$dbItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (empty($dbItems)) {
    $_SESSION['cart'] = [];
    setFlash('error', 'The items in your cart are no longer available.');
    redirect('menu.php');
}

$orderLines = [];
$totalAmount = 0.0;

foreach ($dbItems as $item) {
    if (!(int)$item['is_available']) {
        setFlash('warning', $item['name'] . ' is currently out of stock. Please remove it from your cart.');
        redirect('cart.php');
    }
    $fid = (int)$item['id'];
    $qty = max(1, min(20, (int)($cart[$fid] ?? 1)));
    $unitPrice = (float)$item['price'];
    $totalAmount += $unitPrice * $qty;
    $orderLines[] = [
        'food_item_id' => $fid,
        'food_name' => $item['name'],
        'quantity' => $qty,
        'unit_price' => $unitPrice,
    ];
}

// Generate a clean readable order code like CB-1007
$maxRes = $conn->query("SELECT COALESCE(MAX(id), 0) AS max_id FROM orders");
$nextNumber = 1001 + (int)($maxRes->fetch_assoc()['max_id'] ?? 0);
$orderCode = 'CB-' . $nextNumber;

$conn->begin_transaction();

try {
    $status = 'Pending';
    $orderStmt = $conn->prepare("
        INSERT INTO orders (order_code, user_id, total_amount, status, notes)
        VALUES (?, ?, ?, ?, ?)
    ");
    $orderStmt->bind_param('sidss', $orderCode, $userId, $totalAmount, $status, $notesParam);
    $orderStmt->execute();
    $orderId = (int)$orderStmt->insert_id;
    $orderStmt->close();

    // If two students ordered simultaneously, guarantee a unique code based on real insert_id
    $finalCode = 'CB-' . (1000 + $orderId);
    if ($finalCode !== $orderCode) {
        $updStmt = $conn->prepare("UPDATE orders SET order_code = ? WHERE id = ?");
        $updStmt->bind_param('si', $finalCode, $orderId);
        $updStmt->execute();
        $updStmt->close();
        $orderCode = $finalCode;
    }

    $itemStmt = $conn->prepare("
        INSERT INTO order_items (order_id, food_item_id, food_name, quantity, unit_price)
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($orderLines as $line) {
        $itemStmt->bind_param(
            'iisid',
            $orderId,
            $line['food_item_id'],
            $line['food_name'],
            $line['quantity'],
            $line['unit_price']
        );
        $itemStmt->execute();
    }
    $itemStmt->close();

    $conn->commit();

    // Clear shopping cart after successful save
    $_SESSION['cart'] = [];

    setFlash('success', 'Order ' . $orderCode . ' placed successfully! You can track its live status below.');
    redirect('track_order.php?code=' . urlencode($orderCode));
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Order placement failed: ' . $e->getMessage());
    setFlash('error', 'Could not place your order right now. Please try again.');
    redirect('cart.php');
}
