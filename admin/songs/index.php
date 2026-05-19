<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/notify.php';
requireAdmin();

// Xử lý duyệt/từ chối ngay trong trang này
if (isset($_GET['approve'])) {
    $sid = intval($_GET['approve']);
    $sInfo = $pdo->prepare("SELECT title, uploaded_by FROM songs WHERE id=?");
    $sInfo->execute([$sid]);
    $sData = $sInfo->fetch();
    $pdo->prepare("UPDATE songs SET status='approved' WHERE id=?")->execute([$sid]);
    if ($sData && $sData['uploaded_by']) {
        sendNotification($pdo, $sData['uploaded_by'], 'approved',
            "Bài hát \"{$sData['title']}\" của bạn đã được duyệt!",
            "/music_website/song.php?id=$sid");
    }
    header('Location: index.php'); exit();
}
if (isset($_GET['reject'])) {
    $sid = intval($_GET['reject']);
    $sInfo = $pdo->prepare("SELECT title, uploaded_by FROM songs WHERE id=?");
    $sInfo->execute([$sid]);
    $sData = $sInfo->fetch();
    $pdo->prepare("UPDATE songs SET status='rejected' WHERE id=?")->execute([$sid]);
    if ($sData && $sData['uploaded_by']) {
        sendNotification($pdo, $sData['uploaded_by'], 'rejected',
            "Bài hát \"{$sData['title']}\" của bạn đã bị từ chối.",
            "/music_website/upload.php");
    }
    header('Location: index.php'); exit();
}

$filter = $_GET['filter'] ?? 'all';
$sql = "SELECT songs.*, singers.name as singer_name, categories.name as category_name, users.username as uploader
        FROM songs 
        LEFT JOIN singers ON songs.singer_id = singers.id 
        LEFT JOIN categories ON songs.category_id = categories.id
        LEFT JOIN users ON songs.uploaded_by = users.id";
if ($filter === 'pending') $sql .= " WHERE songs.status = 'pending'";
$sql .= " ORDER BY FIELD(songs.status,'pending','approved','rejected'), songs.created_at DESC";
$songs = $pdo->query($sql)->fetchAll();

$pending_count = $pdo->query("SELECT COUNT(*) FROM songs WHERE status='pending'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý bài hát - Admin</title>
    <link rel="stylesheet" href="/music_website/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header class="admin-header">
        <div class="container" style="display:flex;justify-content:space-between;align-items:center;">
            <a href="/music_website/admin/" class="logo"><i class="fas fa-cog"></i> Admin Panel</a>
            <a href="/music_website/admin/logout.php">Đăng xuất</a>
        </div>
    </header>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="admin-content">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:15px;">
            <h2>Quản lý bài hát</h2>
            <div style="display:flex;gap:8px;">
                <a href="index.php" class="btn <?php echo $filter==='all'?'btn-primary':''; ?>" style="font-size:0.85rem;">Tất cả</a>
                <a href="index.php?filter=pending" class="btn <?php echo $filter==='pending'?'btn-primary':''; ?>" style="font-size:0.85rem;">
                    Chờ duyệt <?php if ($pending_count > 0): ?><span style="background:#fff;color:#e94560;border-radius:8px;padding:0 5px;"><?php echo $pending_count; ?></span><?php endif; ?>
                </a>
                <a href="add.php" class="btn btn-success" style="font-size:0.85rem;">+ Thêm bài hát</a>
            </div>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên bài hát</th>
                    <th>Ca sĩ</th>
                    <th>Thể loại</th>
                    <th>Người đăng</th>
                    <th>Trạng thái</th>
                    <th>Lượt xem</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($songs as $song): ?>
                <tr style="<?php echo $song['status']==='pending'?'background:rgba(255,193,7,0.05);':($song['status']==='rejected'?'opacity:0.6;':''); ?>">
                    <td><?php echo $song['id']; ?></td>
                    <td><?php echo htmlspecialchars($song['title']); ?></td>
                    <td><?php echo htmlspecialchars($song['singer_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($song['category_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($song['uploader'] ?? '<i>Admin</i>'); ?></td>
                    <td>
                        <?php if ($song['status'] === 'pending'): ?>
                            <span style="color:#ffc107;font-size:0.8rem;"><i class="fas fa-clock"></i> Chờ duyệt</span>
                        <?php elseif ($song['status'] === 'rejected'): ?>
                            <span style="color:#dc3545;font-size:0.8rem;"><i class="fas fa-times-circle"></i> Từ chối</span>
                        <?php else: ?>
                            <span style="color:#28a745;font-size:0.8rem;"><i class="fas fa-check-circle"></i> Đã duyệt</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo number_format($song['views']); ?></td>
                    <td class="admin-actions">
                        <?php if ($song['status'] === 'pending'): ?>
                            <a href="index.php?approve=<?php echo $song['id']; ?>" class="btn btn-success" style="font-size:0.75rem;padding:4px 8px;"><i class="fas fa-check"></i></a>
                            <a href="index.php?reject=<?php echo $song['id']; ?>" class="btn btn-danger" style="font-size:0.75rem;padding:4px 8px;" onclick="return confirm('Từ chối?')"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                        <a href="edit.php?id=<?php echo $song['id']; ?>" class="btn btn-success" style="font-size:0.75rem;padding:4px 8px;">Sửa</a>
                        <a href="delete.php?id=<?php echo $song['id']; ?>" class="btn btn-danger" style="font-size:0.75rem;padding:4px 8px;" onclick="return confirm('Xóa bài hát này?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
