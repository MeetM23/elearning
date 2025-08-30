<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Require student role
require_role('student');

$user_id = $_SESSION['user_id'];

// Get student's enrolled courses
$enrolled_courses_query = "SELECT c.*, u.name as instructor_name, e.progress, e.enrolled_at,
                          (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
                          (SELECT COUNT(*) FROM course_progress cp 
                           JOIN lessons l ON cp.lesson_id = l.id 
                           WHERE cp.course_id = c.id AND cp.student_id = ? AND cp.completed = 1) as completed_lessons
                          FROM enrollments e
                          JOIN courses c ON e.course_id = c.id
                          JOIN users u ON c.instructor_id = u.id
                          WHERE e.student_id = ?
                          ORDER BY e.enrolled_at DESC";
$stmt = $conn->prepare($enrolled_courses_query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$enrolled_courses = $stmt->get_result();

// Get recent activity
$recent_activity_query = "SELECT cp.*, l.title as lesson_title, c.title as course_title
                          FROM course_progress cp
                          JOIN lessons l ON cp.lesson_id = l.id
                          JOIN courses c ON cp.course_id = c.id
                          WHERE cp.student_id = ?
                          ORDER BY cp.last_watched_at DESC
                          LIMIT 5";
$stmt = $conn->prepare($recent_activity_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_activity = $stmt->get_result();

// Get statistics
$stats_query = "SELECT 
                COUNT(DISTINCT e.course_id) as total_courses,
                AVG(e.progress) as avg_progress,
                COUNT(DISTINCT cp.lesson_id) as completed_lessons,
                (SELECT COUNT(*) FROM certificates WHERE student_id = ?) as certificates_earned
                FROM enrollments e
                LEFT JOIN course_progress cp ON e.course_id = cp.course_id AND e.student_id = cp.student_id AND cp.completed = 1
                WHERE e.student_id = ?";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-graduation-cap"></i> E-Learning Platform
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../courses.php">Courses</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="enrolled_courses.php">My Courses</a></li>
                            <li><a class="dropdown-item" href="certificates.php">Certificates</a></li>
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="h3">Welcome back, <?php echo $_SESSION['name']; ?>!</h1>
                <p class="text-muted">Continue your learning journey</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon primary">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['total_courses']; ?></h3>
                    <p class="text-muted mb-0">Enrolled Courses</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon success">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 class="h4"><?php echo round($stats['avg_progress'], 1); ?>%</h3>
                    <p class="text-muted mb-0">Average Progress</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon warning">
                        <i class="fas fa-play-circle"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['completed_lessons']; ?></h3>
                    <p class="text-muted mb-0">Lessons Completed</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon info">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['certificates_earned']; ?></h3>
                    <p class="text-muted mb-0">Certificates Earned</p>
                </div>
            </div>
        </div>

        <!-- Enrolled Courses -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">My Enrolled Courses</h5>
                        <a href="enrolled_courses.php" class="btn btn-outline-primary btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if ($enrolled_courses->num_rows > 0): ?>
                            <div class="row">
                                <?php while ($course = $enrolled_courses->fetch_assoc()): ?>
                                    <div class="col-lg-6 mb-3">
                                        <div class="card h-100">
                                            <div class="row g-0">
                                                <div class="col-md-4">
                                                    <img src="<?php echo $course['thumbnail'] ?: '../assets/images/default-course.jpg'; ?>" 
                                                         class="img-fluid rounded-start h-100" style="object-fit: cover;"
                                                         alt="<?php echo $course['title']; ?>">
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="card-body">
                                                        <h6 class="card-title"><?php echo $course['title']; ?></h6>
                                                        <p class="card-text text-muted small">
                                                            <i class="fas fa-user"></i> <?php echo $course['instructor_name']; ?>
                                                        </p>
                                                        <div class="progress mb-2" style="height: 8px;">
                                                            <div class="progress-bar" style="width: <?php echo $course['progress']; ?>%"></div>
                                                        </div>
                                                        <p class="card-text small text-muted">
                                                            <?php echo $course['completed_lessons']; ?> of <?php echo $course['total_lessons']; ?> lessons completed
                                                        </p>
                                                        <a href="../course_details.php?id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-primary btn-sm">Continue Learning</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                <h5>No courses enrolled yet</h5>
                                <p class="text-muted">Start your learning journey by enrolling in a course</p>
                                <a href="../courses.php" class="btn btn-primary">Browse Courses</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Activity</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_activity->num_rows > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                                    <div class="list-group-item border-0 px-0">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-play-circle text-primary"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1"><?php echo $activity['lesson_title']; ?></h6>
                                                <p class="mb-1 text-muted small"><?php echo $activity['course_title']; ?></p>
                                                <small class="text-muted">
                                                    <?php echo date('M j, Y g:i A', strtotime($activity['last_watched_at'])); ?>
                                                </small>
                                            </div>
                                            <?php if ($activity['completed']): ?>
                                                <span class="badge bg-success">Completed</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clock fa-2x text-muted mb-3"></i>
                                <p class="text-muted">No recent activity</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="../courses.php" class="btn btn-outline-primary">
                                <i class="fas fa-search"></i> Browse Courses
                            </a>
                            <a href="certificates.php" class="btn btn-outline-success">
                                <i class="fas fa-certificate"></i> View Certificates
                            </a>
                            <a href="profile.php" class="btn btn-outline-info">
                                <i class="fas fa-user-edit"></i> Edit Profile
                            </a>
                            <a href="../courses.php?category=1" class="btn btn-outline-warning">
                                <i class="fas fa-star"></i> Recommended Courses
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Learning Goals -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0">Learning Goals</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Weekly Goal</label>
                            <div class="progress mb-2">
                                <div class="progress-bar" style="width: 65%"></div>
                            </div>
                            <small class="text-muted">13 of 20 hours completed</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Monthly Goal</label>
                            <div class="progress mb-2">
                                <div class="progress-bar" style="width: 45%"></div>
                            </div>
                            <small class="text-muted">9 of 20 courses completed</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html> 