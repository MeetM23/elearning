<?php
$page_title = 'E-Learning Platform';
require_once __DIR__ . '/includes/header.php';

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

<?php include __DIR__ . '/includes/footer.php'; ?>