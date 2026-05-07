<?php
// ─────────────────────────────────────────────
//  Database Configuration
//  Move these to a .env file or outside webroot
//  in a production environment.
// ─────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Use a strong password in production
define('DB_NAME', 'infosec_lab');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    // Never expose raw DB errors to the browser in production
    error_log("DB Connection failed: " . mysqli_connect_error());
    die("A database error occurred. Please try again later.");
}

// Enforce UTF-8 to prevent charset-based injection
mysqli_set_charset($conn, "utf8mb4");
?>
