<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Fetch featured courses
$featured_courses_query = "SELECT c.*, u.name as instructor_name, 
                          (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrollment_count
                          FROM courses c 
                          JOIN users u ON c.instructor_id = u.id 
                          WHERE c.status = 'approved' 
                          ORDER BY enrollment_count DESC 
                          LIMIT 6";
$featured_courses = $conn->query($featured_courses_query);

// Fetch categories
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories = $conn->query($categories_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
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
                    <li class="nav-item">
                        <a class="nav-link" href="categories.php">Categories</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo $_SESSION['name']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <?php if ($_SESSION['role'] == 'student'): ?>
                                    <li><a class="dropdown-item" href="student/dashboard.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="student/enrolled_courses.php">My Courses</a></li>
                                <?php elseif ($_SESSION['role'] == 'instructor'): ?>
                                    <li><a class="dropdown-item" href="instructor/dashboard.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="instructor/my_courses.php">My Courses</a></li>
                                <?php elseif ($_SESSION['role'] == 'admin'): ?>
                                    <li><a class="dropdown-item" href="admin/dashboard.php">Admin Dashboard</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold">Learn Without Limits</h1>
                    <p class="lead">Start, switch, or advance your career with thousands of courses from expert instructors.</p>
                    <a href="courses.php" class="btn btn-light btn-lg">Explore Courses</a>
                </div>
                <div class="col-lg-6">
                    <img src="assets/images/hero-image.svg" alt="Learning" class="img-fluid">
                </div>
            </div>
        </div>
    </div>

    <!-- Featured Courses -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Featured Courses</h2>
            <div class="row">
                <?php while ($course = $featured_courses->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <img src="<?php echo $course['thumbnail'] ?: 'assets/images/default-course.jpg'; ?>" 
                                 class="card-img-top" alt="<?php echo $course['title']; ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $course['title']; ?></h5>
                                <p class="card-text text-muted"><?php echo substr($course['description'], 0, 100); ?>...</p>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <i class="fas fa-user"></i> <?php echo $course['instructor_name']; ?>
                                    </small>
                                </p>
                                <p class="card-text">
                                    <small class="text-muted">
                                        <i class="fas fa-users"></i> <?php echo $course['enrollment_count']; ?> students enrolled
                                    </small>
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="h5 text-primary mb-0">
                                        <?php echo $course['price'] > 0 ? '$' . $course['price'] : 'Free'; ?>
                                    </span>
                                    <a href="course_details.php?id=<?php echo $course['id']; ?>" 
                                       class="btn btn-outline-primary">View Course</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="courses.php" class="btn btn-primary btn-lg">View All Courses</a>
            </div>
        </div>
    </section>

    <!-- Categories -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Browse by Category</h2>
            <div class="row">
                <?php while ($category = $categories->fetch_assoc()): ?>
                    <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                        <a href="courses.php?category=<?php echo $category['id']; ?>" 
                           class="text-decoration-none">
                            <div class="card text-center h-100 shadow-sm">
                                <div class="card-body">
                                    <i class="fas fa-<?php echo $category['icon'] ?: 'book'; ?> fa-3x text-primary mb-3"></i>
                                    <h5 class="card-title"><?php echo $category['name']; ?></h5>
                                    <p class="card-text text-muted"><?php echo $category['description']; ?></p>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>E-Learning Platform</h5>
                    <p>Empowering learners worldwide with quality education.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p>&copy; 2024 E-Learning Platform. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html> 