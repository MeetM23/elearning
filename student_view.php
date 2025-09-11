<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

// Only instructors can view student profiles
require_role('instructor');
$instructor_id = $_SESSION['user_id'];

$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
if ($student_id <= 0) { redirect('instructor_students.php'); }

// Verify the student exists
$stmt = $conn->prepare("SELECT id, name, email, profile_image, created_at FROM users WHERE id = ? AND role = 'student'");
$stmt->bind_param('i', $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
if (!$student) { redirect('instructor_students.php'); }

// Verify access: student must be enrolled in at least one course of this instructor (or in provided course_id)
$access_sql = "SELECT COUNT(*) AS cnt FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? AND c.instructor_id = ?";
if ($course_id > 0) {
    $access_sql .= " AND c.id = ?";
    $stmt = $conn->prepare($access_sql);
    $stmt->bind_param('iii', $student_id, $instructor_id, $course_id);
} else {
    $stmt = $conn->prepare($access_sql);
    $stmt->bind_param('ii', $student_id, $instructor_id);
}
$stmt->execute();
$cnt = (int)$stmt->get_result()->fetch_assoc()['cnt'];
if ($cnt === 0) { redirect('instructor_students.php'); }

// Fetch student's enrollments with this instructor
$enroll_sql = "SELECT c.id, c.title, e.progress, e.enrolled_at FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? AND c.instructor_id = ? ORDER BY e.enrolled_at DESC";
$stmt = $conn->prepare($enroll_sql);
$stmt->bind_param('ii', $student_id, $instructor_id);
$stmt->execute();
$enrollments = $stmt->get_result();

$page_title = 'Student Profile';
require_once __DIR__ . '/includes/header.php';
?>
    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="m-0">Student Profile</h1>
            <a href="instructor_students.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <?php if (!empty($student['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($student['profile_image']); ?>" alt="avatar" class="rounded mb-3" style="width:140px;height:140px;object-fit:cover;">
                        <?php else: ?>
                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mb-3" style="width:140px;height:140px;">
                                <i class="fas fa-user text-white" style="font-size:64px;"></i>
                            </div>
                        <?php endif; ?>
                        <h5 class="mb-1"><?php echo htmlspecialchars($student['name']); ?></h5>
                        <div class="text-muted mb-2"><?php echo htmlspecialchars($student['email']); ?></div>
                        <small class="text-muted">Joined <?php echo date('M j, Y', strtotime($student['created_at'])); ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Enrollments with You</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($enrollments->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Course</th>
                                            <th>Enrolled</th>
                                            <th>Progress</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($e = $enrollments->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($e['title']); ?></td>
                                                <td><small class="text-muted"><?php echo date('M j, Y', strtotime($e['enrolled_at'])); ?></small></td>
                                                <td>
                                                    <div class="progress" style="height: 8px; width: 140px;">
                                                        <div class="progress-bar" style="width: <?php echo (int)$e['progress']; ?>%"></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="instructor_course_progress.php?course_id=<?php echo (int)$e['id']; ?>" class="btn btn-sm btn-outline-primary">Course Progress</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted m-0">No enrollments for this student with your courses.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>


