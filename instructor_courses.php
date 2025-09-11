<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require instructor role
require_role('instructor');

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle course deletion
if (isset($_POST['delete_course']) && isset($_POST['course_id'])) {
    $course_id = (int)$_POST['course_id'];
    
    // Verify the course belongs to the instructor
    $verify_query = "SELECT id, title, thumbnail FROM courses WHERE id = ? AND instructor_id = ?";
    $stmt = $conn->prepare($verify_query);
    $stmt->bind_param("ii", $course_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $course = $result->fetch_assoc();
        
        // Delete course (cascade will handle related records)
        $delete_query = "DELETE FROM courses WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $course_id);
        
        if ($stmt->execute()) {
            // Delete thumbnail file if it exists
            if ($course['thumbnail'] && file_exists($course['thumbnail'])) {
                unlink($course['thumbnail']);
            }
            $message = "Course '{$course['title']}' deleted successfully!";
        } else {
            $error = "Failed to delete course. Please try again.";
        }
    } else {
        $error = "Course not found or you don't have permission to delete it.";
    }
}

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - E-Learning Platform</title>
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
                            <?php if (!empty($_SESSION['profile_image'])): ?>
                                <img src="<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" alt="avatar" class="rounded-circle me-2" style="width:24px;height:24px;object-fit:cover;">
                            <?php else: ?>
                                <i class="fas fa-chalkboard-teacher me-1"></i>
                            <?php endif; ?>
                            <?php echo $_SESSION['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="instructor_dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="instructor_courses.php">My Courses</a></li>
                            <li><a class="dropdown-item" href="instructor_create_course.php">Create Course</a></li>
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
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
                    <a href="instructor_courses.php" class="list-group-item list-group-item-action active">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1>My Courses</h1>
                    <a href="instructor_create_course.php" class="btn btn.success">
                        <i class="fas fa-plus"></i> Create New Course
                    </a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($courses->num_rows > 0): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Course</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                            <th>Students</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($course = $courses->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <?php if ($course['thumbnail']): ?>
                                                            <img src="<?php echo htmlspecialchars($course['thumbnail']); ?>" 
                                                                 alt="Course thumbnail" class="rounded me-3" 
                                                                 style="width: 60px; height: 45px; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="bg-secondary rounded me-3 d-flex align-items-center justify-content-center" 
                                                                 style="width: 60px; height: 45px;">
                                                                <i class="fas fa-book text-white"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <h6 class="mb-1"><?php echo htmlspecialchars($course['title']); ?></h6>
                                                            <p class="text-muted small mb-0">
                                                                <?php echo substr(htmlspecialchars($course['description']), 0, 100); ?>
                                                                <?php if (strlen($course['description']) > 100): ?>...<?php endif; ?>
                                                            </p>
                                                            <small class="text-muted">
                                                                <i class="fas fa-play-circle"></i> <?php echo $course['lesson_count']; ?> lessons
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($course['category_name']); ?></span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = 'secondary';
                                                    $status_text = ucfirst($course['status']);
                                                    
                                                    switch ($course['status']) {
                                                        case 'approved':
                                                            $status_class = 'success';
                                                            break;
                                                        case 'pending':
                                                            $status_class = 'warning';
                                                            break;
                                                        case 'rejected':
                                                            $status_class = 'danger';
                                                            break;
                                                        case 'draft':
                                                            $status_class = 'secondary';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo $course['enrollment_count']; ?> students</span>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($course['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="instructor_create_course.php?id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary" title="Edit Course">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="instructor_students.php?course_id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-sm btn-outline-info" title="View Students">
                                                            <i class="fas fa-users"></i>
                                                        </a>
                                                        <a href="instructor_sections_manage.php?course_id=<?php echo $course['id']; ?>" 
                                                           class="btn btn-sm btn-outline-success" title="Manage Sections">
                                                            <i class="fas fa-list"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                                onclick="confirmDelete(<?php echo $course['id']; ?>, '<?php echo htmlspecialchars($course['title']); ?>')" 
                                                                title="Delete Course">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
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
                            <i class="fas fa-book fa-4x text-muted mb-3"></i>
                            <h4 class="text-muted">No courses yet</h4>
                            <p class="text-muted">Start building your teaching portfolio by creating your first course.</p>
                            <a href="instructor_create_course.php" class="btn btn-success btn-lg">
                                <i class="fas fa-plus"></i> Create Your First Course
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete the course "<span id="courseTitle"></span>"?</p>
                    <p class="text-danger"><small>This action cannot be undone. All course data, lessons, and student enrollments will be permanently deleted.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="course_id" id="courseId">
                        <button type="submit" name="delete_course" class="btn btn-danger">Delete Course</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(courseId, courseTitle) {
            document.getElementById('courseId').value = courseId;
            document.getElementById('courseTitle').textContent = courseTitle;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>
</body>
</html> 