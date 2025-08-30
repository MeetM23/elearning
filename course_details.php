<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid course ID.');
}
$course_id = intval($_GET['id']);

// Fetch course details
$stmt = $conn->prepare("SELECT c.*, u.name as instructor_name 
                        FROM courses c 
                        JOIN users u ON c.instructor_id = u.id 
                        WHERE c.id = ? AND c.status = 'approved'");
$stmt->bind_param("i", $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    die('Course not found or not approved.');
}

// Check if student is already enrolled
$is_enrolled = false;
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'student') {
    $student_id = $_SESSION['user_id'];
    $check = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
    $check->bind_param("ii", $student_id, $course_id);
    $check->execute();
    $is_enrolled = $check->get_result()->num_rows > 0;
}

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll'])) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
        header('Location: login.php');
        exit;
    }
    if (!$is_enrolled) {
        if ($course['price'] == 0) {
            // Free course - enroll directly
            $enroll = $conn->prepare("INSERT INTO enrollments (student_id, course_id, enrolled_at, progress) VALUES (?, ?, NOW(), 0)");
            $enroll->bind_param("ii", $student_id, $course_id);
            $enroll->execute();
            $is_enrolled = true;
            $msg = "Enrolled successfully! You can now start learning.";
            // Redirect to course view after 2 seconds
            header("refresh:2;url=student_course_view.php?id=" . $course_id);
        } else {
            // Paid course - redirect to payment
            header("Location: payment.php?course_id=" . $course_id);
            exit;
        }
    } else {
        $msg = "You are already enrolled in this course.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($course['title']); ?> - Course Details</title>
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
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
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'student'): ?>
                    <span class="navbar-text me-3">
                        <i class="fas fa-user-graduate"></i> <?php echo $_SESSION['name']; ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <a href="courses.php" class="btn btn-link mb-3">&larr; Back to Courses</a>
        <div class="row">
            <div class="col-md-5">
                <img src="<?php echo $course['thumbnail'] ?: 'assets/images/default-course.jpg'; ?>" class="img-fluid rounded mb-3" style="width:100%;object-fit:cover;">
            </div>
            <div class="col-md-7">
                <h2><?php echo htmlspecialchars($course['title']); ?></h2>
                <p class="text-muted">By <?php echo htmlspecialchars($course['instructor_name']); ?></p>
                <p><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                <h4 class="text-primary">$<?php echo $course['price']; ?></h4>
                <?php if (isset($msg)): ?>
                    <div class="alert alert-info"><?php echo $msg; ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'student'): ?>
                    <?php if ($is_enrolled): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> You're enrolled in this course!
                        </div>
                        <a href="student_course_view.php?id=<?php echo $course_id; ?>" class="btn btn-success">
                            <i class="fas fa-play"></i> Go to Course
                        </a>
                    <?php else: ?>
                        <form method="post">
                            <?php if ($course['price'] == 0): ?>
                                <button type="submit" name="enroll" class="btn btn-success btn-lg">
                                    <i class="fas fa-graduation-cap"></i> Enroll Now (Free)
                                </button>
                            <?php else: ?>
                                <button type="submit" name="enroll" class="btn btn-primary btn-lg">
                                    <i class="fas fa-credit-card"></i> Enroll (Go to Payment)
                                </button>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-lg">Login to Enroll</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>