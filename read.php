<?php
require 'database.php';
$result = mysqli_query($conn, "SELECT * FROM `students`");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students List</title>
</head>
<body>
    <h1>Students</h1>
    <p><a href="insert.php">Add New</a></p>
    <?php if (mysqli_num_rows($result) > 0): ?>
        <table border="1" cellpadding="5" cellspacing="0">
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Age</th><th>Grade</th><th>Actions</th></tr>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo $row['age']; ?></td>
                    <td><?php echo htmlspecialchars($row['grade']); ?></td>
                    <td>
                        <a href="update.php?id=<?php echo $row['id']; ?>">Edit</a> |
                        <a href="delete.php?id=<?php echo $row['id']; ?>">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No students found.</p>
    <?php endif; ?>
    <p><a href="index.php">Main Menu</a></p>
</body>
</html>