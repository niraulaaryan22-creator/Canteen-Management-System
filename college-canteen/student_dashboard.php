<?php
/**
 * student_dashboard.php
 * -------------------------------------------------------------
 * Logged-in Student Dashboard showing summary statistics,
 * quick links, active orders to track, and recent history.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireStudent();
$userId = (int)$_SESSION['user_id'];

// Fetch student summary counts using prepared statements
$statsStmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN status IN ('Pending', 'Preparing', 'Ready') THEN 1 ELSE 0 END) AS active_orders,
        SUM(CASE WHEN status = 'Completed' THEN total_amount ELSE 0 END) AS total_spent
    FROM orders
    WHERE user_id = ?
");
$statsStmt->bind_param('i', $userId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

$totalOrders = (int)($stats['total_orders'] ?? 0);
$activeOrders = (int)($stats['active_orders'] ?? 0);
$totalSpent = (float)($stats['total_spent'] ?? 0);
$cartCount = getCartCount();

// Fetch 5 most recent orders
$recentStmt = $conn->prepare("
    SELECT o.id, o.order_code, o.total_amount, o.status, o.created_at,
           GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.food_name) ORDER BY oi.id SEPARATOR ', ') AS items_summary
    FROM orders o
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.user_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 5
");
$recentStmt->bind_param('i', $userId);
$recentStmt->execute();
$recentOrders = $recentStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$recentStmt->close();

$pageTitle = 'Student Dashboard — CampusBite';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
    <div>
      <h1>Hello, <?= e($_SESSION['full_name']) ?></h1>
      <p>
        Student ID: <strong><?= e($_SESSION['student_id'] ?: 'Student') ?></strong>
        &middot; Ready to grab a bite between classes?
      </p>
    </div>
    <a href="menu.php" class="btn btn-primary">Order Food Now</a>
  </div>
</section>

<section class="section" style="padding-top: 0.5rem;">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-card stat-accent">
        <div class="stat-label">Active Orders</div>
        <div class="stat-value"><?= $activeOrders ?></div>
        <div class="stat-sub">Pending, preparing or ready</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Orders</div>
        <div class="stat-value"><?= $totalOrders ?></div>
        <div class="stat-sub">All orders placed</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Items in Cart</div>
        <div class="stat-value"><?= $cartCount ?></div>
        <div class="stat-sub">Waiting for checkout</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Spent</div>
        <div class="stat-value" style="font-size:1.45rem;"><?= formatPrice($totalSpent) ?></div>
        <div class="stat-sub">Completed orders</div>
      </div>
    </div>

    <div class="quick-links-grid">
      <a href="menu.php" class="quick-link-card">
        <div>
          <strong>Browse Food Menu</strong>
          <span>Search &amp; add fresh dishes</span>
        </div>
        <span class="quick-arrow">&rarr;</span>
      </a>
      <a href="cart.php" class="quick-link-card">
        <div>
          <strong>My Shopping Cart</strong>
          <span><?= $cartCount ?> item<?= $cartCount === 1 ? '' : 's' ?> ready to order</span>
        </div>
        <span class="quick-arrow">&rarr;</span>
      </a>
      <a href="my_orders.php" class="quick-link-card">
        <div>
          <strong>Order History</strong>
          <span>Track status &amp; past receipts</span>
        </div>
        <span class="quick-arrow">&rarr;</span>
      </a>
    </div>

    <div class="card">
      <div class="card-header">
        <h2>Recent Orders</h2>
        <a href="my_orders.php" class="btn btn-outline btn-sm">View All Orders</a>
      </div>

      <?php if (!empty($recentOrders)): ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Order #</th>
                <th>Items</th>
                <th>Total</th>
                <th>Status</th>
                <th>Placed</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentOrders as $order): ?>
                <tr>
                  <td><strong><?= e($order['order_code']) ?></strong></td>
                  <td><?= e($order['items_summary'] ?: '—') ?></td>
                  <td><strong><?= formatPrice($order['total_amount']) ?></strong></td>
                  <td><span class="badge <?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span></td>
                  <td class="text-muted"><?= date('M d, g:i A', strtotime($order['created_at'])) ?></td>
                  <td>
                    <a href="track_order.php?code=<?= urlencode($order['order_code']) ?>" class="btn btn-outline btn-sm">Track</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="card-body empty-state">
          <h3>You haven't placed any orders yet</h3>
          <p>Explore the canteen menu, add your favorite snack or meal, and place your first order.</p>
          <a href="menu.php" class="btn btn-primary">Browse Menu</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
