<?php
require_once("auth_helper.php");
require_once("db.php");
require_login();    // Block unauthenticated access

// ── Only accept POST requests ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

// ── CSRF Validation ───────────────────────────────────────────────────────────
if (!isset($_POST['token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['token'])) {
    die("Invalid CSRF token.");
}

// ── Input Validation ──────────────────────────────────────────────────────────
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: dashboard.php");
    exit();
}

// ── Prepared Statement Delete ─────────────────────────────────────────────────
$stmt = mysqli_prepare($conn, "DELETE FROM students WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header("Location: dashboard.php");
exit();
?>
