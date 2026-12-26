
<?php
/**
 * login.php
 * -------------------------------------------------------------
 * Unified Login page for both Students and Admins.
 * Verifies password securely with password_verify() and redirects
 * based on the user's role stored in MySQL.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'student_dashboard.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh the page and try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($password === '') {
            $errors[] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("
                SELECT id, full_name, email, student_id, password, role
                FROM users
                WHERE email = ?
                LIMIT 1
            ");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['role'] = $user['role'];

                setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
                if ($user['role'] === 'admin') {
                    redirect('admin/dashboard.php');
                } else {
                    redirect('student_dashboard.php');
                }
            } else {
                $errors[] = 'Incorrect email or password. Please check and try again.';
            }
        }
    }
}

$pageTitle = 'Login — CampusBite';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
  <div class="container">
    <div class="auth-grid">
      <div class="auth-aside">
        <div>
          <h2>Welcome Back</h2>
          <p>Sign in with your email and password. Students are taken straight to their dashboard, and canteen staff are taken to the Admin Panel.</p>
        </div>
      </div>

      <div class="auth-form-wrap">
        <h1>Sign In</h1>
        <p style="margin-bottom: 1.4rem;">Enter your student or administrator credentials.</p>

        <?php if (!empty($errors)): ?>
          <div class="form-errors" role="alert">
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
          <?= csrfField() ?>
          <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="you@campusbite.edu" required autofocus>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
        </form>

        <div class="auth-switch">
          New student? <a href="register.php">Create an account</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
```