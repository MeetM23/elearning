<?php
session_start();
require_once 'includes/db_connect.php';

echo "<h1>Redirect Test</h1>";
echo "<p>Testing redirect function...</p>";

// Test the redirect function
if (isset($_GET['test'])) {
    echo "<p>Redirecting to admin_dashboard.php...</p>";
    redirect('admin_dashboard.php');
} else {
    echo "<p><a href='?test=1'>Click here to test redirect to admin_dashboard.php</a></p>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
}
?> 