<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /music_website/login.php');
        exit();
    }
    // Kiểm tra tài khoản bị khóa
    global $pdo;
    if ($pdo && isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT is_banned, ban_until FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if ($user && $user['is_banned']) {
            // Nếu tạm khóa và đã hết hạn thì tự động mở khóa
            if ($user['ban_until'] && strtotime($user['ban_until']) < time()) {
                $pdo->prepare("UPDATE users SET is_banned = 0, ban_until = NULL, ban_reason = NULL WHERE id = ?")
                    ->execute([$_SESSION['user_id']]);
            } else {
                // Vẫn đang bị khóa
                session_destroy();
                header('Location: /music_website/login.php?error=banned');
                exit();
            }
        }
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /music_website/admin/login.php');
        exit();
    }
}

function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Trả về tên hiển thị: full_name nếu có, fallback về username
function displayName($user = null) {
    if ($user && !empty($user['full_name'])) return $user['full_name'];
    if ($user && !empty($user['username'])) return $user['username'];
    if (!empty($_SESSION['full_name'])) return $_SESSION['full_name'];
    if (!empty($_SESSION['username'])) return $_SESSION['username'];
    return '';
}

// Trả về HTML tên + tick xanh nếu là admin
function displayNameWithBadge($name, $role = 'user') {
    $escaped = htmlspecialchars($name);
    if ($role === 'admin') {
        return $escaped . ' <i class="fas fa-check-circle verified-badge" title="Quản trị viên"></i>';
    }
    return $escaped;
}
?>
