<?php
/**
 * menu.php
 * -------------------------------------------------------------
 * Full food menu page with category filter buttons, live
 * JavaScript search, and working "Add to Cart" forms.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Load all categories for filter pills
$catResult = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = $catResult ? $catResult->fetch_all(MYSQLI_ASSOC) : [];

// Optional server-side search parameter (works even with JS disabled)
$initialSearch = trim($_GET['q'] ?? '');

// Load all food items with their category name
$sql = "
    SELECT f.id, f.category_id, f.name, f.description, f.price, f.image,
           f.is_available, f.prep_time_min, c.name AS category_name
    FROM food_items f
    INNER JOIN categories c ON c.id = f.category_id
    ORDER BY f.is_available DESC, f.is_featured DESC, f.name ASC
";
$foodResult = $conn->query($sql);
$foodItems = $foodResult ? $foodResult->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Food Menu — CampusBite';
$pageDescription = 'Search and order from our fresh college canteen food menu.';
$activePage = 'menu';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Today's Canteen Menu</h1>
    <p>Search by dish name, filter by category, and add items straight to your cart.</p>
  </div>
</section>

<section class="section" style="padding-top: 0.75rem;">
  <div class="container">
    <div class="menu-toolbar">
      <div class="search-box">
        <span class="search-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.3-4.3"></path>
          </svg>
        </span>
        <input
          type="search"
          id="menuSearch"
          placeholder="Search momo, chowmein, chiya..."
          value="<?= e($initialSearch) ?>"
          aria-label="Search food menu"
        >
      </div>

      <div class="filter-pills" role="group" aria-label="Filter menu by category">
        <button type="button" class="pill active" data-category="all">All</button>
        <?php foreach ($categories as $cat): ?>
          <button type="button" class="pill" data-category="<?= (int)$cat['id'] ?>">
            <?= e($cat['name']) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($foodItems)): ?>
      <div class="food-grid" id="foodGrid">
        <?php foreach ($foodItems as $item): ?>
          <?php
            $matchesInitial = $initialSearch === ''
              || stripos($item['name'], $initialSearch) !== false
              || stripos((string)$item['description'], $initialSearch) !== false;
          ?>
          <article
            class="food-card <?= $matchesInitial ? '' : 'hidden-item' ?>"
            data-category="<?= (int)$item['category_id'] ?>"
            data-name="<?= e($item['name']) ?>"
            data-desc="<?= e($item['description']) ?>"
          >
            <div class="food-thumb">
              <img src="<?= e(foodImageUrl($item['image'])) ?>" alt="<?= e($item['name']) ?>">
              <span class="food-cat-tag"><?= e($item['category_name']) ?></span>
              <?php if (!(int)$item['is_available']): ?>
                <div class="sold-out-overlay">Out of Stock</div>
              <?php endif; ?>
            </div>

            <div class="food-body">
              <div class="food-meta-row">
                <h3 class="food-title"><?= e($item['name']) ?></h3>
                <span class="food-prep"><?= (int)$item['prep_time_min'] ?> min</span>
              </div>
              <p class="food-desc"><?= e($item['description']) ?></p>

              <div class="food-footer">
                <span class="food-price"><?= formatPrice($item['price']) ?></span>

                <?php if (!(int)$item['is_available']): ?>
                  <button type="button" class="btn btn-outline btn-sm" disabled>Unavailable</button>
                <?php elseif (isStudent()): ?>
                  <form action="cart_action.php" method="POST" class="food-add-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="redirect_to" value="menu.php">
                    <button type="submit" class="btn btn-primary btn-sm">+ Add to Cart</button>
                  </form>
                <?php elseif (isAdmin()): ?>
                  <a href="admin/edit_food.php?id=<?= (int)$item['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                <?php else: ?>
                  <a href="login.php" class="btn btn-primary btn-sm">Login to Order</a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div id="menuNoResults" class="card mt-2" style="display: none;">
        <div class="card-body empty-state">
          <h3>No matching dishes found</h3>
          <p>Try clearing your search text or selecting the <strong>All</strong> category.</p>
        </div>
      </div>
    <?php else: ?>
      <div class="card">
        <div class="card-body empty-state">
          <h3>The menu is currently empty</h3>
          <p>Please check back shortly or log in as Admin to add food items.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
