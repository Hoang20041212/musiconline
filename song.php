<?php require_once 'includes/header.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

// Lấy thông tin bài hát
$stmt = $pdo->prepare("SELECT songs.*, singers.name as singer_name, categories.name as category_name, users.username as uploader_name
                       FROM songs 
                       LEFT JOIN singers ON songs.singer_id = singers.id 
                       LEFT JOIN categories ON songs.category_id = categories.id 
                       LEFT JOIN users ON songs.uploaded_by = users.id
                       WHERE songs.id = ?");
$stmt->execute([$id]);
$song = $stmt->fetch();

if (!$song) {
    header('Location: index.php');
    exit();
}

// KHÔNG tăng lượt xem khi load trang — chỉ tăng khi user nhấn phát (qua API)

// Xử lý bình luận
$comment_error = '';
$comment_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    if (isset($_POST['comment'])) {
        $content = trim($_POST['content'] ?? '');
        if (empty($content)) {
            $comment_error = 'Vui lòng nhập nội dung bình luận.';
        } elseif (strlen($content) > 1000) {
            $comment_error = 'Bình luận không được quá 1000 ký tự.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO comments (user_id, song_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $id, $content]);
            $comment_success = 'Bình luận thành công!';
            header("Location: song.php?id=$id#comments");
            exit();
        }
    }
    if (isset($_POST['rating'])) {
        $rating = intval($_POST['rating_value']);
        if ($rating >= 1 && $rating <= 5) {
            $stmt = $pdo->prepare("INSERT INTO ratings (user_id, song_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?");
            $stmt->execute([$_SESSION['user_id'], $id, $rating, $rating]);
            header("Location: song.php?id=$id#rating");
            exit();
        }
    }
}

// Lấy đánh giá trung bình
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM ratings WHERE song_id = ?");
$stmt->execute([$id]);
$rating_data = $stmt->fetch();

// Lấy đánh giá của user hiện tại
$user_rating = 0;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT rating FROM ratings WHERE user_id = ? AND song_id = ?");
    $stmt->execute([$_SESSION['user_id'], $id]);
    $ur = $stmt->fetch();
    if ($ur) $user_rating = $ur['rating'];
}

// Lấy bình luận (chỉ hiển thị bình luận chưa bị ẩn)
$stmt = $pdo->prepare("SELECT comments.*, users.username, users.full_name, users.avatar, users.role FROM comments LEFT JOIN users ON comments.user_id = users.id WHERE song_id = ? AND (comments.is_hidden = 0 OR comments.is_hidden IS NULL) ORDER BY comments.created_at DESC");
$stmt->execute([$id]);
$comments = $stmt->fetchAll();

// Bài hát liên quan (cùng thể loại)
$stmt = $pdo->prepare("SELECT songs.*, singers.name as singer_name FROM songs LEFT JOIN singers ON songs.singer_id = singers.id WHERE songs.category_id = ? AND songs.id != ? ORDER BY RAND() LIMIT 4");
$stmt->execute([$song['category_id'], $id]);
$related_songs = $stmt->fetchAll();
?>

<section class="song-detail">
    <div class="song-info">
        <img src="assets/images/<?php echo htmlspecialchars($song['image']); ?>" alt="<?php echo htmlspecialchars($song['title']); ?>" class="song-image" onerror="this.src='assets/images/default.jpg'">
        <div class="song-meta">
            <h1><?php echo htmlspecialchars($song['title']); ?></h1>
            <p><i class="fas fa-microphone"></i> <strong>Ca sĩ:</strong> <a href="singer.php?id=<?php echo $song['singer_id']; ?>"><?php echo htmlspecialchars($song['singer_name'] ?? 'Unknown'); ?></a></p>
            <p><i class="fas fa-folder"></i> <strong>Thể loại:</strong> <a href="category.php?id=<?php echo $song['category_id']; ?>"><?php echo htmlspecialchars($song['category_name'] ?? 'Unknown'); ?></a></p>
            <p><i class="fas fa-eye"></i> <strong>Lượt nghe:</strong> <span class="song-views-count"><?php echo number_format($song['views']); ?></span></p>
            <p><i class="fas fa-star"></i> <strong>Đánh giá:</strong> 
                <?php if ($rating_data['total'] > 0): ?>
                    <span class="rating-display">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= round($rating_data['avg_rating']) ? 'star-filled' : 'star-empty'; ?>"></i>
                        <?php endfor; ?>
                        <?php echo round($rating_data['avg_rating'], 1); ?>/5 (<?php echo $rating_data['total']; ?> lượt)
                    </span>
                <?php else: ?>
                    Chưa có đánh giá
                <?php endif; ?>
            </p>
            <p><i class="fas fa-calendar"></i> <strong>Ngày đăng:</strong> <?php echo date('d/m/Y', strtotime($song['created_at'])); ?></p>
            <?php if (!empty($song['uploader_name'])): ?>
                <p><i class="fas fa-user-edit"></i> <strong>Người đăng:</strong> <?php echo htmlspecialchars($song['uploader_name']); ?></p>
            <?php endif; ?>

            <?php if (isLoggedIn()):
                $user_playlists = $pdo->prepare("SELECT * FROM playlists WHERE user_id=? ORDER BY name");
                $user_playlists->execute([$_SESSION['user_id']]);
                $user_playlists = $user_playlists->fetchAll();
            ?>
            <div class="add-to-playlist" style="margin-top:15px;">
                <button class="btn btn-primary" style="font-size:0.85rem;" onclick="document.getElementById('pl-dropdown-<?php echo $song['id']; ?>').style.display = document.getElementById('pl-dropdown-<?php echo $song['id']; ?>').style.display==='none'?'block':'none'">
                    <i class="fas fa-plus"></i> Thêm vào playlist
                </button>
                <a href="report.php?type=song&id=<?php echo $song['id']; ?>" class="btn" style="font-size:0.85rem;background:#6c757d;color:#fff;margin-left:8px;">
                    <i class="fas fa-flag"></i> Báo cáo
                </a>
                <div id="pl-dropdown-<?php echo $song['id']; ?>" class="pl-dropdown" style="display:none;">
                    <?php if (empty($user_playlists)): ?>
                        <a href="playlist.php" class="pl-dropdown-item"><i class="fas fa-plus-circle"></i> Tạo playlist mới</a>
                    <?php else: ?>
                        <?php foreach ($user_playlists as $pl): ?>
                            <a href="playlist.php?action=add_song&playlist_id=<?php echo $pl['id']; ?>&song_id=<?php echo $song['id']; ?>" class="pl-dropdown-item">
                                <i class="fas fa-music"></i> <?php echo htmlspecialchars($pl['name']); ?>
                            </a>
                        <?php endforeach; ?>
                        <a href="playlist.php" class="pl-dropdown-item" style="border-top:1px solid #333;"><i class="fas fa-plus-circle"></i> Tạo playlist mới</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Trình phát nhạc -->
    <div class="audio-player" id="player">
        <h3><i class="fas fa-play-circle"></i> Nghe nhạc</h3>

        <?php $has_source = !empty($song['soundcloud_url']) || !empty($song['file_path']); ?>

        <?php if ($has_source): ?>
        <div id="play-prompt" class="play-prompt-card">
            <div class="play-prompt-cover">
                <img src="assets/images/<?php echo htmlspecialchars($song['image']); ?>" alt="" onerror="this.src='/music_website/assets/images/default.jpg'">
                <div class="play-prompt-overlay">
                    <button id="btn-play-this" class="btn-play-circle">
                        <i class="fas fa-play"></i>
                    </button>
                </div>
            </div>
            <div class="play-prompt-info">
                <div class="play-prompt-title"><?php echo htmlspecialchars($song['title']); ?></div>
                <div class="play-prompt-singer"><?php echo htmlspecialchars($song['singer_name'] ?? 'Unknown'); ?></div>
                <div id="currently-playing-note" class="play-prompt-current"></div>
                <button id="btn-play-this-2" class="btn-play-big" style="margin-top:12px;">
                    <i class="fas fa-play"></i> Phát bài này
                </button>
            </div>
        </div>
        <div id="now-playing-bar" style="display:none;">
            <div class="now-playing-notice">
                <span class="now-playing-dot"></span>
                <span>Đang phát ở thanh player bên dưới</span>
                <i class="fas fa-arrow-down" style="margin-left:6px;"></i>
            </div>
        </div>
        <?php else: ?>
            <p style="color:#888;padding:15px 0;">Chưa có file nhạc.</p>
        <?php endif; ?>
    </div>

    <?php if ($has_source):
        // Auto-playlist: lấy các bài cùng thể loại
        $playlist_songs = [];
        if ($song['category_id']) {
            $pl_stmt = $pdo->prepare("SELECT songs.*, singers.name as singer_name FROM songs LEFT JOIN singers ON songs.singer_id = singers.id WHERE songs.category_id = ? AND (songs.status='approved' OR songs.status IS NULL) ORDER BY RAND() LIMIT 20");
            $pl_stmt->execute([$song['category_id']]);
            $playlist_songs = $pl_stmt->fetchAll();
        }
        if (empty($playlist_songs)) {
            $pl_stmt = $pdo->query("SELECT songs.*, singers.name as singer_name FROM songs LEFT JOIN singers ON songs.singer_id = singers.id WHERE (songs.status='approved' OR songs.status IS NULL) ORDER BY RAND() LIMIT 20");
            $playlist_songs = $pl_stmt->fetchAll();
        }
        // Build JS array
        $js_queue = [];
        foreach ($playlist_songs as $ps) {
            $js_queue[] = [
                'title'   => $ps['title'],
                'singer'  => $ps['singer_name'] ?? '',
                'cover'   => '/music_website/assets/images/' . $ps['image'],
                'sc_url'  => $ps['soundcloud_url'] ?? null,
                'mp3_url' => !empty($ps['file_path']) ? '/music_website/assets/music/' . $ps['file_path'] : null,
                'song_id' => intval($ps['id']),
            ];
        }
        // Find index of current song in queue
        $start_idx = 0;
        foreach ($js_queue as $i => $qs) {
            if ($qs['title'] === $song['title']) { $start_idx = $i; break; }
        }
    ?>
    <script>
    (function () {
        var btns   = [document.getElementById('btn-play-this'), document.getElementById('btn-play-this-2')];
        var note   = document.getElementById('currently-playing-note');
        var prompt = document.getElementById('play-prompt');
        var nowBar = document.getElementById('now-playing-bar');

        var queue    = <?php echo json_encode(array_values($js_queue)); ?>;
        var startIdx = <?php echo $start_idx; ?>;

        var saved = JSON.parse(localStorage.getItem('pp_song') || 'null');
        if (saved && saved.title && saved.title !== queue[startIdx].title) {
            note.innerHTML = '<i class="fas fa-music" style="color:#e94560;margin-right:5px;"></i>Đang phát: <strong>' + saved.title + '</strong>';
        }

        function doPlay() {
            (function tryPlay() {
                if (typeof window.setPlayerQueue === 'function') {
                    window.setPlayerQueue(queue, startIdx);
                    prompt.style.display = 'none';
                    nowBar.style.display = 'block';
                } else { setTimeout(tryPlay, 80); }
            })();
        }

        btns.forEach(function(b){ if(b) b.addEventListener('click', doPlay); });
    })();
    </script>
    <?php endif; ?>

    <!-- Lời bài hát -->
    <?php if (!empty($song['lyrics'])): ?>
        <div class="lyrics">
            <h3><i class="fas fa-align-left"></i> Lời bài hát</h3>
            <pre><?php echo htmlspecialchars($song['lyrics']); ?></pre>
        </div>
    <?php endif; ?>

    <!-- Đánh giá & Bình luận (1 card, không tách tab) -->
    <div class="interact-card" id="comments">

        <!-- Header: điểm TB + số bình luận -->
        <div class="interact-header">
            <div class="interact-header-left">
                <span class="interact-avg">
                    <?php if ($rating_data['total'] > 0): ?>
                        <?php for ($i=1;$i<=5;$i++): ?>
                            <i class="fas fa-star <?php echo $i<=round($rating_data['avg_rating'])?'star-filled':'star-empty'; ?>"></i>
                        <?php endfor; ?>
                        <strong id="rating-avg-val"><?php echo round($rating_data['avg_rating'],1); ?></strong>/5
                        <span style="color:#888;font-size:0.85rem;">(<span id="rating-total-val"><?php echo $rating_data['total']; ?></span> lượt)</span>
                    <?php else: ?>
                        <span style="color:#888;" id="rating-no-data">Chưa có đánh giá</span>
                    <?php endif; ?>
                </span>
            </div>
            <div style="color:#888;font-size:0.9rem;">
                <i class="fas fa-comments"></i> <span id="comment-count"><?php echo count($comments); ?></span> bình luận
            </div>
        </div>

        <!-- Form: chọn sao + viết bình luận cùng nhau -->
        <?php if (isLoggedIn()): ?>
        <div class="interact-form">
            <div id="comment-alert"></div>

            <?php if ($user_rating > 0): ?>
                <!-- Đã đánh giá rồi: chỉ cho bình luận thêm, không cho đánh giá lại -->
                <div class="interact-form-rating">
                    <span style="color:#aaa;font-size:0.88rem;" id="rating-user-msg">
                        Đánh giá của bạn:
                        <?php for ($i=1;$i<=5;$i++): ?>
                            <i class="fas fa-star" style="color:<?php echo $i<=$user_rating?'#ffc107':'#444'; ?>;font-size:0.9rem;"></i>
                        <?php endfor; ?>
                        <strong><?php echo $user_rating; ?></strong>/5 sao
                    </span>
                </div>
                <p style="color:#888;font-size:0.85rem;padding:0 0 10px;">Bạn đã đánh giá bài hát này. Không thể bình luận thêm.</p>
            <?php else: ?>
                <!-- Chưa đánh giá: hiện form chọn sao + bình luận -->
                <div class="interact-form-rating">
                    <span style="color:#aaa;font-size:0.88rem;" id="rating-user-msg">Chọn số sao để đánh giá:</span>
                    <div class="stars-interactive" id="stars-wrap" data-current="0">
                        <?php for ($i=1;$i<=5;$i++): ?>
                            <button type="button" class="star-btn" data-val="<?php echo $i; ?>" title="<?php echo $i; ?> sao">
                                <i class="fas fa-star"></i>
                            </button>
                        <?php endfor; ?>
                    </div>
                </div>
                <!-- Textarea bình luận -->
                <div class="comment-input-group">
                    <textarea id="comment-text" placeholder="Chọn số sao rồi viết cảm nhận của bạn..." maxlength="1000"></textarea>
                    <button type="button" id="comment-submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Gửi
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div style="padding:16px 20px;color:#888;">
            <a href="login.php">Đăng nhập</a> để đánh giá và bình luận bài hát này.
        </div>
        <?php endif; ?>

        <!-- Danh sách bình luận -->
        <div class="comments-list" id="comments-list" style="padding:0 20px 20px;">
            <?php if (empty($comments)): ?>
                <p class="no-comments" id="no-comments">Chưa có bình luận nào. Hãy là người đầu tiên!</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                    <div class="comment">
                        <div class="comment-header">
                            <div class="comment-user">
                                <img src="assets/images/<?php echo htmlspecialchars($comment['avatar'] ?? 'default.jpg'); ?>" alt=""
                                     style="width:36px;height:36px;min-width:36px;max-width:36px;max-height:36px;border-radius:50%;object-fit:cover;border:2px solid #e94560;">
                                <strong><?php echo htmlspecialchars(!empty($comment['full_name']) ? $comment['full_name'] : $comment['username']); ?><?php if (($comment['role'] ?? '') === 'admin'): ?> <i class="fas fa-check-circle verified-badge"></i><?php endif; ?></strong>
                            </div>
                            <span class="comment-date"><i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></span>
                        </div>
                        <?php if (!empty($comment['rating'])): ?>
                            <div class="comment-stars">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                    <i class="fas fa-star" style="color:<?php echo $i<=$comment['rating']?'#ffc107':'#333'; ?>;font-size:0.82rem;"></i>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>
                        <p class="comment-content"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                        <?php if (isLoggedIn() && $_SESSION['user_id'] != $comment['user_id']): ?>
                            <a href="report.php?type=comment&id=<?php echo $comment['id']; ?>" class="report-link" style="color:#666;font-size:0.78rem;margin-top:6px;display:inline-block;"><i class="fas fa-flag"></i> Báo cáo</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function(){
        var songId = <?php echo $id; ?>;

        // ── Rating: chỉ highlight sao, KHÔNG lưu khi click ──
        var starsWrap = document.getElementById('stars-wrap');
        var stars = starsWrap ? starsWrap.querySelectorAll('.star-btn') : [];
        if (starsWrap && stars.length) {
            stars.forEach(function(btn){
                btn.addEventListener('mouseenter', function(){
                    var v = parseInt(this.dataset.val);
                    stars.forEach(function(b){ b.classList.toggle('active', parseInt(b.dataset.val) <= v); });
                });
                btn.addEventListener('mouseleave', function(){
                    var cur = parseInt(starsWrap.dataset.current || '0');
                    stars.forEach(function(b){ b.classList.toggle('active', parseInt(b.dataset.val) <= cur); });
                });
                btn.addEventListener('click', function(){
                    var v = parseInt(this.dataset.val);
                    starsWrap.dataset.current = v;
                    stars.forEach(function(b){ b.classList.toggle('active', parseInt(b.dataset.val) <= v); });
                    document.getElementById('rating-user-msg').innerHTML =
                        'Đánh giá của bạn: <strong>'+v+'</strong> sao <span style="color:#888;font-size:0.8rem;">(lưu khi gửi bình luận)</span>';
                });
            });
        }

        function buildStars(n) {
            var s = '';
            for (var i=1;i<=5;i++) s += '<i class="fas fa-star" style="color:'+(i<=n?'#ffc107':'#444')+';font-size:0.8rem;"></i>';
            return s;
        }

        // ── Gửi: lưu cả rating + comment cùng lúc ──
        var submitBtn = document.getElementById('comment-submit');
        if (submitBtn && !submitBtn.dataset.bound) {
            submitBtn.dataset.bound = '1';
            submitBtn.addEventListener('click', function(){
                var txt = document.getElementById('comment-text').value.trim();
                if (!txt) return;
                if (submitBtn.disabled) return;

                // Bắt buộc phải chọn sao
                var selectedStar = parseInt(starsWrap ? (starsWrap.dataset.current || '0') : '0');
                if (selectedStar < 1) {
                    var al = document.getElementById('comment-alert');
                    al.innerHTML = '<div class="alert alert-error">Vui lòng chọn số sao trước khi gửi bình luận.</div>';
                    setTimeout(function(){ al.innerHTML=''; }, 3000);
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang gửi...';

                var selectedStar = parseInt(starsWrap ? (starsWrap.dataset.current || '0') : '0');

                var fd = new FormData();
                fd.append('action','comment');
                fd.append('song_id', songId);
                fd.append('content', txt);
                if (selectedStar > 0) fd.append('rating', selectedStar);

                fetch('/music_website/api.php', {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){ return r.json(); })
                    .then(function(d){
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Gửi';
                        if (d.ok) {
                            document.getElementById('comment-text').value = '';
                            // Ẩn toàn bộ form sau khi đánh giá thành công
                            var formEl = document.querySelector('.interact-form');
                            if (formEl) {
                                var ratingVal = d.comment_rating || parseInt(starsWrap ? starsWrap.dataset.current : '5');
                                formEl.innerHTML = '<div class="interact-form-rating" style="padding:10px 0;">'
                                    + '<span style="color:#aaa;font-size:0.88rem;">Đánh giá của bạn: ' + buildStars(ratingVal) + ' <strong>' + ratingVal + '</strong>/5 sao</span>'
                                    + '</div><p style="color:#888;font-size:0.85rem;">Bạn đã đánh giá bài hát này. Không thể bình luận thêm.</p>';
                            }

                            // Cập nhật điểm TB
                            if (d.avg) {
                                var avgEl = document.getElementById('rating-avg-val');
                                var totEl = document.getElementById('rating-total-val');
                                var noEl  = document.getElementById('rating-no-data');
                                if (noEl) noEl.style.display='none';
                                if (avgEl) { avgEl.textContent=d.avg; totEl.textContent=d.total; }
                                else { document.querySelector('.interact-avg').innerHTML=buildStars(Math.round(d.avg))+' <strong id="rating-avg-val">'+d.avg+'</strong>/5 <span style="color:#888;font-size:0.85rem;">(<span id="rating-total-val">'+d.total+'</span> lượt)</span>'; }
                            }

                            // Thêm bình luận mới vào đầu danh sách
                            var cnt = document.getElementById('comment-count');
                            cnt.textContent = parseInt(cnt.textContent) + 1;
                            var list = document.getElementById('comments-list');
                            var noEl2 = document.getElementById('no-comments');
                            if (noEl2) noEl2.remove();
                            var div = document.createElement('div');
                            div.className = 'comment';
                            var starsHtml = d.comment_rating ? '<div class="comment-stars">'+buildStars(d.comment_rating)+'</div>' : '';
                            var badgeHtml = d.is_admin ? ' <i class="fas fa-check-circle verified-badge"></i>' : '';
                            div.innerHTML = '<div class="comment-header"><div class="comment-user">'
                                + '<img src="/music_website/'+d.avatar+'" style="width:36px;height:36px;min-width:36px;max-width:36px;max-height:36px;border-radius:50%;object-fit:cover;border:2px solid #e94560;">'
                                + '<strong>'+d.username+badgeHtml+'</strong></div>'
                                + '<span class="comment-date"><i class="fas fa-clock"></i> '+d.date+'</span></div>'
                                + starsHtml
                                + '<p class="comment-content">'+d.content.replace(/\n/g,'<br>')+'</p>';
                            list.insertBefore(div, list.firstChild);
                        } else {
                            var al = document.getElementById('comment-alert');
                            al.innerHTML = '<div class="alert alert-error">'+d.msg+'</div>';
                            setTimeout(function(){ al.innerHTML=''; }, 3000);
                        }
                    })
                    .catch(function(){
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Gửi';
                    });
            });
        }
    })();
    </script>

    <!-- Bài hát liên quan -->
    <?php if (!empty($related_songs)): ?>
        <div class="related-songs">
            <h3><i class="fas fa-music"></i> Bài hát liên quan</h3>
            <div class="song-grid">
                <?php foreach ($related_songs as $rs): ?>
                    <div class="song-card">
                        <a href="song.php?id=<?php echo $rs['id']; ?>">
                            <img src="assets/images/<?php echo htmlspecialchars($rs['image']); ?>" alt="<?php echo htmlspecialchars($rs['title']); ?>">
                            <div class="song-card-info">
                                <h3><?php echo htmlspecialchars($rs['title']); ?></h3>
                                <p class="singer-name"><?php echo htmlspecialchars($rs['singer_name'] ?? 'Unknown'); ?></p>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
<?php require_once 'includes/footer.php'; ?>
