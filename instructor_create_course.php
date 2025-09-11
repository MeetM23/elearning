<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Require instructor role
require_role('instructor');

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Ensure sections table exists (used by student/instructor pages)
$conn->query("CREATE TABLE IF NOT EXISTS course_sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT,
  `order` INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX(course_id), INDEX(`order`)
)");

// Get categories for dropdown
$categories_query = "SELECT id, name FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title']);
    $description = sanitize_input($_POST['description']);
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    
    // Validate input
    if (empty($title) || empty($description) || empty($category_id)) {
        $error = "Please fill in all required fields.";
    } else {
        // Handle thumbnail upload
        $thumbnail_path = '';
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/thumbnails/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $filename = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $upload_path)) {
                    $thumbnail_path = $upload_path;
                } else {
                    $error = "Failed to upload thumbnail.";
                }
            } else {
                $error = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
            }
        }
        
        if (empty($error)) {
            // Insert course into database
            $insert_query = "INSERT INTO courses (title, description, instructor_id, category_id, price, thumbnail, status, created_at) 
                           VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("ssiids", $title, $description, $user_id, $category_id, $price, $thumbnail_path);
            
            if ($stmt->execute()) {
                $new_course_id = $stmt->insert_id;

                // Insert any provided sections
                if (isset($_POST['section_title']) && is_array($_POST['section_title'])) {
                    $sec_titles = $_POST['section_title'];
                    $sec_contents = isset($_POST['section_content']) ? $_POST['section_content'] : [];
                    $sec_orders = isset($_POST['section_order']) ? $_POST['section_order'] : [];
                    $ins = $conn->prepare("INSERT INTO course_sections (course_id, title, content, `order`) VALUES (?, ?, ?, ?)");
                    foreach ($sec_titles as $idx => $st) {
                        $st = trim($st);
                        if ($st === '') { continue; }
                        $sc = isset($sec_contents[$idx]) ? trim($sec_contents[$idx]) : '';
                        $so = isset($sec_orders[$idx]) ? (int)$sec_orders[$idx] : $idx + 1;
                        $ins->bind_param('issi', $new_course_id, $st, $sc, $so);
                        $ins->execute();
                    }
                }

                $message = "Course created successfully!";
                // Redirect to instructor courses page after 2 seconds
                header("refresh:2;url=instructor_courses.php");
            } else {
                $error = "Failed to create course. Please try again.";
            }
        }
    }
}

// Check if editing existing course
$edit_mode = false;
$course_data = null;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $edit_mode = true;
    $course_id = (int)$_GET['id'];
    
    // Get course data
    $course_query = "SELECT * FROM courses WHERE id = ? AND instructor_id = ?";
    $stmt = $conn->prepare($course_query);
    $stmt->bind_param("ii", $course_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $course_data = $result->fetch_assoc();
    } else {
        redirect('instructor_courses.php');
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit Course' : 'Create Course'; ?> - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-graduation-cap"></i> E-Learning Platform
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">Courses</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-chalkboard-teacher"></i> <?php echo $_SESSION['name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="instructor_dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="instructor_courses.php">My Courses</a></li>
                            <li><a class="dropdown-item" href="instructor_create_course.php">Create Course</a></li>
                            <li><a class="dropdown-item" href="instructor_students.php">My Students</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">
                            <i class="fas fa-<?php echo $edit_mode ? 'edit' : 'plus'; ?>"></i>
                            <?php echo $edit_mode ? 'Edit Course' : 'Create New Course'; ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="title" class="form-label">Course Title *</label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo $edit_mode ? htmlspecialchars($course_data['title']) : ''; ?>" 
                                       required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="4" required><?php echo $edit_mode ? htmlspecialchars($course_data['description']) : ''; ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="category_id" class="form-label">Category *</label>
                                        <select class="form-select" id="category_id" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php while ($category = $categories_result->fetch_assoc()): ?>
                                                <option value="<?php echo $category['id']; ?>" 
                                                        <?php echo ($edit_mode && $course_data['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="price" class="form-label">Price ($)</label>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               step="0.01" min="0" 
                                               value="<?php echo $edit_mode ? $course_data['price'] : '0.00'; ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="thumbnail" class="form-label">Course Thumbnail</label>
                                <?php if ($edit_mode && $course_data['thumbnail']): ?>
                                    <div class="mb-2">
                                        <img src="<?php echo htmlspecialchars($course_data['thumbnail']); ?>" 
                                             alt="Current thumbnail" class="img-thumbnail" style="max-width: 200px;">
                                        <p class="text-muted small">Current thumbnail</p>
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="thumbnail" name="thumbnail" 
                                       accept="image/*">
                                <div class="form-text">Upload a thumbnail image (JPG, PNG, GIF). Max size: 2MB.</div>
                            </div>

                            <!-- Sections (optional) -->
                            <div class="card mt-4">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-list"></i> Sections (optional)</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted small">Add course sections now. You can manage them later too.</p>
                                    <?php 
                                        $preset_count = 5; 
                                        for ($i = 0; $i < $preset_count; $i++): ?>
                                        <div class="border rounded p-3 mb-3">
                                            <div class="row g-3">
                                                <div class="col-md-7">
                                                    <label class="form-label">Section Title</label>
                                                    <input type="text" name="section_title[]" class="form-control" placeholder="e.g., Introduction">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Order</label>
                                                    <input type="number" name="section_order[]" class="form-control" value="<?php echo $i+1; ?>">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label">Content (optional)</label>
                                                    <textarea name="section_content[]" class="form-control" rows="2" placeholder="Short text or link..."></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endfor; ?>

                                    <?php if ($edit_mode): ?>
                                        <hr>
                                        <h6 class="mb-2">Existing Sections</h6>
                                        <?php
                                            $sec_rs = $conn->prepare("SELECT * FROM course_sections WHERE course_id = ? ORDER BY `order`, id");
                                            $sec_rs->bind_param('i', $course_id);
                                            $sec_rs->execute();
                                            $existing = $sec_rs->get_result();
                                        ?>
                                        <?php if ($existing->num_rows === 0): ?>
                                            <div class="text-muted">No sections yet.</div>
                                        <?php else: ?>
                                            <ul class="list-group">
                                                <?php while ($s = $existing->fetch_assoc()): ?>
                                                    <li class="list-group-item d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <div class="fw-semibold"><?php echo htmlspecialchars($s['title']); ?></div>
                                                            <small class="text-muted">Order: <?php echo (int)$s['order']; ?> • ID: <?php echo (int)$s['id']; ?></small>
                                                            <?php if (!empty($s['content'])): ?><div class="text-muted mt-2" style="white-space:pre-wrap;">&nbsp;<?php echo nl2br(htmlspecialchars($s['content'])); ?></div><?php endif; ?>
                                                        </div>
                                                    </li>
                                                <?php endwhile; ?>
                                            </ul>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between mt-3">
                                <a href="instructor_courses.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Courses
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-<?php echo $edit_mode ? 'save' : 'plus'; ?>"></i>
                                    <?php echo $edit_mode ? 'Update Course' : 'Create Course'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 