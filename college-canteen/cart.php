<?php
/**
 * cart.php
 * -------------------------------------------------------------
 * Shopping Cart & Checkout Review page for Students.
 * Pulls live prices from MySQL for every item stored in the session.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

requireStudent();

$cartSession = $_SESSION['cart'] ?? [];
$cartItems = [];
$grandTotal = 0.0;
$hasUnavailable = false;

if (!empty($cartSession)) {
    $ids = array_map('intval', array_keys($cartSession));
    $ids = array_filter($ids, fn($id) => $id > 0);

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $stmt = $conn->prepare("
            SELECT f.id, f.name, f.price, f.image, f.is_available, c.name AS category_name
            FROM food_items f
            INNER JOIN categories c ON c.id = f.category_id
            WHERE f.id IN ($placeholders)
        ");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $foundIds = [];
        foreach ($rows as $row) {
            $fid = (int)$row['id'];
            $foundIds[] = $fid;
            $qty = max(1, min(20, (int)($cartSession[$fid] ?? 1)));
            $subtotal = (float)$row['price'] * $qty;
            if (!(int)$row['is_available']) {
                $hasUnavailable = true;
            }
            $grandTotal += $subtotal;
            $row['quantity'] = $qty;
            $row['subtotal'] = $subtotal;
            $cartItems[] = $row;
        }

        // Remove any food IDs from session that were deleted by Admin
        foreach ($ids as $id) {
            if (!in_array($id, $foundIds, true)) {
                unset($_SESSION['cart'][$id]);
            }
        }
    }
}

$pageTitle = 'Shopping Cart — CampusBite';
$activePage = 'cart';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container" style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:1rem;">
    <div>
      <h1>Your Shopping Cart</h1>
      <p>Review your dishes, adjust quantities, and place your order for pickup.</p>
    </div>
    <a href="menu.php" class="btn btn-outline">&larr; Add More Dishes</a>
  </div>
</section>

<section class="section" style="padding-top: 0.75rem;">
  <div class="container">
    <?php if (!empty($cartItems)): ?>
      <div class="cart-layout">
        <div class="card">
          <div class="card-header">
            <h2>Selected Items (<?= count($cartItems) ?>)</h2>
            <form action="cart_action.php" method="POST" data-confirm="Remove all items from your cart?">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="clear">
              <button type="submit" class="btn btn-danger-soft btn-sm">Clear Cart</button>
            </form>
          </div>
          <div class="table-responsive">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Dish</th>
                  <th>Price</th>
                  <th>Quantity</th>
                  <th>Subtotal</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cartItems as $item): ?>
                  <tr>
                    <td>
                      <div style="display:flex; align-items:center; gap:0.75rem;">
                        <img src="<?= e(foodImageUrl($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="thumb-sm">
                        <div>
                          <strong><?= e($item['name']) ?></strong>
                          <div class="text-muted" style="font-size:0.8rem;"><?= e($item['category_name']) ?></div>
                          <?php if (!(int)$item['is_available']): ?>
                            <span class="badge badge-cancelled mt-1">Out of Stock</span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td><?= formatPrice($item['price']) ?></td>
                    <td>
                      <form action="cart_action.php" method="POST" style="display:inline-flex; align-items:center; gap:0.4rem;">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                        <div class="qty-control" data-autosubmit="true">
                          <button type="button" class="qty-btn" data-action="minus" aria-label="Decrease quantity">&minus;</button>
                          <input type="number" name="quantity" class="qty-input" value="<?= (int)$item['quantity'] ?>" min="1" max="20" aria-label="Quantity">
                          <button type="button" class="qty-btn" data-action="plus" aria-label="Increase quantity">+</button>
                        </div>
                      </form>
                    </td>
                    <td><strong><?= formatPrice($item['subtotal']) ?></strong></td>
                    <td>
                      <form action="cart_action.php" method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                        <button type="submit" class="btn btn-danger-soft btn-sm">Remove</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h2>Order Summary</h2>
          </div>
          <div class="card-body">
            <?php if ($hasUnavailable): ?>
              <div class="alert alert-warning" style="margin-bottom:1rem;">
                <span>Please remove any out-of-stock item before placing your order.</span>
              </div>
            <?php endif; ?>

            <div class="summary-row">
              <span>Items Subtotal</span>
              <strong><?= formatPrice($grandTotal) ?></strong>
            </div>
            <div class="summary-row">
              <span>Payment Method</span>
              <span>Cash at Counter</span>
            </div>
            <div class="summary-row total">
              <span>Total Payable</span>
              <span><?= formatPrice($grandTotal) ?></span>
            </div>

            <form action="place_order.php" method="POST" style="margin-top: 1.35rem;">
              <?= csrfField() ?>
              <div class="form-group">
                <label for="notes">Special Instructions <span class="text-muted">(Optional)</span></label>
                <textarea id="notes" name="notes" class="form-control" maxlength="255" placeholder="e.g., Less spicy, no onion, serve hot..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-block btn-lg" <?= $hasUnavailable ? 'disabled' : '' ?>>
                Place Order &rarr;
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="card">
        <div class="card-body empty-state">
          <h3>Your cart is empty</h3>
          <p>Looks like you haven't added any food items yet. Browse our menu to pick something tasty!</p>
          <a href="menu.php" class="btn btn-primary">Browse Canteen Menu</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
