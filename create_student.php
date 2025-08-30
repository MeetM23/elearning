<?php
// This script creates a student account for testing
// WARNING: Remove this file after testing in production

require_once 'includes/db_connect.php';

// Check if student already exists
$check_query = "SELECT id FROM users WHERE email = 'student@test.com'";
$result = $conn->query($check_query);

if ($result->num_rows > 0) {
    echo "Student account already exists!<br>";
    echo "Email: student@test.com<br>";
    echo "Password: password123<br>";
    echo "<a href='login.php'>Go to Login</a>";
    exit;
}

// Create student account
$name = 'Test Student';
$email = 'student@test.com';
$password = 'password123';
$role = 'student';

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert student
$insert_query = "INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())";
$stmt = $conn->prepare($insert_query);
$stmt->bind_param("ssss", $name, $email, $hashed_password, $role);

if ($stmt->execute()) {
    echo "<h2>Student Account Created Successfully!</h2>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Password:</strong> $password</p>";
    echo "<p><strong>Role:</strong> $role</p>";
    echo "<hr>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
    echo "<p><a href='student_dashboard.php'>Go to Student Dashboard</a></p>";
} else {
    echo "Error creating student account: " . $conn->error;
}
?>
