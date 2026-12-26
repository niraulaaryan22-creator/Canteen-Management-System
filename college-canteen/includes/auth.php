<?php
/**
 * includes/auth.php
 * -------------------------------------------------------------
 * Reusable helper functions for security, sessions, flash alerts,
 * authentication checks, CSRF protection and formatting.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Safely escape text before printing it in HTML (prevents XSS attacks).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a numeric amount in Nepali Rupees (e.g., Rs. 120.00).
 */
function formatPrice($amount): string
{
    return 'Rs. ' . number_format((float)$amount, 2);
}

/**
 * Check if a user is logged in.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

/**
 * Check if the logged-in user is an Admin.
 */
function isAdmin(): bool
{
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

/**
 * Check if the logged-in user is a Student.
 */
function isStudent(): bool
{
    return isLoggedIn() && $_SESSION['role'] === 'student';
}

/**
 * Store a one-time notification message to show on the next page.
 * $type can be: 'success', 'error', 'warning', 'info'
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Read and remove the one-time flash notification.
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Generate or return the session's CSRF protection token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF token input inside HTML forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Verify submitted CSRF token matches the session token.
 */
function verifyCsrf(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect helper.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * Protect pages that require any logged-in student account.
 */
function requireStudent(string $basePath = ''): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in as a student to continue.');
        redirect($basePath . 'login.php');
    }
    if (!isStudent()) {
        setFlash('info', 'You are logged in as Admin. Redirected to the Admin Dashboard.');
        redirect($basePath . 'admin/dashboard.php');
    }
}

/**
 * Protect pages inside /admin/ so only Admins can access them.
 */
function requireAdmin(string $basePath = '../'): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in with an Admin account to access the dashboard.');
        redirect($basePath . 'login.php');
    }
    if (!isAdmin()) {
        setFlash('error', 'Access denied. That page is for canteen administrators only.');
        redirect($basePath . 'student_dashboard.php');
    }
}

/**
 * Count total plates/cups currently in the session shopping cart.
 */
function getCartCount(): int
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $total = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $total += (int)$qty;
    }
    return $total;
}

/**
 * Return a safe URL for a food item image, falling back to default-food.svg.
 */
function foodImageUrl(?string $filename, string $basePath = ''): string
{
    $safe = basename((string)$filename);
    $diskPath = dirname(__DIR__) . '/assets/images/foods/' . $safe;
    if ($safe !== '' && is_file($diskPath)) {
        return $basePath . 'assets/images/foods/' . rawurlencode($safe);
    }
    return $basePath . 'assets/images/foods/default-food.svg';
}

/**
 * Return a CSS badge class for an order status.
 */
function statusBadgeClass(string $status): string
{
    switch ($status) {
        case 'Pending':
            return 'badge-pending';
        case 'Preparing':
            return 'badge-preparing';
        case 'Ready':
            return 'badge-ready';
        case 'Completed':
            return 'badge-completed';
        case 'Cancelled':
            return 'badge-cancelled';
        default:
            return 'badge-pending';
    }
}

/**
 * Validate and upload a food photo safely.
 * Returns ['success' => bool, 'filename' => ?string, 'error' => ?string]
 */
function uploadFoodImage(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'Image upload failed. Please try again.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] > $maxBytes) {
        return ['success' => false, 'filename' => null, 'error' => 'Image must be smaller than 2 MB.'];
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['success' => false, 'filename' => null, 'error' => 'Only JPG, JPEG, PNG and WEBP images are allowed.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['success' => false, 'filename' => null, 'error' => 'Uploaded file is not a valid image.'];
    }

    $uploadDir = dirname(__DIR__) . '/assets/images/foods/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newName = 'food_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = $uploadDir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'filename' => null, 'error' => 'Could not save uploaded image.'];
    }

    return ['success' => true, 'filename' => $newName, 'error' => null];
}

/**
 * Safely delete an uploaded food image (never removes the default or seeded demo images if reused).
 */
function removeFoodImage(?string $filename): void
{
    $safe = basename((string)$filename);
    if ($safe === '' || $safe === 'default-food.svg') {
        return;
    }
    // Only remove custom uploaded files created via uploadFoodImage()
    if (strpos($safe, 'food_') === 0) {
        $path = dirname(__DIR__) . '/assets/images/foods/' . $safe;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
