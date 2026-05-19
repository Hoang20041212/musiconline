<?php
require_once 'includes/header.php';
require_once 'includes/notify.php';

// Yêu cầu đăng nhập
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$type = $_GET['type'] ?? $_POST['type'] ?? '';
$target_id = intval($_GET['id'] ?? $_POST['target_id'] ?? 0);

// Validate type
if (!in_array($type, ['comment', 'song'])) {
    header('Location: index.php');
    exit();
}

if ($target_id <= 0) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Lấy thông tin mục tiêu báo cáo
$target_info = '';
if ($type === 'comment') {
    $stmt = $pdo->prepare("SELECT comments.*, users.username, songs.title as song_title, songs.id as song_id FROM comments LEFT JOIN users ON comments.user_id = users.id LEFT JOIN songs ON comments.song_id = songs.id WHERE comments.id = ?");
    $stmt->execute([$target_id]);
    $target = $stmt->fetch();
    if ($target) {
        $target_info = 'Bình luận của "' . htmlspecialchars($target['username']) . '" trong bài "' . htmlspecialchars($target['song_title']) . '"';
    } else {
        $error = 'Không tìm thấy bình luận này.';
    }
} elseif ($type === 'song') {
    $stmt = $pdo->prepare("SELECT songs.*, singers.name as singer_name FROM songs LEFT JOIN singers ON songs.singer_id = singers.id WHERE songs.id = ?");
    $stmt->execute([$target_id]);
    $target = $stmt->fetch();
    if ($target) {
        $target_info = 'Bài hát "' . htmlspecialchars($target['title']) . '" - ' . htmlspecialchars($target['singer_name'] ?? 'Unknown');
    } else {
        $error = 'Không tìm thấy bài hát này.';
    }
}

// Xử lý form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $reason = trim($_POST['reason'] ?? '');
    $details = trim($_POST['details'] ?? '');

    $valid_reasons = [
        'Nội dung tiêu cực',
        'Vi phạm bản quyền',
        'Spam/Quảng cáo',
        'Ngôn ngữ thô tục',
        'Thông tin sai lệch',
        'Khác'
    ];

    // Vi phạm bản quyền chỉ hợp lệ cho bài hát
    if ($type === 'comment' && $reason === 'Vi phạm bản quyền') {
        $error = 'Lý do không hợp lệ cho loại báo cáo này.';
    } elseif (empty($reason) || !in_array($reason, $valid_reasons)) {
        $error = 'Vui lòng chọn lý do báo cáo hợp lệ.';
    } elseif (strlen($details) > 1000) {
        $error = 'Chi tiết báo cáo không được quá 1000 ký tự.';
    } else {
        // Kiểm tra đã báo cáo trước đó chưa
        $stmt = $pdo->prepare("SELECT id FROM reports WHERE reporter_id = ? AND type = ? AND target_id = ?");
        $stmt->execute([$_SESSION['user_id'], $type, $target_id]);
        if ($stmt->fetch()) {
            $error = 'Bạn đã báo cáo mục này trước đó rồi.';
        } else {
            // Lưu báo cáo
            $stmt = $pdo->prepare("INSERT INTO reports (reporter_id, type, target_id, reason, details) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $type, $target_id, $reason, $details]);

            // Gửi thông báo cho tất cả admin
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
            $reporter_name = displayName();
            $notify_msg = $reporter_name . ' đã báo cáo ' . ($type === 'comment' ? 'một bình luận' : 'một bài hát') . ' với lý do: ' . $reason;
            $notify_link = '/music_website/admin/reports/';

            foreach ($admins as $admin) {
                sendNotification($pdo, $admin['id'], 'report', $notify_msg, $notify_link);
            }

            $success = 'Báo cáo của bạn đã được gửi thành công. Quản trị viên sẽ xem xét trong thời gian sớm nhất.';
        }
    }
}

$reasons = [
    'Nội dung tiêu cực',
    'Spam/Quảng cáo',
    'Ngôn ngữ thô tục',
    'Thông tin sai lệch',
    'Khác'
];

// Thêm "Vi phạm bản quyền" chỉ cho báo cáo bài hát
if ($type === 'song') {
    array_splice($reasons, 1, 0, ['Vi phạm bản quyền']);
}
?>

<style>
.report-container {
    max-width: 600px;
    margin: 30px auto;
    background: #16213e;
    border-radius: 12px;
    padding: 30px;
    border: 1px solid #1a2a4a;
}
.report-container h2 {
    color: #e94560;
    margin-bottom: 20px;
    font-size: 1.4rem;
}
.report-target {
    background: #0f3460;
    border-radius: 8px;
    padding: 12px 16px;
    margin-bottom: 20px;
    color: #ccc;
    font-size: 0.9rem;
    border-left: 3px solid #e94560;
}
.report-target i {
    color: #e94560;
    margin-right: 8px;
}
.report-form .form-group {
    margin-bottom: 18px;
}
.report-form label {
    display: block;
    color: #ccc;
    margin-bottom: 6px;
    font-size: 0.9rem;
}
.report-form select,
.report-form textarea {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #333;
    border-radius: 8px;
    background: #0f3460;
    color: #eee;
    font-size: 0.9rem;
    font-family: inherit;
}
.report-form select:focus,
.report-form textarea:focus {
    outline: none;
    border-color: #e94560;
}
.report-form textarea {
    min-height: 120px;
    resize: vertical;
}
.report-form .btn-submit {
    background: #e94560;
    color: #fff;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 0.95rem;
    cursor: pointer;
    transition: background 0.2s;
}
.report-form .btn-submit:hover {
    background: #d63851;
}
.report-form .btn-cancel {
    background: #333;
    color: #ccc;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 0.95rem;
    cursor: pointer;
    margin-left: 10px;
    text-decoration: none;
    display: inline-block;
}
.report-form .btn-cancel:hover {
    background: #444;
}
</style>

<div class="report-container">
    <h2><i class="fas fa-flag"></i> Báo Cáo Vi Phạm</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php else: ?>

    <?php if ($target_info): ?>
        <div class="report-target">
            <i class="fas fa-<?php echo $type === 'comment' ? 'comment' : 'music'; ?>"></i>
            <?php echo $target_info; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="report-form" data-spa-skip>
        <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
        <input type="hidden" name="target_id" value="<?php echo $target_id; ?>">

        <div class="form-group">
            <label for="reason"><i class="fas fa-exclamation-triangle"></i> Lý do báo cáo <span style="color:#e94560;">*</span></label>
            <select name="reason" id="reason" required>
                <option value="">-- Chọn lý do --</option>
                <?php foreach ($reasons as $r): ?>
                    <option value="<?php echo htmlspecialchars($r); ?>" <?php echo (isset($_POST['reason']) && $_POST['reason'] === $r) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($r); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="details"><i class="fas fa-info-circle"></i> Chi tiết (tùy chọn)</label>
            <textarea name="details" id="details" placeholder="Mô tả chi tiết về vi phạm bạn muốn báo cáo..." maxlength="1000"><?php echo htmlspecialchars($_POST['details'] ?? ''); ?></textarea>
        </div>

        <div style="display:flex;align-items:center;gap:10px;">
            <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Gửi báo cáo</button>
            <a href="javascript:history.back()" class="btn-cancel">Hủy</a>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
