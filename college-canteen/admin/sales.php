<?php
/**
 * admin/sales.php
 * -------------------------------------------------------------
 * Sales Reports page showing revenue from Completed orders only,
 * today's sales, monthly sales, daily chart (last 7 days),
 * top-selling dishes, and a printable completed orders table.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

// Core revenue metrics (Completed orders only)
$summary = $conn->query("
    SELECT
        COALESCE(SUM(total_amount), 0) AS total_sales,
        COUNT(*) AS completed_orders,
        COALESCE(AVG(total_amount), 0) AS avg_order,
        COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN total_amount ELSE 0 END), 0) AS today_sales,
        COALESCE(SUM(CASE WHEN YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) THEN total_amount ELSE 0 END), 0) AS month_sales
    FROM orders
    WHERE status = 'Completed'
")->fetch_assoc();

$cancelledCount = (int)($conn->query("SELECT COUNT(*) AS cnt FROM orders WHERE status = 'Cancelled'")->fetch_assoc()['cnt'] ?? 0);

// Last 7 days daily sales chart data
$dailyRes = $conn->query("
    SELECT DATE(created_at) AS sale_date, COALESCE(SUM(total_amount), 0) AS daily_total
    FROM orders
    WHERE status = 'Completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY sale_date ASC
");
$dailyMap = [];
while ($row = $dailyRes->fetch_assoc()) {
    $dailyMap[$row['sale_date']] = (float)$row['daily_total'];
}

$dailyChart = [];
$maxDaily = 0.0;
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $val = $dailyMap[$d] ?? 0.0;
    if ($val > $maxDaily) {
        $maxDaily = $val;
    }
    $dailyChart[] = [
        'label' => date('M d', strtotime($d)),
        'total' => $val,
    ];
}

// Top-selling food items across Completed orders
$topItemsRes = $conn->query("
    SELECT oi.food_name,
           SUM(oi.quantity) AS total_qty,
           SUM(oi.quantity * oi.unit_price) AS revenue
    FROM order_items oi
    INNER JOIN orders o ON o.id = oi.order_id
    WHERE o.status = 'Completed'
    GROUP BY oi.food_name
    ORDER BY total_qty DESC, revenue DESC
    LIMIT 8
");
$topItems = $topItemsRes ? $topItemsRes->fetch_all(MYSQLI_ASSOC) : [];

// Completed orders ledger
$ledgerRes = $conn->query("
    SELECT o.order_code, o.total_amount, o.created_at,
           u.full_name, u.student_id,
           GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.food_name) ORDER BY oi.id SEPARATOR ', ') AS items_summary
    FROM orders o
    INNER JOIN users u ON u.id = o.user_id
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.status = 'Completed'
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 30
");
$completedOrders = $ledgerRes ? $ledgerRes->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Sales Reports — CampusBite Admin';
$activeAdmin = 'sales';
require_once dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="admin-page-head">
  <div>
    <h1>Sales Reports</h1>
    <p>Revenue analytics based on <strong>Completed</strong> orders (cancelled and unpaid orders are excluded).</p>
  </div>
  <button type="button" id="printReportBtn" class="btn btn-outline no-print">Print Report</button>
</div>

<div class="stats-grid">
  <div class="stat-card stat-accent">
    <div class="stat-label">All-Time Sales</div>
    <div class="stat-value" style="font-size:1.45rem;"><?= formatPrice($summary['total_sales']) ?></div>
    <div class="stat-sub"><?= (int)$summary['completed_orders'] ?> completed orders</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Today's Sales</div>
    <div class="stat-value" style="font-size:1.45rem;"><?= formatPrice($summary['today_sales']) ?></div>
    <div class="stat-sub"><?= date('M d, Y') ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">This Month</div>
    <div class="stat-value" style="font-size:1.45rem;"><?= formatPrice($summary['month_sales']) ?></div>
    <div class="stat-sub"><?= date('F Y') ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Avg. Order Value</div>
    <div class="stat-value" style="font-size:1.45rem;"><?= formatPrice($summary['avg_order']) ?></div>
    <div class="stat-sub"><?= $cancelledCount ?> cancelled order<?= $cancelledCount === 1 ? '' : 's' ?></div>
  </div>
</div>

<div class="two-col-grid">
  <div class="card">
    <div class="card-header">
      <h2>Last 7 Days Revenue</h2>
    </div>
    <div class="card-body">
      <div class="bar-chart">
        <?php foreach ($dailyChart as $day): ?>
          <?php $pct = $maxDaily > 0 ? round(($day['total'] / $maxDaily) * 100) : 0; ?>
          <div class="bar-row">
            <span class="text-muted"><?= e($day['label']) ?></span>
            <div class="bar-track">
              <div class="bar-fill" style="width: <?= $pct ?>%;"></div>
            </div>
            <span class="bar-value"><?= formatPrice($day['total']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Top-Selling Dishes</h2>
    </div>
    <?php if (!empty($topItems)): ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Dish</th>
              <th>Sold</th>
              <th class="text-right">Revenue</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topItems as $ti): ?>
              <tr>
                <td><strong><?= e($ti['food_name']) ?></strong></td>
                <td><?= (int)$ti['total_qty'] ?></td>
                <td class="text-right nowrap"><strong><?= formatPrice($ti['revenue']) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="card-body empty-state">
        <h3>No completed sales yet</h3>
        <p>Mark an order as Completed to see top-selling items.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Completed Orders Ledger</h2>
  </div>
  <?php if (!empty($completedOrders)): ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Order Code</th>
            <th>Student</th>
            <th>Items</th>
            <th>Date &amp; Time</th>
            <th class="text-right">Amount</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($completedOrders as $co): ?>
            <tr>
              <td class="nowrap"><strong><?= e($co['order_code']) ?></strong></td>
              <td class="nowrap">
                <strong><?= e($co['full_name']) ?></strong>
                <div class="text-muted" style="font-size:0.79rem;"><?= e($co['student_id'] ?: '—') ?></div>
              </td>
              <td><?= e($co['items_summary'] ?: '—') ?></td>
              <td class="text-muted nowrap"><?= date('M d, Y g:i A', strtotime($co['created_at'])) ?></td>
              <td class="text-right nowrap"><strong><?= formatPrice($co['total_amount']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="card-body empty-state">
      <h3>No completed orders recorded yet</h3>
      <p>Completed orders will appear in this ledger for your sales report.</p>
    </div>
  <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
