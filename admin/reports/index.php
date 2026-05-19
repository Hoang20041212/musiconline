<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/notify.php';
requireAdmin();

// === Helper Functions ===
function getTargetUserId($pdo, $type, $target_id) {
    if ($type === 'comment') {
        $stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
        $stmt->execute([$target_id]);
        $row = $stmt->fetch();
        return $row ? $row['user_id'] : null;
    } elseif ($type === 'song') {
        $stmt = $pdo->prepare("SELECT uploaded_by FROM songs WHERE id = ?");
        $stmt->execute([$target_id]);
        $row = $stmt->fetch();
        return $row ? $row['uploaded_by'] : null;
    }
    return null;
}

function getTargetInfo($pdo, $type, $target_id) {
    if ($type === 'comment') {
        $stmt = $pdo->prepare("SELECT comments.content, users.username, users.full_name, songs.title as song_title, songs.id as song_id FROM comments LEFT JOIN users ON comments.user_id = users.id LEFT JOIN songs ON comments.song_id = songs.id WHERE comments.id = ?");
        $stmt->execute([$target_id]);
        $row = $stmt->fetch();
        if ($row) {
            $name = !empty($row['full_name']) ? $row['full_name'] : $row['username'];
            return [
                'label' => 'Bình luận của "' . htmlspecialchars($name) . '" trong "' . htmlspecialchars($row['song_title']) . '"',
                'detail' => htmlspecialchars(mb_substr($row['content'], 0, 100)) . (mb_strlen($row['content']) > 100 ? '...' : ''),
                'link' => '/music_website/song.php?id=' . $row['song_id'] . '#comments'
            ];
        }
    } elseif ($type === 'song') {
        $stmt = $pdo->prepare("SELECT title, id FROM songs WHERE id = ?");
        $stmt->execute([$target_id]);
        $row = $stmt->fetch();
        if ($row) {
            return [
                'label' => 'Bài hát "' . htmlspecialchars($row['title']) . '"',
                'detail' => '',
                'link' => '/music_website/song.php?id=' . $row['id']
            ];
        }
    }
    return ['label' => 'Không tìm thấy', 'detail' => '', 'link' => '#'];
}

function getReporterName($report) {
    return !empty($report['reporter_fullname']) ? $report['reporter_fullname'] : $report['reporter_name'];
}

function deleteReportedContent($pdo, $type, $target_id) {
    if ($type === 'comment') {
        $stmt = $pdo->prepare("SELECT user_id, song_id FROM comments WHERE id = ?");
        $stmt->execute([$target_id]);
        $comment = $stmt->fetch();
        if ($comment) {
            $pdo->prepare("DELETE FROM ratings WHERE user_id = ? AND song_id = ?")
                ->execute([$comment['user_id'], $comment['song_id']]);
            $pdo->prepare("DELETE FROM comments WHERE id = ?")
                ->execute([$target_id]);
        }
    } elseif ($type === 'song') {
        $pdo->prepare("DELETE FROM songs WHERE id = ?")
            ->execute([$target_id]);
    }
}

// === POST Action: resolve_report ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resolve_report') {
    $report_id = intval($_POST['report_id'] ?? 0);
    $action_type = $_POST['action_type'] ?? '';
    $admin_note = trim($_POST['admin_note'] ?? '');
    $violation_reason = trim($_POST['violation_reason'] ?? '');
    $count_as_violation = isset($_POST['count_as_violation']) ? 1 : 0;

    $stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ?");
    $stmt->execute([$report_id]);
    $report = $stmt->fetch();

    if ($report) {
        $target_user_id = getTargetUserId($pdo, $report['type'], $report['target_id']);

        switch ($action_type) {
            case 'delete_and_ban_user':
                // Delete content
                deleteReportedContent($pdo, $report['type'], $report['target_id']);
                // Get content info for notification
                $content_desc = $report['type'] === 'comment' ? 'Bình luận' : 'Bài hát';
                $target_info_text = getTargetInfo($pdo, $report['type'], $report['target_id'])['label'] ?? $content_desc;
                // Check if target is admin - cannot ban admin
                $target_role_check = $pdo->prepare("SELECT role FROM users WHERE id=?");
                $target_role_check->execute([$target_user_id]);
                $target_role = $target_role_check->fetchColumn();
                if ($target_role === 'admin') {
                    // Admin cannot be banned - just delete content and resolve
                    $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$report_id]);
                    header('Location: index.php?msg=resolved');
                    exit();
                }
                // Increment violation_count
                if ($target_user_id) {
                    $pdo->prepare("UPDATE users SET violation_count = violation_count + 1, is_banned = 1, ban_until = NULL, ban_reason = ? WHERE id = ?")
                        ->execute([$violation_reason ?: 'Vi phạm nghiêm trọng - Khóa vĩnh viễn', $target_user_id]);
                    // Save violation history
                    $pdo->prepare("INSERT INTO violation_history (user_id, report_id, reason, action, note, handled_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                        ->execute([$target_user_id, $report_id, $violation_reason, 'delete_and_ban_user', $admin_note, $_SESSION['user_id']]);
                    // Notify user with detailed message
                    $notify_msg = "⚠️ Nội dung bị xóa: $target_info_text\n"
                        . "📋 Lý do: " . ($violation_reason ?: 'Vi phạm quy định cộng đồng') . "\n"
                        . "🔒 Hành động: Tài khoản đã bị khóa vĩnh viễn.";
                    if ($admin_note) $notify_msg .= "\n📝 Ghi chú: $admin_note";
                    sendNotification($pdo, $target_user_id, 'warning', $notify_msg, null);
                }
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$report_id]);
                header('Location: index.php?msg=resolved');
                exit();

            case 'delete_and_warn_user':
                $target_info_text = getTargetInfo($pdo, $report['type'], $report['target_id'])['label'] ?? '';
                deleteReportedContent($pdo, $report['type'], $report['target_id']);
                if ($target_user_id) {
                    $pdo->prepare("UPDATE users SET violation_count = violation_count + 1 WHERE id = ?")
                        ->execute([$target_user_id]);
                    $pdo->prepare("INSERT INTO violation_history (user_id, report_id, reason, action, note, handled_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                        ->execute([$target_user_id, $report_id, $violation_reason, 'delete_and_warn_user', $admin_note, $_SESSION['user_id']]);
                    $notify_msg = "⚠️ Nội dung bị xóa: $target_info_text\n"
                        . "📋 Lý do: " . ($violation_reason ?: 'Vi phạm quy định cộng đồng') . "\n"
                        . "⚡ Hành động: Cảnh cáo. Vui lòng tuân thủ quy định.";
                    if ($admin_note) $notify_msg .= "\n📝 Ghi chú: $admin_note";
                    sendNotification($pdo, $target_user_id, 'warning', $notify_msg, null);
                }
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$report_id]);
                header('Location: index.php?msg=resolved');
                exit();

            case 'delete_only':
                deleteReportedContent($pdo, $report['type'], $report['target_id']);
                if ($target_user_id && $count_as_violation) {
                    $pdo->prepare("UPDATE users SET violation_count = violation_count + 1 WHERE id = ?")
                        ->execute([$target_user_id]);
                    $pdo->prepare("INSERT INTO violation_history (user_id, report_id, reason, action, note, handled_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                        ->execute([$target_user_id, $report_id, $violation_reason, 'delete_only', $admin_note, $_SESSION['user_id']]);
                }
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$report_id]);
                header('Location: index.php?msg=resolved');
                exit();

            case 'warn_only':
                if ($target_user_id) {
                    $target_info_text = getTargetInfo($pdo, $report['type'], $report['target_id'])['label'] ?? '';
                    $pdo->prepare("UPDATE users SET violation_count = violation_count + 1 WHERE id = ?")
                        ->execute([$target_user_id]);
                    $pdo->prepare("INSERT INTO violation_history (user_id, report_id, reason, action, note, handled_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                        ->execute([$target_user_id, $report_id, $violation_reason, 'warn_only', $admin_note, $_SESSION['user_id']]);
                    $notify_msg = "⚠️ Cảnh cáo về nội dung: $target_info_text\n"
                        . "📋 Lý do: " . ($violation_reason ?: 'Vi phạm quy định cộng đồng') . "\n"
                        . "⚡ Nội dung không bị xóa nhưng bạn nhận cảnh cáo. Vui lòng tuân thủ quy định.";
                    if ($admin_note) $notify_msg .= "\n📝 Ghi chú: $admin_note";
                    sendNotification($pdo, $target_user_id, 'warning', $notify_msg, null);
                }
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$report_id]);
                header('Location: index.php?msg=resolved');
                exit();

            case 'flag_user':
                if ($target_user_id) {
                    $pdo->prepare("UPDATE users SET is_flagged = 1, violation_count = violation_count + 1 WHERE id = ?")
                        ->execute([$target_user_id]);
                    $pdo->prepare("INSERT INTO violation_history (user_id, report_id, reason, action, note, handled_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                        ->execute([$target_user_id, $report_id, $violation_reason, 'flag_user', $admin_note, $_SESSION['user_id']]);
                }
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$report_id]);
                header('Location: index.php?msg=resolved');
                exit();

            case 'no_violation':
                $pdo->prepare("UPDATE reports SET status = 'rejected' WHERE id = ?")->execute([$report_id]);
                header('Location: index.php?msg=rejected');
                exit();
        }
    }
    header('Location: index.php');
    exit();
}

// === Handle DELETE report (GET) ===
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $report_id = intval($_GET['id']);
    $pdo->prepare("DELETE FROM reports WHERE id = ?")->execute([$report_id]);
    header('Location: index.php?msg=deleted');
    exit();
}

// === Filters ===
$filter_status = $_GET['status'] ?? '';
$filter_type = $_GET['type'] ?? '';

$sql = "SELECT reports.*, users.username as reporter_name, users.full_name as reporter_fullname
        FROM reports
        LEFT JOIN users ON reports.reporter_id = users.id
        WHERE 1=1";
$params = [];

if ($filter_status && in_array($filter_status, ['pending', 'resolved', 'rejected'])) {
    $sql .= " AND reports.status = ?";
    $params[] = $filter_status;
}
if ($filter_type && in_array($filter_type, ['comment', 'song'])) {
    $sql .= " AND reports.type = ?";
    $params[] = $filter_type;
}

$sql .= " ORDER BY FIELD(reports.status, 'pending', 'resolved', 'rejected'), reports.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// === Statistics ===
$total_reports = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
$pending_reports = $pdo->query("SELECT COUNT(*) FROM reports WHERE status='pending'")->fetchColumn();
$resolved_reports = $pdo->query("SELECT COUNT(*) FROM reports WHERE status='resolved'")->fetchColumn();
$rejected_reports = $pdo->query("SELECT COUNT(*) FROM reports WHERE status='rejected'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Báo cáo - Admin</title>
    <link rel="stylesheet" href="/music_website/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .stat-mini { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
        .stat-mini-card { background: #16213e; border-radius: 10px; padding: 14px 18px; min-width: 130px; border-left: 3px solid #e94560; }
        .stat-mini-card h4 { font-size: 1.4rem; color: #fff; margin-bottom: 2px; }
        .stat-mini-card p { font-size: 0.78rem; color: #888; }
        .filter-bar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; align-items: center; }
        .filter-bar select { padding: 7px 10px; border: 1px solid #333; border-radius: 7px; background: #0f3460; color: #eee; font-size: 0.85rem; }
        .report-reason { display: inline-block; background: #0f3460; color: #e94560; padding: 3px 10px; border-radius: 12px; font-size: 0.78rem; font-weight: 500; }
        .report-details { color: #aaa; font-size: 0.82rem; margin-top: 4px; font-style: italic; }
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; }
        .status-pending { background: #ffc10720; color: #ffc107; border: 1px solid #ffc10740; }
        .status-resolved { background: #28a74520; color: #28a745; border: 1px solid #28a74540; }
        .status-rejected { background: #6c757d20; color: #6c757d; border: 1px solid #6c757d40; }
        .target-info { font-size: 0.83rem; color: #ccc; }
        .target-info a { color: #e94560; text-decoration: none; }
        .target-info a:hover { text-decoration: underline; }
        .target-detail { color: #888; font-size: 0.78rem; margin-top: 2px; }
        .msg-bar { background: #28a74520; border: 1px solid #28a74540; color: #28a745; padding: 10px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 0.88rem; }
        /* Modal styles */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 9999; justify-content: center; align-items: flex-start; padding-top: 40px; overflow-y: auto; }
        .modal-overlay.active { display: flex; }
        .modal-content { background: #16213e; border-radius: 12px; padding: 24px 28px; width: 95%; max-width: 600px; color: #fff; position: relative; margin-bottom: 40px; border: 1px solid #333; }
        .modal-content h3 { color: #e94560; margin-bottom: 16px; font-size: 1.1rem; }
        .modal-close { position: absolute; top: 12px; right: 16px; background: none; border: none; color: #888; font-size: 1.3rem; cursor: pointer; }
        .modal-close:hover { color: #e94560; }
        .modal-info { background: #0f3460; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; font-size: 0.84rem; color: #ccc; }
        .modal-info strong { color: #fff; }
        .modal-info p { margin: 4px 0; }
        .modal-warning { background: #ffc10720; border: 1px solid #ffc10740; color: #ffc107; padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-size: 0.84rem; }
        .modal-violations { background: #1a1a2e; border: 1px solid #333; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; max-height: 150px; overflow-y: auto; }
        .modal-violations h5 { color: #e94560; font-size: 0.82rem; margin-bottom: 8px; }
        .modal-violations .v-item { font-size: 0.78rem; color: #aaa; padding: 4px 0; border-bottom: 1px solid #222; }
        .modal-violations .v-item:last-child { border-bottom: none; }
        .modal-form label { display: block; font-size: 0.82rem; color: #ccc; margin-bottom: 4px; margin-top: 12px; }
        .modal-form select, .modal-form textarea, .modal-form input[type="text"] { width: 100%; padding: 8px 10px; border: 1px solid #333; border-radius: 7px; background: #0f3460; color: #eee; font-size: 0.85rem; box-sizing: border-box; }
        .modal-form textarea { min-height: 60px; resize: vertical; }
        .modal-form .checkbox-row { display: flex; align-items: center; gap: 8px; margin-top: 12px; }
        .modal-form .checkbox-row input[type="checkbox"] { width: 16px; height: 16px; accent-color: #e94560; }
        .modal-form .checkbox-row label { margin: 0; font-size: 0.82rem; color: #ccc; }
        .modal-form .violation-count-display { font-size: 0.8rem; color: #ffc107; margin-top: 6px; }
        .modal-actions { display: flex; gap: 10px; margin-top: 18px; }
        .modal-actions .btn-confirm { background: #e94560; color: #fff; border: none; padding: 9px 18px; border-radius: 7px; font-size: 0.88rem; cursor: pointer; font-weight: 600; }
        .modal-actions .btn-confirm:hover { background: #d63851; }
        .modal-actions .btn-cancel { background: #333; color: #ccc; border: none; padding: 9px 18px; border-radius: 7px; font-size: 0.88rem; cursor: pointer; }
        .modal-actions .btn-cancel:hover { background: #444; }
    </style>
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
        <h2><i class="fas fa-flag"></i> Quản Lý Báo Cáo</h2>

        <?php if (isset($_GET['msg'])): ?>
            <div class="msg-bar">
                <?php
                $msgs = [
                    'resolved' => '<i class="fas fa-check-circle"></i> Đã xử lý báo cáo thành công.',
                    'rejected' => '<i class="fas fa-times-circle"></i> Đã đánh dấu báo cáo là không vi phạm.',
                    'deleted' => '<i class="fas fa-trash"></i> Đã xóa báo cáo.'
                ];
                echo $msgs[$_GET['msg']] ?? '';
                ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stat-mini">
            <div class="stat-mini-card">
                <h4><?php echo $total_reports; ?></h4><p>Tổng báo cáo</p>
            </div>
            <div class="stat-mini-card" style="border-left-color:#ffc107;">
                <h4><?php echo $pending_reports; ?></h4><p>Chờ xử lý</p>
            </div>
            <div class="stat-mini-card" style="border-left-color:#28a745;">
                <h4><?php echo $resolved_reports; ?></h4><p>Đã xử lý</p>
            </div>
            <div class="stat-mini-card" style="border-left-color:#6c757d;">
                <h4><?php echo $rejected_reports; ?></h4><p>Không vi phạm</p>
            </div>
        </div>
        <!-- Filter -->
        <form method="GET" class="filter-bar">
            <select name="status">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Chờ xử lý</option>
                <option value="resolved" <?php echo $filter_status === 'resolved' ? 'selected' : ''; ?>>Đã xử lý</option>
                <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Không vi phạm</option>
            </select>
            <select name="type">
                <option value="">-- Tất cả loại --</option>
                <option value="comment" <?php echo $filter_type === 'comment' ? 'selected' : ''; ?>>Bình luận</option>
                <option value="song" <?php echo $filter_type === 'song' ? 'selected' : ''; ?>>Bài hát</option>
            </select>
            <button type="submit" class="btn btn-primary" style="font-size:0.85rem;padding:7px 14px;"><i class="fas fa-filter"></i> Lọc</button>
            <a href="index.php" class="btn" style="font-size:0.85rem;padding:7px 14px;">Xóa lọc</a>
        </form>

        <p style="color:#888;margin-bottom:10px;">Hiển thị: <?php echo count($reports); ?> báo cáo</p>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Người báo cáo</th>
                    <th>Loại</th>
                    <th>Mục tiêu</th>
                    <th>Lý do</th>
                    <th>Trạng thái</th>
                    <th>Ngày</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $report):
                    $target = getTargetInfo($pdo, $report['type'], $report['target_id']);
                    $target_user_id = getTargetUserId($pdo, $report['type'], $report['target_id']);
                    // Get target user info
                    $target_user = null;
                    $violation_history = [];
                    if ($target_user_id) {
                        $stmt2 = $pdo->prepare("SELECT id, username, full_name, violation_count, is_flagged, is_banned FROM users WHERE id = ?");
                        $stmt2->execute([$target_user_id]);
                        $target_user = $stmt2->fetch();
                        // Get violation history
                        $stmt3 = $pdo->prepare("SELECT vh.*, u.username as handler_name FROM violation_history vh LEFT JOIN users u ON vh.handled_by = u.id WHERE vh.user_id = ? ORDER BY vh.created_at DESC LIMIT 10");
                        $stmt3->execute([$target_user_id]);
                        $violation_history = $stmt3->fetchAll();
                    }
                    $target_user_name = $target_user ? (!empty($target_user['full_name']) ? $target_user['full_name'] : $target_user['username']) : 'N/A';
                    $violation_count = $target_user ? intval($target_user['violation_count']) : 0;
                    $is_flagged = $target_user ? intval($target_user['is_flagged']) : 0;
                    $is_banned = $target_user ? intval($target_user['is_banned']) : 0;
                    $violations_json = htmlspecialchars(json_encode($violation_history), ENT_QUOTES, 'UTF-8');
                ?>
                <tr
                    data-report-id="<?php echo $report['id']; ?>"
                    data-reporter="<?php echo htmlspecialchars(getReporterName($report)); ?>"
                    data-type="<?php echo htmlspecialchars($report['type']); ?>"
                    data-target-label="<?php echo htmlspecialchars($target['label']); ?>"
                    data-reason="<?php echo htmlspecialchars($report['reason']); ?>"
                    data-details="<?php echo htmlspecialchars($report['details'] ?? ''); ?>"
                    data-date="<?php echo date('d/m/Y H:i', strtotime($report['created_at'])); ?>"
                    data-target-user-id="<?php echo $target_user_id ?: ''; ?>"
                    data-target-user-name="<?php echo htmlspecialchars($target_user_name); ?>"
                    data-violation-count="<?php echo $violation_count; ?>"
                    data-is-flagged="<?php echo $is_flagged; ?>"
                    data-is-banned="<?php echo $is_banned; ?>"
                    data-violations="<?php echo $violations_json; ?>"
                >
                    <td><?php echo $report['id']; ?></td>
                    <td><?php echo htmlspecialchars(getReporterName($report)); ?></td>
                    <td>
                        <?php if ($report['type'] === 'comment'): ?>
                            <span style="color:#17a2b8;font-size:0.82rem;"><i class="fas fa-comment"></i> Bình luận</span>
                        <?php else: ?>
                            <span style="color:#ffc107;font-size:0.82rem;"><i class="fas fa-music"></i> Bài hát</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="target-info">
                            <a href="<?php echo $target['link']; ?>" target="_blank"><?php echo $target['label']; ?></a>
                            <?php if ($target['detail']): ?>
                                <div class="target-detail">"<?php echo $target['detail']; ?>"</div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <span class="report-reason"><?php echo htmlspecialchars($report['reason']); ?></span>
                        <?php if (!empty($report['details'])): ?>
                            <div class="report-details"><?php echo htmlspecialchars(mb_substr($report['details'], 0, 60)); ?><?php echo mb_strlen($report['details']) > 60 ? '...' : ''; ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($report['status'] === 'pending'): ?>
                            <span class="status-badge status-pending">Chờ xử lý</span>
                        <?php elseif ($report['status'] === 'resolved'): ?>
                            <span class="status-badge status-resolved">Đã xử lý</span>
                        <?php elseif ($report['status'] === 'rejected'): ?>
                            <span class="status-badge status-rejected">Không vi phạm</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:0.8rem;color:#888;"><?php echo date('d/m/Y H:i', strtotime($report['created_at'])); ?></td>
                    <td class="admin-actions">
                        <?php if ($report['status'] === 'pending'): ?>
                            <button type="button" class="btn btn-success" style="font-size:0.72rem;padding:3px 8px;"
                                onclick="openResolveModal(<?php echo $report['id']; ?>)">
                                <i class="fas fa-gavel"></i> Xử lý
                            </button>
                            <a href="index.php?action=delete&id=<?php echo $report['id']; ?>"
                               class="btn btn-danger" style="font-size:0.72rem;padding:3px 8px;"
                               onclick="return confirm('Xóa báo cáo này?')">
                                <i class="fas fa-trash"></i> Xóa
                            </a>
                        <?php elseif ($report['status'] === 'resolved'): ?>
                            <span class="status-badge status-resolved">Đã xử lý</span>
                        <?php elseif ($report['status'] === 'rejected'): ?>
                            <span class="status-badge status-rejected">Không vi phạm</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($reports)): ?>
                <tr><td colspan="8" style="text-align:center;color:#888;padding:20px;">Không có báo cáo nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Resolve Modal -->
    <div class="modal-overlay" id="resolveModal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeResolveModal()">&times;</button>
            <h3><i class="fas fa-gavel"></i> Xử lý báo cáo #<span id="modal-report-id"></span></h3>

            <!-- Report Info -->
            <div class="modal-info">
                <p><strong>Người báo cáo:</strong> <span id="modal-reporter"></span></p>
                <p><strong>Loại:</strong> <span id="modal-type"></span></p>
                <p><strong>Mục tiêu:</strong> <span id="modal-target"></span></p>
                <p><strong>Lý do:</strong> <span id="modal-reason"></span></p>
                <p><strong>Chi tiết:</strong> <span id="modal-details"></span></p>
                <p><strong>Ngày báo cáo:</strong> <span id="modal-date"></span></p>
            </div>

            <!-- Target User Info -->
            <div class="modal-info">
                <p><strong>Người bị báo cáo:</strong> <span id="modal-target-user-name"></span></p>
                <p><strong>Số lần vi phạm:</strong> <span id="modal-violation-count" style="color:#ffc107;"></span></p>
                <p><strong>Gắn cờ:</strong> <span id="modal-is-flagged"></span></p>
                <p><strong>Bị khóa:</strong> <span id="modal-is-banned"></span></p>
            </div>

            <!-- Warning if high violations -->
            <div class="modal-warning" id="modal-warning-high" style="display:none;">
                <i class="fas fa-exclamation-triangle"></i> Tài khoản này đã vi phạm nhiều lần. Nên xem xét khóa tài khoản.
            </div>

            <!-- Violation History -->
            <div class="modal-violations" id="modal-violations-section" style="display:none;">
                <h5><i class="fas fa-history"></i> Lịch sử vi phạm</h5>
                <div id="modal-violations-list"></div>
            </div>

            <!-- Form -->
            <form method="POST" class="modal-form" id="resolveForm">
                <input type="hidden" name="action" value="resolve_report">
                <input type="hidden" name="report_id" id="form-report-id" value="">

                <label for="action_type">Hành động xử lý:</label>
                <select name="action_type" id="action_type" onchange="onActionTypeChange()" required>
                    <option value="">-- Chọn hành động --</option>
                    <option value="delete_and_ban_user">Xóa nội dung và khóa tài khoản</option>
                    <option value="delete_and_warn_user">Xóa nội dung và cảnh cáo tài khoản</option>
                    <option value="delete_only">Xóa nội dung, không khóa tài khoản</option>
                    <option value="warn_only">Chỉ cảnh cáo tài khoản</option>
                    <option value="flag_user">Gắn cờ vi phạm tài khoản</option>
                    <option value="no_violation">Không vi phạm</option>
                </select>

                <label for="admin_note">Ghi chú xử lý:</label>
                <textarea name="admin_note" id="admin_note" placeholder="Ghi chú của admin..."></textarea>

                <div id="violation-fields">
                    <label for="violation_reason">Lý do vi phạm:</label>
                    <input type="text" name="violation_reason" id="violation_reason" placeholder="Nhập lý do vi phạm...">

                    <div class="checkbox-row">
                        <input type="checkbox" name="count_as_violation" id="count_as_violation" value="1" checked>
                        <label for="count_as_violation">Tính là một lần vi phạm của tài khoản này</label>
                    </div>
                    <div class="violation-count-display">
                        Số vi phạm hiện tại: <strong id="form-violation-count">0</strong>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="submit" class="btn-confirm"><i class="fas fa-check"></i> Xác nhận xử lý</button>
                    <button type="button" class="btn-cancel" onclick="closeResolveModal()">Hủy</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openResolveModal(reportId) {
        var row = document.querySelector('tr[data-report-id="' + reportId + '"]');
        if (!row) return;

        // Populate modal with data from row attributes
        document.getElementById('modal-report-id').textContent = reportId;
        document.getElementById('form-report-id').value = reportId;
        document.getElementById('modal-reporter').textContent = row.getAttribute('data-reporter');
        document.getElementById('modal-type').textContent = row.getAttribute('data-type') === 'comment' ? 'Bình luận' : 'Bài hát';
        document.getElementById('modal-target').textContent = row.getAttribute('data-target-label');
        document.getElementById('modal-reason').textContent = row.getAttribute('data-reason');
        document.getElementById('modal-details').textContent = row.getAttribute('data-details') || 'Không có';
        document.getElementById('modal-date').textContent = row.getAttribute('data-date');
        document.getElementById('modal-target-user-name').textContent = row.getAttribute('data-target-user-name');

        var violationCount = parseInt(row.getAttribute('data-violation-count')) || 0;
        document.getElementById('modal-violation-count').textContent = violationCount;
        document.getElementById('form-violation-count').textContent = violationCount;
        document.getElementById('modal-is-flagged').textContent = row.getAttribute('data-is-flagged') === '1' ? 'Có' : 'Không';
        document.getElementById('modal-is-banned').textContent = row.getAttribute('data-is-banned') === '1' ? 'Có' : 'Không';

        // Warning for high violation count
        if (violationCount >= 3) {
            document.getElementById('modal-warning-high').style.display = 'block';
        } else {
            document.getElementById('modal-warning-high').style.display = 'none';
        }

        // Auto-select action based on violation count
        var actionSelect = document.getElementById('action_type');
        if (violationCount >= 5) {
            actionSelect.value = 'delete_and_ban_user';
        } else {
            actionSelect.value = '';
        }
        onActionTypeChange();

        // Violation history
        var violationsJson = row.getAttribute('data-violations');
        var violations = [];
        try { violations = JSON.parse(violationsJson); } catch(e) {}

        var violationsSection = document.getElementById('modal-violations-section');
        var violationsList = document.getElementById('modal-violations-list');
        violationsList.innerHTML = '';

        if (violations.length > 0) {
            violationsSection.style.display = 'block';
            violations.forEach(function(v) {
                var div = document.createElement('div');
                div.className = 'v-item';
                var date = v.created_at || '';
                var reason = v.reason || 'Không rõ';
                var action = v.action || '';
                var handler = v.handler_name || 'Admin';
                div.innerHTML = '<strong>' + date + '</strong> - ' + reason + ' (' + action + ') - Xử lý bởi: ' + handler;
                violationsList.appendChild(div);
            });
        } else {
            violationsSection.style.display = 'none';
        }

        // Reset form fields
        document.getElementById('admin_note').value = '';
        document.getElementById('violation_reason').value = '';
        document.getElementById('count_as_violation').checked = true;

        // Show modal
        document.getElementById('resolveModal').classList.add('active');
    }

    function closeResolveModal() {
        document.getElementById('resolveModal').classList.remove('active');
    }

    function onActionTypeChange() {
        var actionType = document.getElementById('action_type').value;
        var violationFields = document.getElementById('violation-fields');
        var countCheckbox = document.getElementById('count_as_violation');

        if (actionType === 'no_violation') {
            violationFields.style.display = 'none';
            countCheckbox.checked = false;
        } else {
            violationFields.style.display = 'block';
            countCheckbox.checked = true;
        }
    }

    // Close modal on backdrop click
    document.getElementById('resolveModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeResolveModal();
        }
    });

    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeResolveModal();
        }
    });
    </script>
</body>
</html>
