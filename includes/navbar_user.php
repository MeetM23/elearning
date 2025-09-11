<?php if (isset($_SESSION['user_id'])): ?>
    <ul class="navbar-nav">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                <?php if (!empty($_SESSION['profile_image'])): ?>
                    <img src="<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" alt="avatar" class="rounded-circle me-2" style="width:24px;height:24px;object-fit:cover;">
                <?php else: ?>
                    <i class="fas fa-user me-1"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($_SESSION['name']); ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'student'): ?>
                    <li><a class="dropdown-item" href="student_dashboard.php">Dashboard</a></li>
                    <li><a class="dropdown-item" href="student_courses.php">My Courses</a></li>
                <?php elseif (!empty($_SESSION['role']) && $_SESSION['role'] === 'instructor'): ?>
                    <li><a class="dropdown-item" href="instructor_dashboard.php">Dashboard</a></li>
                    <li><a class="dropdown-item" href="instructor_courses.php">My Courses</a></li>
                <?php elseif (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <li><a class="dropdown-item" href="admin_dashboard.php">Admin Dashboard</a></li>
                <?php endif; ?>
                <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </li>
    </ul>
<?php else: ?>
    <div class="navbar-nav">
        <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
        <a href="register.php" class="btn btn-light btn-sm ms-2">Register</a>
    </div>
<?php endif; ?>


