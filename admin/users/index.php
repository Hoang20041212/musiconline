<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/notify.php';
requireAdmin();

$msg = '';

// === Actions ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid = intval($_POST['user_id'] ?? 0);

    // Không cho admin tự thao tác trên chính mình
    if ($uid === $_SESSION['user_id']) {
        $msg = 'error:Không thể thực hiện hành động trên tài khoản của chính bạn.';
    } elseif ($uid > 0) {
        // Kiểm tra không cho thao tác trên admin khác
        $check = $pdo->prepare("SELECT role FROM users WHERE id=?");
        $check->execute([$uid]);
        $target_role = $check->fetchColumn();

        if ($target_role === 'admin' && $action !== 'reset_password') {
            $msg = 'error:Không thể khóa/xóa tài khoản admin.';
        } else {
            switch ($action) {
                case 'ban':
                    $ban_days = intval($_POST['ban_days'] ?? 0);
                    $ban_reason = trim($_POST['ban_reason'] ?? 'Vi phạm quy định');
                    if ($ban_days > 0) {
                        $ban_until = date('Y-m-d H:i:s', strtotime("+{$ban_days} days"));
                        $pdo->prepare("UPDATE users SET is_banned=1, ban_until=?, ban_reason=? WHERE id=?")
                            ->execute([$ban_until, $ban_reason, $uid]);
                        sendNotification($pdo, $uid, 'warning', "Tài khoản của bạn đã bị tạm khóa $ban_days ngày. Lý do: $ban_reason", null);
                        $msg = 'ok:Đã tạm khóa tài khoản ' . $ban_days . ' ngày.';
                    } else {
                        $pdo->prepare("UPDATE users SET is_banned=1, ban_until=NULL, ban_reason=? WHERE id=?")
                            ->execute([$ban_reason, $uid]);
                        sendNotification($pdo, $uid, 'warning', "Tài khoản của bạn đã bị khóa vĩnh viễn. Lý do: $ban_reason", null);
                        $msg = 'ok:Đã khóa vĩnh viễn tài khoản.';
                    }
                    break;

                case 'unban':
                    $pdo->prepare("UPDATE users SET is_banned=0, ban_until=NULL, ban_reason=NULL WHERE id=?")
                        ->execute([$uid]);
                    sendNotification($pdo, $uid, 'approved', "Tài khoản của bạn đã được mở khóa.", null);
                    $msg = 'ok:Đã mở khóa tài khoản.';
                    break;

                case 'reset_password':
                    $new_pass = password_hash('123456', PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$new_pass, $uid]);
                    $msg = 'ok:Đã đặt lại mật khẩu thành "123456".';
                    break;

                case 'delete':
                    if ($target_role === 'admin') {
                        $msg = 'error:Không thể xóa tài khoản admin.';
                    } else {
                        $pdo->prepare("DELETE FROM users WHERE id=? AND role!='admin'")->execute([$uid]);
                        $msg = 'ok:Đã xóa tài khoản.';
                    }
                    break;
            }
        }
    }
}

// === View user detail ===
$view_user = null;
$view_violations = [];
$view_songs = [];
$view_comments = [];
if (isset($_GET['view'])) {
    $vid = intval($_GET['view']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$vid]);
    $view_user = $stmt->fetch();
    if ($view_user) {
        $stmt = $pdo->prepare("SELECT vh.*, u.username as handler_name FROM violation_history vh LEFT JOIN users u ON vh.handled_by=u.id WHERE vh.user_id=? ORDER BY vh.created_at DESC");
        $stmt->execute([$vid]);
        $view_violations = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT songs.title, songs.status, songs.views, songs.created_at FROM songs WHERE uploaded_by=? ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$vid]);
        $view_songs = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT comments.content, comments.rating, comments.created_at, songs.title as song_title FROM comments LEFT JOIN songs ON comments.song_id=songs.id WHERE comments.user_id=? ORDER BY comments.created_at DESC LIMIT 10");
        $stmt->execute([$vid]);
        $view_comments = $stmt->fetchAll();
    }
}

// === User list ===
$users = $pdo->query("SELECT users.*, 
    (SELECT COUNT(*) FROM songs WHERE uploaded_by=users.id) as song_count,
    (SELECT COUNT(*) FROM comments WHERE user_id=users.id) as comment_count
    FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý người dùng - Admin</title>
    <link rel="stylesheet" href="/music_website/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .user-detail-card{background:#16213e;border-radius:12px;padding:24px;margin-bottom:20px}
        .user-detail-card h3{color:#e94560;margin-bottom:16px}
        .user-info-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:0.88rem;color:#ccc}
        .user-info-grid strong{color:#fff}
        .user-status{display:inline-block;padding:3px 10px;border-radius:12px;font-size:0.75rem;font-weight:600}
        .status-active{background:#28a74520;color:#28a745;border:1px solid #28a74540}
        .status-banned{background:#dc354520;color:#dc3545;border:1px solid #dc354540}
        .status-flagged{background:#ffc10720;color:#ffc107;border:1px solid #ffc10740}
        .user-actions-bar{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;padding-top:16px;border-top:1px solid #333}
        .violation-item{background:#0f3460;padding:8px 12px;border-radius:6px;margin-bottom:6px;font-size:0.82rem;color:#ccc;border-left:3px solid #e94560}
        .ban-form{display:none;background:#0f3460;padding:12px;border-radius:8px;margin-top:10px}
        .ban-form.active{display:block}
        .ban-form input,.ban-form select{padding:6px 10px;border:1px solid #333;border-radius:6px;background:#16213e;color:#eee;font-size:0.85rem;margin-right:8px}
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
        <h2><i class="fas fa-users"></i> Quản lý người dùng</h2>

        <?php if ($msg):
            $parts = explode(':', $msg, 2);
            $mtype = $parts[0]; $mtext = $parts[1] ?? '';
        ?>
            <div class="alert <?php echo $mtype==='ok'?'alert-success':'alert-error'; ?>"><?php echo htmlspecialchars($mtext); ?></div>
        <?php endif; ?>

        <?php if ($view_user): ?>
        <!-- === Chi tiết người dùng === -->
        <div style="margin-bottom:12px;">
            <a href="index.php" class="btn" style="font-size:0.85rem;"><i class="fas fa-arrow-left"></i> Quay lại danh sách</a>
        </div>
        <div class="user-detail-card">
            <h3><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars(!empty($view_user['full_name']) ? $view_user['full_name'] : $view_user['username']); ?>
                <?php if ($view_user['role']==='admin'): ?><i class="fas fa-check-circle verified-badge"></i><?php endif; ?>
            </h3>
            <div class="user-info-grid">
                <p><strong>ID:</strong> <?php echo $view_user['id']; ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($view_user['username']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($view_user['email']); ?></p>
                <p><strong>Họ tên:</strong> <?php echo htmlspecialchars($view_user['full_name']); ?></p>
                <p><strong>Vai trò:</strong> <?php echo $view_user['role']; ?></p>
                <p><strong>Ngày tạo:</strong> <?php echo date('d/m/Y H:i', strtotime($view_user['created_at'])); ?></p>
                <p><strong>Trạng thái:</strong>
                    <?php if (!empty($view_user['is_banned'])): ?>
                        <span class="user-status status-banned"><i class="fas fa-ban"></i> Bị khóa
                            <?php echo $view_user['ban_until'] ? '(đến '.date('d/m/Y', strtotime($view_user['ban_until'])).')' : '(vĩnh viễn)'; ?>
                        </span>
                    <?php elseif (!empty($view_user['is_flagged'])): ?>
                        <span class="user-status status-flagged"><i class="fas fa-flag"></i> Gắn cờ</span>
                    <?php else: ?>
                        <span class="user-status status-active"><i class="fas fa-check"></i> Hoạt động</span>
                    <?php endif; ?>
                </p>
                <p><strong>Số vi phạm:</strong> <span style="color:#ffc107;"><?php echo intval($view_user['violation_count'] ?? 0); ?></span></p>
                <p><strong>Lý do khóa:</strong> <?php echo htmlspecialchars($view_user['ban_reason'] ?? 'Không'); ?></p>
            </div>

            <!-- Actions -->
            <?php if ($view_user['id'] !== $_SESSION['user_id']): ?>
            <div class="user-actions-bar">
                <?php if (empty($view_user['is_banned'])): ?>
                    <button class="btn btn-danger" style="font-size:0.82rem;" onclick="document.getElementById('ban-form-<?php echo $view_user['id']; ?>').classList.toggle('active')">
                        <i class="fas fa-ban"></i> Khóa tài khoản
                    </button>
                <?php else: ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="unban">
                        <input type="hidden" name="user_id" value="<?php echo $view_user['id']; ?>">
                        <button type="submit" class="btn btn-success" style="font-size:0.82rem;"><i class="fas fa-unlock"></i> Mở khóa</button>
                    </form>
                <?php endif; ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="user_id" value="<?php echo $view_user['id']; ?>">
                    <button type="submit" class="btn" style="font-size:0.82rem;background:#f39c12;color:#fff;" onclick="return confirm('Đặt lại mật khẩu thành 123456?')">
                        <i class="fas fa-key"></i> Đặt lại mật khẩu
                    </button>
                </form>
                <?php if ($view_user['role'] !== 'admin'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="user_id" value="<?php echo $view_user['id']; ?>">
                    <button type="submit" class="btn btn-danger" style="font-size:0.82rem;" onclick="return confirm('Xóa vĩnh viễn tài khoản này?')">
                        <i class="fas fa-trash"></i> Xóa tài khoản
                    </button>
                </form>
                <?php endif; ?>
            </div>
            <!-- Ban form -->
            <div class="ban-form" id="ban-form-<?php echo $view_user['id']; ?>">
                <form method="POST" style="display:flex;align-items:center;flex-wrap:wrap;gap:8px;">
                    <input type="hidden" name="action" value="ban">
                    <input type="hidden" name="user_id" value="<?php echo $view_user['id']; ?>">
                    <input type="number" name="ban_days" min="0" value="7" placeholder="Số ngày (0=vĩnh viễn)" style="width:120px;">
                    <input type="text" name="ban_reason" placeholder="Lý do khóa..." value="Vi phạm quy định" style="width:200px;">
                    <button type="submit" class="btn btn-danger" style="font-size:0.82rem;">Xác nhận khóa</button>
                    <small style="color:#888;">0 ngày = khóa vĩnh viễn</small>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <!-- Lịch sử vi phạm -->
        <?php if (!empty($view_violations)): ?>
        <div class="user-detail-card">
            <h3><i class="fas fa-exclamation-triangle"></i> Lịch sử vi phạm (<?php echo count($view_violations); ?>)</h3>
            <?php foreach ($view_violations as $v): ?>
            <div class="violation-item">
                <strong><?php echo date('d/m/Y H:i', strtotime($v['created_at'])); ?></strong> —
                <?php echo htmlspecialchars($v['reason']); ?>
                <span style="color:#888;"> (<?php echo $v['action']; ?>)</span>
                <?php if ($v['note']): ?><br><small style="color:#aaa;">Ghi chú: <?php echo htmlspecialchars($v['note']); ?></small><?php endif; ?>
                <br><small style="color:#666;">Xử lý bởi: <?php echo htmlspecialchars($v['handler_name'] ?? 'Admin'); ?></small>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Bài hát đã đăng -->
        <?php if (!empty($view_songs)): ?>
        <div class="user-detail-card">
            <h3><i class="fas fa-music"></i> Bài hát đã đăng (<?php echo count($view_songs); ?>)</h3>
            <table class="admin-table">
                <thead><tr><th>Tên</th><th>Trạng thái</th><th>Lượt nghe</th><th>Ngày</th></tr></thead>
                <tbody>
                <?php foreach ($view_songs as $s): ?>
                <tr>
                    <td><?php echo htmlspecialchars($s['title']); ?></td>
                    <td><?php echo $s['status']; ?></td>
                    <td><?php echo $s['views']; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($s['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Bình luận gần đây -->
        <?php if (!empty($view_comments)): ?>
        <div class="user-detail-card">
            <h3><i class="fas fa-comments"></i> Bình luận gần đây (<?php echo count($view_comments); ?>)</h3>
            <table class="admin-table">
                <thead><tr><th>Bài hát</th><th>Nội dung</th><th>Sao</th><th>Ngày</th></tr></thead>
                <tbody>
                <?php foreach ($view_comments as $c): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c['song_title'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars(mb_substr($c['content'],0,50)); ?>...</td>
                    <td><?php echo $c['rating'] ? $c['rating'].'★' : '—'; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($c['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <!-- === Danh sách người dùng === -->
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Vi phạm</th>
                    <th>Bài hát</th>
                    <th>Bình luận</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr style="<?php echo !empty($u['is_banned'])?'opacity:0.6;':''; ?>">
                    <td><?php echo $u['id']; ?></td>
                    <td>
                        <?php echo htmlspecialchars($u['username']); ?>
                        <?php if ($u['role']==='admin'): ?><i class="fas fa-check-circle verified-badge"></i><?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                    <td style="font-size:0.82rem;"><?php echo htmlspecialchars($u['email']); ?></td>
                    <td><?php echo $u['role']; ?></td>
                    <td>
                        <?php if (!empty($u['is_banned'])): ?>
                            <span class="user-status status-banned"><i class="fas fa-ban"></i> Khóa</span>
                        <?php elseif (!empty($u['is_flagged'])): ?>
                            <span class="user-status status-flagged"><i class="fas fa-flag"></i> Cờ</span>
                        <?php else: ?>
                            <span class="user-status status-active"><i class="fas fa-check"></i></span>
                        <?php endif; ?>
                    </td>
                    <td style="color:<?php echo intval($u['violation_count']??0)>0?'#ffc107':'#666'; ?>;">
                        <?php echo intval($u['violation_count'] ?? 0); ?>
                    </td>
                    <td><?php echo $u['song_count']; ?></td>
                    <td><?php echo $u['comment_count']; ?></td>
                    <td style="font-size:0.8rem;color:#888;"><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                    <td class="admin-actions">
                        <a href="index.php?view=<?php echo $u['id']; ?>" class="btn btn-success" style="font-size:0.72rem;padding:3px 8px;">
                            <i class="fas fa-eye"></i> Xem
                        </a>
                        <?php if (!empty($u['is_banned']) && $u['id'] !== $_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="unban">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <button type="submit" class="btn" style="font-size:0.72rem;padding:3px 8px;background:#28a745;color:#fff;" onclick="return confirm('Mở khóa tài khoản này?')">
                                <i class="fas fa-unlock"></i> Gỡ ban
                            </button>
                        </form>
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
