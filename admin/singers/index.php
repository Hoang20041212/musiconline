<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireAdmin();

$singers = $pdo->query("SELECT * FROM singers ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý ca sĩ - Admin</title>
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
        <h2>Quản lý ca sĩ</h2>
        <a href="add.php" class="btn btn-primary" style="margin:15px 0;display:inline-block;">+ Thêm ca sĩ</a>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ảnh</th>
                    <th>Tên ca sĩ</th>
                    <th>Tiểu sử</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($singers as $singer): ?>
                <tr>
                    <td><?php echo $singer['id']; ?></td>
                    <td><img src="/music_website/assets/images/<?php echo htmlspecialchars($singer['image']); ?>" width="50" height="50" style="border-radius:50%;object-fit:cover;" onerror="this.src='/music_website/assets/images/default_singer.jpg'"></td>
                    <td><?php echo htmlspecialchars($singer['name']); ?></td>
                    <td><?php echo htmlspecialchars(mb_substr($singer['bio'], 0, 50)); ?>...</td>
                    <td class="admin-actions">
                        <a href="edit.php?id=<?php echo $singer['id']; ?>" class="btn btn-success">Sửa</a>
                        <a href="delete.php?id=<?php echo $singer['id']; ?>" class="btn btn-danger" onclick="return confirm('Xóa ca sĩ này?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
