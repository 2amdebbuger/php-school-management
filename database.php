<?php
// Database connection string with security
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'school';

// Enable error reporting but don't display errors to users
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $user, $pass, $db);
    
    // Set charset to utf8mb4 to prevent encoding issues
    mysqli_set_charset($conn, "utf8mb4");
    
    // Create table if it doesn't exist
    $sql = "CREATE TABLE IF NOT EXISTS `students` (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE,
        age INT,
        grade VARCHAR(10)
    ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    
    mysqli_query($conn, $sql);
} catch (mysqli_sql_exception $e) {
    // Log error but don't expose to user
    error_log("Database connection error: " . $e->getMessage());
    die("Database connection failed. Please contact the administrator.");
}

// Function for secure error handling
function handleDatabaseError($error) {
    error_log("Database error: " . $error);
    return "An error occurred. Please try again.";
}
?>
