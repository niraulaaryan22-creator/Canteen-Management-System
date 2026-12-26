<?php
/**
 * admin/foods.php
 * -------------------------------------------------------------
 * Admin Food Management list showing all menu items, quick
 * availability toggle, and Edit / Delete buttons.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

// Handle quick availability toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_availability') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Security token expired. Please try again.');
    } else {
        $foodId = (int)($_POST['food_id'] ?? 0);
        $newVal = (int)($_POST['is_available'] ?? 0) === 1 ? 1 : 0;
        $stmt = $conn->prepare("UPDATE food_items SET is_available = ? WHERE id = ?");
        $stmt->bind_param('ii', $newVal, $foodId);
        $stmt->execute();
        $stmt->close();
        setFlash('success', 'Food item availability updated.');
    }
    redirect('foods.php');
}

$sql = "
    SELECT f.id, f.name, f.description, f.price, f.image, f.is_available,
           f.is_featured, f.prep_time_min, c.name AS category_name
    FROM food_items f
    INNER JOIN categories c ON c.id = f.category_id
    ORDER BY c.name ASC, f.name ASC
";
$foods = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Manage Food Items — CampusBite Admin';
$activeAdmin = 'foods';
require_once dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="admin-page-head">
  <div>
    <h1>Food Items</h1>
    <p>Add new dishes, update prices, toggle stock status, or remove old menu items.</p>
  </div>
  <a href="add_food.php" class="btn btn-primary">+ Add New Food</a>
</div>

<div class="card">
  <div class="card-header">
    <h2>Menu Catalog (<?= count($foods) ?> dishes)</h2>
    <a href="categories.php" class="btn btn-outline btn-sm">Manage Categories</a>
  </div>

  <?php if (!empty($foods)): ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Dish</th>
            <th>Category</th>
            <th>Price</th>
            <th>Prep Time</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($foods as $food): ?>
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:0.8rem;">
                  <img src="<?= e(foodImageUrl($food['image'], '../')) ?>" alt="<?= e($food['name']) ?>" class="thumb-sm">
                  <div>
                    <strong><?= e($food['name']) ?></strong>
                    <?php if ((int)$food['is_featured']): ?>
                      <span class="badge badge-preparing" style="margin-left:0.35rem;">Featured</span>
                    <?php endif; ?>
                    <div class="text-muted" style="font-size:0.79rem; max-width:260px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                      <?= e($food['description'] ?: '') ?>
                    </div>
                  </div>
                </div>
              </td>
              <td class="nowrap"><?= e($food['category_name']) ?></td>
              <td class="nowrap"><strong><?= formatPrice($food['price']) ?></strong></td>
              <td class="nowrap"><?= (int)$food['prep_time_min'] ?> min</td>
              <td>
                <form action="foods.php" method="POST">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="toggle_availability">
                  <input type="hidden" name="food_id" value="<?= (int)$food['id'] ?>">
                  <input type="hidden" name="is_available" value="<?= (int)$food['is_available'] ? '0' : '1' ?>">
                  <button
                    type="submit"
                    class="badge <?= (int)$food['is_available'] ? 'badge-completed' : 'badge-cancelled' ?>"
                    style="border:none; cursor:pointer;"
                    title="Click to toggle stock status"
                  >
                    <?= (int)$food['is_available'] ? 'Available' : 'Out of Stock' ?>
                  </button>
                </form>
              </td>
              <td>
                <div class="table-actions">
                  <a href="edit_food.php?id=<?= (int)$food['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                  <form action="delete_food.php" method="POST" data-confirm="Permanently delete '<?= e($food['name']) ?>'?">
                    <?= csrfField() ?>
                    <input type="hidden" name="food_id" value="<?= (int)$food['id'] ?>">
                    <button type="submit" class="btn btn-danger-soft btn-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="card-body empty-state">
      <h3>No food items found</h3>
      <p>Start building your canteen menu by adding your first dish.</p>
      <a href="add_food.php" class="btn btn-primary">+ Add First Food Item</a>
    </div>
  <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
