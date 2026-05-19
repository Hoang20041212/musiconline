<?php require_once 'includes/header.php';
requireLogin();

// Đánh dấu tất cả là đã đọc
if (isset($_GET['mark_all'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$_SESSION['user_id']]);
    header('Location: notifications.php'); exit();
}
// Xóa tất cả thông báo
if (isset($_GET['delete_all'])) {
    $pdo->prepare("DELETE FROM notifications WHERE user_id=?")->execute([$_SESSION['user_id']]);
    header('Location: notifications.php'); exit();
}
if (isset($_GET['mark'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([intval($_GET['mark']), $_SESSION['user_id']]);
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM notifications WHERE id=? AND user_id=?")->execute([intval($_GET['delete']), $_SESSION['user_id']]);
    header('Location: notifications.php'); exit();
}

$notifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$_SESSION['user_id']]);
$notifs = $notifs->fetchAll();

$unread = array_filter($notifs, fn($n) => !$n['is_read']);

$icons = [
    'approved' => ['fas fa-check-circle', '#28a745'],
    'rejected' => ['fas fa-times-circle', '#dc3545'],
    'deleted'  => ['fas fa-trash',        '#dc3545'],
    'comment'  => ['fas fa-comment',      '#3498db'],
    'rating'   => ['fas fa-star',         '#ffc107'],
];
?>

<section class="section">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
        <h2><i class="fas fa-bell"></i> Thông báo
            <?php if (count($unread) > 0): ?>
                <span style="background:#e94560;color:#fff;border-radius:10px;padding:2px 10px;font-size:0.85rem;margin-left:8px;"><?php echo count($unread); ?></span>
            <?php endif; ?>
        </h2>
        <?php if (!empty($notifs)): ?>
            <div style="display:flex;gap:10px;">
                <a href="notifications.php?mark_all=1" class="btn" style="font-size:0.85rem;background:#0f3460;color:#ccc;">
                    <i class="fas fa-check-double"></i> Đánh dấu tất cả đã đọc
                </a>
                <a href="notifications.php?delete_all=1" class="btn btn-danger" style="font-size:0.85rem;" onclick="return confirm('Xóa tất cả thông báo?')">
                    <i class="fas fa-trash"></i> Xóa tất cả
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($notifs)): ?>
        <div style="text-align:center;padding:60px 0;color:#666;">
            <i class="fas fa-bell-slash" style="font-size:3rem;margin-bottom:15px;display:block;"></i>
            Chưa có thông báo nào.
        </div>
    <?php else: ?>
        <div class="notif-list">
            <?php foreach ($notifs as $n):
                $icon = $icons[$n['type']] ?? ['fas fa-info-circle', '#888'];
                $isNew = !$n['is_read'];
            ?>
            <div class="notif-item <?php echo $isNew ? 'notif-unread' : ''; ?>">
                <div class="notif-icon" style="color:<?php echo $icon[1]; ?>;">
                    <i class="<?php echo $icon[0]; ?>"></i>
                </div>
                <div class="notif-body">
                    <?php if ($n['link']): ?>
                        <a href="<?php echo htmlspecialchars($n['link']); ?>" class="notif-msg"
                           onclick="fetch('notifications.php?mark=<?php echo $n['id']; ?>')">
                            <?php echo nl2br(htmlspecialchars($n['message'])); ?>
                        </a>
                    <?php else: ?>
                        <div class="notif-msg" style="cursor:pointer;" onclick="this.classList.toggle('notif-expanded')">
                            <?php
                            $lines = explode("\n", $n['message']);
                            $first_line = $lines[0];
                            $has_more = count($lines) > 1;
                            echo htmlspecialchars($first_line);
                            if ($has_more): ?>
                                <span class="notif-expand-hint">[xem chi tiết]</span>
                                <div class="notif-detail"><?php echo nl2br(htmlspecialchars(implode("\n", array_slice($lines, 1)))); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <span class="notif-time"><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($n['created_at'])); ?></span>
                </div>
                <div class="notif-actions">
                    <?php if ($isNew): ?>
                        <a href="notifications.php?mark=<?php echo $n['id']; ?>" title="Đánh dấu đã đọc" style="color:#888;font-size:0.8rem;">
                            <i class="fas fa-check"></i>
                        </a>
                    <?php endif; ?>
                    <a href="notifications.php?delete=<?php echo $n['id']; ?>" title="Xóa" style="color:#666;font-size:0.8rem;" onclick="return confirm('Xóa thông báo này?')">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Bài hát đang chờ duyệt -->
    <?php
    $pending = $pdo->prepare("SELECT songs.*, categories.name as cat FROM songs LEFT JOIN categories ON songs.category_id=categories.id WHERE songs.uploaded_by=? AND songs.status='pending' ORDER BY songs.created_at DESC");
    $pending->execute([$_SESSION['user_id']]);
    $pending_songs = $pending->fetchAll();
    if (!empty($pending_songs)):
    ?>
    <div style="margin-top:30px;">
        <h3 style="color:#ffc107;margin-bottom:15px;"><i class="fas fa-clock"></i> Bài hát đang chờ duyệt (<?php echo count($pending_songs); ?>)</h3>
        <div class="playlist-detail-list">
            <?php foreach ($pending_songs as $s): ?>
            <div class="pl-song-row">
                <img src="assets/images/<?php echo htmlspecialchars($s['image']); ?>" class="pl-song-cover" onerror="this.src='/music_website/assets/images/default.jpg'">
                <div class="pl-song-info">
                    <span class="pl-song-title"><?php echo htmlspecialchars($s['title']); ?></span>
                    <span class="pl-song-singer"><?php echo htmlspecialchars($s['cat'] ?? 'Chưa phân loại'); ?> · <?php echo date('d/m/Y', strtotime($s['created_at'])); ?></span>
                </div>
                <span style="color:#ffc107;font-size:0.8rem;"><i class="fas fa-clock"></i> Chờ duyệt</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
