<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/notify.php';
requireAdmin();

// Xử lý duyệt/từ chối
if (isset($_GET['action']) && isset($_GET['id'])) {
    $song_id = intval($_GET['id']);
    $action = $_GET['action'];

    // Lấy thông tin bài hát
    $sInfo = $pdo->prepare("SELECT title, uploaded_by FROM songs WHERE id=?");
    $sInfo->execute([$song_id]);
    $sData = $sInfo->fetch();

    if ($action === 'approve') {
        $pdo->prepare("UPDATE songs SET status = 'approved' WHERE id = ?")->execute([$song_id]);
        if ($sData && $sData['uploaded_by']) {
            sendNotification($pdo, $sData['uploaded_by'], 'approved',
                "Bài hát \"{$sData['title']}\" của bạn đã được duyệt và hiển thị công khai!",
                "/music_website/song.php?id=$song_id");
        }
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE songs SET status = 'rejected' WHERE id = ?")->execute([$song_id]);
        if ($sData && $sData['uploaded_by']) {
            sendNotification($pdo, $sData['uploaded_by'], 'rejected',
                "Bài hát \"{$sData['title']}\" của bạn đã bị từ chối.",
                "/music_website/upload.php");
        }
    }
    header('Location: approve.php');
    exit();
}

// Lấy bài hát chờ duyệt
$stmt = $pdo->query("SELECT songs.*, users.username as uploader, singers.name as singer_name, categories.name as category_name 
                    FROM songs 
                    LEFT JOIN users ON songs.uploaded_by = users.id
                    LEFT JOIN singers ON songs.singer_id = singers.id
                    LEFT JOIN categories ON songs.category_id = categories.id
                    WHERE songs.status = 'pending'
                    ORDER BY songs.created_at DESC");
$pending = $stmt->fetchAll();

// Lấy bài hát đã xử lý gần đây
$stmt = $pdo->query("SELECT songs.*, users.username as uploader, singers.name as singer_name
                    FROM songs 
                    LEFT JOIN users ON songs.uploaded_by = users.id
                    LEFT JOIN singers ON songs.singer_id = singers.id
                    WHERE songs.status != 'pending' AND songs.uploaded_by IS NOT NULL
                    ORDER BY songs.created_at DESC LIMIT 10");
$processed = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Duyệt bài hát - Admin</title>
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
        <h2><i class="fas fa-check-double"></i> Duyệt bài hát từ người dùng</h2>
        
        <h3 style="color:#ffc107;margin:20px 0 10px;"><i class="fas fa-clock"></i> Chờ duyệt (<?php echo count($pending); ?>)</h3>
        <?php if (empty($pending)): ?>
            <p style="color:#888;">Không có bài hát nào chờ duyệt.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Bài hát</th>
                        <th>Ca sĩ</th>
                        <th>Thể loại</th>
                        <th>Người đăng</th>
                        <th>Nguồn</th>
                        <th>Ngày</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending as $song): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($song['title']); ?></td>
                        <td><?php echo htmlspecialchars($song['singer_name'] ?? 'Không rõ'); ?></td>
                        <td><?php echo htmlspecialchars($song['category_name'] ?? 'Chưa phân loại'); ?></td>
                        <td><strong><?php echo htmlspecialchars($song['uploader']); ?></strong></td>
                        <td>
                            <?php if (!empty($song['soundcloud_url'])): ?>
                                <a href="<?php echo htmlspecialchars($song['soundcloud_url']); ?>" target="_blank" style="color:#ff5500;"><i class="fab fa-soundcloud"></i> SC</a>
                            <?php else: ?>
                                <i class="fas fa-file-audio"></i> MP3
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($song['created_at'])); ?></td>
                        <td class="admin-actions">
                            <a href="approve.php?action=approve&id=<?php echo $song['id']; ?>" class="btn btn-success" style="font-size:0.75rem;">
                                <i class="fas fa-check"></i> Duyệt
                            </a>
                            <a href="approve.php?action=reject&id=<?php echo $song['id']; ?>" class="btn btn-danger" style="font-size:0.75rem;" onclick="return confirm('Từ chối bài hát này?')">
                                <i class="fas fa-times"></i> Từ chối
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h3 style="color:#28a745;margin:30px 0 10px;"><i class="fas fa-history"></i> Đã xử lý gần đây</h3>
        <?php if (empty($processed)): ?>
            <p style="color:#888;">Chưa có.</p>
        <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr><th>Bài hát</th><th>Ca sĩ</th><th>Người đăng</th><th>Trạng thái</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($processed as $song): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($song['title']); ?></td>
                        <td><?php echo htmlspecialchars($song['singer_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($song['uploader']); ?></td>
                        <td>
                            <?php if ($song['status'] === 'approved'): ?>
                                <span style="color:#28a745;"><i class="fas fa-check-circle"></i> Đã duyệt</span>
                            <?php else: ?>
                                <span style="color:#dc3545;"><i class="fas fa-times-circle"></i> Từ chối</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
