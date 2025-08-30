<?php
// This script creates an instructor account for testing
// WARNING: Remove this file after testing in production

require_once 'includes/db_connect.php';

// Check if instructor already exists
$check_query = "SELECT id FROM users WHERE email = 'instructor@test.com'";
$result = $conn->query($check_query);

if ($result->num_rows > 0) {
    echo "Instructor account already exists!<br>";
    echo "Email: instructor@test.com<br>";
    echo "Password: password123<br>";
    echo "<a href='login.php'>Go to Login</a>";
    exit;
}

// Create instructor account
$name = 'Test Instructor';
$email = 'instructor@test.com';
$password = 'password123';
$role = 'instructor';

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert instructor
$insert_query = "INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())";
$stmt = $conn->prepare($insert_query);
$stmt->bind_param("ssss", $name, $email, $hashed_password, $role);

if ($stmt->execute()) {
    echo "<h2>Instructor Account Created Successfully!</h2>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Password:</strong> $password</p>";
    echo "<p><strong>Role:</strong> $role</p>";
    echo "<hr>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
    echo "<p><a href='instructor_dashboard.php'>Go to Instructor Dashboard</a></p>";
} else {
    echo "Error creating instructor account: " . $conn->error;
}
?>
