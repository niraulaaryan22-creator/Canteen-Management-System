<?php
/**
 * admin/delete_food.php
 * -------------------------------------------------------------
 * Safely deletes a food item via POST + CSRF validation.
 * Past orders stay intact because order_items keeps a snapshot
 * of food_name & unit_price and uses ON DELETE SET NULL.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('foods.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Security token expired. Please try again.');
    redirect('foods.php');
}

$foodId = (int)($_POST['food_id'] ?? 0);
if ($foodId <= 0) {
    setFlash('error', 'Invalid food item selected.');
    redirect('foods.php');
}

$stmt = $conn->prepare("SELECT name, image FROM food_items WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $foodId);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    setFlash('error', 'Food item not found.');
    redirect('foods.php');
}

$del = $conn->prepare("DELETE FROM food_items WHERE id = ?");
$del->bind_param('i', $foodId);
$del->execute();
$del->close();

removeFoodImage($item['image']);

setFlash('success', 'Food item "' . $item['name'] . '" has been deleted.');
redirect('foods.php');
