<?php
session_start();
require_once 'includes/db_connect.php';

// Get filter parameters
$subject = isset($_GET['subject']) ? (int)$_GET['subject'] : 0;
$price_type = isset($_GET['price_type']) ? $_GET['price_type'] : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 9999;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Build the query with filters
$where_conditions = ["c.status = 'approved'"];
$params = [];
$types = "";

if ($subject > 0) {
    $where_conditions[] = "c.category_id = ?";
    $params[] = $subject;
    $types .= "i";
}

if ($price_type === 'free') {
    $where_conditions[] = "c.price = 0";
} elseif ($price_type === 'paid') {
    $where_conditions[] = "c.price > 0";
}

if ($min_price > 0) {
    $where_conditions[] = "c.price >= ?";
    $params[] = $min_price;
    $types .= "d";
}

if ($max_price < 9999) {
    $where_conditions[] = "c.price <= ?";
    $params[] = $max_price;
    $types .= "d";
}

if (!empty($search)) {
    $where_conditions[] = "(c.title LIKE ? OR c.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$where_clause = implode(" AND ", $where_conditions);

// Build sort clause
$sort_clause = "ORDER BY ";
switch ($sort) {
    case 'price_low':
        $sort_clause .= "c.price ASC";
        break;
    case 'price_high':
        $sort_clause .= "c.price DESC";
        break;
    case 'newest':
    default:
        $sort_clause .= "c.created_at DESC";
        break;
}

$query = "SELECT c.*, u.name as instructor_name, cat.name as category_name
          FROM courses c 
          JOIN users u ON c.instructor_id = u.id 
          JOIN categories cat ON c.category_id = cat.id
          WHERE $where_clause
          $sort_clause";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Debug: Check if there are any courses at all
$total_courses_query = "SELECT COUNT(*) as total FROM courses WHERE status = 'approved'";
$total_result = $conn->query($total_courses_query);
$total_courses = $total_result->fetch_assoc()['total'];

// Debug: Check all courses regardless of status
$all_courses_query = "SELECT COUNT(*) as total FROM courses";
$all_result = $conn->query($all_courses_query);
$all_courses = $all_result->fetch_assoc()['total'];

// Debug: Check courses table structure
$sample_course_query = "SELECT * FROM courses LIMIT 1";
$sample_result = $conn->query($sample_course_query);
$sample_course = $sample_result->fetch_assoc();

// Get categories for filter dropdown
$categories_query = "SELECT id, name FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);

// Store categories in an array for later use
$categories_array = [];
$categories_result->data_seek(0);
while ($category = $categories_result->fetch_assoc()) {
    $categories_array[$category['id']] = $category['name'];
}

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'])) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
        header('Location: login.php');
        exit;
    }
    $student_id = $_SESSION['user_id'];
    $course_id = intval($_POST['course_id']);
    // Check if already enrolled
    $check = $conn->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
    $check->bind_param("ii", $student_id, $course_id);
    $check->execute();
    $already = $check->get_result()->num_rows > 0;
    if (!$already) {
        $enroll = $conn->prepare("INSERT INTO enrollments (student_id, course_id, enrolled_at, progress) VALUES (?, ?, NOW(), 0)");
        $enroll->bind_param("ii", $student_id, $course_id);
        $enroll->execute();
        $msg = "Enrolled successfully!";
    } else {
        $msg = "You are already enrolled in this course.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Available Courses</title>
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-graduation-cap"></i> E-Learning Platform
            </a>
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="student_dashboard.php">Dashboard</a>
                <a class="nav-link active" href="courses.php">Browse Courses</a>
                <a class="nav-link" href="student_courses.php">My Courses</a>
            </div>
            <div class="navbar-nav">
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'student'): ?>
                    <span class="navbar-text me-3">
                        <i class="fas fa-user-graduate"></i> <?php echo $_SESSION['name']; ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1 class="mb-4">Available Courses</h1>
        <?php if (isset($msg)): ?>
            <div class="alert alert-info"><?php echo $msg; ?></div>
        <?php endif; ?>

        <!-- Filter Bar -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-2">
                        <label for="subject" class="form-label">Subject</label>
                        <select class="form-select" id="subject" name="subject">
                            <option value="">All Subjects</option>
                            <?php while ($category = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($subject == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="price_type" class="form-label">Price Type</label>
                        <select class="form-select" id="price_type" name="price_type">
                            <option value="">All</option>
                            <option value="free" <?php echo ($price_type === 'free') ? 'selected' : ''; ?>>Free</option>
                            <option value="paid" <?php echo ($price_type === 'paid') ? 'selected' : ''; ?>>Paid</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="min_price" class="form-label">Min Price</label>
                        <input type="number" class="form-control" id="min_price" name="min_price" 
                               value="<?php echo $min_price > 0 ? $min_price : ''; ?>" step="0.01" min="0">
                    </div>
                    <div class="col-md-2">
                        <label for="max_price" class="form-label">Max Price</label>
                        <input type="number" class="form-control" id="max_price" name="max_price" 
                               value="<?php echo $max_price < 9999 ? $max_price : ''; ?>" step="0.01" min="0">
                    </div>
                    <div class="col-md-2">
                        <label for="sort" class="form-label">Sort By</label>
                        <select class="form-select" id="sort" name="sort">
                            <option value="newest" <?php echo ($sort === 'newest') ? 'selected' : ''; ?>>Newest</option>
                            <option value="price_low" <?php echo ($sort === 'price_low') ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_high" <?php echo ($sort === 'price_high') ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block w-100">Apply Filters</button>
                    </div>
                </form>
                
                <!-- Search Box -->
                <div class="row mt-3">
                    <div class="col-md-6">
                        <form method="GET" class="d-flex">
                            <input type="hidden" name="subject" value="<?php echo $subject; ?>">
                            <input type="hidden" name="price_type" value="<?php echo $price_type; ?>">
                            <input type="hidden" name="min_price" value="<?php echo $min_price > 0 ? $min_price : ''; ?>">
                            <input type="hidden" name="max_price" value="<?php echo $max_price < 9999 ? $max_price : ''; ?>">
                            <input type="hidden" name="sort" value="<?php echo $sort; ?>">
                            <input type="text" class="form-control me-2" name="q" placeholder="Search courses..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="btn btn-outline-primary">Search</button>
                        </form>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="courses.php" class="btn btn-outline-secondary">Reset Filters</a>
                    </div>
                </div>

                <!-- Active Filters Display -->
                <?php if ($subject > 0 || $price_type || $min_price > 0 || $max_price < 9999 || !empty($search)): ?>
                    <div class="mt-3">
                        <small class="text-muted">Active filters:</small>
                        <?php if ($subject > 0): ?>
                            <span class="badge bg-info me-1">Subject: <?php echo htmlspecialchars($categories_array[$subject] ?? 'Unknown'); ?></span>
                        <?php endif; ?>
                        <?php if ($price_type): ?>
                            <span class="badge bg-info me-1">Price: <?php echo ucfirst($price_type); ?></span>
                        <?php endif; ?>
                        <?php if ($min_price > 0): ?>
                            <span class="badge bg-info me-1">Min: $<?php echo $min_price; ?></span>
                        <?php endif; ?>
                        <?php if ($max_price < 9999): ?>
                            <span class="badge bg-info me-1">Max: $<?php echo $max_price; ?></span>
                        <?php endif; ?>
                        <?php if (!empty($search)): ?>
                            <span class="badge bg-info me-1">Search: "<?php echo htmlspecialchars($search); ?>"</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Results Count -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5><?php echo $result->num_rows; ?> course<?php echo $result->num_rows != 1 ? 's' : ''; ?> found</h5>
        </div>

        <!-- Debug Info (remove in production) -->
        <?php if ($result->num_rows == 0): ?>
            <div class="alert alert-info">
                <strong>Debug Info:</strong><br>
                Total courses in database: <?php echo $all_courses; ?><br>
                Total approved courses: <?php echo $total_courses; ?><br>
                <?php if ($sample_course): ?>
                    Sample course status: <?php echo htmlspecialchars($sample_course['status'] ?? 'No status field'); ?><br>
                <?php endif; ?>
                Query: <?php echo htmlspecialchars($query); ?><br>
                Where conditions: <?php echo htmlspecialchars($where_clause); ?><br>
                Sort: <?php echo htmlspecialchars($sort_clause); ?><br>
                Parameters: <?php echo !empty($params) ? implode(', ', $params) : 'None'; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php while ($course = $result->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <img src="<?php echo $course['thumbnail'] ?: 'assets/images/default-course.jpg'; ?>" class="card-img-top" style="height:200px;object-fit:cover;">
                        <div class="card-body">
                            <div class="mb-2">
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($course['category_name']); ?></span>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars(substr($course['description'], 0, 100)) . (strlen($course['description']) > 100 ? '...' : ''); ?></p>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-muted">By <?php echo htmlspecialchars($course['instructor_name']); ?></small>
                                <span class="badge <?php echo $course['price'] == 0 ? 'bg-success' : 'bg-primary'; ?>">
                                    <?php echo $course['price'] == 0 ? 'Free' : '$' . $course['price']; ?>
                                </span>
                            </div>
                            <a href="course_details.php?id=<?php echo $course['id']; ?>" class="btn btn-outline-primary w-100">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>