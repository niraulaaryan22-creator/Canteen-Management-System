<?php
/**
 * config/db.php
 * -------------------------------------------------------------
 * Connects PHP to the MySQL database using mysqli.
 *
 * Default settings below match XAMPP out of the box:
 *   Host     : localhost
 *   Username : root
 *   Password : "" (empty string in XAMPP)
 *   Database : college_canteen_db
 */

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$dbName = getenv('DB_NAME') ?: 'college_canteen_db';

// Report mysqli errors cleanly so mistakes are easy to catch while testing
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Show a helpful beginner-friendly message instead of leaking sensitive internals
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die(
        '<div style="font-family:system-ui,sans-serif;max-width:560px;margin:60px auto;padding:24px;border:1px solid #f5c2c7;background:#fff5f5;border-radius:12px;color:#842029;">' .
        '<h2 style="margin-top:0;">Database Connection Error</h2>' .
        '<p>Could not connect to <strong>college_canteen_db</strong>. Please make sure:</p>' .
        '<ol><li>Apache and MySQL are running in XAMPP Control Panel.</li>' .
        '<li>You imported <code>database/college_canteen.sql</code> into phpMyAdmin.</li>' .
        '<li>The credentials in <code>config/db.php</code> match your MySQL setup.</li></ol>' .
        '</div>'
    );
}
