<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Require admin role
require_role('admin');

// Get system statistics
$stats_query = "SELECT 
                (SELECT COUNT(*) FROM users WHERE role = 'student') as total_students,
                (SELECT COUNT(*) FROM users WHERE role = 'instructor') as total_instructors,
                (SELECT COUNT(*) FROM courses) as total_courses,
                (SELECT COUNT(*) FROM courses WHERE status = 'pending') as pending_courses,
                (SELECT COUNT(*) FROM enrollments) as total_enrollments,
                (SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()) as new_users_today,
                (SELECT COUNT(*) FROM courses WHERE DATE(created_at) = CURDATE()) as new_courses_today
                FROM dual";
$stats = $conn->query($stats_query)->fetch_assoc();

// Get pending courses for approval
$pending_courses_query = "SELECT c.*, u.name as instructor_name, 
                         (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as lesson_count
                         FROM courses c
                         JOIN users u ON c.instructor_id = u.id
                         WHERE c.status = 'pending'
                         ORDER BY c.created_at DESC
                         LIMIT 5";
$pending_courses = $conn->query($pending_courses_query);

// Get recent user registrations
$recent_users_query = "SELECT * FROM users 
                       ORDER BY created_at DESC 
                       LIMIT 5";
$recent_users = $conn->query($recent_users_query);

// Get monthly statistics for charts
$monthly_stats_query = "SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        COUNT(*) as users,
                        SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as students,
                        SUM(CASE WHEN role = 'instructor' THEN 1 ELSE 0 END) as instructors
                        FROM users 
                        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                        ORDER BY month DESC";
$monthly_stats = $conn->query($monthly_stats_query);

// Get top courses by enrollment
$top_courses_query = "SELECT c.title, c.instructor_id, u.name as instructor_name,
                      (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrollment_count
                      FROM courses c
                      JOIN users u ON c.instructor_id = u.id
                      WHERE c.status = 'approved'
                      ORDER BY enrollment_count DESC
                      LIMIT 5";
$top_courses = $conn->query($top_courses_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - E-Learning Platform</title>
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
                            <i class="fas fa-user-shield"></i> <?php echo $_SESSION['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="users.php">Manage Users</a></li>
                            <li><a class="dropdown-item" href="courses.php">Manage Courses</a></li>
                            <li><a class="dropdown-item" href="categories.php">Categories</a></li>
                            <li><a class="dropdown-item" href="reports.php">Reports</a></li>
                            <li><a class="dropdown-item" href="settings.php">Settings</a></li>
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
                <h1 class="h3">Admin Dashboard</h1>
                <p class="text-muted">Monitor and manage the E-Learning platform</p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['total_students']; ?></h3>
                    <p class="text-muted mb-0">Total Students</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon success">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['total_instructors']; ?></h3>
                    <p class="text-muted mb-0">Total Instructors</p>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="dashboard-card">
                    <div class="icon warning">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3 class="h4"><?php echo $stats['total_courses']; ?></h3>
                    <p class="text-muted mb-0">Total Courses</p>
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

        <!-- Today's Activity -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Today's Activity</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="text-primary"><?php echo $stats['new_users_today']; ?></h4>
                                <p class="text-muted mb-0">New Users</p>
                            </div>
                            <div class="col-6">
                                <h4 class="text-success"><?php echo $stats['new_courses_today']; ?></h4>
                                <p class="text-muted mb-0">New Courses</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">System Overview</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="text-warning"><?php echo $stats['total_enrollments']; ?></h4>
                                <p class="text-muted mb-0">Total Enrollments</p>
                            </div>
                            <div class="col-6">
                                <h4 class="text-info"><?php echo round($stats['total_enrollments'] / max($stats['total_courses'], 1), 1); ?></h4>
                                <p class="text-muted mb-0">Avg. Enrollments/Course</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">User Growth (Last 6 Months)</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="userGrowthChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">User Distribution</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="userDistributionChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Management -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Pending Course Approvals</h5>
                        <a href="courses.php?status=pending" class="btn btn-outline-primary btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if ($pending_courses->num_rows > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php while ($course = $pending_courses->fetch_assoc()): ?>
                                    <div class="list-group-item border-0 px-0">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo $course['title']; ?></h6>
                                                <p class="mb-1 text-muted small">
                                                    <i class="fas fa-user"></i> <?php echo $course['instructor_name']; ?>
                                                </p>
                                                <small class="text-muted">
                                                    <?php echo $course['lesson_count']; ?> lessons • 
                                                    $<?php echo $course['price']; ?>
                                                </small>
                                            </div>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-success" onclick="approveCourse(<?php echo $course['id']; ?>)">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="btn btn-danger" onclick="rejectCourse(<?php echo $course['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <a href="../course_details.php?id=<?php echo $course['id']; ?>" 
                                                   class="btn btn-outline-secondary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-check-circle fa-2x text-success mb-3"></i>
                                <p class="text-muted">No pending course approvals</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent User Registrations</h5>
                        <a href="users.php" class="btn btn-outline-primary btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_users->num_rows > 0): ?>
                            <div class="list-group list-group-flush">
                                <?php while ($user = $recent_users->fetch_assoc()): ?>
                                    <div class="list-group-item border-0 px-0">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-user-circle fa-2x text-primary"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1"><?php echo $user['name']; ?></h6>
                                                <p class="mb-1 text-muted small"><?php echo $user['email']; ?></p>
                                                <small class="text-muted">
                                                    Joined <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                                </small>
                                            </div>
                                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'instructor' ? 'warning' : 'success'); ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-users fa-2x text-muted mb-3"></i>
                                <p class="text-muted">No recent user registrations</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Courses -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Top Courses by Enrollment</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($top_courses->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Course</th>
                                            <th>Instructor</th>
                                            <th>Enrollments</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($course = $top_courses->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="../assets/images/default-course.jpg" 
                                                             class="rounded me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                                        <div>
                                                            <h6 class="mb-0"><?php echo $course['title']; ?></h6>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo $course['instructor_name']; ?></td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo $course['enrollment_count']; ?> students</span>
                                                </td>
                                                <td>
                                                    <a href="../course_details.php?id=<?php echo $course['id']; ?>" 
                                                       class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-chart-bar fa-2x text-muted mb-3"></i>
                                <p class="text-muted">No courses available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // User Growth Chart
        const userGrowthCtx = document.getElementById('userGrowthChart').getContext('2d');
        const userGrowthData = <?php 
            $chart_data = [];
            while ($row = $monthly_stats->fetch_assoc()) {
                $chart_data[] = $row;
            }
            echo json_encode(array_reverse($chart_data));
        ?>;
        
        new Chart(userGrowthCtx, {
            type: 'line',
            data: {
                labels: userGrowthData.map(item => item.month),
                datasets: [{
                    label: 'Students',
                    data: userGrowthData.map(item => item.students),
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.1)',
                    tension: 0.1
                }, {
                    label: 'Instructors',
                    data: userGrowthData.map(item => item.instructors),
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.1)',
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

        // User Distribution Chart
        const userDistributionCtx = document.getElementById('userDistributionChart').getContext('2d');
        new Chart(userDistributionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Students', 'Instructors', 'Admins'],
                datasets: [{
                    data: [
                        <?php echo $stats['total_students']; ?>,
                        <?php echo $stats['total_instructors']; ?>,
                        1
                    ],
                    backgroundColor: [
                        'rgb(75, 192, 192)',
                        'rgb(255, 205, 86)',
                        'rgb(255, 99, 132)'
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

        // Course approval functions
        function approveCourse(courseId) {
            if (confirm('Are you sure you want to approve this course?')) {
                fetch('approve_course.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        course_id: courseId,
                        action: 'approve'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }

        function rejectCourse(courseId) {
            if (confirm('Are you sure you want to reject this course?')) {
                fetch('approve_course.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        course_id: courseId,
                        action: 'reject'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html> 