<?php
require_once 'includes/header.php';

$error = '';

if (isset($_GET['error']) && $_GET['error'] === 'banned') {
    $error = 'Tài khoản của bạn đã bị khóa do vi phạm quy định cộng đồng. Vui lòng liên hệ quản trị viên.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Kiểm tra tài khoản bị khóa
            if (!empty($user['is_banned'])) {
                if ($user['ban_until'] && strtotime($user['ban_until']) < time()) {
                    // Hết hạn ban, tự động mở khóa
                    $pdo->prepare("UPDATE users SET is_banned = 0, ban_until = NULL, ban_reason = NULL WHERE id = ?")
                        ->execute([$user['id']]);
                } else {
                    // Vẫn đang bị khóa
                    if ($user['ban_until']) {
                        $remaining = ceil((strtotime($user['ban_until']) - time()) / 86400);
                        $error = 'Tài khoản của bạn đã bị tạm khóa. Còn ' . $remaining . ' ngày nữa sẽ được mở khóa.';
                    } else {
                        $error = 'Tài khoản của bạn đã bị khóa vĩnh viễn do vi phạm quy định cộng đồng.';
                    }
                    // Không cho đăng nhập
                    $user = null;
                }
            }
            if ($user) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['full_name'] = $user['full_name'] ?? '';
                $_SESSION['role']      = $user['role'];
                header('Location: index.php');
                exit();
            }
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}
?>

<div class="form-container">
    <h2>Đăng nhập</h2>
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="POST" action="" data-spa-skip>
        <div class="form-group">
            <label for="username">Tên đăng nhập</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div class="form-group">
            <label for="password">Mật khẩu</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary">Đăng nhập</button>
    </form>
    <p>Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
</div>

<?php require_once 'includes/footer.php'; ?>
