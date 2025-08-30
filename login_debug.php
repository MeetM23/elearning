<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $result = login_user($email, $password);
        
        if ($result['success']) {
            $success = $result['message'];
            
            // Debug information
            echo "<h2>DEBUG INFO:</h2>";
            echo "<p>Session role: " . $_SESSION['role'] . "</p>";
            echo "<p>Redirecting to: ";
            
            // Redirect based on role
            if ($_SESSION['role'] === 'admin') {
                echo "admin_dashboard.php</p>";
                echo "<p>About to redirect...</p>";
                // Add a small delay to see the debug info
                sleep(1);
                redirect('admin_dashboard.php');
            } elseif ($_SESSION['role'] === 'instructor') {
                echo "instructor_dashboard.php</p>";
                redirect('instructor_dashboard.php');
            } else {
                echo "student_dashboard.php</p>";
                redirect('student_dashboard.php');
            }
        } else {
            $error = $result['message'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Debug - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-graduation-cap fa-3x text-primary"></i>
                            <h2 class="mt-3">Login Debug</h2>
                            <p class="text-muted">Debug version to see redirect issues</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-sign-in-alt"></i> Sign In (Debug)
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <p class="mb-0">Debug Info:</p>
                            <p class="mb-0">Current URL: <?php echo $_SERVER['REQUEST_URI']; ?></p>
                            <p class="mb-0">Session ID: <?php echo session_id(); ?></p>
                            <p class="mb-0">Session Role: <?php echo isset($_SESSION['role']) ? $_SESSION['role'] : 'Not Set'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
