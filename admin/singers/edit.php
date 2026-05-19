<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM singers WHERE id = ?");
$stmt->execute([$id]);
$singer = $stmt->fetch();
if (!$singer) { header('Location: index.php'); exit(); }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

    if (empty($name)) {
        $error = 'Vui lòng nhập tên ca sĩ.';
    } else {
        $image = $singer['image'];
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $img_name = time() . '_' . basename($_FILES['image_file']['name']);
            $img_dest = '../../assets/images/' . $img_name;
            move_uploaded_file($_FILES['image_file']['tmp_name'], $img_dest);
            $image = $img_name;
        }

        $stmt = $pdo->prepare("UPDATE singers SET name=?, bio=?, image=? WHERE id=?");
        $stmt->execute([$name, $bio, $image, $id]);
        $success = 'Cập nhật thành công!';
        $singer['name'] = $name;
        $singer['bio'] = $bio;
        $singer['image'] = $image;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa ca sĩ - Admin</title>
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
        <h2>Sửa ca sĩ</h2>
        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data" style="max-width:500px;">
            <div class="form-group">
                <label>Tên ca sĩ</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($singer['name']); ?>" required>
            </div>
            <div class="form-group">
                <label>Tiểu sử</label>
                <textarea name="bio"><?php echo htmlspecialchars($singer['bio']); ?></textarea>
            </div>
            <div class="form-group">
                <label>Ảnh đại diện mới (để trống nếu không đổi)</label>
                <input type="file" name="image_file" accept="image/*">
            </div>
            <button type="submit" class="btn btn-primary">Cập nhật</button>
            <a href="index.php" class="btn" style="margin-left:10px;">Quay lại</a>
        </form>
    </div>
</body>
</html>
