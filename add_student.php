<?php
require_once("auth_helper.php");
require_once("db.php");
require_login();

// ── CSRF Token Generation ─────────────────────────────────────────────────────
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error   = "";
$success = "";

if (isset($_POST['add'])) {

    // ── CSRF Validation ───────────────────────────────────────────
    if (!hash_equals($_SESSION['csrf_token'], $_POST['token'] ?? '')) {
        die("Invalid CSRF token.");
    }

    // ── Input Validation ──────────────────────────────────────────
    $student_id = sanitize_input($_POST['student_id'] ?? '');
    $fullname   = sanitize_input($_POST['fullname']   ?? '');
    $email      = sanitize_input($_POST['email']      ?? '');
    $course_id  = (int) ($_POST['course_id']          ?? 0);   // Normalized: FK to courses table

    if (empty($student_id) || empty($fullname) || empty($email) || $course_id <= 0) {
        $error = "All fields are required.";
    } elseif (!preg_match('/^[A-Z0-9\-]{3,20}$/i', $student_id)) {
        $error = "Student ID must be 3–20 alphanumeric characters.";
    } elseif (strlen($fullname) < 2 || strlen($fullname) > 100) {
        $error = "Full name must be between 2 and 100 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {

        // ── Check for duplicate Student ID ────────────────────────
        $chk = mysqli_prepare($conn, "SELECT id FROM students WHERE student_id = ?");
        mysqli_stmt_bind_param($chk, "s", $student_id);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);

        if (mysqli_stmt_num_rows($chk) > 0) {
            $error = "A student with that Student ID already exists.";
        } else {
            // ── Insert with Prepared Statement ────────────────────
            // course_id is a foreign key to the normalized `courses` table
            $stmt = mysqli_prepare($conn,
                "INSERT INTO students (student_id, fullname, email, course_id) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "sssi", $student_id, $fullname, $email, $course_id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Failed to add student. Please try again.";
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($chk);
    }
}

// ── Fetch courses for dropdown (normalized table) ─────────────────────────────
$courses_stmt = mysqli_prepare($conn, "SELECT id, name FROM courses ORDER BY name ASC");
mysqli_stmt_execute($courses_stmt);
$courses_result = mysqli_stmt_get_result($courses_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Student</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Add Student</h2>

    <?php if ($error): ?>
        <p class="error"><?php echo h($error); ?></p>
    <?php endif; ?>

    <form method="POST">
        <!-- CSRF Token -->
        <input type="hidden" name="token" value="<?php echo h($_SESSION['csrf_token']); ?>">

        <label>Student ID:
            <input type="text" name="student_id" maxlength="20"
                   value="<?php echo isset($_POST['student_id']) ? h($_POST['student_id']) : ''; ?>" required>
        </label><br>

        <label>Full Name:
            <input type="text" name="fullname" maxlength="100"
                   value="<?php echo isset($_POST['fullname']) ? h($_POST['fullname']) : ''; ?>" required>
        </label><br>

        <label>Email:
            <input type="email" name="email" maxlength="255"
                   value="<?php echo isset($_POST['email']) ? h($_POST['email']) : ''; ?>" required>
        </label><br>

        <label>Course:
            <select name="course_id" required>
                <option value="">-- Select Course --</option>
                <?php while ($course = mysqli_fetch_assoc($courses_result)): ?>
                    <option value="<?php echo h((string)$course['id']); ?>"
                        <?php echo (isset($_POST['course_id']) && $_POST['course_id'] == $course['id']) ? 'selected' : ''; ?>>
                        <?php echo h($course['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label><br>

        <button name="add">Add Student</button>
    </form>

    <?php mysqli_stmt_close($courses_stmt); ?>
    <p><a href="dashboard.php">← Back to Dashboard</a></p>
</div>
</body>
</html>
