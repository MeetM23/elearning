<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/auth.php';
$page_title = 'My Profile';

// Any logged-in role
if (!is_logged_in()) { redirect('login.php'); }

$user_id = $_SESSION['user_id'];

// Fetch current user data
$u = $conn->prepare("SELECT id, name, email, role, bio, profile_image FROM users WHERE id = ?");
$u->bind_param('i', $user_id);
$u->execute();
$user = $u->get_result()->fetch_assoc();
if (!$user) { redirect('login.php'); }

$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    if ($name === '' || $email === '') {
        $error = 'Name and Email are required.';
    } else {
        // Email uniqueness check
        $chk = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $chk->bind_param('si', $email, $user_id);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $error = 'Email already in use by another account.';
        } else {
            $upd = $conn->prepare("UPDATE users SET name = ?, email = ?, bio = ? WHERE id = ?");
            $upd->bind_param('sssi', $name, $email, $bio, $user_id);
            if ($upd->execute()) {
                $_SESSION['name'] = $name;
                $_SESSION['email'] = $email;
                $success = 'Profile updated.';
            } else {
                $error = 'Failed to update profile.';
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if ($new === '' || $confirm === '' || $current === '') {
        $error = 'All password fields are required.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $pwd = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $pwd->bind_param('i', $user_id);
        $pwd->execute();
        $row = $pwd->get_result()->fetch_assoc();
        if (!$row || !password_verify($current, $row['password'])) {
            $error = 'Current password is incorrect.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $up->bind_param('si', $hashed, $user_id);
            if ($up->execute()) { $success = 'Password changed.'; } else { $error = 'Failed to change password.'; }
        }
    }
}

// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_avatar'])) {
    if (!empty($_FILES['avatar']['name']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $dir = 'uploads/avatars/';
        if (!is_dir($dir)) { mkdir($dir, 0777, true); }
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (!in_array($ext, $allowed)) {
            $error = 'Invalid image type.';
        } else {
            $filename = 'u' . $user_id . '_' . time() . '.' . $ext;
            $path = $dir . $filename;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $path)) {
                $upd = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $upd->bind_param('si', $path, $user_id);
                if ($upd->execute()) {
                    $_SESSION['profile_image'] = $path;
                    $user['profile_image'] = $path;
                    $success = 'Profile image updated.';
                } else {
                    $error = 'Failed to update profile image.';
                }
            } else {
                $error = 'Upload failed.';
            }
        }
    } else {
        $error = 'Please select an image file.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>
    <div class="container my-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-body text-center">
                        <?php if (!empty($user['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="avatar" class="rounded mb-3" style="width:140px;height:140px;object-fit:cover;">
                        <?php else: ?>
                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mb-3" style="width:140px;height:140px;">
                                <i class="fas fa-user text-white" style="font-size:64px;"></i>
                            </div>
                        <?php endif; ?>
                        <h5 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h5>
                        <div class="text-muted mb-2"><?php echo htmlspecialchars($user['email']); ?></div>
                        <span class="badge bg-info text-dark text-uppercase"><?php echo htmlspecialchars($user['role']); ?></span>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Update Avatar</div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data">
                            <input type="file" name="avatar" accept="image/*" class="form-control mb-2">
                            <button class="btn btn-primary w-100" name="upload_avatar" type="submit"><i class="fas fa-upload"></i> Upload</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

                <div class="card mb-3">
                    <div class="card-header">Profile Information</div>
                    <div class="card-body">
                        <form method="post">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Bio (optional)</label>
                                    <textarea name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <div class="text-end mt-3">
                                <button class="btn btn-success" name="update_profile" type="submit"><i class="fas fa-save"></i> Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Change Password</div>
                    <div class="card-body">
                        <form method="post">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Confirm Password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                            </div>
                            <div class="text-end mt-3">
                                <button class="btn btn-warning" name="change_password" type="submit"><i class="fas fa-key"></i> Update Password</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

