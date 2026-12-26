<?php
/**
 * admin/categories.php
 * -------------------------------------------------------------
 * Manage food categories (Add, Edit, Delete).
 * Prevents deleting a category that still has food items assigned.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$errors = [];
$editCategory = null;

// Handle Edit mode (?edit=ID)
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT id, name, description FROM categories WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editCategory = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Security token expired. Please try again.');
        redirect('categories.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $descParam = $description !== '' ? $description : null;
        $catId = (int)($_POST['category_id'] ?? 0);

        if ($name === '' || mb_strlen($name) < 2) {
            $errors[] = 'Category name must be at least 2 characters long.';
        }

        if (empty($errors)) {
            if ($action === 'add') {
                $chk = $conn->prepare("SELECT id FROM categories WHERE name = ? LIMIT 1");
                $chk->bind_param('s', $name);
                $chk->execute();
                $exists = $chk->get_result()->fetch_assoc();
                $chk->close();

                if ($exists) {
                    $errors[] = 'A category named "' . $name . '" already exists.';
                } else {
                    $ins = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                    $ins->bind_param('ss', $name, $descParam);
                    $ins->execute();
                    $ins->close();
                    setFlash('success', 'Category "' . $name . '" added successfully.');
                    redirect('categories.php');
                }
            } elseif ($action === 'update' && $catId > 0) {
                $chk = $conn->prepare("SELECT id FROM categories WHERE name = ? AND id != ? LIMIT 1");
                $chk->bind_param('si', $name, $catId);
                $chk->execute();
                $exists = $chk->get_result()->fetch_assoc();
                $chk->close();

                if ($exists) {
                    $errors[] = 'Another category named "' . $name . '" already exists.';
                } else {
                    $upd = $conn->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                    $upd->bind_param('ssi', $name, $descParam, $catId);
                    $upd->execute();
                    $upd->close();
                    setFlash('success', 'Category updated successfully.');
                    redirect('categories.php');
                }
            }
        }
    } elseif ($action === 'delete') {
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($catId > 0) {
            $cntStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM food_items WHERE category_id = ?");
            $cntStmt->bind_param('i', $catId);
            $cntStmt->execute();
            $foodCount = (int)($cntStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $cntStmt->close();

            if ($foodCount > 0) {
                setFlash('warning', 'Cannot delete this category because ' . $foodCount . ' food item(s) belong to it. Reassign or delete those items first.');
            } else {
                $del = $conn->prepare("DELETE FROM categories WHERE id = ?");
                $del->bind_param('i', $catId);
                $del->execute();
                $del->close();
                setFlash('success', 'Category deleted successfully.');
            }
        }
        redirect('categories.php');
    }
}

$catListRes = $conn->query("
    SELECT c.id, c.name, c.description, c.created_at,
           COUNT(f.id) AS item_count
    FROM categories c
    LEFT JOIN food_items f ON f.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
");
$categories = $catListRes ? $catListRes->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Manage Categories — CampusBite Admin';
$activeAdmin = 'categories';
require_once dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="admin-page-head">
  <div>
    <h1>Food Categories</h1>
    <p>Organize your canteen menu into clear categories like Snacks, Fast Food, Meals and Drinks.</p>
  </div>
</div>

<div class="two-col-grid">
  <div class="card">
    <div class="card-header">
      <h2>All Categories (<?= count($categories) ?>)</h2>
    </div>
    <?php if (!empty($categories)): ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Category</th>
              <th>Dishes</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td>
                  <strong><?= e($cat['name']) ?></strong>
                  <div class="text-muted" style="font-size:0.82rem;"><?= e($cat['description'] ?: 'No description') ?></div>
                </td>
                <td><span class="badge badge-preparing"><?= (int)$cat['item_count'] ?></span></td>
                <td>
                  <div class="table-actions">
                    <a href="categories.php?edit=<?= (int)$cat['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                    <form action="categories.php" method="POST" data-confirm="Delete category '<?= e($cat['name']) ?>'?">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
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
        <h3>No categories yet</h3>
        <p>Add your first category using the form on the right.</p>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header">
      <h2><?= $editCategory ? 'Edit Category' : 'Add New Category' ?></h2>
      <?php if ($editCategory): ?>
        <a href="categories.php" class="btn btn-outline btn-sm">Cancel</a>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if (!empty($errors)): ?>
        <div class="form-errors">
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form action="categories.php" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'add' ?>">
        <?php if ($editCategory): ?>
          <input type="hidden" name="category_id" value="<?= (int)$editCategory['id'] ?>">
        <?php endif; ?>

        <div class="form-group">
          <label for="cat_name">Category Name</label>
          <input
            type="text"
            id="cat_name"
            name="name"
            class="form-control"
            value="<?= e($editCategory['name'] ?? '') ?>"
            placeholder="e.g., Bakery, Breakfast"
            required
          >
        </div>

        <div class="form-group">
          <label for="cat_desc">Short Description <span class="text-muted">(Optional)</span></label>
          <textarea
            id="cat_desc"
            name="description"
            class="form-control"
            placeholder="Brief note about items in this category"
          ><?= e($editCategory['description'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          <?= $editCategory ? 'Save Changes' : '+ Add Category' ?>
        </button>
      </form>
    </div>
  </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
