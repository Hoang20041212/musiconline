<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

// ── Lấy thông tin user hiện tại (avatar, full_name) cho navbar ──
$navUserAvatar = 'default.jpg';
$navUnread     = 0;
if (isLoggedIn()) {
    try {
        $uStmt = $pdo->prepare("SELECT avatar, full_name, username FROM users WHERE id = ?");
        $uStmt->execute([$_SESSION['user_id']]);
        if ($u = $uStmt->fetch()) {
            $navUserAvatar = !empty($u['avatar']) ? $u['avatar'] : 'default.jpg';
        }
        $nStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $nStmt->execute([$_SESSION['user_id']]);
        $navUnread = (int)$nStmt->fetchColumn();
    } catch (Exception $e) {
        // Bảng notifications có thể chưa tồn tại — bỏ qua
    }
}
$navIsLogged = isLoggedIn();
$navIsAdmin  = isAdmin();
$navName     = displayName();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music Online - Nghe nhạc trực tuyến</title>
    <link rel="stylesheet" href="/music_website/assets/css/style.css">
    <link rel="stylesheet" href="/music_website/assets/css/navbar.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="main-header main-nav-v2">
        <div class="container nav-container">
            <a href="/music_website/index.php" class="logo nav-logo">
                <i class="fas fa-headphones"></i> <span>Music Online</span>
            </a>

            <!-- Hamburger (mobile) -->
            <button class="mobile-menu-toggle" type="button"
                    aria-label="Mở menu"
                    onclick="this.classList.toggle('is-open'); document.getElementById('navMain').classList.toggle('is-open');">
                <i class="fas fa-bars"></i>
            </button>

            <nav class="main-nav nav-links" id="navMain">
                <a href="/music_website/index.php" class="nav-link">
                    <i class="fas fa-home"></i> <span>Trang chủ</span>
                </a>
                <a href="/music_website/search.php" class="nav-link">
                    <i class="fas fa-search"></i> <span>Tìm kiếm</span>
                </a>

                <?php if ($navIsLogged): ?>
                    <a href="/music_website/playlist.php" class="nav-link">
                        <i class="fas fa-list-ul"></i> <span>Playlist</span>
                    </a>
                    <a href="/music_website/upload.php" class="nav-link">
                        <i class="fas fa-cloud-upload-alt"></i> <span>Đăng nhạc</span>
                    </a>
                    <a href="/music_website/notifications.php" class="nav-link nav-bell" title="Thông báo">
                        <i class="fas fa-bell"></i> <span class="nav-link-text">Thông báo</span>
                        <?php if ($navUnread > 0): ?>
                            <span class="nav-badge"><?php echo $navUnread > 9 ? '9+' : $navUnread; ?></span>
                        <?php endif; ?>
                    </a>

                    <?php if ($navIsAdmin): ?>
                        <a href="/music_website/admin/" class="nav-link nav-link-admin">
                            <i class="fas fa-shield-alt"></i> <span>Quản trị</span>
                        </a>
                    <?php endif; ?>

                    <a href="/music_website/profile.php" class="nav-link nav-account" title="Tài khoản">
                        <img class="nav-avatar"
                             src="/music_website/assets/images/<?php echo htmlspecialchars($navUserAvatar); ?>"
                             alt=""
                             onerror="this.src='/music_website/assets/images/default.jpg'">
                        <span class="nav-account-name"><?php echo htmlspecialchars($navName); ?><?php if ($navIsAdmin): ?> <i class="fas fa-check-circle verified-badge"></i><?php endif; ?></span>
                    </a>
                    <a href="/music_website/logout.php" class="nav-link nav-link-ghost" data-spa-skip>
                        <i class="fas fa-sign-out-alt"></i> <span>Đăng xuất</span>
                    </a>
                <?php else: ?>
                    <a href="/music_website/login.php" class="nav-link" data-spa-skip>
                        <i class="fas fa-sign-in-alt"></i> <span>Đăng nhập</span>
                    </a>
                    <a href="/music_website/register.php" class="nav-link nav-link-primary" data-spa-skip>
                        <i class="fas fa-user-plus"></i> <span>Đăng ký</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="container">
