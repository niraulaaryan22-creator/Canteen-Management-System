<?php
/**
 * register.php
 * -------------------------------------------------------------
 * Student Registration page.
 * Validates input, checks duplicate email, hashes password with
 * password_hash(), and inserts using a prepared SQL statement.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/dashboard.php' : 'student_dashboard.php');
}

$errors = [];
$fullName = '';
$email = '';
$studentId = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $studentId = strtoupper(trim($_POST['student_id'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Please enter your full name (at least 2 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($studentId === '') {
            $errors[] = 'Please enter your College Student ID / Roll Number.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Password and Confirm Password do not match.';
        }

        // Check if email already exists
        if (empty($errors)) {
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $checkStmt->bind_param('s', $email);
            $checkStmt->execute();
            $exists = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ($exists) {
                $errors[] = 'An account with this email already exists. Please log in instead.';
            }
        }

        // Insert new student account with securely hashed password
        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = 'student';
            $insertStmt = $conn->prepare("
                INSERT INTO users (full_name, email, student_id, phone, password, role)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $phoneVal = $phone !== '' ? $phone : null;
            $insertStmt->bind_param('ssssss', $fullName, $email, $studentId, $phoneVal, $hashedPassword, $role);
            $insertStmt->execute();
            $newUserId = (int)$insertStmt->insert_id;
            $insertStmt->close();

            // Log the new student in immediately
            session_regenerate_id(true);
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;
            $_SESSION['student_id'] = $studentId;
            $_SESSION['role'] = 'student';

            setFlash('success', 'Welcome to CampusBite, ' . $fullName . '! Your student account is ready.');
            redirect('student_dashboard.php');
        }
    }
}

$pageTitle = 'Student Registration — CampusBite';
$activePage = 'register';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
  <div class="container">
    <div class="auth-grid">
      <div class="auth-aside">
        <div>
          <h2>Join CampusBite</h2>
          <p>Create your free student account to order hot meals between lectures, save your history, and track every order live.</p>
        </div>
        <div class="demo-box">
          <strong>Why register?</strong>
          <div>&bull; Order food ahead of break time</div>
          <div>&bull; Track Preparing &amp; Ready status</div>
          <div>&bull; View your full past order history</div>
        </div>
      </div>

      <div class="auth-form-wrap">
        <h1>Student Registration</h1>
        <p class="mb-0" style="margin-bottom: 1.4rem;">Fill in your college details below to get started.</p>

        <?php if (!empty($errors)): ?>
          <div class="form-errors" role="alert">
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="register.php" method="POST" id="registerForm">
          <?= csrfField() ?>
          <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($fullName) ?>" placeholder="e.g., Aarav Sharma" required>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="email">College Email</label>
              <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="you@college.edu" required>
            </div>
            <div class="form-group">
              <label for="student_id">Student ID / Roll No.</label>
              <input type="text" id="student_id" name="student_id" class="form-control" value="<?= e($studentId) ?>" placeholder="e.g., BCA-2081-05" required>
            </div>
          </div>

          <div class="form-group">
            <label for="phone">Phone Number <span class="text-muted">(Optional)</span></label>
            <input type="text" id="phone" name="phone" class="form-control" value="<?= e($phone) ?>" placeholder="98XXXXXXXX">
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="password">Password</label>
              <input type="password" id="password" name="password" class="form-control" minlength="6" placeholder="Min. 6 characters" required>
            </div>
            <div class="form-group">
              <label for="confirm_password">Confirm Password</label>
              <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" placeholder="Repeat password" required>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg">Create Student Account</button>
        </form>

        <div class="auth-switch">
          Already have an account? <a href="login.php">Sign in here</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
