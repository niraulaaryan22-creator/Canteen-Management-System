<?php
/**
 * includes/footer.php
 * -------------------------------------------------------------
 * Reusable footer for public and student pages.
 */
$basePath = $basePath ?? '';
?>
  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div>
        <div class="brand brand-footer">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M3 13h18"></path>
              <path d="M5 13a7 7 0 0 1 14 0"></path>
              <path d="M12 4v2"></path>
              <path d="M6 17h12"></path>
            </svg>
          </span>
          <span class="brand-text">
            <strong>CampusBite</strong>
            <small>College Canteen</small>
          </span>
        </div>
        <p class="footer-note">Fresh, affordable meals prepared daily for students and faculty. Order ahead and pick up straight from the counter.</p>
      </div>

      <div>
        <h4>Quick Links</h4>
        <ul class="footer-links">
          <li><a href="<?= e($basePath) ?>index.php">Home</a></li>
          <li><a href="<?= e($basePath) ?>menu.php">Food Menu</a></li>
          <li><a href="<?= e($basePath) ?>cart.php">Shopping Cart</a></li>
          <li><a href="<?= e($basePath) ?>my_orders.php">Order History</a></li>
        </ul>
      </div>

      <div>
        <h4>Canteen Hours</h4>
        <p class="footer-note">Sunday – Friday<br>7:30 AM – 6:00 PM</p>
        <p class="footer-note" style="margin-top:0.5rem;">Payment: Cash / Pay at Counter</p>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container">
        <span>&copy; <?= date('Y') ?> CampusBite College Canteen Management System</span>
        <span>BCA 4th Semester Academic Project</span>
      </div>
    </div>
  </footer>

  <script src="<?= e($basePath) ?>assets/js/script.js"></script>
</body>
</html>
