<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

// Students and instructors can access
if (!is_logged_in()) { redirect('login.php'); }

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
if ($course_id <= 0) { redirect('index.php'); }

// Ensure tables exist (simple forum)
$conn->query("CREATE TABLE IF NOT EXISTS discussion_threads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  author_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS discussion_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  thread_id INT NOT NULL,
  author_id INT NOT NULL,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Create thread
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_thread_title'])) {
    $title = trim($_POST['new_thread_title']);
    if ($title !== '') {
        $sql = "INSERT INTO discussion_threads (course_id, author_id, title) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iis', $course_id, $user_id, $title);
        $stmt->execute();
    }
    redirect('course_discussions.php?course_id=' . $course_id);
}

// Add post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_thread_id'])) {
    $thread_id = (int)$_POST['post_thread_id'];
    $content = trim($_POST['post_content'] ?? '');
    if ($thread_id > 0 && $content !== '') {
        $sql = "INSERT INTO discussion_posts (thread_id, author_id, content) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iis', $thread_id, $user_id, $content);
        $stmt->execute();
    }
    redirect('course_discussions.php?course_id=' . $course_id . '&thread_id=' . $thread_id);
}

// Fetch threads
$threads_sql = "SELECT t.id, t.title, t.created_at, u.name AS author
                FROM discussion_threads t JOIN users u ON u.id = t.author_id
                WHERE t.course_id = ? ORDER BY t.created_at DESC";
$stmt = $conn->prepare($threads_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$threads = $stmt->get_result();

$active_thread_id = isset($_GET['thread_id']) ? (int)$_GET['thread_id'] : 0;
$posts = null;
if ($active_thread_id) {
    $posts_sql = "SELECT p.id, p.content, p.created_at, u.name AS author
                  FROM discussion_posts p JOIN users u ON u.id = p.author_id
                  WHERE p.thread_id = ? ORDER BY p.created_at ASC";
    $stmt = $conn->prepare($posts_sql);
    $stmt->bind_param('i', $active_thread_id);
    $stmt->execute();
    $posts = $stmt->get_result();
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discussions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-graduation-cap"></i> E-Learning</a>
            <div class="navbar-nav">
                <a class="nav-link" href="student_course_view.php?id=<?php echo $course_id; ?>">Back to Course</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Threads</span>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#newThread">New</button>
                    </div>
                    <div class="card-body">
                        <div id="newThread" class="collapse mb-3">
                            <form method="POST">
                                <input type="text" name="new_thread_title" class="form-control" placeholder="Thread title" required>
                                <button class="btn btn-primary btn-sm mt-2" type="submit">Create</button>
                            </form>
                        </div>
                        <?php if ($threads->num_rows === 0): ?>
                            <div class="text-muted">No threads yet.</div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php while ($t = $threads->fetch_assoc()): ?>
                                    <a class="list-group-item list-group-item-action <?php echo $active_thread_id === (int)$t['id'] ? 'active' : ''; ?>" href="?course_id=<?php echo $course_id; ?>&thread_id=<?php echo (int)$t['id']; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1 text-truncate"><?php echo htmlspecialchars($t['title']); ?></h6>
                                            <small><?php echo date('M j', strtotime($t['created_at'])); ?></small>
                                        </div>
                                        <small>by <?php echo htmlspecialchars($t['author']); ?></small>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <strong>Thread</strong>
                    </div>
                    <div class="card-body" style="min-height: 300px;">
                        <?php if (!$active_thread_id): ?>
                            <div class="text-muted">Select a thread to view posts.</div>
                        <?php else: ?>
                            <?php if ($posts && $posts->num_rows > 0): ?>
                                <?php while ($p = $posts->fetch_assoc()): ?>
                                    <div class="mb-3 pb-3 border-bottom">
                                        <div class="d-flex justify-content-between">
                                            <strong><?php echo htmlspecialchars($p['author']); ?></strong>
                                            <small class="text-muted"><?php echo date('M j, Y g:i a', strtotime($p['created_at'])); ?></small>
                                        </div>
                                        <div><?php echo nl2br(htmlspecialchars($p['content'])); ?></div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-muted">No posts yet.</div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($active_thread_id): ?>
                    <div class="card-footer">
                        <form method="POST" class="d-flex align-items-start gap-2">
                            <input type="hidden" name="post_thread_id" value="<?php echo $active_thread_id; ?>">
                            <textarea name="post_content" class="form-control" rows="2" placeholder="Write a reply..." required></textarea>
                            <button class="btn btn-primary" type="submit">Post</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

