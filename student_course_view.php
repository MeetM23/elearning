<?php
$page_title = 'My Course';
require_once __DIR__ . '/includes/header.php';
require_once 'includes/auth.php';

// Require student role
require_role('student');

$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$course_id) {
    redirect('student_courses.php');
}

// Server-side redirect for Start Learning button
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_learning'])) {
    redirect('student_learn.php?id=' . $course_id);
}

// Get course details and verify enrollment
$course_query = "SELECT c.*, u.name as instructor_name, cat.name as category_name,
                        e.progress, e.enrolled_at
                 FROM courses c
                 JOIN users u ON c.instructor_id = u.id
                 JOIN categories cat ON c.category_id = cat.id
                 JOIN enrollments e ON c.id = e.course_id
                 WHERE c.id = ? AND e.student_id = ? AND c.status = 'approved'";
$stmt = $conn->prepare($course_query);
$stmt->bind_param("ii", $course_id, $user_id);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    redirect('student_courses.php');
}

// Get course lessons
$lessons_query = "SELECT * FROM lessons WHERE course_id = ? ORDER BY sort_order, created_at";
$stmt = $conn->prepare($lessons_query);
$stmt->bind_param("i", $course_id);
$stmt->execute();
$lessons = $stmt->get_result();

// Build lessons list array for PHP-driven navigation
$lessons_list = [];
if ($lessons && $lessons->num_rows > 0) {
    while ($row = $lessons->fetch_assoc()) {
        $lessons_list[] = $row;
    }
}

// Determine active lesson (PHP-first): by lesson_id param, or start flag, or last watched, else first
$requested_lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;
$start_flag = isset($_GET['start']);
$active_lesson = null;
$active_index = -1;

if (!empty($lessons_list)) {
    // If explicit lesson requested
    if ($requested_lesson_id > 0) {
        foreach ($lessons_list as $idx => $l) {
            if ((int)$l['id'] === $requested_lesson_id) { $active_lesson = $l; $active_index = $idx; break; }
        }
    }

    // If start flag, choose first
    if (!$active_lesson && $start_flag) {
        $active_lesson = $lessons_list[0];
        $active_index = 0;
    }

    // Try last watched (most recent course_progress), then next lesson, else first
    if (!$active_lesson) {
        $latest_sql = "SELECT lesson_id FROM course_progress WHERE student_id = ? AND course_id = ? ORDER BY last_watched_at DESC LIMIT 1";
        $stmt = $conn->prepare($latest_sql);
        $stmt->bind_param('ii', $user_id, $course_id);
        $stmt->execute();
        $latest = $stmt->get_result()->fetch_assoc();
        if ($latest && $latest['lesson_id']) {
            // find index
            $found_index = -1;
            foreach ($lessons_list as $idx => $l) {
                if ((int)$l['id'] === (int)$latest['lesson_id']) { $found_index = $idx; break; }
            }
            if ($found_index >= 0) {
                $next_index = min($found_index + 1, count($lessons_list) - 1);
                $active_index = $next_index;
                $active_lesson = $lessons_list[$active_index];
            }
        }
    }

    // Fallback to first
    if (!$active_lesson) { $active_lesson = $lessons_list[0]; $active_index = 0; }
}

// Get course materials
$materials_query = "SELECT * FROM materials WHERE course_id = ? ORDER BY created_at";
$stmt = $conn->prepare($materials_query);
$stmt->bind_param("i", $course_id);
$stmt->execute();
$materials = $stmt->get_result();

// Handle progress updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_complete'])) {
    $lesson_id = (int)$_POST['lesson_id'];
    
    // Update progress in course_progress table
    $progress_query = "INSERT INTO course_progress (student_id, course_id, lesson_id, completed, last_watched_at) 
                       VALUES (?, ?, ?, 1, NOW()) 
                       ON DUPLICATE KEY UPDATE completed = 1, last_watched_at = NOW()";
    $stmt = $conn->prepare($progress_query);
    $stmt->bind_param("iii", $user_id, $course_id, $lesson_id);
    
    if ($stmt->execute()) {
        // Recalculate overall progress
        $total_lessons = $lessons->num_rows;
        $completed_lessons_query = "SELECT COUNT(*) as completed FROM course_progress 
                                   WHERE student_id = ? AND course_id = ? AND completed = 1";
        $stmt = $conn->prepare($completed_lessons_query);
        $stmt->bind_param("ii", $user_id, $course_id);
        $stmt->execute();
        $completed_result = $stmt->get_result()->fetch_assoc();
        $completed_lessons = $completed_result['completed'];
        
        $new_progress = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
        
        // Update enrollment progress
        $update_progress = "UPDATE enrollments SET progress = ? WHERE student_id = ? AND course_id = ?";
        $stmt = $conn->prepare($update_progress);
        $stmt->bind_param("iii", $new_progress, $user_id, $course_id);
        $stmt->execute();
        
        // Refresh course data
        $course['progress'] = $new_progress;
        $lessons->data_seek(0);
        
        $success_message = "Progress updated! You're now " . $new_progress . "% complete.";
    } else {
        $error_message = "Failed to update progress. Please try again.";
    }
}

// Get completion status for each lesson
$lesson_completion = [];
if ($lessons->num_rows > 0) {
    $lessons->data_seek(0);
    while ($lesson = $lessons->fetch_assoc()) {
        $completion_query = "SELECT completed FROM course_progress 
                            WHERE student_id = ? AND course_id = ? AND lesson_id = ?";
        $stmt = $conn->prepare($completion_query);
        $stmt->bind_param("iii", $user_id, $course_id, $lesson['id']);
        $stmt->execute();
        $completion_result = $stmt->get_result()->fetch_assoc();
        $lesson_completion[$lesson['id']] = $completion_result ? $completion_result['completed'] : 0;
    }
    $lessons->data_seek(0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($course['title']); ?> - Learning</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container-fluid mt-0">
        <div class="row">
            <!-- Course Content -->
            <div class="col-md-8">
                <!-- Success/Error Messages -->
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Enrollment Success Message -->
                <?php if (isset($_GET['enrolled'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-graduation-cap"></i> Payment received. You're enrolled!
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Course Header -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <?php if ($course['thumbnail']): ?>
                                    <img src="<?php echo htmlspecialchars($course['thumbnail']); ?>" 
                                         alt="Course thumbnail" class="img-fluid rounded">
                                <?php else: ?>
                                    <div class="bg-secondary rounded d-flex align-items-center justify-content-center" 
                                         style="height: 150px;">
                                        <i class="fas fa-book fa-2x text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-9">
                                <h2><?php echo htmlspecialchars($course['title']); ?></h2>
                                <p class="text-muted mb-2">By <?php echo htmlspecialchars($course['instructor_name']); ?></p>
                                <p class="text-muted mb-2">Category: <?php echo htmlspecialchars($course['category_name']); ?></p>
                                <p class="mb-3"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                                
                                <!-- Progress Bar -->
                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                    <label class="form-label">Your Progress: <span id="overallProgressText"><?php echo $course['progress']; ?></span>%</label>
                                    <div class="progress" style="flex:1; margin-left:12px;">
                                        <div id="overallProgressBar" class="progress-bar bg-success" style="width: <?php echo $course['progress']; ?>%">
                                            <span id="overallProgressBarText"><?php echo $course['progress']; ?>%</span>
                                        </div>
                                    </div>
                                    <a href="student_course_sections.php?course_id=<?php echo $course_id; ?>" class="btn btn-primary ms-3"><i class="fas fa-play"></i> Continue Learning</a>
                                    <a href="student_learn.php?id=<?php echo $course_id; ?>" class="btn btn-outline-primary ms-2">Open Learner</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course Content -->
                <?php if (!empty($lessons_list)): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-play-circle"></i> Course Lessons
                            </h5>
                        </div>
                        <div class="card-body" id="learn">
                            <!-- Lesson Viewer -->
                            <div class="mb-4">
                                <div class="border rounded p-3">
                                    <h5 class="mb-2"><?php echo $active_lesson ? htmlspecialchars($active_lesson['title']) : 'No lesson available'; ?></h5>
                                    <p class="text-muted mb-3"><?php echo $active_lesson ? htmlspecialchars($active_lesson['description']) : ''; ?></p>
                                    <div>
                                        <?php if ($active_lesson && !empty($active_lesson['video_url'])): ?>
                                            <?php 
                                                $vurl = htmlspecialchars($active_lesson['video_url']);
                                                $lower = strtolower($active_lesson['video_url']);
                                                $is_mp4 = str_ends_with($lower, '.mp4') || str_ends_with($lower, '.webm') || str_ends_with($lower, '.ogg');
                                                $is_youtube = (strpos($lower, 'youtube.com') !== false) || (strpos($lower, 'youtu.be') !== false);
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
                                            ?>
                                            <?php if ($is_youtube): ?>
                                                <div class="ratio ratio-16x9">
                                                    <iframe src="<?php echo htmlspecialchars(to_embed($active_lesson['video_url'])); ?>" allowfullscreen></iframe>
                                                </div>
                                            <?php elseif ($is_mp4): ?>
                                                <video class="w-100" controls>
                                                    <source src="<?php echo $vurl; ?>">
                                                </video>
                                            <?php else: ?>
                                                <div class="ratio ratio-16x9">
                                                    <iframe src="<?php echo $vurl; ?>" allowfullscreen></iframe>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center rounded">
                                                <div class="text-muted"><i class="fas fa-video"></i> No video for this lesson</div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <div>
                                            <?php if ($active_index > 0): ?>
                                                <a class="btn btn-outline-secondary btn-sm" href="student_course_view.php?id=<?php echo $course_id; ?>&lesson_id=<?php echo (int)$lessons_list[$active_index-1]['id']; ?>"><i class="fas fa-arrow-left"></i> Prev</a>
                                            <?php endif; ?>
                                            <?php if ($active_index >= 0 && $active_index < count($lessons_list)-1): ?>
                                                <a class="btn btn-outline-secondary btn-sm" href="student_course_view.php?id=<?php echo $course_id; ?>&lesson_id=<?php echo (int)$lessons_list[$active_index+1]['id']; ?>">Next <i class="fas fa-arrow-right"></i></a>
                                            <?php endif; ?>
                                            <a class="btn btn-outline-primary btn-sm" href="student_course_view.php?id=<?php echo $course_id; ?>&start=1"><i class="fas fa-redo"></i> Resume</a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="mb-4">
                                <div class="border rounded p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="m-0"><i class="fas fa-sticky-note"></i> My Notes</h6>
                                        <small class="text-muted">Notes are saved per lesson</small>
                                    </div>
                                    <textarea id="lessonNotes" class="form-control" rows="4" placeholder="Write your notes here..."></textarea>
                                    <div class="text-end mt-2">
                                        <button class="btn btn-sm btn-primary" id="saveNotesBtn"><i class="fas fa-save"></i> Save Notes</button>
                                        <span id="saveNotesStatus" class="text-muted ms-2" style="display:none;">Saved</span>
                                    </div>
                                </div>
                            </div>

                            <?php foreach ($lessons_list as $lessonIndex => $lesson): ?>
                                <div class="lesson-item border rounded p-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="fas fa-<?php echo $lesson_completion[$lesson['id']] ? 'check-circle text-success' : 'circle text-muted'; ?>"></i>
                                                <?php echo htmlspecialchars($lesson['title']); ?>
                                            </h6>
                                            <p class="text-muted mb-2"><?php echo htmlspecialchars($lesson['description']); ?></p>
                                            <?php if ($lesson['duration'] > 0): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock"></i> <?php echo $lesson['duration']; ?> minutes
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <?php if ($lesson_completion[$lesson['id']]): ?>
                                                <span class="badge bg-success lesson-completed-badge" data-lesson-id="<?php echo $lesson['id']; ?>">Completed</span>
                                            <?php else: ?>
                                                <a href="student_course_view.php?id=<?php echo $course_id; ?>&lesson_id=<?php echo (int)$lesson['id']; ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-play"></i> View Lesson
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                        </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Course Materials -->
                <?php if ($materials->num_rows > 0): ?>
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-file-alt"></i> Course Materials
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php while ($material = $materials->fetch_assoc()): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="border rounded p-3">
                                            <h6 class="mb-2"><?php echo htmlspecialchars($material['title']); ?></h6>
                                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($material['description']); ?></p>
                                            <a href="<?php echo htmlspecialchars($material['file_path']); ?>" 
                                               class="btn btn-outline-primary btn-sm" target="_blank">
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Course Navigation</h6>
                    </div>
                    <div class="card-body">
                        <a href="student_courses.php" class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-arrow-left"></i> Back to My Courses
                        </a>
                        <a href="course_details.php?id=<?php echo $course_id; ?>" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-info-circle"></i> Course Details
                        </a>
                        <a href="student_course_sections.php?course_id=<?php echo $course_id; ?>" class="btn btn-outline-success w-100 mt-2">
                            <i class="fas fa-list"></i> Sections View
                        </a>
                    </div>
                </div>

                <!-- Progress Summary -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h6 class="mb-0">Your Progress</h6>
                    </div>
                    <div class="card-body text-center">
                        <div class="progress-circle mb-3">
                            <div class="display-4 text-primary"><?php echo $course['progress']; ?>%</div>
                            <div class="text-muted">Complete</div>
                        </div>
                        <p class="text-muted small">
                            Enrolled: <?php echo date('M j, Y', strtotime($course['enrolled_at'])); ?>
                        </p>
                        <?php if ((int)$course['progress'] >= 100): ?>
                            <a href="certificate.php?course_id=<?php echo $course_id; ?>" class="btn btn-success w-100 mt-2">
                                <i class="fas fa-certificate"></i> Download Certificate
                            </a>
                        <?php else: ?>
                            <button class="btn btn-outline-secondary w-100 mt-2" disabled title="Complete all lessons to unlock certificate">
                                <i class="fas fa-certificate"></i> Certificate locked (100% required)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Minimal PHP-priority notification fallback if JS module not loaded
        if (typeof window.showNotification !== 'function') {
            window.showNotification = function(message) {
                try {
                    alert(message);
                } catch (e) {}
            };
        }
    </script>
    <script src="assets/js/main.js"></script>
</body>
</html>
