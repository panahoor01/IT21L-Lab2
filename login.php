<?php
require_once("auth_helper.php");
require_once("db.php");
secure_session_start();

// Redirect already-logged-in users
if (!empty($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if (isset($_POST['login'])) {

    // ── Input Validation ──────────────────────────────────────────
    $username = sanitize_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';       // Do NOT strip tags on raw password

    if (empty($username) || empty($password)) {
        $error = "Both fields are required.";
    } elseif (strlen($username) > 50) {
        $error = "Invalid username.";
    } else {

        // ── Prepared Statement ────────────────────────────────────
        $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        // ── Password Verify ───────────────────────────────────────
        if ($user && password_verify($password, $user['password'])) {

            // Rehash if the algorithm/cost has been upgraded
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $new_hash  = password_hash($password, PASSWORD_DEFAULT);
                $upd       = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, "si", $new_hash, $user['id']);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            }

            // ── Session Hardening ─────────────────────────────────
            session_regenerate_id(true);    // Prevent session fixation
            $_SESSION['user']        = $user['username'];
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['last_active'] = time();

            header("Location: dashboard.php");
            exit();
        } else {
            // Generic message — do not reveal whether username or password failed
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <p class="error"><?php echo h($error); ?></p>
    <?php endif; ?>

    <?php if (isset($_GET['reason']) && $_GET['reason'] === 'timeout'): ?>
        <p class="error">Your session expired. Please log in again.</p>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <input type="text"     name="username" placeholder="Username" maxlength="50" required><br>
        <input type="password" name="password" placeholder="Password" maxlength="255" required><br>
        <button name="login">Login</button>
    </form>

    <p><a href="create_user.php">Create a new account</a></p>
</div>
</body>
</html>
