<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

require_role('student');

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($course_id <= 0) { redirect('student_courses.php'); }

// Verify enrollment and get course
$course_sql = "SELECT c.*, u.name as instructor_name FROM courses c JOIN users u ON u.id = c.instructor_id
               JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
               WHERE c.id = ? AND c.status = 'approved'";
$stmt = $conn->prepare($course_sql);
$stmt->bind_param('ii', $user_id, $course_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();
if (!$course) { redirect('student_courses.php'); }

// Lessons list
$lessons_sql = "SELECT * FROM lessons WHERE course_id = ? ORDER BY sort_order, created_at";
$stmt = $conn->prepare($lessons_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$res = $stmt->get_result();
$lessons = [];
while ($row = $res->fetch_assoc()) { $lessons[] = $row; }

if (empty($lessons)) {
    redirect('student_course_view.php?id=' . $course_id);
}

// Determine active lesson
$requested_lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;
$active_idx = 0;
if ($requested_lesson_id > 0) {
    foreach ($lessons as $i => $l) { if ((int)$l['id'] === $requested_lesson_id) { $active_idx = $i; break; } }
}

$active = $lessons[$active_idx];

// Mark view time (optional lightweight)
$conn->query("CREATE TABLE IF NOT EXISTS course_progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  course_id INT NOT NULL,
  lesson_id INT NOT NULL,
  completed TINYINT(1) DEFAULT 0,
  watched_duration INT DEFAULT 0,
  last_watched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_progress (student_id, course_id, lesson_id)
)");

$up = $conn->prepare("INSERT INTO course_progress (student_id, course_id, lesson_id, completed) VALUES (?, ?, ?, 0)
                       ON DUPLICATE KEY UPDATE last_watched_at = NOW()");
$up->bind_param('iii', $user_id, $course_id, $active['id']);
$up->execute();

function is_youtube($url) {
    $u = strtolower($url);
    return strpos($u, 'youtube.com') !== false || strpos($u, 'youtu.be') !== false;
}
function to_embed($url) {
    if (strpos($url, 'youtu.be/') !== false) {
        $parts = explode('youtu.be/', $url);
        $id = preg_split('/[?&]/', $parts[1])[0];
        return 'https://www.youtube.com/embed/' . $id;
    }
    if (strpos($url, 'youtube.com') !== false) {
        $qpos = strpos($url, 'v=');
        if ($qpos !== false) {
            $id = substr($url, $qpos + 2);
            $id = preg_split('/[&#]/', $id)[0];
            return 'https://www.youtube.com/embed/' . $id;
        }
    }
    return $url;
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learn - <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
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

    <div class="container-fluid my-3">
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-3">
                    <div class="card-body">
                        <h4 class="mb-2"><?php echo htmlspecialchars($active['title']); ?></h4>
                        <p class="text-muted mb-3"><?php echo htmlspecialchars($active['description']); ?></p>
                        <div>
                            <?php if (!empty($active['video_url'])): ?>
                                <?php $v = $active['video_url']; $lower = strtolower($v); ?>
                                <?php if (is_youtube($v)): ?>
                                    <div class="ratio ratio-16x9"><iframe src="<?php echo htmlspecialchars(to_embed($v)); ?>" allowfullscreen></iframe></div>
                                <?php elseif (str_ends_with($lower, '.mp4') || str_ends_with($lower, '.webm') || str_ends_with($lower, '.ogg')): ?>
                                    <video class="w-100" controls><source src="<?php echo htmlspecialchars($v); ?>"></video>
                                <?php else: ?>
                                    <div class="ratio ratio-16x9"><iframe src="<?php echo htmlspecialchars($v); ?>" allowfullscreen></iframe></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center rounded"><div class="text-muted">No video for this lesson</div></div>
                            <?php endif; ?>
                        </div>
                        <div class="mt-3 d-flex gap-2">
                            <?php if ($active_idx > 0): ?>
                                <a class="btn btn-outline-secondary" href="student_learn.php?id=<?php echo $course_id; ?>&lesson_id=<?php echo (int)$lessons[$active_idx-1]['id']; ?>"><i class="fas fa-arrow-left"></i> Prev</a>
                            <?php endif; ?>
                            <?php if ($active_idx < count($lessons)-1): ?>
                                <a class="btn btn-outline-secondary" href="student_learn.php?id=<?php echo $course_id; ?>&lesson_id=<?php echo (int)$lessons[$active_idx+1]['id']; ?>">Next <i class="fas fa-arrow-right"></i></a>
                            <?php endif; ?>
                            <form method="post" class="ms-auto" action="mark_lesson_complete.php">
                                <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                                <input type="hidden" name="lesson_id" value="<?php echo (int)$active['id']; ?>">
                                <button class="btn btn-success" type="submit"><i class="fas fa-check"></i> Mark Complete</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Notes</div>
                    <div class="card-body">
                        <form method="post" action="save_note.php" onsubmit="return false;">
                            <textarea class="form-control" rows="4" placeholder="Use the course view page to save notes (AJAX)." disabled></textarea>
                            <div class="text-muted small mt-2">Note: Notes saving is available on the main course page.</div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">Lessons</div>
                    <div class="card-body">
                        <?php foreach ($lessons as $i => $l): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="fw-semibold<?php echo $i === $active_idx ? ' text-primary' : ''; ?>"><?php echo htmlspecialchars($l['title']); ?></div>
                                    <?php if ((int)$l['duration'] > 0): ?><small class="text-muted"><?php echo (int)$l['duration']; ?> min</small><?php endif; ?>
                                </div>
                                <a class="btn btn-sm btn-outline-primary" href="student_learn.php?id=<?php echo $course_id; ?>&lesson_id=<?php echo (int)$l['id']; ?>">Open</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

