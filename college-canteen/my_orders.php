<?php
/**
 * my_orders.php
 * -------------------------------------------------------------
 * Student Order History page with status filter and direct links
 * to the visual order tracker.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireStudent();
$userId = (int)$_SESSION['user_id'];

$allowedStatuses = ['All', 'Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
$filterStatus = $_GET['status'] ?? 'All';
if (!in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = 'All';
}

if ($filterStatus === 'All') {
    $stmt = $conn->prepare("
        SELECT o.id, o.order_code, o.total_amount, o.status, o.notes, o.created_at,
               GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.food_name) ORDER BY oi.id SEPARATOR ', ') AS items_summary
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param('i', $userId);
} else {
    $stmt = $conn->prepare("
        SELECT o.id, o.order_code, o.total_amount, o.status, o.notes, o.created_at,
               GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.food_name) ORDER BY oi.id SEPARATOR ', ') AS items_summary
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE o.user_id = ? AND o.status = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param('is', $userId, $filterStatus);
}

$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'My Order History — CampusBite';
$activePage = 'orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
    <div>
      <h1>My Order History</h1>
      <p>View every order you've placed and click <strong>Track</strong> for live preparation updates.</p>
    </div>
    <a href="menu.php" class="btn btn-primary">+ Place New Order</a>
  </div>
</section>

<section class="section" style="padding-top: 0.5rem;">
  <div class="container">
    <div class="filter-pills" style="margin-bottom: 1.5rem;">
      <?php foreach ($allowedStatuses as $st): ?>
        <a
          href="my_orders.php?status=<?= urlencode($st) ?>"
          class="pill <?= $filterStatus === $st ? 'active' : '' ?>"
        >
          <?= e($st) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <?php if (!empty($orders)): ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Order Code</th>
                <th>Ordered Items</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date &amp; Time</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $order): ?>
                <tr>
                  <td><strong><?= e($order['order_code']) ?></strong></td>
                  <td>
                    <?= e($order['items_summary'] ?: '—') ?>
                    <?php if (!empty($order['notes'])): ?>
                      <div class="text-muted" style="font-size:0.8rem;">Note: <?= e($order['notes']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><strong><?= formatPrice($order['total_amount']) ?></strong></td>
                  <td>
                    <span class="badge <?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span>
                  </td>
                  <td class="text-muted"><?= date('M d, Y g:i A', strtotime($order['created_at'])) ?></td>
                  <td>
                    <a href="track_order.php?code=<?= urlencode($order['order_code']) ?>" class="btn btn-outline btn-sm">Track Status</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="card-body empty-state">
          <h3>No <?= $filterStatus === 'All' ? '' : e(strtolower($filterStatus)) . ' ' ?>orders found</h3>
          <p>When you place an order from the menu, it will appear right here.</p>
          <a href="menu.php" class="btn btn-primary">Explore Menu</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
