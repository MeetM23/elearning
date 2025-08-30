<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Require instructor role
require_role('instructor');

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Fetch categories for dropdown
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories = $conn->query($categories_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize_input($_POST['title']);
    $description = sanitize_input($_POST['description']);
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $status = sanitize_input($_POST['status']);
    
    // Validation
    if (empty($title)) {
        $error = "Course title is required";
    } elseif (empty($description)) {
        $error = "Course description is required";
    } elseif ($category_id <= 0) {
        $error = "Please select a category";
    } elseif ($price < 0) {
        $error = "Price cannot be negative";
    } else {
        // Handle thumbnail upload
        $thumbnail_path = null;
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['thumbnail']['type'], $allowed_types)) {
                $error = "Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.";
            } elseif ($_FILES['thumbnail']['size'] > $max_size) {
                $error = "File size too large. Maximum size is 5MB.";
            } else {
                $upload_dir = '../uploads/thumbnails/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $file_extension;
                $thumbnail_path = 'uploads/thumbnails/' . $filename;
                
                if (!move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../' . $thumbnail_path)) {
                    $error = "Failed to upload thumbnail";
                }
            }
        }
        
        if (empty($error)) {
            // Insert course into database
            $insert_query = "INSERT INTO courses (title, description, instructor_id, category_id, price, thumbnail, status) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("ssiids", $title, $description, $user_id, $category_id, $price, $thumbnail_path, $status);
            
            if ($stmt->execute()) {
                $course_id = $conn->insert_id;
                $message = "Course created successfully!";
                
                // Redirect to course edit page if status is draft
                if ($status == 'draft') {
                    redirect("edit_course.php?id=" . $course_id);
                } else {
                    redirect("dashboard.php");
                }
            } else {
                $error = "Failed to create course. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Course - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .preview-image {
            max-width: 200px;
            max-height: 150px;
            object-fit: cover;
            border-radius: 8px;
        }
        .form-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .required-field::after {
            content: " *";
            color: red;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-graduation-cap"></i> E-Learning Platform
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../courses.php">Courses</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="create_course.php">Create Course</a></li>
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-plus-circle text-primary"></i> Create New Course</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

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

                <form method="POST" enctype="multipart/form-data" id="createCourseForm">
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h4 class="mb-3"><i class="fas fa-info-circle text-primary"></i> Basic Information</h4>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title" class="form-label required-field">Course Title</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" 
                                           required maxlength="200">
                                    <div class="form-text">Choose a clear, descriptive title for your course</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label required-field">Category</label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php while ($category = $categories->fetch_assoc()): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                    <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label required-field">Course Description</label>
                            <textarea class="form-control" id="description" name="description" rows="6" 
                                      required maxlength="2000"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                            <div class="form-text">Describe what students will learn in this course</div>
                        </div>
                    </div>

                    <!-- Pricing & Status -->
                    <div class="form-section">
                        <h4 class="mb-3"><i class="fas fa-dollar-sign text-primary"></i> Pricing & Status</h4>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="price" class="form-label">Price ($)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="price" name="price" 
                                               value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '0.00'; ?>" 
                                               min="0" step="0.01">
                                    </div>
                                    <div class="form-text">Set to $0 for free courses</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Course Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="draft" <?php echo (isset($_POST['status']) && $_POST['status'] == 'draft') ? 'selected' : ''; ?>>Draft (Save for later)</option>
                                        <option value="pending" <?php echo (isset($_POST['status']) && $_POST['status'] == 'pending') ? 'selected' : ''; ?>>Submit for Review</option>
                                    </select>
                                    <div class="form-text">Draft courses are private. Pending courses will be reviewed by admin.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Thumbnail Upload -->
                    <div class="form-section">
                        <h4 class="mb-3"><i class="fas fa-image text-primary"></i> Course Thumbnail</h4>
                        
                        <div class="mb-3">
                            <label for="thumbnail" class="form-label">Course Thumbnail</label>
                            <input type="file" class="form-control" id="thumbnail" name="thumbnail" 
                                   accept="image/jpeg,image/png,image/gif,image/webp">
                            <div class="form-text">Recommended size: 800x600px. Max size: 5MB. Formats: JPG, PNG, GIF, WebP</div>
                        </div>
                        
                        <div id="thumbnailPreview" class="mt-3" style="display: none;">
                            <img id="previewImage" class="preview-image" src="" alt="Thumbnail preview">
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="form-section">
                        <div class="d-flex justify-content-between">
                            <button type="submit" name="action" value="draft" class="btn btn-outline-secondary">
                                <i class="fas fa-save"></i> Save as Draft
                            </button>
                            <div>
                                <a href="dashboard.php" class="btn btn-outline-danger me-2">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                                <button type="submit" name="action" value="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Create Course
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // Thumbnail preview
        document.getElementById('thumbnail').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('thumbnailPreview');
            const previewImage = document.getElementById('previewImage');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });

        // Form validation
        document.getElementById('createCourseForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const description = document.getElementById('description').value.trim();
            const category = document.getElementById('category_id').value;
            
            if (!title) {
                e.preventDefault();
                alert('Please enter a course title');
                return false;
            }
            
            if (!description) {
                e.preventDefault();
                alert('Please enter a course description');
                return false;
            }
            
            if (!category) {
                e.preventDefault();
                alert('Please select a category');
                return false;
            }
        });

        // Auto-save draft functionality
        let autoSaveTimer;
        const form = document.getElementById('createCourseForm');
        
        form.addEventListener('input', function() {
            clearTimeout(autoSaveTimer);
            autoSaveTimer = setTimeout(function() {
                // Auto-save draft functionality can be implemented here
                console.log('Auto-saving draft...');
            }, 3000);
        });
    </script>
</body>
</html> 