<?php
/**
 * admin/add_food.php
 * -------------------------------------------------------------
 * Form to add a new food item with validated image upload.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);

$errors = [];
$name = '';
$categoryId = !empty($categories) ? (int)$categories[0]['id'] : 0;
$price = '';
$prepTime = '10';
$description = '';
$isAvailable = 1;
$isFeatured = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $price = trim($_POST['price'] ?? '');
        $prepTime = trim($_POST['prep_time_min'] ?? '10');
        $description = trim($_POST['description'] ?? '');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;

        if ($name === '') {
            $errors[] = 'Food name is required.';
        }
        if ($categoryId <= 0) {
            $errors[] = 'Please select a valid category.';
        }
        if (!is_numeric($price) || (float)$price <= 0) {
            $errors[] = 'Please enter a valid price greater than 0.';
        }
        if (!ctype_digit($prepTime) || (int)$prepTime < 1 || (int)$prepTime > 120) {
            $errors[] = 'Preparation time must be between 1 and 120 minutes.';
        }

        // Validate image upload if provided
        $imageFilename = 'default-food.svg';
        if (empty($errors) && isset($_FILES['image'])) {
            $upload = uploadFoodImage($_FILES['image']);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } elseif ($upload['filename'] !== null) {
                $imageFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $priceVal = (float)$price;
            $prepVal = (int)$prepTime;
            $descVal = $description !== '' ? $description : null;

            $stmt = $conn->prepare("
                INSERT INTO food_items
                  (category_id, name, description, price, image, is_available, is_featured, prep_time_min)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                'issdsiii',
                $categoryId,
                $name,
                $descVal,
                $priceVal,
                $imageFilename,
                $isAvailable,
                $isFeatured,
                $prepVal
            );
            $stmt->execute();
            $stmt->close();

            setFlash('success', 'Food item "' . $name . '" added to the menu.');
            redirect('foods.php');
        }
    }
}

$pageTitle = 'Add Food Item — CampusBite Admin';
$activeAdmin = 'foods';
require_once dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="admin-page-head">
  <div>
    <h1>Add New Food Item</h1>
    <p>Fill in dish details and optionally upload a photo for the student menu.</p>
  </div>
  <a href="foods.php" class="btn btn-outline">&larr; Back to Food Items</a>
</div>

<?php if (empty($categories)): ?>
  <div class="alert alert-warning">
    <span>Please add at least one <a href="categories.php" style="text-decoration:underline; font-weight:700;">category</a> before creating food items.</span>
  </div>
<?php endif; ?>

<div class="form-card" style="max-width: 760px;">
  <?php if (!empty($errors)): ?>
    <div class="form-errors">
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form action="add_food.php" method="POST" enctype="multipart/form-data">
    <?= csrfField() ?>

    <div class="form-grid">
      <div class="form-group">
        <label for="name">Food Name</label>
        <input type="text" id="name" name="name" class="form-control" value="<?= e($name) ?>" placeholder="e.g., Buff Momo" required>
      </div>

      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" class="form-control" required>
          <option value="">Select a category</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="price">Price (Rs.)</label>
        <input type="number" id="price" name="price" class="form-control" step="0.01" min="1" value="<?= e($price) ?>" placeholder="120.00" required>
      </div>

      <div class="form-group">
        <label for="prep_time_min">Preparation Time (minutes)</label>
        <input type="number" id="prep_time_min" name="prep_time_min" class="form-control" min="1" max="120" value="<?= e($prepTime) ?>" required>
      </div>

      <div class="form-group full">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="form-control" placeholder="Short appetizing description for students..."><?= e($description) ?></textarea>
      </div>

      <div class="form-group full">
        <label for="image">Food Photo <span class="text-muted">(Optional — JPG, PNG, WEBP up to 2 MB)</span></label>
        <input type="file" id="image" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
      </div>

      <div class="form-group">
        <label class="checkbox-row">
          <input type="checkbox" name="is_available" value="1" <?= $isAvailable ? 'checked' : '' ?>>
          <span>Available for ordering</span>
        </label>
      </div>

      <div class="form-group">
        <label class="checkbox-row">
          <input type="checkbox" name="is_featured" value="1" <?= $isFeatured ? 'checked' : '' ?>>
          <span>Show in &ldquo;Popular Right Now&rdquo; on Home</span>
        </label>
      </div>
    </div>

    <div style="display:flex; gap:0.75rem; margin-top:0.5rem;">
      <button type="submit" class="btn btn-primary" <?= empty($categories) ? 'disabled' : '' ?>>Save Food Item</button>
      <a href="foods.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
