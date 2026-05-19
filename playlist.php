<?php require_once 'includes/header.php';
requireLogin();

$action = $_GET['action'] ?? 'list';
$msg = '';
$error = '';

// ── Xử lý actions ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $pub  = isset($_POST['is_public']) ? 1 : 0;
        if (empty($name)) { $error = 'Vui lòng nhập tên playlist.'; }
        else {
            $pdo->prepare("INSERT INTO playlists (user_id, name, description, is_public) VALUES (?,?,?,?)")
                ->execute([$_SESSION['user_id'], $name, $desc, $pub]);
            $msg = 'Tạo playlist thành công!';
        }
    }

    if ($post_action === 'delete_playlist') {
        $pid = intval($_POST['playlist_id']);
        $pdo->prepare("DELETE FROM playlists WHERE id=? AND user_id=?")->execute([$pid, $_SESSION['user_id']]);
        $msg = 'Đã xóa playlist.';
    }

    if ($post_action === 'remove_song') {
        $pid = intval($_POST['playlist_id']);
        $sid = intval($_POST['song_id']);
        $pdo->prepare("DELETE FROM playlist_songs WHERE playlist_id=? AND song_id=? AND (SELECT user_id FROM playlists WHERE id=?)=?")
            ->execute([$pid, $sid, $pid, $_SESSION['user_id']]);
        $msg = 'Đã xóa bài hát khỏi playlist.';
    }

    if ($post_action === 'rename') {
        $pid  = intval($_POST['playlist_id']);
        $name = trim($_POST['name'] ?? '');
        if (!empty($name)) {
            $pdo->prepare("UPDATE playlists SET name=? WHERE id=? AND user_id=?")->execute([$name, $pid, $_SESSION['user_id']]);
            $msg = 'Đã đổi tên playlist.';
        }
    }
}

// Thêm bài vào playlist (GET)
if ($action === 'add_song' && isset($_GET['playlist_id'], $_GET['song_id'])) {
    $pid = intval($_GET['playlist_id']);
    $sid = intval($_GET['song_id']);
    // Kiểm tra playlist thuộc user
    $pl = $pdo->prepare("SELECT id FROM playlists WHERE id=? AND user_id=?");
    $pl->execute([$pid, $_SESSION['user_id']]);
    if ($pl->fetch()) {
        try {
            $max = $pdo->prepare("SELECT COALESCE(MAX(position),0)+1 FROM playlist_songs WHERE playlist_id=?");
            $max->execute([$pid]);
            $pos = $max->fetchColumn();
            $pdo->prepare("INSERT INTO playlist_songs (playlist_id, song_id, position) VALUES (?,?,?)")->execute([$pid, $sid, $pos]);
            $msg = 'Đã thêm vào playlist!';
        } catch (Exception $e) { $msg = 'Bài hát đã có trong playlist.'; }
    }
}

// Lấy danh sách playlist của user
$playlists = $pdo->prepare("SELECT playlists.*, COUNT(playlist_songs.id) as song_count FROM playlists LEFT JOIN playlist_songs ON playlists.id = playlist_songs.playlist_id WHERE playlists.user_id=? GROUP BY playlists.id ORDER BY playlists.created_at DESC");
$playlists->execute([$_SESSION['user_id']]);
$playlists = $playlists->fetchAll();

// Xem chi tiết playlist
$view_playlist = null;
$playlist_songs = [];
if ($action === 'view' && isset($_GET['id'])) {
    $pid = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM playlists WHERE id=? AND (user_id=? OR is_public=1)");
    $stmt->execute([$pid, $_SESSION['user_id']]);
    $view_playlist = $stmt->fetch();
    if ($view_playlist) {
        $stmt = $pdo->prepare("SELECT songs.*, singers.name as singer_name, playlist_songs.position FROM songs LEFT JOIN singers ON songs.singer_id = singers.id INNER JOIN playlist_songs ON songs.id = playlist_songs.song_id WHERE playlist_songs.playlist_id=? ORDER BY playlist_songs.position");
        $stmt->execute([$pid]);
        $playlist_songs = $stmt->fetchAll();
    }
}
?>

<section class="section">
    <h2><i class="fas fa-list-music"></i> Playlist của tôi</h2>

    <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <?php if ($view_playlist): ?>
        <!-- ── Chi tiết playlist ── -->
        <div style="display:flex;align-items:center;gap:15px;margin-bottom:20px;">
            <a href="playlist.php" class="btn" style="font-size:0.85rem;"><i class="fas fa-arrow-left"></i> Quay lại</a>
            <h3 style="color:#e94560;"><?php echo htmlspecialchars($view_playlist['name']); ?></h3>
            <span style="color:#888;"><?php echo count($playlist_songs); ?> bài</span>
            <?php if ($view_playlist['user_id'] == $_SESSION['user_id'] && !empty($playlist_songs)): ?>
                <button class="btn btn-primary" style="font-size:0.85rem;" onclick="playAll()">
                    <i class="fas fa-play"></i> Phát tất cả
                </button>
            <?php endif; ?>
        </div>

        <?php if (empty($playlist_songs)): ?>
            <p style="color:#888;">Playlist chưa có bài hát nào. Vào trang bài hát và thêm vào playlist.</p>
        <?php else: ?>
            <div class="playlist-detail-list">
                <?php foreach ($playlist_songs as $i => $s): ?>
                <div class="pl-song-row">
                    <span class="pl-song-num"><?php echo $i+1; ?></span>
                    <img src="assets/images/<?php echo htmlspecialchars($s['image']); ?>" onerror="this.src='/music_website/assets/images/default.jpg'" class="pl-song-cover">
                    <div class="pl-song-info">
                        <a href="song.php?id=<?php echo $s['id']; ?>" class="pl-song-title"><?php echo htmlspecialchars($s['title']); ?></a>
                        <span class="pl-song-singer"><?php echo htmlspecialchars($s['singer_name'] ?? 'Unknown'); ?></span>
                    </div>
                    <button class="pl-play-btn" onclick="playSongAt(<?php echo $i; ?>)" title="Phát bài này">
                        <i class="fas fa-play"></i>
                    </button>
                    <?php if ($view_playlist['user_id'] == $_SESSION['user_id']): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="remove_song">
                        <input type="hidden" name="playlist_id" value="<?php echo $view_playlist['id']; ?>">
                        <input type="hidden" name="song_id" value="<?php echo $s['id']; ?>">
                        <button type="submit" class="pl-remove-btn" title="Xóa khỏi playlist" onclick="return confirm('Xóa bài này?')">
                            <i class="fas fa-times"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <script>
        var plSongs = <?php echo json_encode(array_map(function($s){
            return [
                'title'   => $s['title'],
                'singer'  => $s['singer_name'] ?? '',
                'cover'   => '/music_website/assets/images/' . $s['image'],
                'sc_url'  => $s['soundcloud_url'] ?? null,
                'mp3_url' => !empty($s['file_path']) ? '/music_website/assets/music/' . $s['file_path'] : null,
            ];
        }, $playlist_songs)); ?>;

        function playAll() {
            (function t(){ if(typeof window.setPlayerQueue==='function') window.setPlayerQueue(plSongs,0); else setTimeout(t,80); })();
        }
        function playSongAt(idx) {
            (function t(){ if(typeof window.setPlayerQueue==='function') window.setPlayerQueue(plSongs,idx); else setTimeout(t,80); })();
        }
        </script>

    <?php else: ?>
        <!-- ── Danh sách playlist ── -->
        <div class="playlist-grid">
            <!-- Tạo playlist mới -->
            <div class="playlist-card create-card">
                <h4><i class="fas fa-plus-circle"></i> Tạo playlist mới</h4>
                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="form-group">
                        <input type="text" name="name" placeholder="Tên playlist..." required>
                    </div>
                    <div class="form-group">
                        <input type="text" name="description" placeholder="Mô tả (không bắt buộc)">
                    </div>
                    <label style="color:#aaa;font-size:0.85rem;cursor:pointer;">
                        <input type="checkbox" name="is_public"> Công khai
                    </label>
                    <button type="submit" class="btn btn-primary" style="margin-top:10px;width:100%;">Tạo</button>
                </form>
            </div>

            <?php foreach ($playlists as $pl): ?>
            <div class="playlist-card">
                <a href="playlist.php?action=view&id=<?php echo $pl['id']; ?>" class="playlist-card-link">
                    <div class="playlist-card-icon">
                        <i class="fas fa-music"></i>
                    </div>
                    <div class="playlist-card-info">
                        <h4><?php echo htmlspecialchars($pl['name']); ?></h4>
                        <p><?php echo $pl['song_count']; ?> bài hát</p>
                        <?php if ($pl['is_public']): ?>
                            <span class="pl-badge-public"><i class="fas fa-globe"></i> Công khai</span>
                        <?php else: ?>
                            <span class="pl-badge-private"><i class="fas fa-lock"></i> Riêng tư</span>
                        <?php endif; ?>
                    </div>
                </a>
                <div class="playlist-card-actions">
                    <a href="playlist.php?action=view&id=<?php echo $pl['id']; ?>" class="btn btn-success" style="font-size:0.75rem;padding:4px 10px;">
                        <i class="fas fa-play"></i> Mở
                    </a>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="delete_playlist">
                        <input type="hidden" name="playlist_id" value="<?php echo $pl['id']; ?>">
                        <button type="submit" class="btn btn-danger" style="font-size:0.75rem;padding:4px 10px;" onclick="return confirm('Xóa playlist này?')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($playlists)): ?>
            <div style="color:#888;padding:20px;">Bạn chưa có playlist nào. Tạo playlist đầu tiên!</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
