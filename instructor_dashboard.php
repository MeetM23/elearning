<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require instructor role
require_role('instructor');

$user_id = $_SESSION['user_id'];

// Get instructor's courses
$courses_query = "SELECT c.*, cat.name as category_name, 
                  (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as lesson_count,
                  (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrollment_count
                  FROM courses c
                  JOIN categories cat ON c.category_id = cat.id
                  WHERE c.instructor_id = ?
                  ORDER BY c.created_at DESC";
$stmt = $conn->prepare($courses_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$courses = $stmt->get_result();

// Get total students enrolled in instructor's courses
$total_students_query = "SELECT COUNT(DISTINCT e.student_id) as total_students
                         FROM enrollments e
                         JOIN courses c ON e.course_id = c.id
                         WHERE c.instructor_id = ?";
$stmt = $conn->prepare($total_students_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()['total_students'];

// Get recent enrollments
$recent_enrollments_query = "SELECT e.*, u.name as student_name, c.title as course_title
                             FROM enrollments e
                             JOIN users u ON e.student_id = u.id
                             JOIN courses c ON e.course_id = c.id
                             WHERE c.instructor_id = ?
                             ORDER BY e.enrolled_at DESC
                             LIMIT 5";
$stmt = $conn->prepare($recent_enrollments_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_enrollments = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Dashboard - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-graduation-cap"></i> E-Learning Platform
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">Courses</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-chalkboard-teacher"></i> <?php echo $_SESSION['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="instructor_dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="instructor_courses.php">My Courses</a></li>
                            <li><a class="dropdown-item" href="instructor_create_course.php">Create Course</a></li>
                            <li><a class="dropdown-item" href="instructor_students.php">My Students</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2">
                <div class="list-group">
                    <a href="instructor_dashboard.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="instructor_courses.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-book"></i> My Courses
                    </a>
                    <a href="instructor_create_course.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus"></i> Create Course
                    </a>
                    <a href="instructor_students.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-users"></i> My Students
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <h1 class="mb-4">Instructor Dashboard</h1>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $courses->num_rows; ?></h4>
                                        <p class="card-text">Total Courses</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-book fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title"><?php echo $total_students; ?></h4>
                                        <p class="card-text">Total Students</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-user-graduate fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="card-title">0</h4>
                                        <p class="card-text">Total Revenue</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-dollar-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- My Courses -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">My Courses</h5>
                                <a href="instructor_create_course.php" class="btn btn-success btn-sm">
                                    <i class="fas fa-plus"></i> Create New Course
                                </a>
                            </div>
                            <div class="card-body">
                                <?php if ($courses->num_rows > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Course</th>
                                                    <th>Category</th>
                                                    <th>Status</th>
                                                    <th>Students</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($course = $courses->fetch_assoc()): ?>
                                                    <tr>
                                                        <td>
                                                            <div>
                                                                <h6 class="mb-1"><?php echo htmlspecialchars($course['title']); ?></h6>
                                                                <small class="text-muted"><?php echo $course['lesson_count']; ?> lessons</small>
                                                            </div>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($course['category_name']); ?></td>
                                                        <td>
                                                            <span class="badge bg-<?php echo $course['status'] === 'approved' ? 'success' : ($course['status'] === 'pending' ? 'warning' : 'secondary'); ?>">
                                                                <?php echo ucfirst($course['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo $course['enrollment_count']; ?></td>
                                                        <td>
                                                            <a href="instructor_edit_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="instructor_view_course.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-info">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No courses yet</h5>
                                        <p class="text-muted">Start by creating your first course</p>
                                        <a href="instructor_create_course.php" class="btn btn-success">
                                            <i class="fas fa-plus"></i> Create Your First Course
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Enrollments -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Recent Enrollments</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($recent_enrollments && $recent_enrollments->num_rows > 0): ?>
                                    <?php while ($enrollment = $recent_enrollments->fetch_assoc()): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($enrollment['student_name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($enrollment['course_title']); ?></small>
                                            </div>
                                            <small class="text-muted"><?php echo date('M j', strtotime($enrollment['enrolled_at'])); ?></small>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <p class="text-muted">No recent enrollments</p>
                                <?php endif; ?>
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