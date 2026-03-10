<?php
require 'database.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $age   = (int)$_POST['age'];
    $grade = mysqli_real_escape_string($conn, $_POST['grade']);

    $sql = "INSERT INTO `students` (name, email, age, grade) VALUES ('$name', '$email', $age, '$grade')";
    if (mysqli_query($conn, $sql)) {
        $message = 'Student added successfully.';
    } else {
        $message = 'Error: ' . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student</title>
</head>
<body>
    <h1>Add Student</h1>
    <?php if ($message): ?><p><?php echo $message; ?></p><?php endif; ?>
    <form method="post">
        <label>Name: <input type="text" name="name" required></label><br>
        <label>Email: <input type="email" name="email" required></label><br>
        <label>Age: <input type="number" name="age" required></label><br>
        <label>Grade: <input type="text" name="grade" required></label><br>
        <button type="submit">Add</button>
    </form>
    <p><a href="read.php">Back to list</a></p>
</body>
</html>