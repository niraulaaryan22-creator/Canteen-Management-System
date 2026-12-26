<?php
/**
 * track_order.php
 * -------------------------------------------------------------
 * Visual step-by-step order tracker for a logged-in student.
 * Only lets the student view their own orders.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireStudent();
$userId = (int)$_SESSION['user_id'];
$code = strtoupper(trim($_GET['code'] ?? ''));

// Handle student order cancellation (only allowed while order is still Pending)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    $postCode = strtoupper(trim($_POST['order_code'] ?? $code));
    $redirectUrl = 'track_order.php' . ($postCode !== '' ? '?code=' . urlencode($postCode) : '');

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Security token expired. Please try again.');
        redirect($redirectUrl);
    }

    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($orderId <= 0 || $postCode === '') {
        setFlash('error', 'Invalid order selected.');
        redirect('my_orders.php');
    }

    $cancelStmt = $conn->prepare("
        UPDATE orders
        SET status = 'Cancelled'
        WHERE id = ? AND order_code = ? AND user_id = ? AND status = 'Pending'
    ");
    $cancelStmt->bind_param('isi', $orderId, $postCode, $userId);
    $cancelStmt->execute();
    $affected = $cancelStmt->affected_rows;
    $cancelStmt->close();

    if ($affected > 0) {
        setFlash('success', 'Order ' . $postCode . ' has been cancelled.');
    } else {
        $chkStmt = $conn->prepare("
            SELECT status
            FROM orders
            WHERE id = ? AND order_code = ? AND user_id = ?
            LIMIT 1
        ");
        $chkStmt->bind_param('isi', $orderId, $postCode, $userId);
        $chkStmt->execute();
        $existing = $chkStmt->get_result()->fetch_assoc();
        $chkStmt->close();

        if (!$existing) {
            setFlash('error', 'Order not found.');
            redirect('my_orders.php');
        } elseif ($existing['status'] === 'Cancelled') {
            setFlash('info', 'Order ' . $postCode . ' is already cancelled.');
        } else {
            setFlash('warning', 'Order ' . $postCode . ' can no longer be cancelled because its status is ' . $existing['status'] . '.');
        }
    }

    redirect($redirectUrl);
}

$order = null;
$items = [];

if ($code !== '') {
    $stmt = $conn->prepare("
        SELECT id, order_code, total_amount, status, notes, created_at, updated_at
        FROM orders
        WHERE order_code = ? AND user_id = ?
        LIMIT 1
    ");
    $stmt->bind_param('si', $code, $userId);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($order) {
        $itemStmt = $conn->prepare("
            SELECT food_name, quantity, unit_price
            FROM order_items
            WHERE order_id = ?
            ORDER BY id ASC
        ");
        $oid = (int)$order['id'];
        $itemStmt->bind_param('i', $oid);
        $itemStmt->execute();
        $items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $itemStmt->close();
    }
}

$steps = [
    ['key' => 'Pending', 'label' => 'Order Placed', 'hint' => 'Waiting for canteen'],
    ['key' => 'Preparing', 'label' => 'Preparing', 'hint' => 'Cooking your meal'],
    ['key' => 'Ready', 'label' => 'Ready for Pickup', 'hint' => 'Collect at counter'],
    ['key' => 'Completed', 'label' => 'Completed', 'hint' => 'Enjoy your meal!'],
];

$stepIndexMap = [
    'Pending' => 0,
    'Preparing' => 1,
    'Ready' => 2,
    'Completed' => 3,
];
$currentIndex = $order ? ($stepIndexMap[$order['status']] ?? -1) : -1;

$pageTitle = 'Track Order — CampusBite';
$activePage = 'orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
    <div>
      <h1>Track Order Status</h1>
      <p>Enter your order code or refresh this page to see live updates from the kitchen.</p>
    </div>
    <a href="my_orders.php" class="btn btn-outline">&larr; Back to Order History</a>
  </div>
</section>

<section class="section" style="padding-top: 0.5rem;">
  <div class="container">
    <div class="card">
      <div class="card-body">
        <form method="GET" action="track_order.php" style="display:flex; gap:0.75rem; flex-wrap:wrap; max-width:520px;">
          <input
            type="text"
            name="code"
            class="form-control"
            style="flex:1; min-width:200px;"
            placeholder="Enter order code (e.g., CB-1004)"
            value="<?= e($code) ?>"
            required
          >
          <button type="submit" class="btn btn-primary">Track Order</button>
        </form>
      </div>
    </div>

    <?php if ($order): ?>
      <div class="card">
        <div class="card-header">
          <div>
            <h2>Order <?= e($order['order_code']) ?></h2>
            <span class="text-muted" style="font-size:0.86rem;">
              Placed on <?= date('M d, Y g:i A', strtotime($order['created_at'])) ?>
            </span>
          </div>
          <span class="badge <?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span>
        </div>

        <div class="card-body">
          <?php if ($order['status'] === 'Cancelled'): ?>
            <div class="alert alert-error">
              <span>This order was cancelled. Please contact the canteen counter if you have any questions.</span>
            </div>
          <?php else: ?>
            <div class="tracker-steps">
              <?php foreach ($steps as $idx => $step): ?>
                <?php
                  $cls = '';
                  if ($order['status'] === 'Completed' || $idx < $currentIndex) {
                      $cls = 'done';
                  } elseif ($idx === $currentIndex) {
                      $cls = 'current';
                  }
                ?>
                <div class="tracker-step <?= $cls ?>">
                  <div class="tracker-circle">
                    <?= ($cls === 'done') ? '&#10003;' : ($idx + 1) ?>
                  </div>
                  <strong><?= e($step['label']) ?></strong>
                  <span><?= e($step['hint']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <h3 style="margin-bottom:0.8rem;">Order Receipt</h3>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Dish</th>
                  <th>Unit Price</th>
                  <th>Qty</th>
                  <th class="text-right">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($items as $it): ?>
                  <tr>
                    <td><strong><?= e($it['food_name']) ?></strong></td>
                    <td><?= formatPrice($it['unit_price']) ?></td>
                    <td><?= (int)$it['quantity'] ?></td>
                    <td class="text-right"><?= formatPrice((float)$it['unit_price'] * (int)$it['quantity']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <tr>
                  <td colspan="3" class="text-right"><strong>Total Payable (Cash at Counter)</strong></td>
                  <td class="text-right"><strong><?= formatPrice($order['total_amount']) ?></strong></td>
                </tr>
              </tbody>
            </table>
          </div>

          <?php if (!empty($order['notes'])): ?>
            <p class="mt-2 mb-0" style="font-size:0.9rem;">
              <strong>Your Note:</strong> <?= e($order['notes']) ?>
            </p>
          <?php endif; ?>

          <div class="mt-2" style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:center;">
            <a href="track_order.php?code=<?= urlencode($order['order_code']) ?>" class="btn btn-outline btn-sm">Refresh Status</a>
            <?php if ($order['status'] === 'Pending'): ?>
              <form action="track_order.php?code=<?= urlencode($order['order_code']) ?>" method="POST" data-confirm="Are you sure you want to cancel order <?= e($order['order_code']) ?>?" style="margin:0;">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="cancel_order">
                <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                <input type="hidden" name="order_code" value="<?= e($order['order_code']) ?>">
                <button type="submit" class="btn btn-danger-soft btn-sm">Cancel Order</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php elseif ($code !== ''): ?>
      <div class="card">
        <div class="card-body empty-state">
          <h3>Order &ldquo;<?= e($code) ?>&rdquo; not found</h3>
          <p>Check your order code in Order History and make sure it belongs to your account.</p>
          <a href="my_orders.php" class="btn btn-primary">View My Orders</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
