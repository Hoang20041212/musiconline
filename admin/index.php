<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
requireAdmin();

// ── Thống kê tổng quan ──
$total_songs      = $pdo->query("SELECT COUNT(*) FROM songs")->fetchColumn();
$total_users      = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$total_categories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$total_singers    = $pdo->query("SELECT COUNT(*) FROM singers")->fetchColumn();
$total_comments   = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$total_ratings    = $pdo->query("SELECT COUNT(*) FROM ratings")->fetchColumn();
$total_views      = $pdo->query("SELECT COALESCE(SUM(views),0) FROM songs")->fetchColumn();

// ── Cảnh báo ──
$pending_songs   = 0;
$pending_reports = 0;
$flagged_users   = 0;
$banned_users    = 0;
try { $pending_songs   = $pdo->query("SELECT COUNT(*) FROM songs WHERE status='pending'")->fetchColumn(); } catch (Exception $e) {}
try { $pending_reports = $pdo->query("SELECT COUNT(*) FROM reports WHERE status='pending'")->fetchColumn(); } catch (Exception $e) {}
try { $flagged_users   = $pdo->query("SELECT COUNT(*) FROM users WHERE is_flagged=1")->fetchColumn(); } catch (Exception $e) {}
try { $banned_users    = $pdo->query("SELECT COUNT(*) FROM users WHERE is_banned=1")->fetchColumn(); } catch (Exception $e) {}

// ── Top bài hát đánh giá cao ──
$top_rated = $pdo->query("SELECT songs.title, singers.name as singer_name,
        AVG(ratings.rating) as avg_rating, COUNT(ratings.id) as total_ratings
        FROM songs LEFT JOIN singers ON songs.singer_id=singers.id
        INNER JOIN ratings ON songs.id=ratings.song_id
        GROUP BY songs.id ORDER BY avg_rating DESC, total_ratings DESC LIMIT 5")->fetchAll();

// ── Top bài hát nghe nhiều ──
$most_viewed = $pdo->query("SELECT songs.title, singers.name as singer_name, songs.views
        FROM songs LEFT JOIN singers ON songs.singer_id=singers.id
        ORDER BY songs.views DESC LIMIT 5")->fetchAll();

// ── Bình luận mới nhất ──
$recent_comments = $pdo->query("SELECT comments.content, comments.created_at, users.username, users.full_name, songs.title as song_title
        FROM comments LEFT JOIN users ON comments.user_id=users.id LEFT JOIN songs ON comments.song_id=songs.id
        ORDER BY comments.created_at DESC LIMIT 6")->fetchAll();

// ── User mới đăng ký ──
$recent_users = $pdo->query("SELECT username, full_name, email, created_at FROM users WHERE role='user' ORDER BY created_at DESC LIMIT 5")->fetchAll();

$admin_page_title = 'Dashboard';
$admin_page_icon  = 'fa-chart-simple';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Admin</title>
    <link rel="stylesheet" href="/music_website/assets/css/admin.css?v=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-body">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="admin-shell">
        <?php include __DIR__ . '/includes/topbar.php'; ?>
        <main class="admin-main">

            <h1 class="dashboard-section-title">
                <i class="fas fa-chart-simple"></i> Thống kê hệ thống
            </h1>

            <!-- Stats grid -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-music"></i></div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($total_songs); ?></div>
                        <div class="stat-label">Bài hát</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon info"><i class="fas fa-microphone"></i></div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($total_singers); ?></div>
                        <div class="stat-label">Ca sĩ</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success"><i class="fas fa-list"></i></div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($total_categories); ?></div>
                        <div class="stat-label">Thể loại</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon info"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($total_users); ?></div>
                        <div class="stat-label">Người dùng</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-comments"></i></div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($total_comments); ?></div>
                        <div class="stat-label">Bình luận</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning"><i class="fas fa-star"></i></div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($total_ratings); ?></div>
                        <div class="stat-label">Đánh giá</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success"><i class="fas fa-headphones"></i></div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo number_format($total_views); ?></div>
                        <div class="stat-label">Tổng lượt nghe</div>
                    </div>
                </div>
            </section>

            <!-- Quick alerts -->
            <?php if ($pending_songs > 0 || $pending_reports > 0 || $flagged_users > 0 || $banned_users > 0): ?>
            <section class="admin-alert-row">
                <?php if ($pending_reports > 0): ?>
                <a href="/music_website/admin/reports/?status=pending" class="admin-alert-card danger">
                    <div>
                        <strong><i class="fas fa-flag"></i> <?php echo $pending_reports; ?> báo cáo chờ xử lý</strong>
                        <span>Xem ngay →</span>
                    </div>
                </a>
                <?php endif; ?>
                <?php if ($pending_songs > 0): ?>
                <a href="/music_website/admin/songs/?filter=pending" class="admin-alert-card warning">
                    <div>
                        <strong><i class="fas fa-clock"></i> <?php echo $pending_songs; ?> bài hát chờ duyệt</strong>
                        <span>Duyệt ngay →</span>
                    </div>
                </a>
                <?php endif; ?>
                <?php if ($flagged_users > 0): ?>
                <a href="/music_website/admin/users/" class="admin-alert-card warning">
                    <div>
                        <strong><i class="fas fa-user-tag"></i> <?php echo $flagged_users; ?> người dùng bị gắn cờ</strong>
                        <span>Xem chi tiết →</span>
                    </div>
                </a>
                <?php endif; ?>
                <?php if ($banned_users > 0): ?>
                <a href="/music_website/admin/users/" class="admin-alert-card info">
                    <div>
                        <strong><i class="fas fa-ban"></i> <?php echo $banned_users; ?> tài khoản đang bị khóa</strong>
                        <span>Quản lý →</span>
                    </div>
                </a>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- Dashboard panels -->
            <section class="dashboard-grid">

                <!-- Top rated -->
                <div class="dashboard-panel">
                    <div class="panel-header">
                        <h2 class="panel-title"><i class="fas fa-trophy"></i> Top bài hát đánh giá cao</h2>
                        <a href="/music_website/admin/songs/" class="panel-action">Xem tất cả →</a>
                    </div>
                    <div class="panel-body admin-table-wrapper">
                        <?php if (empty($top_rated)): ?>
                            <div class="empty-state">
                                <i class="far fa-folder-open"></i>
                                <p>Chưa có dữ liệu</p>
                            </div>
                        <?php else: ?>
                        <table class="admin-table">
                            <thead><tr><th>Bài hát</th><th>Ca sĩ</th><th>Đánh giá</th></tr></thead>
                            <tbody>
                                <?php foreach ($top_rated as $item): ?>
                                <tr>
                                    <td class="text-truncate"><?php echo htmlspecialchars($item['title']); ?></td>
                                    <td class="table-muted text-truncate"><?php echo htmlspecialchars($item['singer_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge badge-warning"><i class="fas fa-star"></i> <?php echo round($item['avg_rating'], 1); ?> (<?php echo $item['total_ratings']; ?>)</span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Most viewed -->
                <div class="dashboard-panel">
                    <div class="panel-header">
                        <h2 class="panel-title"><i class="fas fa-fire"></i> Top bài hát nghe nhiều</h2>
                        <a href="/music_website/admin/songs/" class="panel-action">Xem tất cả →</a>
                    </div>
                    <div class="panel-body admin-table-wrapper">
                        <?php if (empty($most_viewed)): ?>
                            <div class="empty-state"><i class="far fa-folder-open"></i><p>Chưa có dữ liệu</p></div>
                        <?php else: ?>
                        <table class="admin-table">
                            <thead><tr><th>Bài hát</th><th>Ca sĩ</th><th>Lượt nghe</th></tr></thead>
                            <tbody>
                                <?php foreach ($most_viewed as $item): ?>
                                <tr>
                                    <td class="text-truncate"><?php echo htmlspecialchars($item['title']); ?></td>
                                    <td class="table-muted text-truncate"><?php echo htmlspecialchars($item['singer_name'] ?? 'N/A'); ?></td>
                                    <td><span class="badge badge-info"><?php echo number_format($item['views']); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent comments (wide) -->
                <div class="dashboard-panel wide">
                    <div class="panel-header">
                        <h2 class="panel-title"><i class="fas fa-comment"></i> Bình luận mới nhất</h2>
                        <a href="/music_website/admin/comments/" class="panel-action">Xem tất cả →</a>
                    </div>
                    <div class="panel-body admin-table-wrapper">
                        <?php if (empty($recent_comments)): ?>
                            <div class="empty-state"><i class="far fa-comments"></i><p>Chưa có bình luận nào</p></div>
                        <?php else: ?>
                        <table class="admin-table">
                            <thead><tr><th>Người dùng</th><th>Bài hát</th><th>Nội dung</th><th>Ngày</th></tr></thead>
                            <tbody>
                                <?php foreach ($recent_comments as $item):
                                    $name = !empty($item['full_name']) ? $item['full_name'] : $item['username'];
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($name); ?></td>
                                    <td class="table-muted text-truncate"><?php echo htmlspecialchars($item['song_title']); ?></td>
                                    <td class="text-truncate"><?php echo htmlspecialchars(mb_substr($item['content'], 0, 60)); ?></td>
                                    <td class="table-muted"><?php echo date('d/m H:i', strtotime($item['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent users -->
                <div class="dashboard-panel">
                    <div class="panel-header">
                        <h2 class="panel-title"><i class="fas fa-user-plus"></i> Người dùng mới</h2>
                        <a href="/music_website/admin/users/" class="panel-action">Xem tất cả →</a>
                    </div>
                    <div class="panel-body admin-table-wrapper">
                        <?php if (empty($recent_users)): ?>
                            <div class="empty-state"><i class="far fa-user"></i><p>Chưa có user mới</p></div>
                        <?php else: ?>
                        <table class="admin-table">
                            <thead><tr><th>Tên</th><th>Email</th><th>Ngày</th></tr></thead>
                            <tbody>
                                <?php foreach ($recent_users as $item):
                                    $name = !empty($item['full_name']) ? $item['full_name'] : $item['username'];
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($name); ?></td>
                                    <td class="table-muted text-truncate"><?php echo htmlspecialchars($item['email']); ?></td>
                                    <td class="table-muted"><?php echo date('d/m/Y', strtotime($item['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </div>

            </section>

        </main>
    </div>
</body>
</html>
