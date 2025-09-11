<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Unauthenticated']);
    exit;
}

$mode = isset($_GET['mode']) ? $_GET['mode'] : '';

try {
    if ($mode === 'student_course') {
        require_role('student');
        $student_id = $_SESSION['user_id'];
        $course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
        if ($course_id <= 0) throw new Exception('Invalid course');

        $stmt = $conn->prepare("SELECT progress, enrolled_at, completed_at FROM enrollments WHERE student_id = ? AND course_id = ?");
        $stmt->bind_param('ii', $student_id, $course_id);
        $stmt->execute();
        $en = $stmt->get_result()->fetch_assoc();
        if (!$en) throw new Exception('Not enrolled');

        echo json_encode(['success' => true, 'progress' => (int)round($en['progress'])]);
        exit;
    }

    if ($mode === 'instructor_course') {
        require_role('instructor');
        $instructor_id = $_SESSION['user_id'];
        $course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
        if ($course_id <= 0) throw new Exception('Invalid course');

        // Verify ownership
        $stmt = $conn->prepare("SELECT id FROM courses WHERE id = ? AND instructor_id = ?");
        $stmt->bind_param('ii', $course_id, $instructor_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) throw new Exception('Forbidden');

        $stmt = $conn->prepare("SELECT u.id AS student_id, u.name, e.progress FROM enrollments e JOIN users u ON u.id = e.student_id WHERE e.course_id = ? ORDER BY u.name");
        $stmt->bind_param('i', $course_id);
        $stmt->execute();
        $rs = $stmt->get_result();
        $rows = [];
        while ($r = $rs->fetch_assoc()) { $rows[] = ['student_id' => (int)$r['student_id'], 'name' => $r['name'], 'progress' => (int)round($r['progress'])]; }
        echo json_encode(['success' => true, 'students' => $rows]);
        exit;
    }

    if ($mode === 'admin_overview') {
        require_role('admin');
        $stats = $conn->query("SELECT (SELECT COUNT(*) FROM users WHERE role='student') AS students, (SELECT COUNT(*) FROM users WHERE role='instructor') AS instructors, (SELECT COUNT(*) FROM courses) AS courses, (SELECT COUNT(*) FROM enrollments) AS enrollments")->fetch_assoc();
        echo json_encode(['success' => true, 'stats' => $stats]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid mode']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>


