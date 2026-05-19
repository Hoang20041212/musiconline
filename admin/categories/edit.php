<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$id]);
$category = $stmt->fetch();
if (!$category) { header('Location: index.php'); exit(); }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name)) {
        $error = 'Vui lòng nhập tên thể loại.';
    } else {
        $stmt = $pdo->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
        $stmt->execute([$name, $description, $id]);
        $success = 'Cập nhật thành công!';
        $category['name'] = $name;
        $category['description'] = $description;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa thể loại - Admin</title>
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
        <h2>Sửa thể loại</h2>
        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        <form method="POST" style="max-width:500px;">
            <div class="form-group">
                <label>Tên thể loại</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required>
            </div>
            <div class="form-group">
                <label>Mô tả</label>
                <textarea name="description"><?php echo htmlspecialchars($category['description']); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Cập nhật</button>
            <a href="index.php" class="btn" style="margin-left:10px;">Quay lại</a>
        </form>
    </div>
</body>
</html>
