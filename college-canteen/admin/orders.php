<?php
/**
 * admin/orders.php
 * -------------------------------------------------------------
 * View all student orders, filter by status, and update order
 * status (Pending -> Preparing -> Ready -> Completed / Cancelled).
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$validStatuses = ['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
$filterOptions = array_merge(['All'], $validStatuses);

// Handle inline status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Security token expired. Please try again.');
        redirect('orders.php');
    }

    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if ($orderId > 0 && in_array($newStatus, $validStatuses, true)) {
        $upd = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $upd->bind_param('si', $newStatus, $orderId);
        $upd->execute();
        $upd->close();
        setFlash('success', 'Order status updated to ' . $newStatus . '.');
    } else {
        setFlash('error', 'Invalid order or status selected.');
    }

    $returnFilter = $_POST['return_status'] ?? 'All';
    if (!in_array($returnFilter, $filterOptions, true)) {
        $returnFilter = 'All';
    }
    redirect('orders.php' . ($returnFilter !== 'All' ? '?status=' . urlencode($returnFilter) : ''));
}

$filterStatus = $_GET['status'] ?? 'All';
if (!in_array($filterStatus, $filterOptions, true)) {
    $filterStatus = 'All';
}

if ($filterStatus === 'All') {
    $stmt = $conn->prepare("
        SELECT o.id, o.order_code, o.total_amount, o.status, o.notes, o.created_at,
               u.full_name, u.student_id, u.phone,
               GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.food_name) ORDER BY oi.id SEPARATOR ', ') AS items_summary
        FROM orders o
        INNER JOIN users u ON u.id = o.user_id
        LEFT JOIN order_items oi ON oi.order_id = o.id
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
} else {
    $stmt = $conn->prepare("
        SELECT o.id, o.order_code, o.total_amount, o.status, o.notes, o.created_at,
               u.full_name, u.student_id, u.phone,
               GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.food_name) ORDER BY oi.id SEPARATOR ', ') AS items_summary
        FROM orders o
        INNER JOIN users u ON u.id = o.user_id
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE o.status = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param('s', $filterStatus);
}

$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Manage Orders — CampusBite Admin';
$activeAdmin = 'orders';
require_once dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="admin-page-head">
  <div>
    <h1>Student Orders</h1>
    <p>Monitor incoming orders and update their status so students know when to pick up.</p>
  </div>
</div>

<div class="filter-pills" style="margin-bottom: 1.4rem;">
  <?php foreach ($filterOptions as $opt): ?>
    <a
      href="orders.php<?= $opt !== 'All' ? '?status=' . urlencode($opt) : '' ?>"
      class="pill <?= $filterStatus === $opt ? 'active' : '' ?>"
    >
      <?= e($opt) ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header">
    <h2><?= e($filterStatus) ?> Orders (<?= count($orders) ?>)</h2>
  </div>

  <?php if (!empty($orders)): ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Student</th>
            <th>Items &amp; Notes</th>
            <th>Total</th>
            <th>Current Status</th>
            <th>Update Status</th>
            <th>Time</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><strong><?= e($order['order_code']) ?></strong></td>
              <td>
                <strong><?= e($order['full_name']) ?></strong>
                <div class="text-muted" style="font-size:0.79rem;"><?= e($order['student_id'] ?: '—') ?></div>
                <?php if (!empty($order['phone'])): ?>
                  <div class="text-muted" style="font-size:0.78rem;"><?= e($order['phone']) ?></div>
                <?php endif; ?>
              </td>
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
              <td>
                <form action="orders.php" method="POST" class="status-form">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                  <input type="hidden" name="return_status" value="<?= e($filterStatus) ?>">
                  <select name="status" aria-label="New status for <?= e($order['order_code']) ?>">
                    <?php foreach ($validStatuses as $st): ?>
                      <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>>
                        <?= e($st) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-primary btn-sm">Save</button>
                </form>
              </td>
              <td class="text-muted" style="white-space:nowrap;"><?= date('M d, g:i A', strtotime($order['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="card-body empty-state">
      <h3>No <?= $filterStatus === 'All' ? '' : e(strtolower($filterStatus)) . ' ' ?>orders</h3>
      <p>Orders matching this filter will appear here automatically.</p>
    </div>
  <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
