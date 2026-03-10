<?php
require 'database.php';
$message = '';
if (!isset($_GET['id'])) {
    header('Location: read.php');
    exit;
}
$id = (int)$_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $age   = (int)$_POST['age'];
    $grade = mysqli_real_escape_string($conn, $_POST['grade']);
    $sql = "UPDATE `students` SET name='$name', email='$email', age=$age, grade='$grade' WHERE id=$id";
    if (mysqli_query($conn, $sql)) {
        $message = 'Record updated.';
    } else {
        $message = 'Error: ' . mysqli_error($conn);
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
    <title>Edit Student</title>
</head>
<body>
    <h1>Edit Student</h1>
    <?php if ($message): ?><p><?php echo $message; ?></p><?php endif; ?>
    <form method="post">
        <label>Name: <input type="text" name="name" value="<?php echo htmlspecialchars($row['name']); ?>" required></label><br>
        <label>Email: <input type="email" name="email" value="<?php echo htmlspecialchars($row['email']); ?>" required></label><br>
        <label>Age: <input type="number" name="age" value="<?php echo $row['age']; ?>" required></label><br>
        <label>Grade: <input type="text" name="grade" value="<?php echo htmlspecialchars($row['grade']); ?>" required></label><br>
        <button type="submit">Update</button>
    </form>
    <p><a href="read.php">Back to list</a></p>
</body>
</html>