<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

// Only instructors can view
require_role('instructor');

$instructor_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
if ($course_id <= 0) { redirect('instructor_courses.php'); }

// Verify course belongs to instructor
$course_sql = "SELECT id, title FROM courses WHERE id = ? AND instructor_id = ?";
$stmt = $conn->prepare($course_sql);
$stmt->bind_param('ii', $course_id, $instructor_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course) { redirect('instructor_courses.php'); }

// Fetch enrolled students and progress
$students_sql = "SELECT u.id AS student_id, u.name, u.email, e.enrolled_at, e.progress
                 FROM enrollments e
                 JOIN users u ON u.id = e.student_id
                 WHERE e.course_id = ?
                 ORDER BY u.name";
$stmt = $conn->prepare($students_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$students = $stmt->get_result();

// Count lessons
$lessons_count_sql = "SELECT COUNT(*) AS total FROM lessons WHERE course_id = ?";
$stmt = $conn->prepare($lessons_count_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$total_lessons = (int)$stmt->get_result()->fetch_assoc()['total'];

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Progress - <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="instructor_dashboard.php"><i class="fas fa-chalkboard-teacher"></i> Instructor</a>
            <div class="navbar-nav">
                <a class="nav-link" href="instructor_courses.php">My Courses</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="m-0">Progress: <?php echo htmlspecialchars($course['title']); ?></h3>
            <a href="instructor_courses.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Enrolled</th>
                                <th style="width: 280px;">Progress</th>
                                <th class="text-end">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($students->num_rows === 0): ?>
                                <tr><td colspan="5" class="text-center text-muted">No students enrolled yet.</td></tr>
                            <?php else: ?>
                                <?php while ($s = $students->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($s['name']); ?></td>
                                        <td><?php echo htmlspecialchars($s['email']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($s['enrolled_at'])); ?></td>
                                        <td>
                                            <div class="progress" style="height: 14px;">
                                                <div class="progress-bar bg-success" style="width: <?php echo (int)$s['progress']; ?>%"></div>
                                            </div>
                                        </td>
                                        <td class="text-end fw-semibold"><?php echo (int)$s['progress']; ?>%</td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

