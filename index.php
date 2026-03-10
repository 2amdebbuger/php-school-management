<?php
// Start secure session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'database.php';

// Initialize variables
$message = '';
$messageType = 'info';
$action = isset($_GET['action']) ? filter_var($_GET['action'], FILTER_SANITIZE_STRING) : 'list';

// CSRF Token management
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate CSRF token for POST requests
function validateCSRFToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            die('Security validation failed. Please try again.');
        }
    }
}

// Input validation functions
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validateAge($age) {
    return filter_var($age, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1, "max_range" => 150)));
}

// Handle Insert with Prepared Statements
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    validateCSRFToken();
    
    // Sanitize and validate inputs
    $name  = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $age   = validateAge($_POST['age'] ?? 0);
    $grade = sanitizeInput($_POST['grade'] ?? '');
    
    // Validation
    $errors = [];
    if (empty($name) || strlen($name) > 100) {
        $errors[] = "Name must be between 1 and 100 characters.";
    }
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (!$age) {
        $errors[] = "Age must be a number between 1 and 150.";
    }
    if (empty($grade) || strlen($grade) > 10) {
        $errors[] = "Grade must be between 1 and 10 characters.";
    }
    
    if (empty($errors)) {
        // Use prepared statement
        $stmt = $conn->prepare("INSERT INTO `students` (name, email, age, grade) VALUES (?, ?, ?, ?)");
        if ($stmt === false) {
            $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars(handleDatabaseError($conn->error)) . '</div>';
            $messageType = 'error';
        } else {
            $stmt->bind_param("ssis", $name, $email, $age, $grade);
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Student added successfully.</div>';
                $messageType = 'success';
                $action = 'list';
            } else {
                $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars(handleDatabaseError($stmt->error)) . '</div>';
                $messageType = 'error';
            }
            $stmt->close();
        }
    } else {
        $message = '<div class="alert alert-danger"><ul style="margin: 0; padding-left: 20px;">';
        foreach ($errors as $error) {
            $message .= '<li>' . htmlspecialchars($error) . '</li>';
        }
        $message .= '</ul></div>';
        $messageType = 'error';
    }
}

// Handle Update with Prepared Statements
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
    validateCSRFToken();
    
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    $name  = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $age   = validateAge($_POST['age'] ?? 0);
    $grade = sanitizeInput($_POST['grade'] ?? '');
    
    // Validation
    $errors = [];
    if (!$id) {
        $errors[] = "Invalid student ID.";
    }
    if (empty($name) || strlen($name) > 100) {
        $errors[] = "Name must be between 1 and 100 characters.";
    }
    if (!validateEmail($email)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (!$age) {
        $errors[] = "Age must be a number between 1 and 150.";
    }
    if (empty($grade) || strlen($grade) > 10) {
        $errors[] = "Grade must be between 1 and 10 characters.";
    }
    
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE `students` SET name=?, email=?, age=?, grade=? WHERE id=?");
        if ($stmt === false) {
            $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars(handleDatabaseError($conn->error)) . '</div>';
            $messageType = 'error';
        } else {
            $stmt->bind_param("ssisi", $name, $email, $age, $grade, $id);
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Record updated successfully.</div>';
                $messageType = 'success';
                $action = 'list';
            } else {
                $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars(handleDatabaseError($stmt->error)) . '</div>';
                $messageType = 'error';
            }
            $stmt->close();
        }
    } else {
        $message = '<div class="alert alert-danger"><ul style="margin: 0; padding-left: 20px;">';
        foreach ($errors as $error) {
            $message .= '<li>' . htmlspecialchars($error) . '</li>';
        }
        $message .= '</ul></div>';
        $messageType = 'error';
    }
}

// Handle Delete with Prepared Statements
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    validateCSRFToken();
    
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    
    if (!$id) {
        $message = '<div class="alert alert-danger">Invalid student ID.</div>';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM `students` WHERE id=?");
        if ($stmt === false) {
            $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars(handleDatabaseError($conn->error)) . '</div>';
            $messageType = 'error';
        } else {
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> Student deleted successfully.</div>';
                $messageType = 'success';
                $action = 'list';
            } else {
                $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars(handleDatabaseError($stmt->error)) . '</div>';
                $messageType = 'error';
            }
            $stmt->close();
        }
    }
}

// Get student for editing with Prepared Statements
$edit_student = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $conn->prepare("SELECT id, name, email, age, grade FROM `students` WHERE id=?");
        if ($stmt !== false) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $edit_student = $result->fetch_assoc();
            $stmt->close();
        }
    }
}

// Get all students with Prepared Statements
$stmt = $conn->prepare("SELECT id, name, email, age, grade FROM `students` ORDER BY id DESC");
$result = null;
if ($stmt !== false) {
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student CRUD System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 40px 20px;
        }
        .container-wrapper {
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #667eea;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .header p {
            color: #6c757d;
            margin: 0;
        }
        .main-content {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        .btn-add {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            margin-bottom: 30px;
        }
        .btn-add:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        .modal-form {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 40px;
            display: none;
            border-left: 5px solid #667eea;
        }
        .modal-form.show {
            display: block;
        }
        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .form-control {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .form-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .table {
            margin-top: 30px;
        }
        .table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .table thead th {
            border: none;
            padding: 15px;
            font-weight: 600;
            border-radius: 8px 8px 0 0;
        }
        .table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid #e0e0e0;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .table td {
            padding: 15px;
            vertical-align: middle;
        }
        .btn-sm {
            border-radius: 6px;
            padding: 6px 12px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-edit {
            background-color: #0dcaf0;
            border: none;
            color: white;
        }
        .btn-edit:hover {
            background-color: #0aa2c0;
            transform: translateY(-2px);
        }
        .btn-delete {
            background-color: #dc3545;
            border: none;
            color: white;
        }
        .btn-delete:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }
        .btn-form {
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        .btn-submit:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        .btn-cancel {
            background-color: #6c757d;
            border: none;
            color: white;
        }
        .btn-cancel:hover {
            background-color: #5a6268;
        }
        .alert {
            border-radius: 10px;
            border: none;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .alert-success {
            background-color: #d1f2eb;
            color: #0f5132;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #842029;
        }
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        .no-data i {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        h2 {
            color: #333;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-title i, .list-title i {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container-wrapper">
        <div class="header">
            <h1><i class="bi bi-mortarboard"></i> Student Management System</h1>
            <p>Manage student records efficiently</p>
        </div>
    
    <div class="main-content">
        <?php echo $message; ?>

        <?php if ($action === 'list'): ?>
            <button class="btn btn-add" onclick="toggleAddForm()">
                <i class="bi bi-plus-lg"></i> Add New Student
            </button>
            
            <div id="addForm" class="modal-form">
                <h2 class="form-title"><i class="bi bi-person-plus"></i> Add New Student</h2>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" id="name" name="name" class="form-control" placeholder="Enter student name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Enter student email" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="age" class="form-label">Age</label>
                            <input type="number" id="age" name="age" class="form-control" placeholder="Enter age" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="grade" class="form-label">Grade</label>
                            <input type="text" id="grade" name="grade" class="form-control" placeholder="Enter grade" required>
                        </div>
                    </div>
                    <div class="form-buttons">
                        <button type="submit" name="add_student" class="btn btn-form btn-submit">
                            <i class="bi bi-check-lg"></i> Add Student
                        </button>
                        <button type="button" class="btn btn-form btn-cancel" onclick="toggleAddForm()">
                            <i class="bi bi-x-lg"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>

            <h2 class="list-title"><i class="bi bi-list-ul"></i> Student Records</h2>
            <?php if ($result && $result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><i class="bi bi-hash"></i> ID</th>
                                <th><i class="bi bi-person"></i> Name</th>
                                <th><i class="bi bi-envelope"></i> Email</th>
                                <th><i class="bi bi-calendar-event"></i> Age</th>
                                <th><i class="bi bi-bookmark"></i> Grade</th>
                                <th><i class="bi bi-gear"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars((string)$row['id']); ?></span></td>
                                    <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo htmlspecialchars((string)$row['age']); ?></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($row['grade']); ?></span></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo htmlspecialchars((string)$row['id']); ?>" class="btn btn-sm btn-edit">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this student?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$row['id']); ?>">
                                            <button type="submit" name="delete_student" class="btn btn-sm btn-delete">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <i class="bi bi-inbox"></i>
                    <p>No students found. Add one to get started!</p>
                </div>
            <?php endif; ?>

        <?php elseif ($action === 'edit' && $edit_student): ?>
            <h2 class="form-title"><i class="bi bi-pencil-square"></i> Edit Student</h2>
            <form method="post" class="modal-form show">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$edit_student['id']); ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="edit_name" class="form-label">Name</label>
                        <input type="text" id="edit_name" name="name" class="form-control" value="<?php echo htmlspecialchars($edit_student['name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="edit_email" class="form-label">Email</label>
                        <input type="email" id="edit_email" name="email" class="form-control" value="<?php echo htmlspecialchars($edit_student['email']); ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="edit_age" class="form-label">Age</label>
                        <input type="number" id="edit_age" name="age" class="form-control" value="<?php echo htmlspecialchars((string)$edit_student['age']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="edit_grade" class="form-label">Grade</label>
                        <input type="text" id="edit_grade" name="grade" class="form-control" value="<?php echo htmlspecialchars($edit_student['grade']); ?>" required>
                    </div>
                </div>
                <div class="form-buttons">
                    <button type="submit" name="update_student" class="btn btn-form btn-submit">
                        <i class="bi bi-check-lg"></i> Update Student
                    </button>
                    <a href="?action=list" class="btn btn-form btn-cancel" style="text-decoration: none;">
                        <i class="bi bi-arrow-left"></i> Back
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>
    </div>

    <script>
        function toggleAddForm() {
            const form = document.getElementById('addForm');
            form.classList.toggle('show');
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
