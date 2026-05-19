<?php
// Admin sidebar — uses new admin-* classes
$current = $_SERVER['PHP_SELF'];
$pending_songs = 0;
$pending_reports = 0;
try {
    $pending_songs = $pdo->query("SELECT COUNT(*) FROM songs WHERE status='pending'")->fetchColumn();
} catch (Exception $e) {}
try {
    $pending_reports = $pdo->query("SELECT COUNT(*) FROM reports WHERE status='pending'")->fetchColumn();
} catch (Exception $e) {}

function adminNavActive($current, $needle) {
    return strpos($current, $needle) !== false ? 'active' : '';
}
?>
<aside class="admin-sidebar">
    <a href="/music_website/admin/" class="admin-brand">
        <i class="fas fa-cog"></i>
        <span>Admin Panel</span>
    </a>
    <nav class="admin-nav">
        <a href="/music_website/admin/" class="admin-nav-link <?php
            echo (strpos($current, 'admin/index') !== false || preg_match('#/admin/?$#', $current)) ? 'active' : '';
        ?>">
            <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
        </a>
        <a href="/music_website/admin/songs/" class="admin-nav-link <?php echo adminNavActive($current, 'admin/songs'); ?>">
            <i class="fas fa-music"></i> <span>Bài hát</span>
            <?php if ($pending_songs > 0): ?>
                <span class="admin-nav-badge"><?php echo $pending_songs; ?></span>
            <?php endif; ?>
        </a>
        <a href="/music_website/admin/categories/" class="admin-nav-link <?php echo adminNavActive($current, 'admin/categories'); ?>">
            <i class="fas fa-list"></i> <span>Thể loại</span>
        </a>
        <a href="/music_website/admin/singers/" class="admin-nav-link <?php echo adminNavActive($current, 'admin/singers'); ?>">
            <i class="fas fa-microphone"></i> <span>Ca sĩ</span>
        </a>
        <a href="/music_website/admin/comments/" class="admin-nav-link <?php
            echo (strpos($current, 'admin/comments') !== false || strpos($current, 'admin/ratings') !== false) ? 'active' : '';
        ?>">
            <i class="fas fa-comments"></i> <span>Bình luận & Đánh giá</span>
        </a>
        <a href="/music_website/admin/users/" class="admin-nav-link <?php echo adminNavActive($current, 'admin/users'); ?>">
            <i class="fas fa-users"></i> <span>Người dùng</span>
        </a>
        <a href="/music_website/admin/reports/" class="admin-nav-link <?php echo adminNavActive($current, 'admin/reports'); ?>">
            <i class="fas fa-flag"></i> <span>Báo cáo</span>
            <?php if ($pending_reports > 0): ?>
                <span class="admin-nav-badge"><?php echo $pending_reports; ?></span>
            <?php endif; ?>
        </a>

        <hr class="admin-nav-divider">

        <a href="/music_website/index.php" class="admin-nav-link">
            <i class="fas fa-home"></i> <span>Về trang chủ</span>
        </a>
    </nav>
</aside>
