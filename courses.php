<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$price_filter = isset($_GET['price']) ? $_GET['price'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Build the query
$where_conditions = ["c.status = 'approved'"];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $param_types .= 'ss';
}

if ($category > 0) {
    $where_conditions[] = "c.category_id = ?";
    $params[] = $category;
    $param_types .= 'i';
}

if ($price_filter === 'free') {
    $where_conditions[] = "c.price = 0";
} elseif ($price_filter === 'paid') {
    $where_conditions[] = "c.price > 0";
}

$where_clause = implode(' AND ', $where_conditions);

// Determine sort order
$sort_clause = 'c.created_at DESC';
switch ($sort) {
    case 'oldest':
        $sort_clause = 'c.created_at ASC';
        break;
    case 'price_low':
        $sort_clause = 'c.price ASC';
        break;
    case 'price_high':
        $sort_clause = 'c.price DESC';
        break;
    case 'popular':
        $sort_clause = 'enrollment_count DESC';
        break;
    case 'rating':
        $sort_clause = 'avg_rating DESC';
        break;
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM courses c 
                WHERE $where_clause";
$stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$total_courses = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_courses / $per_page);

// Get courses with additional data
$courses_query = "SELECT c.*, u.name as instructor_name, cat.name as category_name,
                  (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id) as enrollment_count,
                  (SELECT AVG(rating) FROM reviews WHERE course_id = c.id) as avg_rating,
                  (SELECT COUNT(*) FROM reviews WHERE course_id = c.id) as review_count
                  FROM courses c
                  JOIN users u ON c.instructor_id = u.id
                  JOIN categories cat ON c.category_id = cat.id
                  WHERE $where_clause
                  ORDER BY $sort_clause
                  LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;
$param_types .= 'ii';

$stmt = $conn->prepare($courses_query);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$courses = $stmt->get_result();

// Get categories for filter
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories = $conn->query($categories_query);

// Check if user is enrolled in courses
$enrolled_courses = [];
if (is_logged_in()) {
    $enrolled_query = "SELECT course_id FROM enrollments WHERE student_id = ?";
    $stmt = $conn->prepare($enrolled_query);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $enrolled_result = $stmt->get_result();
    while ($row = $enrolled_result->fetch_assoc()) {
        $enrolled_courses[] = $row['course_id'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - E-Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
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
                        <a class="nav-link active" href="courses.php">Courses</a>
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

    <div class="container mt-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="h3">Browse Courses</h1>
                <p class="text-muted">Discover thousands of courses from expert instructors</p>
            </div>
        </div>

        <!-- Search and Filters -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search Courses</label>
                                <input type="text" class="form-control" id="search" name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="Search by title or description...">
                            </div>
                            <div class="col-md-3">
                                <label for="category" class="form-label">Category</label>
                                <select class="form-select" id="category" name="category">
                                    <option value="0">All Categories</option>
                                    <?php while ($cat = $categories->fetch_assoc()): ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                                <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo $cat['name']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="price" class="form-label">Price</label>
                                <select class="form-select" id="price" name="price">
                                    <option value="">All Prices</option>
                                    <option value="free" <?php echo $price_filter === 'free' ? 'selected' : ''; ?>>Free</option>
                                    <option value="paid" <?php echo $price_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="sort" class="form-label">Sort By</label>
                                <select class="form-select" id="sort" name="sort">
                                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest</option>
                                    <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                                    <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                                </select>
                            </div>
                            <div class="col-md-1">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Results Summary -->
        <div class="row mb-4">
            <div class="col-12">
                <p class="text-muted">
                    Showing <?php echo $total_courses; ?> course<?php echo $total_courses != 1 ? 's' : ''; ?>
                    <?php if (!empty($search) || $category > 0 || !empty($price_filter)): ?>
                        matching your criteria
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Courses Grid -->
        <div class="row">
            <?php if ($courses->num_rows > 0): ?>
                <?php while ($course = $courses->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 shadow-sm">
                            <img src="<?php echo $course['thumbnail'] ?: 'assets/images/default-course.jpg'; ?>" 
                                 class="card-img-top" alt="<?php echo $course['title']; ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo $course['title']; ?></h5>
                                <p class="card-text text-muted"><?php echo substr($course['description'], 0, 100); ?>...</p>
                                
                                <div class="mb-2">
                                    <span class="badge bg-secondary"><?php echo $course['category_name']; ?></span>
                                    <?php if ($course['avg_rating']): ?>
                                        <span class="badge bg-warning">
                                            <i class="fas fa-star"></i> <?php echo number_format($course['avg_rating'], 1); ?>
                                            (<?php echo $course['review_count']; ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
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
                                    
                                    <?php if (in_array($course['id'], $enrolled_courses)): ?>
                                        <a href="course_details.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-success btn-sm">
                                            <i class="fas fa-play"></i> Continue Learning
                                        </a>
                                    <?php else: ?>
                                        <a href="course_details.php?id=<?php echo $course['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye"></i> View Course
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h4>No courses found</h4>
                        <p class="text-muted">Try adjusting your search criteria or browse all courses</p>
                        <a href="courses.php" class="btn btn-primary">Browse All Courses</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="row mt-4">
                <div class="col-12">
                    <nav aria-label="Course pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                        Previous
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                        Next
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html> 