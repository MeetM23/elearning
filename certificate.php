<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

// Require student role
require_role('student');

$student_id = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($course_id <= 0) {
    redirect('student_courses.php');
}

// Verify enrollment and completion
$query = "SELECT e.progress, u.name AS student_name, c.title AS course_title
          FROM enrollments e
          JOIN users u ON u.id = e.student_id
          JOIN courses c ON c.id = e.course_id
          WHERE e.student_id = ? AND e.course_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('ii', $student_id, $course_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row || (int)round($row['progress']) < 100) {
    redirect('student_course_view.php?id=' . $course_id);
}

$student_name = $row['student_name'];
$course_title = $row['course_title'];
$date_issued = date('F j, Y');

// Generate a simple certificate number (could be improved)
$certificate_number = strtoupper(substr(md5($student_id . '|' . $course_id . '|' . $date_issued), 0, 10));

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f7f7f7; }
        .certificate {
            background: #fff;
            border: 6px solid #0d6efd;
            padding: 40px;
            max-width: 900px;
            margin: 40px auto;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }
        .certificate h1 { font-size: 2.2rem; letter-spacing: 2px; }
        .certificate h2 { font-size: 1.6rem; }
        .certificate .name { font-size: 1.8rem; font-weight: 700; }
        .certificate .meta { color: #6c757d; }
        .seal { width: 120px; height: 120px; border-radius: 50%; border: 6px solid #198754; display: flex; align-items: center; justify-content: center; color: #198754; font-weight: 800; font-size: 18px; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
        }
    </style>
    <script>
        function printCertificate() { window.print(); }
    </script>
    </head>
<body>
    <div class="container">
        <div class="certificate text-center">
            <div class="row align-items-center mb-4">
                <div class="col text-start">
                    <h1 class="m-0"><i class="fas fa-graduation-cap text-primary"></i> E-Learning</h1>
                </div>
                <div class="col-auto">
                    <div class="seal">CERTIFIED</div>
                </div>
            </div>

            <h2 class="mb-3">Certificate of Completion</h2>
            <p class="meta">Certificate No: <strong><?php echo $certificate_number; ?></strong></p>

            <p class="mt-4">This is to certify that</p>
            <div class="name mb-2"><?php echo htmlspecialchars($student_name); ?></div>
            <p>has successfully completed the course</p>
            <div class="name text-primary mb-2"><?php echo htmlspecialchars($course_title); ?></div>
            <p class="meta">Issued on <?php echo $date_issued; ?></p>

            <div class="d-flex justify-content-between mt-5">
                <div>
                    <div class="border-top pt-2" style="min-width: 220px;">Instructor Signature</div>
                </div>
                <div>
                    <div class="border-top pt-2" style="min-width: 220px;">Administrator Signature</div>
                </div>
            </div>

            <div class="mt-4 no-print">
                <a href="student_course_view.php?id=<?php echo $course_id; ?>" class="btn btn-outline-secondary me-2"><i class="fas fa-arrow-left"></i> Back to Course</a>
                <button class="btn btn-primary" onclick="printCertificate()"><i class="fas fa-print"></i> Print / Save as PDF</button>
            </div>
        </div>
    </div>
</body>
</html>

