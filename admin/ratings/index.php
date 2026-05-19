<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireAdmin();

// Xử lý xóa đánh giá
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($del_id > 0) {
        $pdo->prepare("DELETE FROM ratings WHERE id = ?")->execute([$del_id]);
        header('Location: index.php');
        exit();
    }
}

$stmt = $pdo->query("SELECT ratings.*, users.username, songs.title as song_title 
                    FROM ratings 
                    LEFT JOIN users ON ratings.user_id = users.id 
                    LEFT JOIN songs ON ratings.song_id = songs.id 
                    ORDER BY ratings.created_at DESC");
$ratings = $stmt->fetchAll();

// Thống kê đánh giá
$avg_all = $pdo->query("SELECT AVG(rating) FROM ratings")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý đánh giá - Admin</title>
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
        <h2><i class="fas fa-star"></i> Quản lý đánh giá</h2>
        <p style="color:#888;margin-bottom:15px;">
            Tổng: <?php echo count($ratings); ?> đánh giá | 
            Trung bình: <?php echo $avg_all ? round($avg_all, 1) . '/5' : 'N/A'; ?>
        </p>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Người dùng</th>
                    <th>Bài hát</th>
                    <th>Đánh giá</th>
                    <th>Ngày</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ratings as $rating): ?>
                <tr>
                    <td><?php echo $rating['id']; ?></td>
                    <td><?php echo htmlspecialchars($rating['username']); ?></td>
                    <td><?php echo htmlspecialchars($rating['song_title']); ?></td>
                    <td>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star" style="color:<?php echo $i <= $rating['rating'] ? '#ffc107' : '#444'; ?>;"></i>
                        <?php endfor; ?>
                        (<?php echo $rating['rating']; ?>/5)
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($rating['created_at'])); ?></td>
                    <td class="admin-actions">
                        <a href="index.php?delete=<?php echo $rating['id']; ?>" class="btn btn-danger" style="font-size:0.75rem;" onclick="return confirm('Xóa đánh giá này?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
