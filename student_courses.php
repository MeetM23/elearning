<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require student role
require_role('student');

$user_id = $_SESSION['user_id'];

// Get enrolled courses
$enrolled_courses_query = "SELECT c.*, u.name as instructor_name, cat.name as category_name,
                          e.progress, e.enrolled_at, e.completed_at,
                          (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as lesson_count
                          FROM enrollments e
                          JOIN courses c ON e.course_id = c.id
                          JOIN users u ON c.instructor_id = u.id
                          JOIN categories cat ON c.category_id = cat.id
                          WHERE e.student_id = ? AND c.status = 'approved'
                          ORDER BY e.enrolled_at DESC";
$stmt = $conn->prepare($enrolled_courses_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$enrolled_courses = $stmt->get_result();

// Get learning statistics
$total_courses = $enrolled_courses->num_rows;
$completed_courses = 0;
$total_progress = 0;

if ($enrolled_courses->num_rows > 0) {
    $enrolled_courses->data_seek(0);
    while ($course = $enrolled_courses->fetch_assoc()) {
        if ($course['completed_at']) {
            $completed_courses++;
        }
        $total_progress += $course['progress'];
    }
    $enrolled_courses->data_seek(0);
}

$average_progress = $total_courses > 0 ? round($total_progress / $total_courses, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Enrolled Courses - E-Learning Platform</title>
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
                <a class="nav-link active" href="student_courses.php">My Courses</a>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>My Enrolled Courses</h1>
            <a href="courses.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Browse More Courses
            </a>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $total_courses; ?></h4>
                                <p class="card-text">Enrolled Courses</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-book fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $completed_courses; ?></h4>
                                <p class="card-text">Completed</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-check-circle fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $average_progress; ?>%</h4>
                                <p class="card-text">Avg Progress</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-chart-line fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="card-title"><?php echo $total_courses - $completed_courses; ?></h4>
                                <p class="card-text">In Progress</p>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-clock fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($enrolled_courses->num_rows > 0): ?>
            <div class="row">
                <?php while ($course = $enrolled_courses->fetch_assoc()): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            <?php if ($course['thumbnail']): ?>
                                <img src="<?php echo htmlspecialchars($course['thumbnail']); ?>" 
                                     class="card-img-top" style="height: 200px; object-fit: cover;" 
                                     alt="Course thumbnail">
                            <?php else: ?>
                                <div class="bg-secondary card-img-top d-flex align-items-center justify-content-center" 
                                     style="height: 200px;">
                                    <i class="fas fa-book fa-3x text-white"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body">
                                <div class="mb-2">
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($course['category_name']); ?></span>
                                </div>
                                
                                <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                                <p class="card-text text-muted small">
                                    By <?php echo htmlspecialchars($course['instructor_name']); ?>
                                </p>
                                
                                <p class="card-text">
                                    <?php echo htmlspecialchars(substr($course['description'], 0, 100)) . (strlen($course['description']) > 100 ? '...' : ''); ?>
                                </p>
                                
                                <!-- Progress Section -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <small class="text-muted">Progress</small>
                                        <small class="text-muted"><?php echo $course['progress']; ?>%</small>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <?php 
                                        $progress_class = 'bg-secondary';
                                        if ($course['progress'] >= 80) $progress_class = 'bg-success';
                                        elseif ($course['progress'] >= 50) $progress_class = 'bg-warning';
                                        elseif ($course['progress'] > 0) $progress_class = 'bg-info';
                                        ?>
                                        <div class="progress-bar <?php echo $progress_class; ?>" 
                                             style="width: <?php echo $course['progress']; ?>%"></div>
                                    </div>
                                </div>
                                
                                <!-- Course Info -->
                                <div class="row text-center mb-3">
                                    <div class="col-6">
                                        <small class="text-muted d-block">Lessons</small>
                                        <strong><?php echo $course['lesson_count']; ?></strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block">Enrolled</small>
                                        <strong><?php echo date('M j', strtotime($course['enrolled_at'])); ?></strong>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-footer bg-transparent">
                                <div class="d-grid">
                                    <a href="student_course_view.php?id=<?php echo $course['id']; ?>" 
                                       class="btn btn-primary">
                                        <i class="fas fa-play"></i> Continue Learning
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-book fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">You haven't enrolled in any course yet</h4>
                    <p class="text-muted">Start your learning journey by browsing our available courses</p>
                    <a href="courses.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-search"></i> Browse Courses
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
