<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireAdmin();

$error = '';
$success = '';

$singers = $pdo->query("SELECT * FROM singers ORDER BY name")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $singer_id = intval($_POST['singer_id'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $lyrics = trim($_POST['lyrics'] ?? '');
    $soundcloud_url = trim($_POST['soundcloud_url'] ?? '');
    $image = 'default.jpg';
    $file_path = '';

    if (empty($title)) {
        $error = 'Vui lòng nhập tên bài hát.';
    } else {
        // Upload file nhạc (không bắt buộc nếu có SoundCloud URL)
        if (isset($_FILES['music_file']) && $_FILES['music_file']['error'] === 0) {
            $music_name = time() . '_' . basename($_FILES['music_file']['name']);
            $music_dest = '../../assets/music/' . $music_name;
            move_uploaded_file($_FILES['music_file']['tmp_name'], $music_dest);
            $file_path = $music_name;
        }

        // Upload ảnh
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $img_name = time() . '_' . basename($_FILES['image_file']['name']);
            $img_dest = '../../assets/images/' . $img_name;
            move_uploaded_file($_FILES['image_file']['tmp_name'], $img_dest);
            $image = $img_name;
        } elseif (!empty($_POST['image_base64'])) {
            $base64 = $_POST['image_base64'];
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]);
                if ($ext === 'jpeg') $ext = 'jpg';
                $img_data = base64_decode(substr($base64, strpos($base64, ',') + 1));
                $img_name = 'paste_' . time() . '.' . $ext;
                file_put_contents('../../assets/images/' . $img_name, $img_data);
                $image = $img_name;
            }
        }

        if (empty($file_path) && empty($soundcloud_url)) {
            $error = 'Vui lòng upload file nhạc hoặc nhập link SoundCloud.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO songs (title, singer_id, category_id, file_path, image, lyrics, soundcloud_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')");
            $stmt->execute([$title, $singer_id ?: null, $category_id ?: null, $file_path, $image, $lyrics, $soundcloud_url ?: null]);
            $success = 'Thêm bài hát thành công!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm bài hát - Admin</title>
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
        <h2>Thêm bài hát mới</h2>
        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data" style="max-width:600px;">
            <div class="form-group">
                <label>Tên bài hát *</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Ca sĩ</label>
                <select name="singer_id">
                    <option value="0">-- Chọn ca sĩ --</option>
                    <?php foreach ($singers as $s): ?>
                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Thể loại</label>
                <select name="category_id">
                    <option value="0">-- Chọn thể loại --</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="background:#0f3460;padding:15px;border-radius:8px;margin-bottom:15px;">
                <p style="color:#e94560;margin-bottom:10px;font-weight:bold;"><i class="fab fa-soundcloud"></i> SoundCloud (Khuyên dùng)</p>
                <div class="form-group">
                    <label>Link SoundCloud</label>
                    <input type="url" name="soundcloud_url" placeholder="https://soundcloud.com/artist/track-name">
                    <small style="color:#888;">Paste link bài hát từ SoundCloud. Ví dụ: https://soundcloud.com/sontungmtp/lac-troi</small>
                </div>
            </div>

            <div style="background:#16213e;padding:15px;border-radius:8px;margin-bottom:15px;border:1px solid #333;">
                <p style="color:#ccc;margin-bottom:10px;"><i class="fas fa-upload"></i> Hoặc Upload file MP3</p>
                <div class="form-group">
                    <label>File nhạc (MP3)</label>
                    <input type="file" name="music_file" accept="audio/*">
                    <small style="color:#888;">Chỉ cần 1 trong 2: Link SoundCloud hoặc file MP3</small>
                </div>
            </div>

            <div class="form-group">
                <label>Ảnh bìa</label>
                <div id="paste-zone-admin" class="paste-zone" tabindex="0">
                    <i class="fas fa-clipboard"></i>
                    <span>Ctrl+V để paste ảnh, hoặc kéo thả vào đây</span>
                    <img id="paste-preview-admin" style="display:none;max-width:200px;max-height:200px;border-radius:8px;margin-top:10px;">
                </div>
                <input type="hidden" name="image_base64" id="image_base64">
                <div style="margin-top:8px;">
                    <input type="file" name="image_file" accept="image/*">
                    <small style="color:#888;">Hoặc chọn file ảnh</small>
                </div>
            </div>
            <div class="form-group">
                <label>Lời bài hát</label>
                <textarea name="lyrics"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Thêm bài hát</button>
            <a href="index.php" class="btn" style="margin-left:10px;">Quay lại</a>
        </form>
    </div>
    <script src="/music_website/assets/js/main.js"></script>
</body>
</html>
