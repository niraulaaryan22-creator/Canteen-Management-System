<?php
/**
 * index.php
 * -------------------------------------------------------------
 * Public home / landing page for CampusBite College Canteen.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Fetch featured available dishes (fallback to latest 4 if none marked featured)
$featuredSql = "
    SELECT f.id, f.name, f.description, f.price, f.image, f.prep_time_min, f.is_available,
           c.name AS category_name
    FROM food_items f
    INNER JOIN categories c ON c.id = f.category_id
    WHERE f.is_available = 1
    ORDER BY f.is_featured DESC, f.id ASC
    LIMIT 4
";
$featuredResult = $conn->query($featuredSql);
$featuredItems = $featuredResult ? $featuredResult->fetch_all(MYSQLI_ASSOC) : [];

// Simple live counts for the hero highlight row
$menuCount = (int)($conn->query("SELECT COUNT(*) AS cnt FROM food_items WHERE is_available = 1")->fetch_assoc()['cnt'] ?? 0);
$categoryCount = (int)($conn->query("SELECT COUNT(*) AS cnt FROM categories")->fetch_assoc()['cnt'] ?? 0);

$pageTitle = 'CampusBite — College Canteen Management System';
$pageDescription = 'Browse the daily campus canteen menu, order ahead from your phone or laptop, and skip the break-time line.';
$activePage = 'home';

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <div class="hero-eyebrow">Fresh Campus Dining</div>
      <h1>Skip the canteen queue. Order your meal in seconds.</h1>
      <p class="hero-lead">
        Browse today's hot momos, noodles, snacks, rice plates and brewed chiya.
        Place your order online and pick it up right when it is ready at the counter.
      </p>

      <div class="hero-actions">
        <a href="menu.php" class="btn btn-primary btn-lg">Explore Full Menu</a>
        <?php if (isStudent()): ?>
          <a href="student_dashboard.php" class="btn btn-outline btn-lg">Go to My Dashboard</a>
        <?php elseif (isAdmin()): ?>
          <a href="admin/dashboard.php" class="btn btn-outline btn-lg">Open Admin Panel</a>
        <?php else: ?>
          <a href="register.php" class="btn btn-outline btn-lg">Create Student Account</a>
        <?php endif; ?>
      </div>

      <div class="hero-meta">
        <div>
          <strong><?= $menuCount ?>+</strong>
          <span>Fresh dishes today</span>
        </div>
        <div>
          <strong><?= $categoryCount ?></strong>
          <span>Menu categories</span>
        </div>
        <div>
          <strong>Pay at Counter</strong>
          <span>Cash on pickup</span>
        </div>
      </div>
    </div>

    <div class="hero-media">
      <div class="hero-image-frame">
        <img src="assets/images/foods/hero-canteen.jpg" alt="Freshly prepared college canteen meal spread" onerror="this.src='assets/images/foods/default-food.svg';">
      </div>
      <div class="hero-float-card">
        <div class="float-icon" aria-hidden="true">&#10003;</div>
        <div>
          <strong>Live Order Tracking</strong>
          <span>Pending &rarr; Preparing &rarr; Ready</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section section-surface">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Popular Right Now</h2>
        <p>Student favorites prepared fresh throughout college hours.</p>
      </div>
      <a href="menu.php" class="btn btn-outline">View All Dishes &rarr;</a>
    </div>

    <?php if (!empty($featuredItems)): ?>
      <div class="food-grid">
        <?php foreach ($featuredItems as $item): ?>
          <article class="food-card">
            <div class="food-thumb">
              <img src="<?= e(foodImageUrl($item['image'])) ?>" alt="<?= e($item['name']) ?>">
              <span class="food-cat-tag"><?= e($item['category_name']) ?></span>
            </div>
            <div class="food-body">
              <div class="food-meta-row">
                <h3 class="food-title"><?= e($item['name']) ?></h3>
                <span class="food-prep"><?= (int)$item['prep_time_min'] ?> min</span>
              </div>
              <p class="food-desc"><?= e($item['description']) ?></p>
              <div class="food-footer">
                <span class="food-price"><?= formatPrice($item['price']) ?></span>
                <?php if (isStudent()): ?>
                  <form action="cart_action.php" method="POST" class="food-add-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="food_id" value="<?= (int)$item['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="redirect_to" value="menu.php">
                    <button type="submit" class="btn btn-primary btn-sm">Add to Cart</button>
                  </form>
                <?php else: ?>
                  <a href="menu.php" class="btn btn-outline btn-sm">Order Now</a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card">
        <div class="card-body empty-state">
          <h3>No dishes added yet</h3>
          <p>Log in as Admin to add categories and food items to your canteen menu.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>How CampusBite Works</h2>
        <p>Three simple steps from classroom break to hot meal pickup.</p>
      </div>
    </div>

    <div class="steps-grid">
      <div class="step-card">
        <div class="step-num">1</div>
        <h3>Browse &amp; Search Menu</h3>
        <p>Filter snacks, fast food, rice meals or drinks and find your craving in seconds using live search.</p>
      </div>
      <div class="step-card">
        <div class="step-num">2</div>
        <h3>Add to Cart &amp; Order</h3>
        <p>Adjust quantities, add a quick note like &ldquo;less spicy&rdquo;, and confirm your order with one click.</p>
      </div>
      <div class="step-card">
        <div class="step-num">3</div>
        <h3>Track &amp; Pick Up</h3>
        <p>Watch your order move from Pending to Preparing and Ready, then collect it and pay at the counter.</p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
