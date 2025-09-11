<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';
$page_title = 'Student Dashboard';
require_once __DIR__ . '/includes/header.php';

// Require student role
require_role('student');

$user_id = $_SESSION['user_id'];

// Get enrolled courses
$enrolled_courses_query = "SELECT c.*, u.name as instructor_name, cat.name as category_name,
                          e.progress, e.enrolled_at, e.completed_at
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

// Get learning progress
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

<body class="bg-light">
    <div class="container mt-4">
        <h1 class="mb-4">Student Dashboard</h1>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h4 class="card-title"><?php echo $total_courses; ?></h4>
                        <p class="card-text">Enrolled Courses</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h4 class="card-title"><?php echo $completed_courses; ?></h4>
                        <p class="card-text">Completed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h4 class="card-title"><?php echo $average_progress; ?>%</h4>
                        <p class="card-text">Avg Progress</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h4 class="card-title"><?php echo $total_courses - $completed_courses; ?></h4>
                        <p class="card-text">In Progress</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Enrolled Courses -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">My Enrolled Courses</h5>
            </div>
            <div class="card-body">
                <?php if ($enrolled_courses->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Instructor</th>
                                    <th>Progress</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($course = $enrolled_courses->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($course['title']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($course['category_name']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($course['instructor_name']); ?></td>
                                        <td>
                                            <div class="progress">
                                                <div class="progress-bar" style="width: <?php echo $course['progress']; ?>%">
                                                    <?php echo $course['progress']; ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($course['completed_at']): ?>
                                                <span class="badge bg-success">Completed</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">In Progress</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="course_details.php?id=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">
                                                Continue
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <h5 class="text-muted">No enrolled courses</h5>
                        <p class="text-muted">Start learning by enrolling in courses</p>
                        <a href="courses.php" class="btn btn-primary">Browse Courses</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php include __DIR__ . '/includes/footer.php'; ?>