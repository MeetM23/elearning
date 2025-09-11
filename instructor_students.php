<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require instructor role
require_role('instructor');

$user_id = $_SESSION['user_id'];
$course_filter = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Get instructor's courses for filter dropdown
$courses_query = "SELECT id, title FROM courses WHERE instructor_id = ? ORDER BY title";
$stmt = $conn->prepare($courses_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$instructor_courses = $stmt->get_result();

// Build the query to get enrolled students
$students_query = "SELECT DISTINCT u.id, u.name, u.email, u.created_at as joined_date,
                          c.title as course_title, c.id as course_id,
                          e.enrolled_at, e.progress
                   FROM users u
                   JOIN enrollments e ON u.id = e.student_id
                   JOIN courses c ON e.course_id = c.id
                   WHERE c.instructor_id = ?";

$params = [$user_id];
$types = "i";

if ($course_filter > 0) {
    $students_query .= " AND c.id = ?";
    $params[] = $course_filter;
    $types .= "i";
}

$students_query .= " ORDER BY e.enrolled_at DESC";

$stmt = $conn->prepare($students_query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$students = $stmt->get_result();

// Get total student count
$total_students_query = "SELECT COUNT(DISTINCT e.student_id) as total
                         FROM enrollments e
                         JOIN courses c ON e.course_id = c.id
                         WHERE c.instructor_id = ?";
if ($course_filter > 0) {
    $total_students_query .= " AND c.id = ?";
}
$stmt = $conn->prepare($total_students_query);
if ($course_filter > 0) {
    $stmt->bind_param("ii", $user_id, $course_filter);
} else {
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Students - E-Learning Platform</title>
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
                    <a href="instructor_dashboard.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="instructor_courses.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-book"></i> My Courses
                    </a>
                    <a href="instructor_create_course.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-plus"></i> Create Course
                    </a>
                    <a href="instructor_students.php" class="list-group-item list-group-item-action active">
                        <i class="fas fa-users"></i> My Students
                    </a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1>My Students</h1>
                    <div class="d-flex align-items-center">
                        <span class="me-3">
                            <i class="fas fa-users text-primary"></i>
                            <strong><?php echo $total_students; ?></strong> total students
                        </span>
                    </div>
                </div>

                <!-- Course Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <label for="course_id" class="form-label">Filter by Course:</label>
                                <select class="form-select" id="course_id" name="course_id" onchange="this.form.submit()">
                                    <option value="">All Courses</option>
                                    <?php while ($course = $instructor_courses->fetch_assoc()): ?>
                                        <option value="<?php echo $course['id']; ?>" 
                                                <?php echo ($course_filter == $course['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($course['title']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <div>
                                    <a href="instructor_students.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times"></i> Clear Filter
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($students->num_rows > 0): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student</th>
                                            <th>Course</th>
                                            <th>Enrollment Date</th>
                                            <th>Progress</th>
                                            <th>Joined Platform</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($student = $students->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-primary rounded-circle me-3 d-flex align-items-center justify-content-center" 
                                                             style="width: 40px; height: 40px;">
                                                            <i class="fas fa-user text-white"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($student['name']); ?></h6>
                                                            <small class="text-muted"><?php echo htmlspecialchars($student['email']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="instructor_courses.php" class="text-decoration-none">
                                                        <span class="badge bg-info"><?php echo htmlspecialchars($student['course_title']); ?></span>
                                                    </a>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y', strtotime($student['enrolled_at'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $progress = $student['progress'] ?? 0;
                                                    $progress_class = 'secondary';
                                                    if ($progress >= 80) $progress_class = 'success';
                                                    elseif ($progress >= 50) $progress_class = 'warning';
                                                    elseif ($progress > 0) $progress_class = 'info';
                                                    ?>
                                                    <div class="d-flex align-items-center">
                                                        <div class="progress me-2" style="width: 100px; height: 8px;">
                                                            <div class="progress-bar bg-<?php echo $progress_class; ?>" 
                                                                 style="width: <?php echo $progress; ?>%"></div>
                                                        </div>
                                                        <span class="badge bg-<?php echo $progress_class; ?>">
                                                            <?php echo $progress; ?>%
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y', strtotime($student['joined_date'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <a class="btn btn-sm btn-outline-primary" href="student_view.php?student_id=<?php echo (int)$student['id']; ?>&course_id=<?php echo (int)$student['course_id']; ?>">
                                                        <i class="fas fa-id-badge"></i> View Profile
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <?php if ($course_filter > 0): ?>
                                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No students enrolled</h4>
                                <p class="text-muted">This course doesn't have any enrolled students yet.</p>
                                <a href="instructor_courses.php" class="btn btn-primary">
                                    <i class="fas fa-arrow-left"></i> Back to Courses
                                </a>
                            <?php else: ?>
                                <i class="fas fa-users fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No students yet</h4>
                                <p class="text-muted">Students will appear here once they enroll in your courses.</p>
                                <a href="instructor_create_course.php" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Create Your First Course
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
