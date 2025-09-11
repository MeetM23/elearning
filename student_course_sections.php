<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

require_role('student');

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
if ($course_id <= 0) { redirect('student_courses.php'); }

// Ensure tables exist (idempotent)
$conn->query("CREATE TABLE IF NOT EXISTS course_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT,
  `order` INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(course_id), INDEX(`order`)
)");

$conn->query("CREATE TABLE IF NOT EXISTS progress_tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  section_id INT NOT NULL,
  completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_progress (student_id, section_id),
  INDEX(student_id), INDEX(section_id)
)");

// Verify enrollment
$enroll_sql = "SELECT e.progress, c.title FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? AND e.course_id = ?";
$stmt = $conn->prepare($enroll_sql);
$stmt->bind_param('ii', $student_id, $course_id);
$stmt->execute();
$enroll = $stmt->get_result()->fetch_assoc();
if (!$enroll) { redirect('student_courses.php'); }

// Handle mark as completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['section_id'])) {
    $section_id = (int)$_POST['section_id'];
    // Ensure section belongs to course
    $sec_sql = "SELECT id FROM course_sections WHERE id = ? AND course_id = ?";
    $stmt = $conn->prepare($sec_sql);
    $stmt->bind_param('ii', $section_id, $course_id);
    $stmt->execute();
    $ok = $stmt->get_result()->num_rows > 0;
    if ($ok) {
        $ins = $conn->prepare("INSERT INTO progress_tracking (student_id, section_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE completed_at = CURRENT_TIMESTAMP");
        $ins->bind_param('ii', $student_id, $section_id);
        $ins->execute();
    }
    // Recalculate progress and update enrollments
    $tot_sql = "SELECT COUNT(*) AS total FROM course_sections WHERE course_id = ?";
    $stmt = $conn->prepare($tot_sql);
    $stmt->bind_param('i', $course_id);
    $stmt->execute();
    $total = (int)$stmt->get_result()->fetch_assoc()['total'];

    $done_sql = "SELECT COUNT(*) AS done FROM progress_tracking pt JOIN course_sections cs ON cs.id = pt.section_id WHERE cs.course_id = ? AND pt.student_id = ?";
    $stmt = $conn->prepare($done_sql);
    $stmt->bind_param('ii', $course_id, $student_id);
    $stmt->execute();
    $done = (int)$stmt->get_result()->fetch_assoc()['done'];

    $pct = $total > 0 ? round(($done / $total) * 100) : 0;
    $up = $conn->prepare("UPDATE enrollments SET progress = ? WHERE student_id = ? AND course_id = ?");
    $up->bind_param('iii', $pct, $student_id, $course_id);
    $up->execute();

    $_SESSION['flash_success'] = 'Section marked as completed.';
    redirect('student_course_sections.php?course_id=' . $course_id);
}

// Fetch sections
$sections_sql = "SELECT s.*, (SELECT 1 FROM progress_tracking pt WHERE pt.section_id = s.id AND pt.student_id = ?) AS completed
                 FROM course_sections s WHERE s.course_id = ? ORDER BY s.`order`, s.id";
$stmt = $conn->prepare($sections_sql);
$stmt->bind_param('ii', $student_id, $course_id);
$stmt->execute();
$sections = $stmt->get_result();

// Compute progress for display
$total_sections = 0; $completed_sections = 0;
foreach ($sections as $r) { $total_sections++; if ($r['completed']) $completed_sections++; }
$sections->data_seek(0);
$progress_pct = $total_sections > 0 ? round(($completed_sections / $total_sections) * 100) : 0;

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Sections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="student_courses.php"><i class="fas fa-graduation-cap"></i> Learning</a>
            <div class="navbar-nav">
                <a class="nav-link" href="student_course_view.php?id=<?php echo $course_id; ?>">Back to Course</a>
            </div>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text text-white me-3"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
                <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
            </div>
        <?php endif; ?>

        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="mb-1"><?php echo htmlspecialchars($enroll['title']); ?></h4>
                        <small class="text-muted">Track your progress as you complete sections</small>
                    </div>
                    <div style="min-width: 260px;">
                        <div class="mb-1">Progress: <?php echo $progress_pct; ?>%</div>
                        <div class="progress" style="height: 12px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $progress_pct; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><strong>Course Sections</strong></div>
            <div class="card-body">
                <?php if ($sections->num_rows === 0): ?>
                    <div class="text-muted">No sections available yet.</div>
                <?php else: ?>
                    <?php while ($s = $sections->fetch_assoc()): ?>
                        <div class="border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($s['title']); ?></h6>
                                    <div class="text-muted small">Order: <?php echo (int)$s['order']; ?></div>
                                </div>
                                <div>
                                    <?php if ($s['completed']): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php else: ?>
                                        <form method="post" style="display:inline-block;">
                                            <input type="hidden" name="section_id" value="<?php echo (int)$s['id']; ?>">
                                            <button class="btn btn-outline-success btn-sm" type="submit"><i class="fas fa-check"></i> Mark as Completed</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($s['content'])): ?>
                                <div class="mt-2 text-muted" style="white-space:pre-wrap;">&nbsp;<?php echo nl2br(htmlspecialchars($s['content'])); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

