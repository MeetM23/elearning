<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require admin role
require_role('admin');

$error = '';
$success = '';

// Handle course status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $course_id = (int)$_POST['course_id'];
    
    if ($_POST['action'] === 'approve') {
        $update_query = "UPDATE courses SET status = 'approved' WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("i", $course_id);
        
        if ($stmt->execute()) {
            $success = 'Course approved successfully';
        } else {
            $error = 'Failed to approve course';
        }
    } elseif ($_POST['action'] === 'reject') {
        $update_query = "UPDATE courses SET status = 'rejected' WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("i", $course_id);
        
        if ($stmt->execute()) {
            $success = 'Course rejected successfully';
        } else {
            $error = 'Failed to reject course';
        }
    }
}

// Get all courses with instructor names
$courses_query = "SELECT c.*, u.name as instructor_name, cat.name as category_name
                  FROM courses c
                  JOIN users u ON c.instructor_id = u.id
                  JOIN categories cat ON c.category_id = cat.id
                  ORDER BY c.created_at DESC";
$courses = $conn->query($courses_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses - Admin Dashboard</title>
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
            <div class="navbar-nav ms-auto">
                <a href="admin_dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield"></i> <?php echo $_SESSION['name']; ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Courses</h1>
            <a href="admin_dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">All Courses</h5>
            </div>
            <div class="card-body">
                <?php if ($courses && $courses->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Instructor</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Price</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($course = $courses->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($course['title']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars(substr($course['description'], 0, 100)) . '...'; ?></small>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($course['instructor_name']); ?></td>
                                        <td><?php echo htmlspecialchars($course['category_name']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $course['status'] === 'approved' ? 'success' : ($course['status'] === 'pending' ? 'warning' : 'secondary'); ?>">
                                                <?php echo ucfirst($course['status']); ?>
                                            </span>
                                        </td>
                                        <td>$<?php echo number_format($course['price'], 2); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($course['created_at'])); ?></td>
                                        <td>
                                            <?php if ($course['status'] === 'pending'): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="btn btn-sm btn-success me-1">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted"><?php echo ucfirst($course['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No courses found</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 