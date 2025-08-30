<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Require instructor role
require_role('instructor');

$user_id = $_SESSION['user_id'];

// Get instructor's courses
$courses_query = "SELECT c.*, 
                  (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrollment_count,
                  (SELECT AVG(progress) FROM enrollments WHERE course_id = c.id) as avg_progress,
                  (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as lesson_count
                  FROM courses c 
                  WHERE c.instructor_id = ?
                  ORDER BY c.created_at DESC";
$stmt = $conn->prepare($courses_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$courses = $stmt->get_result();

// Get recent enrollments
$recent_enrollments_query = "SELECT e.*, c.title as course_title, u.name as student_name
                             FROM enrollments e
                             JOIN courses c ON e.course_id = c.id
                             JOIN users u ON e.student_id = u.id
                             WHERE c.instructor_id = ?
                             ORDER BY e.enrolled_at DESC
                             LIMIT 5";
$stmt = $conn->prepare($recent_enrollments_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_enrollments = $stmt->get_result();

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_courses,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_courses,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_courses,
                (SELECT COUNT(*) FROM enrollments e 
                 JOIN courses c ON e.course_id = c.id 
                 WHERE c.instructor_id = ?) as total_enrollments,
                (SELECT AVG(e.progress) FROM enrollments e 
                 JOIN courses c ON e.course_id = c.id 
                 WHERE c.instructor_id = ?) as avg_progress
                FROM courses 
                WHERE instructor_id = ?";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get monthly enrollment data for chart
$monthly_enrollments_query = "SELECT DATE_FORMAT(e.enrolled_at, '%Y-%m') as month,
                              COUNT(*) as enrollments
                              FROM enrollments e
                              JOIN courses c ON e.course_id = c.id
                              WHERE c.instructor_id = ?
                              GROUP BY DATE_FORMAT(e.enrolled_at, '%Y-%m')
                              ORDER BY month DESC
                              LIMIT 6";
$stmt = $conn->prepare($monthly_enrollments_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$monthly_enrollments = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Dashboard - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                            <li><a class="dropdown-item" href="my_courses.php">My Courses</a></li>
                            <li><a class="dropdown-item" href="create_course.php">Create Course</a></li>
                            <li><a class="dropdown-item" href="analytics.php">Analytics</a></li>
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
                <p class="text-muted">Manage your courses and track student progress</p>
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
                    <p class="text-muted mb-0">Total Courses</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon success">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['total_enrollments']; ?></h3>
                    <p class="text-muted mb-0">Total Enrollments</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon warning">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3 class="h4"><?php echo round($stats['avg_progress'], 1); ?>%</h3>
                    <p class="text-muted mb-0">Avg. Progress</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon info">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['pending_courses']; ?></h3>
                    <p class="text-muted mb-0">Pending Approval</p>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Monthly Enrollments</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="enrollmentChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Course Status</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="courseStatusChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Courses -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">My Courses</h5>
                        <a href="create_course.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Create Course
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if ($courses->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Course</th>
                                            <th>Status</th>
                                            <th>Enrollments</th>
                                            <th>Lessons</th>
                                            <th>Avg. Progress</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($course = $courses->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo $course['thumbnail'] ?: '../assets/images/default-course.jpg'; ?>" 
                                                             class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                                                        <div>
                                                            <h6 class="mb-0"><?php echo $course['title']; ?></h6>
                                                            <small class="text-muted">$<?php echo $course['price']; ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch($course['status']) {
                                                        case 'approved': $status_class = 'success'; break;
                                                        case 'pending': $status_class = 'warning'; break;
                                                        case 'rejected': $status_class = 'danger'; break;
                                                        default: $status_class = 'secondary';
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class; ?>">
                                                        <?php echo ucfirst($course['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $course['enrollment_count']; ?></td>
                                                <td><?php echo $course['lesson_count']; ?></td>
                                                <td>
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar" style="width: <?php echo $course['avg_progress']; ?>%"></div>
                                                    </div>
                                                    <small class="text-muted"><?php echo round($course['avg_progress'], 1); ?>%</small>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="edit_course.php?id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-outline-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="course_analytics.php?id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-outline-info">
                                                            <i class="fas fa-chart-bar"></i>
                                                        </a>
                                                        <a href="../course_details.php?id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-outline-secondary">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                <h5>No courses created yet</h5>
                                <p class="text-muted">Start creating your first course to begin teaching</p>
                                <a href="create_course.php" class="btn btn-primary">Create Your First Course</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Enrollments -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Enrollments</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_enrollments->num_rows > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php while ($enrollment = $recent_enrollments->fetch_assoc()): ?>
                                    <div class="list-group-item border-0 px-0">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-user-plus text-success"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1"><?php echo $enrollment['student_name']; ?></h6>
                                                <p class="mb-1 text-muted small"><?php echo $enrollment['course_title']; ?></p>
                                                <small class="text-muted">
                                                    Enrolled on <?php echo date('M j, Y', strtotime($enrollment['enrolled_at'])); ?>
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <div class="progress mb-1" style="width: 100px; height: 4px;">
                                                    <div class="progress-bar" style="width: <?php echo $enrollment['progress']; ?>%"></div>
                                                </div>
                                                <small class="text-muted"><?php echo $enrollment['progress']; ?>% complete</small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-users fa-2x text-muted mb-3"></i>
                                <p class="text-muted">No recent enrollments</p>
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
                            <a href="create_course.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Create New Course
                            </a>
                            <a href="analytics.php" class="btn btn-outline-info">
                                <i class="fas fa-chart-bar"></i> View Analytics
                            </a>
                            <a href="my_courses.php" class="btn btn-outline-success">
                                <i class="fas fa-list"></i> Manage Courses
                            </a>
                            <a href="earnings.php" class="btn btn-outline-warning">
                                <i class="fas fa-dollar-sign"></i> View Earnings
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Performance Summary -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="mb-0">Performance Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Course Completion Rate</label>
                            <div class="progress mb-2">
                                <div class="progress-bar" style="width: 78%"></div>
                            </div>
                            <small class="text-muted">78% of students complete your courses</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Student Satisfaction</label>
                            <div class="progress mb-2">
                                <div class="progress-bar bg-success" style="width: 92%"></div>
                            </div>
                            <small class="text-muted">4.6/5 average rating</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // Enrollment Chart
        const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
        const enrollmentData = <?php 
            $chart_data = [];
            while ($row = $monthly_enrollments->fetch_assoc()) {
                $chart_data[] = ['month' => $row['month'], 'enrollments' => $row['enrollments']];
            }
            echo json_encode(array_reverse($chart_data));
        ?>;
        
        new Chart(enrollmentCtx, {
            type: 'line',
            data: {
                labels: enrollmentData.map(item => item.month),
                datasets: [{
                    label: 'Enrollments',
                    data: enrollmentData.map(item => item.enrollments),
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Course Status Chart
        const statusCtx = document.getElementById('courseStatusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Approved', 'Pending', 'Draft'],
                datasets: [{
                    data: [
                        <?php echo $stats['approved_courses']; ?>,
                        <?php echo $stats['pending_courses']; ?>,
                        <?php echo $stats['total_courses'] - $stats['approved_courses'] - $stats['pending_courses']; ?>
                    ],
                    backgroundColor: [
                        'rgb(75, 192, 192)',
                        'rgb(255, 205, 86)',
                        'rgb(201, 203, 207)'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html> 