<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireAdmin();

// ── Actions ──
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $pdo->prepare("UPDATE comments SET is_hidden = NOT is_hidden WHERE id=?")->execute([$id]);
    // Ẩn bình luận: sao vẫn giữ trong bảng ratings (không xóa)
    $redirect = 'index.php?';
    foreach (['song_id','status','q'] as $k) { if (!empty($_GET[$k])) $redirect .= "$k=".urlencode($_GET[$k])."&"; }
    header('Location: '.$redirect); exit();
}

if (isset($_GET['del_comment'])) {
    $id = intval($_GET['del_comment']);
    // Lấy thông tin để xóa rating kèm
    $info = $pdo->prepare("SELECT user_id, song_id FROM comments WHERE id=?");
    $info->execute([$id]);
    $row = $info->fetch();
    if ($row) {
        $pdo->prepare("DELETE FROM comments WHERE id=?")->execute([$id]);
        // Xóa cả rating trong bảng ratings
        $pdo->prepare("DELETE FROM ratings WHERE user_id=? AND song_id=?")->execute([$row['user_id'], $row['song_id']]);
    }
    header('Location: index.php'); exit();
}

// ── Filters ──
$filter_song   = intval($_GET['song_id'] ?? 0);
$filter_status = $_GET['status'] ?? '';
$search        = trim($_GET['q'] ?? '');

$all_songs = $pdo->query("SELECT id, title FROM songs ORDER BY title")->fetchAll();

// ── Query bình luận kèm đánh giá ──
$sql = "SELECT comments.*, users.username, users.full_name, users.avatar,
        songs.title as song_title, songs.id as sid,
        ratings.rating as user_rating_val
        FROM comments
        LEFT JOIN users ON comments.user_id = users.id
        LEFT JOIN songs ON comments.song_id = songs.id
        LEFT JOIN ratings ON ratings.user_id = comments.user_id AND ratings.song_id = comments.song_id
        WHERE 1=1";
$params = [];
if ($filter_song)              { $sql .= " AND comments.song_id=?"; $params[] = $filter_song; }
if ($filter_status === 'hidden')  { $sql .= " AND comments.is_hidden=1"; }
if ($filter_status === 'visible') { $sql .= " AND (comments.is_hidden=0 OR comments.is_hidden IS NULL)"; }
if ($search !== '') {
    $sql .= " AND (comments.content LIKE ? OR users.full_name LIKE ? OR users.username LIKE ?)";
    $s = "%$search%"; $params = array_merge($params, [$s,$s,$s]);
}
$sql .= " ORDER BY comments.created_at DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$comments = $stmt->fetchAll();

// ── Thống kê ──
$total_comments  = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$hidden_comments = $pdo->query("SELECT COUNT(*) FROM comments WHERE is_hidden=1")->fetchColumn();
$total_ratings   = $pdo->query("SELECT COUNT(*) FROM ratings")->fetchColumn();
$avg_all         = $pdo->query("SELECT AVG(rating) FROM ratings")->fetchColumn();
$star_counts = [];
for ($i=1;$i<=5;$i++) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM ratings WHERE rating=?"); $s->execute([$i]);
    $star_counts[$i] = $s->fetchColumn();
}
$top_songs = $pdo->query("SELECT songs.title, AVG(ratings.rating) as avg, COUNT(*) as cnt
    FROM ratings LEFT JOIN songs ON ratings.song_id=songs.id
    GROUP BY ratings.song_id ORDER BY avg DESC, cnt DESC LIMIT 5")->fetchAll();

function dn($r){ return !empty($r['full_name']) ? $r['full_name'] : $r['username']; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bình luận & Đánh giá - Admin</title>
    <link rel="stylesheet" href="/music_website/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .stat-mini{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px}
        .stat-mini-card{background:#16213e;border-radius:10px;padding:14px 18px;min-width:130px;border-left:3px solid #e94560}
        .stat-mini-card h4{font-size:1.4rem;color:#fff;margin-bottom:2px}
        .stat-mini-card p{font-size:0.78rem;color:#888}
        .star-bar{display:flex;align-items:center;gap:8px;margin:3px 0}
        .star-bar-fill{height:8px;background:#e94560;border-radius:4px;min-width:4px}
        .star-bar-label{color:#888;font-size:0.78rem;width:30px}
        .star-bar-count{color:#aaa;font-size:0.78rem}
        .filter-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:center}
        .filter-bar select,.filter-bar input{padding:7px 10px;border:1px solid #333;border-radius:7px;background:#0f3460;color:#eee;font-size:0.85rem}
        .comment-full{display:none;background:#0a1628;padding:8px 12px;border-radius:6px;margin-top:6px;color:#ccc;font-size:0.85rem}
        .expand-btn{background:none;border:none;color:#e94560;cursor:pointer;font-size:0.78rem;padding:0}
        .top-songs-list{list-style:none;padding:0}
        .top-songs-list li{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #1a2a4a;font-size:0.85rem;color:#ccc}
        .top-songs-list li:last-child{border:none}
        .stars-sm i{font-size:0.8rem}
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
        <h2><i class="fas fa-comments"></i> Bình luận & Đánh giá</h2>

        <!-- Thống kê -->
        <div class="stat-mini">
            <div class="stat-mini-card">
                <h4><?php echo $total_comments; ?></h4><p>Tổng bình luận</p>
            </div>
            <div class="stat-mini-card" style="border-left-color:#dc3545;">
                <h4><?php echo $hidden_comments; ?></h4><p>Đã ẩn</p>
            </div>
            <div class="stat-mini-card" style="border-left-color:#ffc107;">
                <h4><?php echo $total_ratings; ?></h4><p>Tổng đánh giá</p>
            </div>
            <div class="stat-mini-card" style="border-left-color:#28a745;">
                <h4><?php echo $avg_all ? round($avg_all,2) : 'N/A'; ?></h4><p>Điểm TB toàn site</p>
            </div>
            <div class="stat-mini-card" style="min-width:180px;border-left-color:#9b59b6;">
                <p style="color:#aaa;margin-bottom:6px;">Phân bố đánh giá</p>
                <?php for ($i=5;$i>=1;$i--): $pct=$total_ratings>0?($star_counts[$i]/$total_ratings*100):0; ?>
                <div class="star-bar">
                    <span class="star-bar-label"><?php echo $i; ?>★</span>
                    <div style="flex:1;background:#1a2a4a;border-radius:4px;height:8px;">
                        <div class="star-bar-fill" style="width:<?php echo round($pct); ?>%;background:<?php echo $i>=4?'#ffc107':($i==3?'#f39c12':'#e94560'); ?>;"></div>
                    </div>
                    <span class="star-bar-count"><?php echo $star_counts[$i]; ?></span>
                </div>
                <?php endfor; ?>
            </div>
            <div class="stat-mini-card" style="min-width:220px;border-left-color:#3498db;">
                <p style="color:#aaa;margin-bottom:6px;"><i class="fas fa-trophy"></i> Top đánh giá cao</p>
                <ul class="top-songs-list">
                    <?php foreach ($top_songs as $ts): ?>
                    <li>
                        <span><?php echo htmlspecialchars(mb_substr($ts['title'],0,22)); ?>...</span>
                        <span style="color:#ffc107;"><?php echo round($ts['avg'],1); ?>★ (<?php echo $ts['cnt']; ?>)</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Filter -->
        <form method="GET" class="filter-bar" data-spa-skip>
            <input type="text" name="q" placeholder="Tìm kiếm..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="song_id">
                <option value="0">-- Tất cả bài hát --</option>
                <?php foreach ($all_songs as $s): ?>
                    <option value="<?php echo $s['id']; ?>" <?php echo $filter_song==$s['id']?'selected':''; ?>>
                        <?php echo htmlspecialchars(mb_substr($s['title'],0,40)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="visible" <?php echo $filter_status==='visible'?'selected':''; ?>>Hiển thị</option>
                <option value="hidden"  <?php echo $filter_status==='hidden' ?'selected':''; ?>>Đã ẩn</option>
            </select>
            <button type="submit" class="btn btn-primary" style="font-size:0.85rem;padding:7px 14px;"><i class="fas fa-filter"></i> Lọc</button>
            <a href="index.php" class="btn" style="font-size:0.85rem;padding:7px 14px;" data-spa-skip>Xóa lọc</a>
        </form>

        <p style="color:#888;margin-bottom:10px;">Hiển thị: <?php echo count($comments); ?> bình luận</p>

        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Người dùng</th>
                    <th>Bài hát</th>
                    <th>Đánh giá</th>
                    <th>Nội dung</th>
                    <th>Trạng thái</th>
                    <th>Ngày</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($comments as $c): ?>
                <tr style="<?php echo !empty($c['is_hidden'])?'opacity:0.55;':''; ?>">
                    <td><?php echo $c['id']; ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <img src="/music_website/assets/images/<?php echo htmlspecialchars($c['avatar']??'default.jpg'); ?>"
                                 style="width:28px;height:28px;border-radius:50%;object-fit:cover;"
                                 onerror="this.src='/music_website/assets/images/default.jpg'">
                            <?php echo htmlspecialchars(dn($c)); ?>
                        </div>
                    </td>
                    <td>
                        <a href="/music_website/song.php?id=<?php echo $c['sid']; ?>" style="color:#aaa;font-size:0.85rem;">
                            <?php echo htmlspecialchars(mb_substr($c['song_title'],0,28)); ?>
                        </a>
                    </td>
                    <td class="stars-sm">
                        <?php
                        $r = $c['user_rating_val'] ?? $c['rating'] ?? 0;
                        if ($r > 0):
                            for ($i=1;$i<=5;$i++):
                        ?>
                            <i class="fas fa-star" style="color:<?php echo $i<=$r?'#ffc107':'#333'; ?>;"></i>
                        <?php endfor; else: ?>
                            <span style="color:#555;font-size:0.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars(mb_substr($c['content'],0,40)); ?>...
                        <button class="expand-btn" onclick="var d=this.nextElementSibling;d.style.display=d.style.display==='block'?'none':'block';">xem thêm</button>
                        <div class="comment-full"><?php echo nl2br(htmlspecialchars($c['content'])); ?></div>
                    </td>
                    <td>
                        <?php if (!empty($c['is_hidden'])): ?>
                            <span style="color:#dc3545;font-size:0.8rem;"><i class="fas fa-eye-slash"></i> Đã ẩn</span>
                        <?php else: ?>
                            <span style="color:#28a745;font-size:0.8rem;"><i class="fas fa-eye"></i> Hiển thị</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:0.8rem;color:#888;"><?php echo date('d/m/Y H:i', strtotime($c['created_at'])); ?></td>
                    <td class="admin-actions">
                        <?php
                        $turl = 'index.php?toggle='.$c['id'];
                        if ($filter_song)   $turl .= '&song_id='.$filter_song;
                        if ($filter_status) $turl .= '&status='.urlencode($filter_status);
                        if ($search)        $turl .= '&q='.urlencode($search);
                        ?>
                        <a href="<?php echo $turl; ?>" data-spa-skip
                           class="btn <?php echo !empty($c['is_hidden'])?'btn-success':''; ?>"
                           style="font-size:0.72rem;padding:3px 8px;<?php echo empty($c['is_hidden'])?'background:#6c757d;color:#fff;':''; ?>">
                            <?php echo !empty($c['is_hidden']) ? 'Hiện' : 'Ẩn'; ?>
                        </a>
                        <a href="index.php?del_comment=<?php echo $c['id']; ?>" data-spa-skip
                           class="btn btn-danger" style="font-size:0.72rem;padding:3px 8px;"
                           onclick="return confirm('Xóa bình luận và đánh giá kèm theo?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($comments)): ?>
                <tr><td colspan="8" style="text-align:center;color:#888;padding:20px;">Không có bình luận nào.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
