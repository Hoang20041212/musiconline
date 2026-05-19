<?php require_once 'includes/header.php';
requireLogin();

$error = '';
$success = '';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$singers = $pdo->query("SELECT * FROM singers ORDER BY name")->fetchAll();

// Ảnh bìa mặc định - chỉ dùng default.jpg vì các cover khác chưa có
$default_covers = ['default.jpg'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $singer_id = intval($_POST['singer_id'] ?? 0);
    $singer_name_new = trim($_POST['singer_name_new'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $lyrics = trim($_POST['lyrics'] ?? '');
    $soundcloud_url = trim($_POST['soundcloud_url'] ?? '');
    $default_cover = $_POST['default_cover'] ?? '';
    $image = 'default.jpg';
    $file_path = '';

    if (empty($title)) {
        $error = 'Vui lòng nhập tên bài hát.';
    } else {
        // Xử lý ca sĩ mới
        if ($singer_id == 0 && !empty($singer_name_new)) {
            $stmt = $pdo->prepare("SELECT id FROM singers WHERE name = ?");
            $stmt->execute([$singer_name_new]);
            $existing = $stmt->fetch();
            if ($existing) {
                $singer_id = $existing['id'];
            } else {
                $stmt = $pdo->prepare("INSERT INTO singers (name) VALUES (?)");
                $stmt->execute([$singer_name_new]);
                $singer_id = $pdo->lastInsertId();
            }
        }

        // Upload file nhạc
        if (isset($_FILES['music_file']) && $_FILES['music_file']['error'] === 0) {
            $music_name = time() . '_' . $_SESSION['user_id'] . '_' . basename($_FILES['music_file']['name']);
            $music_dest = 'assets/music/' . $music_name;
            move_uploaded_file($_FILES['music_file']['tmp_name'], $music_dest);
            $file_path = $music_name;
        }

        // Upload ảnh bìa hoặc chọn mặc định
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === 0) {
            $img_name = time() . '_' . $_SESSION['user_id'] . '_' . basename($_FILES['image_file']['name']);
            $img_dest = 'assets/images/' . $img_name;
            move_uploaded_file($_FILES['image_file']['tmp_name'], $img_dest);
            $image = $img_name;
        } elseif (!empty($_POST['image_base64'])) {
            // Xử lý ảnh paste từ clipboard
            $base64 = $_POST['image_base64'];
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]);
                if ($ext === 'jpeg') $ext = 'jpg';
                $img_data = base64_decode(substr($base64, strpos($base64, ',') + 1));
                $img_name = 'paste_' . time() . '_' . $_SESSION['user_id'] . '.' . $ext;
                file_put_contents('assets/images/' . $img_name, $img_data);
                $image = $img_name;
            }
        } elseif (!empty($default_cover)) {
            $image = $default_cover;
        }

        if (empty($file_path) && empty($soundcloud_url)) {
            $error = 'Vui lòng upload file nhạc hoặc nhập link SoundCloud.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO songs (title, singer_id, category_id, file_path, soundcloud_url, image, lyrics, uploaded_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([
                $title, 
                $singer_id ?: null, 
                $category_id ?: null, 
                $file_path, 
                $soundcloud_url ?: null, 
                $image, 
                $lyrics, 
                $_SESSION['user_id']
            ]);
            $success = 'Đăng bài hát thành công! Bài hát sẽ hiển thị sau khi admin duyệt.';
        }
    }
}
?>

<section class="section">
    <h2><i class="fas fa-upload"></i> Đăng bài hát</h2>
    <p style="color:#888;margin-bottom:20px;">Bài hát của bạn sẽ được admin xem xét và duyệt trước khi hiển thị công khai.</p>
    
    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="upload-form">
        <div class="form-group">
            <label>Tên bài hát *</label>
            <input type="text" name="title" required placeholder="Nhập tên bài hát">
        </div>

        <div class="form-group">
            <label>Ca sĩ</label>
            <select name="singer_id" id="singer_select">
                <option value="0">-- Chọn ca sĩ hoặc nhập mới bên dưới --</option>
                <?php foreach ($singers as $s): ?>
                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Hoặc nhập tên ca sĩ mới</label>
            <input type="text" name="singer_name_new" placeholder="Nhập tên ca sĩ nếu không có trong danh sách">
            <small style="color:#888;">Để trống nếu đã chọn ca sĩ ở trên</small>
        </div>

        <div class="form-group">
            <label>Thể loại</label>
            <select name="category_id">
                <option value="0">-- Không rõ / Chưa phân loại --</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <small style="color:#888;">Có thể để "Không rõ" nếu không chắc thể loại</small>
        </div>

        <div style="background:#0f3460;padding:15px;border-radius:8px;margin-bottom:15px;">
            <p style="color:#e94560;margin-bottom:10px;font-weight:bold;"><i class="fab fa-soundcloud"></i> Link SoundCloud (Khuyên dùng)</p>
            <div class="form-group">
                <input type="url" name="soundcloud_url" placeholder="https://soundcloud.com/artist/track-name">
                <small style="color:#888;">Paste link bài hát từ SoundCloud</small>
            </div>
        </div>

        <div style="background:#16213e;padding:15px;border-radius:8px;margin-bottom:15px;border:1px solid #333;">
            <p style="color:#ccc;margin-bottom:10px;"><i class="fas fa-file-audio"></i> Hoặc Upload file MP3</p>
            <div class="form-group">
                <input type="file" name="music_file" accept="audio/*">
            </div>
        </div>

        <div class="form-group">
            <label>Ảnh bìa</label>
            <!-- Paste Zone -->
            <div id="paste-zone" class="paste-zone" tabindex="0">
                <i class="fas fa-clipboard"></i>
                <span>Ctrl+V để paste ảnh từ clipboard, hoặc kéo thả ảnh vào đây</span>
                <img id="paste-preview" style="display:none;max-width:200px;max-height:200px;border-radius:8px;margin-top:10px;">
            </div>
            <input type="hidden" name="image_base64" id="image_base64">
            <div style="margin-top:8px;">
                <input type="file" name="image_file" accept="image/*" id="image_file_input" style="display:none;">
            </div>
        </div>

        <div class="form-group">
            <label>Chọn màu bìa mặc định (nếu không có ảnh)</label>
            <div class="default-covers">
                <label class="cover-option">
                    <input type="radio" name="default_cover" value="default.jpg" checked>
                    <span class="cover-color" style="background:linear-gradient(135deg,#e94560,#c0392b);">♪</span>
                </label>
                <label class="cover-option">
                    <input type="radio" name="default_cover" value="default.jpg">
                    <span class="cover-color" style="background:linear-gradient(135deg,#3498db,#1a5276);">♫</span>
                </label>
                <label class="cover-option">
                    <input type="radio" name="default_cover" value="default.jpg">
                    <span class="cover-color" style="background:linear-gradient(135deg,#9b59b6,#6c3483);">♬</span>
                </label>
                <label class="cover-option">
                    <input type="radio" name="default_cover" value="default.jpg">
                    <span class="cover-color" style="background:linear-gradient(135deg,#1abc9c,#0e6655);">♩</span>
                </label>
                <label class="cover-option">
                    <input type="radio" name="default_cover" value="default.jpg">
                    <span class="cover-color" style="background:linear-gradient(135deg,#f39c12,#b7770d);">🎵</span>
                </label>
            </div>
            <small style="color:#888;">Nếu không upload ảnh, bài hát sẽ dùng ảnh bìa mặc định</small>
        </div>

        <div class="form-group">
            <label>Lời bài hát</label>
            <textarea name="lyrics" placeholder="Nhập lời bài hát (không bắt buộc)"></textarea>
        </div>

        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Gửi bài hát</button>
        <a href="profile.php" class="btn" style="margin-left:10px;">Quay lại</a>
    </form>
</section>

<script>
(function() {
    const zone = document.getElementById('paste-zone');
    const preview = document.getElementById('paste-preview');
    const hiddenInput = document.getElementById('image_base64');
    const fileInput = document.getElementById('image_file_input');

    if (!zone) return;

    function applyImage(dataUrl) {
        hiddenInput.value = dataUrl;
        preview.src = dataUrl;
        preview.style.display = 'block';
        zone.querySelector('span').textContent = '✓ Đã chọn ảnh';
        zone.style.borderColor = '#28a745';
        zone.style.background = 'rgba(40,167,69,0.1)';
    }

    // Paste anywhere on page
    document.addEventListener('paste', function(e) {
        const items = e.clipboardData && e.clipboardData.items;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
                e.preventDefault();
                const file = items[i].getAsFile();
                const reader = new FileReader();
                reader.onload = function(ev) { applyImage(ev.target.result); };
                reader.readAsDataURL(file);
                return;
            }
        }
    });

    // Drag over
    zone.addEventListener('dragover', function(e) {
        e.preventDefault();
        e.stopPropagation();
        zone.style.borderColor = '#28a745';
    });

    zone.addEventListener('dragleave', function() {
        zone.style.borderColor = '#e94560';
    });

    // Drop
    zone.addEventListener('drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const file = e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(ev) { applyImage(ev.target.result); };
            reader.readAsDataURL(file);
        }
    });

    // Click zone to open file picker
    zone.addEventListener('click', function() {
        fileInput.click();
    });

    // File input change
    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(ev) { applyImage(ev.target.result); };
            reader.readAsDataURL(this.files[0]);
        }
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
