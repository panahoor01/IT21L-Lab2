<?php
require_once("auth_helper.php");
require_once("db.php");
secure_session_start();

$error   = "";
$success = "";

if (isset($_POST['create'])) {

    // ── Input Validation ──────────────────────────────────────────
    $username         = sanitize_input($_POST['username']         ?? '');
    $password         = $_POST['password']         ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = "Username must be 3–50 characters and contain only letters, numbers, or underscores.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one uppercase letter and one number.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {

        // ── Check for duplicate username ──────────────────────────
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "That username is already taken.";
        } else {
            // ── Hash & Insert ─────────────────────────────────────
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins    = mysqli_prepare($conn, "INSERT INTO users (username, password) VALUES (?, ?)");
            mysqli_stmt_bind_param($ins, "ss", $username, $hashed);

            if (mysqli_stmt_execute($ins)) {
                $success = "Account created successfully. You may now log in.";
            } else {
                $error = "An error occurred. Please try again.";
            }
            mysqli_stmt_close($ins);
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Account</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Create New Account</h2>

    <?php if ($error): ?>
        <p class="error"><?php echo h($error); ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="success"><?php echo h($success); ?></p>
        <p><a href="login.php">Go to Login</a></p>
    <?php else: ?>
        <form method="POST" autocomplete="off">
            <input type="text"     name="username"         placeholder="Username (3–50 chars)"  maxlength="50"  required><br>
            <input type="password" name="password"         placeholder="Password (min 8 chars)"  maxlength="255" required><br>
            <input type="password" name="confirm_password" placeholder="Confirm Password"         maxlength="255" required><br>
            <button name="create">Create Account</button>
        </form>
        <p><a href="login.php">Back to Login</a></p>
    <?php endif; ?>
</div>
</body>
</html>
