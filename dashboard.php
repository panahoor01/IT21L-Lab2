<?php
require_once("auth_helper.php");
require_once("db.php");
require_login();    // Access control — redirects to login.php if not authenticated
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Welcome, <?php echo h($_SESSION['user']); ?></h2>

    <nav>
        <a href="add_student.php">+ Add Student</a> |
        <a href="logout.php">Logout</a>
    </nav>

    <h3>Student List</h3>

    <?php
    // Prepared statement for the SELECT — no user input here, but
    // using get_result keeps the pattern consistent and safe.
    $stmt   = mysqli_prepare($conn, "
        SELECT s.id, s.student_id, s.fullname, s.email, c.name AS course, c.description AS course_description
        FROM students s
        JOIN courses c ON s.course_id = c.id
        ORDER BY s.fullname ASC
    ");
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    ?>

    <table border="1">
        <tr>
            <th>ID</th>
            <th>Student ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Course</th>
            <th>Description</th>
            <th>Action</th>
        </tr>

        <?php if (mysqli_num_rows($result) === 0): ?>
            <tr><td colspan="7">No students found.</td></tr>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo h((string)$row['id']); ?></td>
                <td><?php echo h($row['student_id']); ?></td>
                <td><?php echo h($row['fullname']); ?></td>
                <td><?php echo h($row['email']); ?></td>
                <td><?php echo h($row['course']); ?></td>
                <td><?php echo h($row['course_description']); ?></td>
                <td>
                    <!-- CSRF token added to delete link via POST form instead of raw GET -->
                    <form method="POST" action="delete_student.php"
                          onsubmit="return confirm('Delete this student?');">
                        <input type="hidden" name="id"    value="<?php echo h((string)$row['id']); ?>">
                        <input type="hidden" name="token" value="<?php echo h($_SESSION['csrf_token'] ?? ''); ?>">
                        <button type="submit">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        <?php mysqli_stmt_close($stmt); ?>
    </table>
</div>

</body>
</html>
