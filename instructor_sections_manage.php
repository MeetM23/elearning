<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

require_role('instructor');

$instructor_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
if ($course_id <= 0) { redirect('instructor_courses.php'); }

// Ensure table exists
$conn->query("CREATE TABLE IF NOT EXISTS course_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT,
  `order` INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(course_id), INDEX(`order`)
)");

// Verify ownership of course
$csql = "SELECT id, title FROM courses WHERE id = ? AND instructor_id = ?";
$stmt = $conn->prepare($csql);
$stmt->bind_param('ii', $course_id, $instructor_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course) { redirect('instructor_courses.php'); }

// Handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $order = (int)($_POST['order'] ?? 0);
    if ($title !== '') {
        $ins = $conn->prepare("INSERT INTO course_sections (course_id, title, content, `order`) VALUES (?, ?, ?, ?)");
        $ins->bind_param('issi', $course_id, $title, $content, $order);
        $ins->execute();
        $_SESSION['flash_success'] = 'Section added.';
    } else {
        $_SESSION['flash_error'] = 'Title is required.';
    }
    redirect('instructor_sections_manage.php?course_id=' . $course_id);
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $section_id = (int)($_POST['section_id'] ?? 0);
    if ($section_id > 0) {
        $del = $conn->prepare("DELETE FROM course_sections WHERE id = ? AND course_id = ?");
        $del->bind_param('ii', $section_id, $course_id);
        $del->execute();
        $_SESSION['flash_success'] = 'Section deleted.';
    }
    redirect('instructor_sections_manage.php?course_id=' . $course_id);
}

// Fetch sections
$sql = "SELECT * FROM course_sections WHERE course_id = ? ORDER BY `order`, id";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$sections = $stmt->get_result();

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sections - <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="instructor_courses.php"><i class="fas fa-chalkboard-teacher"></i> Instructor</a>
            <div class="navbar-nav">
                <a class="nav-link" href="instructor_course_progress.php?course_id=<?php echo $course_id; ?>">Progress</a>
                <a class="nav-link" href="instructor_lesson_analytics.php?course_id=<?php echo $course_id; ?>">Analytics</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="m-0">Manage Sections: <?php echo htmlspecialchars($course['title']); ?></h3>
            <a href="instructor_courses.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-danger"><?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></div>
        <?php endif; ?>

        <div class="card mb-3">
            <div class="card-header">Add New Section</div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <input type="hidden" name="action" value="create">
                    <div class="col-md-6">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Order</label>
                        <input type="number" name="order" class="form-control" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Content</label>
                        <textarea name="content" class="form-control" rows="4" placeholder="Optional section content...\nYou can paste text or a link."></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Section</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Existing Sections</div>
            <div class="card-body">
                <?php if ($sections->num_rows === 0): ?>
                    <div class="text-muted">No sections yet.</div>
                <?php else: ?>
                    <div class="list-group">
                        <?php while ($s = $sections->fetch_assoc()): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <div class="fw-semibold"><?php echo htmlspecialchars($s['title']); ?></div>
                                        <small class="text-muted">Order: <?php echo (int)$s['order']; ?> • ID: <?php echo (int)$s['id']; ?></small>
                                        <?php if (!empty($s['content'])): ?><div class="text-muted mt-2" style="white-space:pre-wrap;">&nbsp;<?php echo nl2br(htmlspecialchars($s['content'])); ?></div><?php endif; ?>
                                    </div>
                                    <div class="text-end">
                                        <form method="post" onsubmit="return confirm('Delete this section?');" style="display:inline-block;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="section_id" value="<?php echo (int)$s['id']; ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

