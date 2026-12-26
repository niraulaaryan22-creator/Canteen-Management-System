<?php
/**
 * admin/edit_food.php
 * -------------------------------------------------------------
 * Edit an existing food item and optionally replace its photo.
 */
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

requireAdmin();

$foodId = (int)($_GET['id'] ?? $_POST['food_id'] ?? 0);
if ($foodId <= 0) {
    setFlash('error', 'Invalid food item selected.');
    redirect('foods.php');
}

$stmt = $conn->prepare("SELECT * FROM food_items WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $foodId);
$stmt->execute();
$food = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$food) {
    setFlash('error', 'Food item not found.');
    redirect('foods.php');
}

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);

$errors = [];
$name = $food['name'];
$categoryId = (int)$food['category_id'];
$price = (string)$food['price'];
$prepTime = (string)$food['prep_time_min'];
$description = (string)($food['description'] ?? '');
$isAvailable = (int)$food['is_available'];
$isFeatured = (int)$food['is_featured'];
$currentImage = $food['image'];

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

        $newImageFilename = $currentImage;
        if (empty($errors) && isset($_FILES['image'])) {
            $upload = uploadFoodImage($_FILES['image']);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } elseif ($upload['filename'] !== null) {
                $newImageFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $priceVal = (float)$price;
            $prepVal = (int)$prepTime;
            $descVal = $description !== '' ? $description : null;

            $upd = $conn->prepare("
                UPDATE food_items
                SET category_id = ?, name = ?, description = ?, price = ?,
                    image = ?, is_available = ?, is_featured = ?, prep_time_min = ?
                WHERE id = ?
            ");
            $upd->bind_param(
                'issdsiiii',
                $categoryId,
                $name,
                $descVal,
                $priceVal,
                $newImageFilename,
                $isAvailable,
                $isFeatured,
                $prepVal,
                $foodId
            );
            $upd->execute();
            $upd->close();

            if ($newImageFilename !== $currentImage) {
                removeFoodImage($currentImage);
            }

            setFlash('success', 'Food item "' . $name . '" updated successfully.');
            redirect('foods.php');
        }
    }
}

$pageTitle = 'Edit Food Item — CampusBite Admin';
$activeAdmin = 'foods';
require_once dirname(__DIR__) . '/includes/admin_header.php';
?>

<div class="admin-page-head">
  <div>
    <h1>Edit Food Item</h1>
    <p>Update details for <strong><?= e($food['name']) ?></strong>.</p>
  </div>
  <a href="foods.php" class="btn btn-outline">&larr; Back to Food Items</a>
</div>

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

  <form action="edit_food.php?id=<?= $foodId ?>" method="POST" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="food_id" value="<?= $foodId ?>">

    <div class="form-grid">
      <div class="form-group">
        <label for="name">Food Name</label>
        <input type="text" id="name" name="name" class="form-control" value="<?= e($name) ?>" required>
      </div>

      <div class="form-group">
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id" class="form-control" required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="price">Price (Rs.)</label>
        <input type="number" id="price" name="price" class="form-control" step="0.01" min="1" value="<?= e($price) ?>" required>
      </div>

      <div class="form-group">
        <label for="prep_time_min">Preparation Time (minutes)</label>
        <input type="number" id="prep_time_min" name="prep_time_min" class="form-control" min="1" max="120" value="<?= e($prepTime) ?>" required>
      </div>

      <div class="form-group full">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="form-control"><?= e($description) ?></textarea>
      </div>

      <div class="form-group full">
        <label>Current Photo</label>
        <div style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap; margin-bottom:0.5rem;">
          <img src="<?= e(foodImageUrl($currentImage, '../')) ?>" alt="<?= e($food['name']) ?>" style="width:120px; height:90px; object-fit:cover; border-radius:10px; border:1px solid var(--border);">
          <div style="flex:1; min-width:220px;">
            <label for="image" style="font-weight:500;">Replace Photo <span class="text-muted">(Optional — JPG, PNG, WEBP up to 2 MB)</span></label>
            <input type="file" id="image" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
          </div>
        </div>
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
      <button type="submit" class="btn btn-primary">Update Food Item</button>
      <a href="foods.php" class="btn btn-outline">Cancel</a>
    </div>
  </form>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin_footer.php'; ?>
