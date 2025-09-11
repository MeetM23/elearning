<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

require_role('instructor');

$instructor_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
if ($course_id <= 0) { redirect('instructor_courses.php'); }

// Verify ownership
$course_sql = "SELECT id, title FROM courses WHERE id = ? AND instructor_id = ?";
$stmt = $conn->prepare($course_sql);
$stmt->bind_param('ii', $course_id, $instructor_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course) { redirect('instructor_courses.php'); }

// Fetch lessons with completion counts
$analytics_sql = "SELECT l.id, l.title,
       SUM(CASE WHEN cp.completed = 1 THEN 1 ELSE 0 END) AS completed_count,
       COUNT(e.student_id) AS enrolled_count
FROM lessons l
LEFT JOIN enrollments e ON e.course_id = l.course_id
LEFT JOIN course_progress cp ON cp.course_id = l.course_id AND cp.lesson_id = l.id AND cp.student_id = e.student_id
WHERE l.course_id = ?
GROUP BY l.id, l.title
ORDER BY l.sort_order, l.created_at";
$stmt = $conn->prepare($analytics_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$rows = $stmt->get_result();

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lesson Analytics - <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="instructor_dashboard.php"><i class="fas fa-chalkboard-teacher"></i> Instructor</a>
            <div class="navbar-nav">
                <a class="nav-link" href="instructor_courses.php">My Courses</a>
                <a class="nav-link" href="instructor_course_progress.php?course_id=<?php echo $course_id; ?>">Progress</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="m-0">Lesson Analytics: <?php echo htmlspecialchars($course['title']); ?></h3>
            <a href="instructor_courses.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Lesson</th>
                                <th style="width: 320px;">Completion</th>
                                <th class="text-end">Completed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($r = $rows->fetch_assoc()): ?>
                                <?php
                                    $enrolled = (int)$r['enrolled_count'];
                                    $completed = (int)$r['completed_count'];
                                    $pct = $enrolled > 0 ? round(($completed / $enrolled) * 100) : 0;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r['title']); ?></td>
                                    <td>
                                        <div class="progress" style="height: 14px;">
                                            <div class="progress-bar" style="width: <?php echo $pct; ?>%"></div>
                                        </div>
                                    </td>
                                    <td class="text-end"><?php echo $completed; ?> / <?php echo $enrolled; ?> (<?php echo $pct; ?>%)</td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
 </body>
</html>

