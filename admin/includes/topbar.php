<?php
// Shared admin topbar
// Variables: $admin_page_title (string), $admin_page_icon (string, optional FA class)

$_admin_user_avatar = 'default.jpg';
$_admin_user_name   = $_SESSION['username'] ?? 'admin';
$_admin_full_name   = $_SESSION['full_name'] ?? '';
try {
    $_aStmt = $pdo->prepare("SELECT avatar, full_name FROM users WHERE id = ?");
    $_aStmt->execute([$_SESSION['user_id']]);
    if ($_au = $_aStmt->fetch()) {
        $_admin_user_avatar = !empty($_au['avatar']) ? $_au['avatar'] : 'default.jpg';
        if (!empty($_au['full_name'])) $_admin_full_name = $_au['full_name'];
    }
} catch (Exception $e) {}

$_admin_display = !empty($_admin_full_name) ? $_admin_full_name : $_admin_user_name;
$_page_title = $admin_page_title ?? 'Admin Panel';
$_page_icon  = $admin_page_icon  ?? 'fa-tachometer-alt';
?>
<header class="admin-topbar">
    <div style="display:flex;align-items:center;gap:14px;">
        <button class="admin-mobile-toggle" type="button"
                onclick="document.querySelector('.admin-sidebar').classList.toggle('open')">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="admin-page-title">
            <i class="fas <?php echo htmlspecialchars($_page_icon); ?>"></i>
            <?php echo htmlspecialchars($_page_title); ?>
        </h1>
    </div>
    <div class="admin-user-area">
        <span class="admin-user-greeting">Xin chào, <strong><?php echo htmlspecialchars($_admin_display); ?></strong></span>
        <img src="/music_website/assets/images/<?php echo htmlspecialchars($_admin_user_avatar); ?>"
             class="admin-user-avatar" alt=""
             onerror="this.src='/music_website/assets/images/default.jpg'">
        <a href="/music_website/admin/logout.php" class="admin-logout">
            <i class="fas fa-sign-out-alt"></i> Đăng xuất
        </a>
    </div>
</header>
