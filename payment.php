<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require student role
require_role('student');

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if (!$course_id) {
    redirect('courses.php');
}

// Get course details
$course_query = "SELECT c.*, u.name as instructor_name, cat.name as category_name
                 FROM courses c
                 JOIN users u ON c.instructor_id = u.id
                 JOIN categories cat ON c.category_id = cat.id
                 WHERE c.id = ? AND c.status = 'approved'";
$stmt = $conn->prepare($course_query);
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    redirect('courses.php');
}

// Check if already enrolled
$enrollment_check = "SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?";
$stmt = $conn->prepare($enrollment_check);
$stmt->bind_param("ii", $user_id, $course_id);
$stmt->execute();
$already_enrolled = $stmt->get_result()->num_rows > 0;

if ($already_enrolled) {
    redirect('student_course_view.php?id=' . $course_id);
}

// Ensure payments table exists (for demo record keeping)
$conn->query("CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  course_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status VARCHAR(20) NOT NULL,
  paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(student_id), INDEX(course_id)
)");

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    // Create enrollment
    $enroll_query = "INSERT INTO enrollments (student_id, course_id, enrolled_at, progress) VALUES (?, ?, NOW(), 0)";
    $stmt = $conn->prepare($enroll_query);
    $stmt->bind_param("ii", $user_id, $course_id);
    
    if ($stmt->execute()) {
        // Optional: Create payment record
        $payment_query = "INSERT INTO payments (student_id, course_id, amount, status, paid_at) VALUES (?, ?, ?, 'completed', NOW())";
        $stmt = $conn->prepare($payment_query);
        $stmt->bind_param("iid", $user_id, $course_id, $course['price']);
        $stmt->execute();
        
        // Redirect to course view with success message
        header("Location: student_course_view.php?id=" . $course_id . "&enrolled=1");
        exit;
    } else {
        $error = "Failed to create enrollment. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-graduation-cap"></i> E-Learning Platform
            </a>
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="student_dashboard.php">Dashboard</a>
                <a class="nav-link" href="courses.php">Browse Courses</a>
                <a class="nav-link" href="student_courses.php">My Courses</a>
            </div>
            <div class="navbar-nav">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-graduate"></i> <?php echo $_SESSION['name']; ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-credit-card"></i> Complete Your Enrollment
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Course Summary -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <?php if ($course['thumbnail']): ?>
                                    <img src="<?php echo htmlspecialchars($course['thumbnail']); ?>" 
                                         alt="Course thumbnail" class="img-fluid rounded">
                                <?php else: ?>
                                    <div class="bg-secondary rounded d-flex align-items-center justify-content-center" 
                                         style="height: 200px;">
                                        <i class="fas fa-book fa-3x text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <h5><?php echo htmlspecialchars($course['title']); ?></h5>
                                <p class="text-muted mb-2">By <?php echo htmlspecialchars($course['instructor_name']); ?></p>
                                <p class="text-muted mb-2">Category: <?php echo htmlspecialchars($course['category_name']); ?></p>
                                <h4 class="text-primary">$<?php echo number_format($course['price'], 2); ?></h4>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="text-center mb-4">
                            <h6>Payment Method</h6>
                            <p class="text-muted">Scan the QR code below to complete payment</p>
                            
                            <!-- Dummy QR Code -->
                            <div class="border rounded p-4 mb-3" style="display: inline-block;">
                                <div class="bg-dark text-white p-3 rounded" style="width: 200px; height: 200px; display: flex; align-items: center; justify-content: center;">
                                    <div class="text-center">
                                        <i class="fas fa-qrcode fa-4x mb-2"></i>
                                        <div>Scan to Pay</div>
                                        <small>$<?php echo number_format($course['price'], 2); ?></small>
                                    </div>
                                </div>
                            </div>
                            
                            <p class="text-muted small">
                                <i class="fas fa-info-circle"></i> 
                                This is a demo payment system. In a real application, this would integrate with a payment gateway.
                            </p>
                        </div>

                        <!-- Payment Confirmation -->
                        <div class="text-center">
                            <form method="POST">
                                <button type="submit" name="confirm_payment" class="btn btn-success btn-lg">
                                    <i class="fas fa-check-circle"></i> I Have Paid
                                </button>
                            </form>
                            
                            <div class="mt-3">
                                <a href="course_details.php?id=<?php echo $course_id; ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Course
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
