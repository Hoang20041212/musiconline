<?php require_once 'includes/header.php';
requireLogin();

$user = getCurrentUser($pdo);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_info') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        if (empty($email)) {
            $error = 'Email không được để trống.';
        } else {
            // Kiểm tra email trùng
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            if ($stmt->fetch()) {
                $error = 'Email đã được sử dụng.';
            } else {
                // Upload avatar
                $avatar = $user['avatar'];
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
                    if ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                        $error = 'Ảnh đại diện không được quá 2MB.';
                    } else {
                        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                            $avatar_name = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                            move_uploaded_file($_FILES['avatar']['tmp_name'], 'assets/images/' . $avatar_name);
                            $avatar = $avatar_name;
                        }
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE users SET full_name=?, email=?, avatar=? WHERE id=?");
                $stmt->execute([$full_name, $email, $avatar, $_SESSION['user_id']]);
                // Update session display name
                $_SESSION['full_name'] = $full_name;
                $success = 'Cập nhật thông tin thành công!';
                $user = getCurrentUser($pdo);
            }
        }
    }
    
    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password)) {
            $error = 'Vui lòng nhập đầy đủ thông tin.';
        } elseif (!password_verify($current_password, $user['password'])) {
            $error = 'Mật khẩu hiện tại không đúng.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $_SESSION['user_id']]);
            $success = 'Đổi mật khẩu thành công!';
        }
    }
}

// Lấy bài hát user đã đăng
$stmt = $pdo->prepare("SELECT songs.*, categories.name as category_name FROM songs LEFT JOIN categories ON songs.category_id = categories.id WHERE songs.uploaded_by = ? ORDER BY songs.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$my_songs = $stmt->fetchAll();
?>

<section class="section">
    <h2><i class="fas fa-user-cog"></i> Tài khoản của tôi</h2>
    
    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="profile-grid">
        <!-- Thông tin cá nhân -->
        <div class="profile-card">
            <h3><i class="fas fa-id-card"></i> Thông tin cá nhân</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_info">
                <div class="profile-avatar-section">
                    <img src="assets/images/<?php echo htmlspecialchars($user['avatar']); ?>" alt="Avatar" class="profile-avatar" style="width:80px;height:80px;max-width:80px;max-height:80px;object-fit:cover;border-radius:50%;">
                    <div class="form-group">
                        <label>Đổi ảnh đại diện</label>
                        <input type="file" name="avatar" accept="image/*">
                        <small style="color:#888;">Khuyên dùng ảnh vuông, tối đa 2MB</small>
                    </div>
                </div>
                <div class="form-group">
                    <label>Tên đăng nhập</label>
                    <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Họ và tên</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Ngày tham gia</label>
                    <input type="text" value="<?php echo date('d/m/Y', strtotime($user['created_at'])); ?>" disabled>
                </div>
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            </form>
        </div>

        <!-- Đổi mật khẩu -->
        <div class="profile-card">
            <h3><i class="fas fa-lock"></i> Đổi mật khẩu</h3>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label>Mật khẩu hiện tại</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>Mật khẩu mới</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Xác nhận mật khẩu mới</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
            </form>
        </div>
    </div>

    <!-- Bài hát đã đăng -->
    <div class="profile-card" style="margin-top:20px;">
        <h3><i class="fas fa-music"></i> Bài hát tôi đã đăng</h3>
        <a href="upload.php" class="btn btn-primary" style="margin-bottom:15px;display:inline-block;">
            <i class="fas fa-upload"></i> Đăng bài hát mới
        </a>
        <?php if (empty($my_songs)): ?>
            <p style="color:#888;">Bạn chưa đăng bài hát nào.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr><th>Tên bài hát</th><th>Thể loại</th><th>Trạng thái</th><th>Ngày đăng</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($my_songs as $s): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($s['title']); ?></td>
                        <td><?php echo htmlspecialchars($s['category_name'] ?? 'Chưa phân loại'); ?></td>
                        <td>
                            <?php if ($s['status'] === 'approved'): ?>
                                <span style="color:#28a745;"><i class="fas fa-check-circle"></i> Đã duyệt</span>
                            <?php elseif ($s['status'] === 'rejected'): ?>
                                <span style="color:#dc3545;"><i class="fas fa-times-circle"></i> Từ chối</span>
                            <?php else: ?>
                                <span style="color:#ffc107;"><i class="fas fa-clock"></i> Chờ duyệt</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($s['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
