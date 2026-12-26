<?php
/**
 * admin/dashboard.php
 * -------------------------------------------------------------
 * Admin Dashboard showing key canteen metrics, pending queue,
 * and recent customer orders.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$totalFoods = (int)($conn->query("SELECT COUNT(*) AS cnt FROM food_items")->fetch_assoc()['cnt'] ?? 0);
$totalCategories = (int)($conn->query("SELECT COUNT(*) AS cnt FROM categories")->fetch_assoc()['cnt'] ?? 0);
$totalStudents = (int)($conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'student'")->fetch_assoc()['cnt'] ?? 0);

$orderStats = $conn->query("
    SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_orders,
        SUM(CASE WHEN status IN ('Preparing', 'Ready') THEN 1 ELSE 0 END) AS active_orders,
        SUM(CASE WHEN status = 'Completed' THEN total_amount ELSE 0 END) AS total_sales
    FROM orders
")->fetch_assoc();

$totalOrders = (int)($orderStats['total_orders'] ?? 0);
$pendingOrders = (int)($orderStats['pending_orders'] ?? 0);
$activeOrders = (int)($orderStats['active_orders'] ?? 0);
$totalSales = (float)($orderStats['total_sales'] ?? 0);

$recentOrdersRes = $conn->query("
    SELECT o.id, o.order_code, o.total_amount, o.status, o.created_at,
           u.full_name, u.student_id,
           GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.food_name) ORDER BY oi.id SEPARATOR ', ') AS items_summary
    FROM orders o
    INNER JOIN users u ON u.id = o.user_id
    LEFT JOIN order_items oi ON oi.order_id = o.id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 6
");
$recentOrders = $recentOrdersRes ? $recentOrdersRes->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Admin Dashboard — CampusBite';
$activeAdmin = 'dashboard';
require_once dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="admin-page-head">
  <div>
    <h1>Admin Dashboard</h1>
    <p>Overview of your college canteen menu, incoming student orders, and sales.</p>
  </div>
  <div style="display:flex; gap:0.65rem; flex-wrap:wrap;">
    <a href="add_food.php" class="btn btn-primary">+ Add Food Item</a>
    <a href="orders.php" class="btn btn-outline">Manage Orders</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card stat-accent">
    <div class="stat-label">Total Sales</div>
    <div class="stat-value" style="font-size:1.45rem;"><?= formatPrice($totalSales) ?></div>
    <div class="stat-sub">Completed orders revenue</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pending Orders</div>
    <div class="stat-value"><?= $pendingOrders ?></div>
    <div class="stat-sub"><?= $activeOrders ?> preparing / ready</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Menu Items</div>
    <div class="stat-value"><?= $totalFoods ?></div>
    <div class="stat-sub">Across <?= $totalCategories ?> categories</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Registered Students</div>
    <div class="stat-value"><?= $totalStudents ?></div>
    <div class="stat-sub"><?= $totalOrders ?> total orders placed</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Recent Student Orders</h2>
    <a href="orders.php" class="btn btn-outline btn-sm">View All Orders &rarr;</a>
  </div>

  <?php if (!empty($recentOrders)): ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Student</th>
            <th>Items</th>
            <th>Total</th>
            <th>Status</th>
            <th>Time</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentOrders as $order): ?>
            <tr>
              <td class="nowrap"><strong><?= e($order['order_code']) ?></strong></td>
              <td class="nowrap">
                <strong><?= e($order['full_name']) ?></strong>
                <div class="text-muted" style="font-size:0.79rem;"><?= e($order['student_id'] ?: '—') ?></div>
              </td>
              <td><?= e($order['items_summary'] ?: '—') ?></td>
              <td class="nowrap"><strong><?= formatPrice($order['total_amount']) ?></strong></td>
              <td><span class="badge <?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span></td>
              <td class="text-muted nowrap"><?= date('M d, g:i A', strtotime($order['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="card-body empty-state">
      <h3>No orders yet</h3>
      <p>Student orders will appear here as soon as they are placed.</p>
    </div>
  <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
