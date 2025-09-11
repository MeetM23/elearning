<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');

// Student only
require_role('student');

$student_id = $_SESSION['user_id'];

// Ensure notes table exists
$conn->query("CREATE TABLE IF NOT EXISTS notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  lesson_id INT NOT NULL,
  content TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY unique_note (student_id, lesson_id)
)");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;
    if ($lesson_id <= 0) { echo json_encode(['success'=>false, 'notes'=>'']); exit; }
    $sql = "SELECT content FROM notes WHERE student_id = ? AND lesson_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $student_id, $lesson_id);
    $stmt->execute();
    $content = '';
    if ($res = $stmt->get_result()->fetch_assoc()) { $content = $res['content']; }
    echo json_encode(['success'=>true, 'notes'=>$content]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['lesson_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$lesson_id = (int)$input['lesson_id'];
$content = isset($input['notes']) ? trim($input['notes']) : '';

// Verify that lesson exists (and optionally student enrolled in course via join)
$lesson_sql = "SELECT l.id, l.course_id FROM lessons l WHERE l.id = ?";
$stmt = $conn->prepare($lesson_sql);
$stmt->bind_param('i', $lesson_id);
$stmt->execute();
$lesson = $stmt->get_result()->fetch_assoc();
if (!$lesson) { echo json_encode(['success'=>false, 'message'=>'Lesson not found']); exit; }

$enroll_sql = "SELECT 1 FROM enrollments WHERE student_id = ? AND course_id = ?";
$stmt = $conn->prepare($enroll_sql);
$stmt->bind_param('ii', $student_id, $lesson['course_id']);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) { echo json_encode(['success'=>false, 'message'=>'Not enrolled']); exit; }

$upsert = "INSERT INTO notes (student_id, lesson_id, content) VALUES (?, ?, ?)
           ON DUPLICATE KEY UPDATE content = VALUES(content)";
$stmt = $conn->prepare($upsert);
$stmt->bind_param('iis', $student_id, $lesson_id, $content);
$ok = $stmt->execute();

echo json_encode(['success' => $ok]);
?>

