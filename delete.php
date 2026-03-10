<?php
require 'database.php';
if (!isset($_GET['id'])) {
    header('Location: read.php');
    exit;
}
$id = (int)$_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = "DELETE FROM `students` WHERE id=$id";
    if (mysqli_query($conn, $sql)) {
        header('Location: read.php');
        exit;
    } else {
        $error = mysqli_error($conn);
    }
}
$result = mysqli_query($conn, "SELECT * FROM `students` WHERE id=$id");
if (!$row = mysqli_fetch_assoc($result)) {
    die('Student not found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Student</title>
</head>
<body>
    <h1>Delete Student</h1>
    <?php if (!empty($error)): ?><p><?php echo $error; ?></p><?php endif; ?>
    <p>Are you sure you want to delete <strong><?php echo htmlspecialchars($row['name']); ?></strong>?</p>
    <form method="post">
        <button type="submit">Yes, delete</button>
        <a href="read.php">Cancel</a>
    </form>
</body>
</html>