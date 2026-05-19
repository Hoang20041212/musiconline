<?php require_once 'includes/header.php';

// =====================================================
// HELPERS — render Song Card with hover overlay
// =====================================================
if (!function_exists('renderSongCard')) {
    function renderSongCard($song) {
        $id        = (int)($song['id'] ?? 0);
        $title     = (string)($song['title'] ?? '');
        $singer    = (string)($song['singer_name'] ?? 'Unknown');
        $image     = (string)($song['image'] ?? 'default.jpg');
        $views     = isset($song['views']) ? (int)$song['views'] : 0;
        $rating    = isset($song['avg_rating']) ? (float)$song['avg_rating'] : 0.0;
        $totalRate = isset($song['total_ratings']) ? (int)$song['total_ratings'] : 0;
        ?>
        <div class="song-card song-card-v2">
            <div class="song-card-cover">
                <a href="song.php?id=<?php echo $id; ?>" class="song-card-cover-link" tabindex="-1">
                    <img src="/music_website/assets/images/<?php echo htmlspecialchars($image); ?>"
                         alt="<?php echo htmlspecialchars($title); ?>"
                         loading="lazy"
                         onerror="this.src='/music_website/assets/images/default.jpg'">
                </a>
                <div class="song-card-overlay">
                    <div class="song-card-actions">
                        <button type="button"
                                class="song-action-btn song-action-like"
                                title="Yêu thích"
                                data-todo-favorite="<?php echo $id; ?>">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="song.php?id=<?php echo $id; ?>"
                           class="song-action-btn song-action-play"
                           title="Phát">
                            <i class="fas fa-play"></i>
                        </a>
                        <button type="button"
                                class="song-action-btn song-action-add"
                                title="Thêm vào playlist"
                                data-todo-add-playlist="<?php echo $id; ?>">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="song-card-info">
                <h3 class="song-card-title" title="<?php echo htmlspecialchars($title); ?>">
                    <a href="song.php?id=<?php echo $id; ?>"><?php echo htmlspecialchars($title); ?></a>
                </h3>
                <p class="song-card-singer" title="<?php echo htmlspecialchars($singer); ?>">
                    <?php echo htmlspecialchars($singer); ?>
                </p>
                <div class="song-card-meta">
                    <?php if ($rating > 0): ?>
                        <span class="song-card-rating">
                            <i class="fas fa-star"></i> <?php echo number_format($rating, 1); ?>
                            <?php if ($totalRate > 0): ?>
                                <span class="dim">(<?php echo $totalRate; ?>)</span>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <span class="song-card-views">
                        <i class="fas fa-headphones"></i> <?php echo number_format($views); ?>
                    </span>
                </div>
            </div>
        </div>
        <?php
    }
}

// =====================================================
// QUERIES
// =====================================================

// 1) Top rated (4)
$topStmt = $pdo->query("
    SELECT songs.*, singers.name AS singer_name,
           AVG(ratings.rating) AS avg_rating,
           COUNT(ratings.id)   AS total_ratings
    FROM songs
    LEFT JOIN singers ON songs.singer_id = singers.id
    LEFT JOIN ratings ON songs.id = ratings.song_id
    WHERE 1=1
    GROUP BY songs.id
    HAVING avg_rating > 0
    ORDER BY avg_rating DESC, total_ratings DESC
    LIMIT 4
");
$topSongs = $topStmt->fetchAll();

// 2) Latest (8)
$latestStmt = $pdo->query("
    SELECT songs.*, singers.name AS singer_name
    FROM songs
    LEFT JOIN singers ON songs.singer_id = singers.id
    ORDER BY songs.created_at DESC
    LIMIT 8
");
$latestSongs = $latestStmt->fetchAll();

// 3) Most viewed (4)
$popularStmt = $pdo->query("
    SELECT songs.*, singers.name AS singer_name
    FROM songs
    LEFT JOIN singers ON songs.singer_id = singers.id
    ORDER BY songs.views DESC
    LIMIT 4
");
$popularSongs = $popularStmt->fetchAll();

// 4) Highest rated (4) — distinct from #1 by sort emphasis on most ratings
$bestStmt = $pdo->query("
    SELECT songs.*, singers.name AS singer_name,
           AVG(ratings.rating) AS avg_rating,
           COUNT(ratings.id)   AS total_ratings
    FROM songs
    LEFT JOIN singers ON songs.singer_id = singers.id
    LEFT JOIN ratings ON songs.id = ratings.song_id
    GROUP BY songs.id
    HAVING avg_rating > 0
    ORDER BY total_ratings DESC, avg_rating DESC
    LIMIT 4
");
$bestRatedSongs = $bestStmt->fetchAll();

// 5) Categories
$catStmt = $pdo->query("
    SELECT categories.*, COUNT(songs.id) AS song_count
    FROM categories
    LEFT JOIN songs ON categories.id = songs.category_id
    GROUP BY categories.id
    ORDER BY categories.name
");
$categories = $catStmt->fetchAll();

// Map category name -> font-awesome icon (visual flair)
$catIconMap = [
    'pop'      => 'fa-music',
    'rock'     => 'fa-guitar',
    'ballad'   => 'fa-heart',
    'rap'      => 'fa-microphone',
    'edm'      => 'fa-bolt',
    'acoustic' => 'fa-record-vinyl',
    'r&b'      => 'fa-compact-disc',
];

// 6) Top singers
$singerStmt = $pdo->query("
    SELECT singers.*,
           COUNT(songs.id)               AS song_count,
           COALESCE(SUM(songs.views), 0) AS total_views
    FROM singers
    LEFT JOIN songs ON singers.id = songs.singer_id
    GROUP BY singers.id
    ORDER BY song_count DESC
    LIMIT 6
");
$singers = $singerStmt->fetchAll();

// 7) Public playlists
$plPublic = [];
try {
    $plStmt = $pdo->query("
        SELECT playlists.*, users.username, users.full_name,
               COUNT(playlist_songs.id) AS song_count
        FROM playlists
        LEFT JOIN users          ON playlists.user_id = users.id
        LEFT JOIN playlist_songs ON playlists.id      = playlist_songs.playlist_id
        WHERE playlists.is_public = 1
        GROUP BY playlists.id
        ORDER BY playlists.created_at DESC
        LIMIT 4
    ");
    $plPublic = $plStmt->fetchAll();
} catch (Exception $e) {
    // playlists table may not exist yet
    $plPublic = [];
}
?>

<!-- =====================================================
     1. HERO SEARCH
     ===================================================== -->
<style>
.hero-v2{background:linear-gradient(135deg,#16213e 0%,#0f3460 50%,#1a1a2e 100%);border-radius:20px;padding:50px 30px;margin:20px 0 40px;text-align:center;box-shadow:0 10px 40px rgba(0,0,0,0.3)}
.hero-v2-inner{max-width:700px;margin:0 auto;text-align:center}
.hero-v2-title{font-size:2.2rem;color:#e94560;margin-bottom:12px;font-weight:700;text-align:center;border:none!important;padding:0!important}
.hero-v2-desc{color:#aaa;font-size:1rem;margin-bottom:25px;text-align:center}
.hero-search-form{display:flex;flex-direction:column;align-items:center;gap:16px;width:100%;max-width:none}
.hero-search-input-wrap{position:relative;width:100%;max-width:550px}
.hero-search-input{width:100%;padding:14px 60px 14px 22px;font-size:1rem;background:rgba(255,255,255,0.08);border:2px solid rgba(255,255,255,0.1);border-radius:30px;color:#fff;box-sizing:border-box;outline:none;transition:all 0.3s}
.hero-search-input:focus{border-color:#e94560;background:rgba(255,255,255,0.12);box-shadow:0 0 0 4px rgba(233,69,96,0.15)}
.hero-search-input::placeholder{color:#888}
.hero-search-icon-btn{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:42px;height:42px;border-radius:50%;background:#e94560;color:#fff;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:0.95rem}
.hero-search-icon-btn:hover{background:#ff6b6b}
.hero-actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.hero-btn{padding:10px 24px;font-size:0.95rem;font-weight:500;border-radius:25px;cursor:pointer;display:inline-flex;align-items:center;gap:8px;border:none;text-decoration:none;transition:all 0.2s}
.hero-btn.btn-primary{background:#e94560;color:#fff}
.hero-btn.btn-primary:hover{background:#ff6b6b;transform:translateY(-1px)}
.hero-btn.btn-ghost{background:rgba(255,255,255,0.08);color:#ccc;border:1px solid rgba(255,255,255,0.15)}
.hero-btn.btn-ghost:hover{background:rgba(255,255,255,0.15);color:#fff}
@media(max-width:768px){.hero-v2{padding:35px 20px}.hero-v2-title{font-size:1.6rem}}
</style>
<section class="hero-v2">    <div class="hero-v2-inner">
        <h1 class="hero-v2-title">
            Khám phá âm nhạc bạn yêu thích
        </h1>
        <p class="hero-v2-desc">
            Nghe nhạc trực tuyến miễn phí. Tìm kiếm, đánh giá và chia sẻ cảm nhận cùng cộng đồng yêu nhạc.
        </p>

        <form method="GET" action="search.php" class="hero-search-form" data-spa-skip>
            <div class="hero-search-input-wrap">
                <input type="text"
                       name="q"
                       class="hero-search-input"
                       placeholder="Tìm bài hát, ca sĩ, thể loại..."
                       autocomplete="off">
                <button type="submit" class="hero-search-icon-btn" aria-label="Tìm kiếm">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div class="hero-actions">
                <button type="submit" class="btn btn-primary hero-btn">
                    <i class="fas fa-search"></i> Tìm kiếm
                </button>
                <a href="#section-trending" class="btn btn-ghost hero-btn">
                    <i class="fas fa-compass"></i> Khám phá ngay
                </a>
            </div>
        </form>
    </div>
</section>

<!-- =====================================================
     2. BÀI HÁT NỔI BẬT (top rated, 4)
     ===================================================== -->
<section class="section section-v2" id="section-trending">
    <header class="section-header">
        <h2 class="section-title"><i class="fas fa-fire"></i> Bài hát nổi bật</h2>
        <a href="search.php?sort=top" class="section-link">Xem tất cả <i class="fas fa-arrow-right"></i></a>
    </header>

    <?php if (empty($topSongs)): ?>
        <p class="empty-msg">Chưa có bài hát nào được đánh giá.</p>
    <?php else: ?>
        <div class="song-grid">
            <?php foreach ($topSongs as $song) renderSongCard($song); ?>
        </div>
    <?php endif; ?>
</section>

<!-- =====================================================
     3. BÀI HÁT MỚI NHẤT (latest, 8)
     ===================================================== -->
<section class="section section-v2">
    <header class="section-header">
        <h2 class="section-title"><i class="fas fa-clock"></i> Bài hát mới nhất</h2>
        <a href="search.php?sort=latest" class="section-link">Xem tất cả <i class="fas fa-arrow-right"></i></a>
    </header>

    <?php if (empty($latestSongs)): ?>
        <p class="empty-msg">Chưa có bài hát nào.</p>
    <?php else: ?>
        <div class="song-grid">
            <?php foreach ($latestSongs as $song) renderSongCard($song); ?>
        </div>
    <?php endif; ?>
</section>

<!-- =====================================================
     4. NGHE NHIỀU NHẤT
     ===================================================== -->
<section class="section section-v2">
    <header class="section-header">
        <h2 class="section-title"><i class="fas fa-chart-line"></i> Nghe nhiều nhất</h2>
        <a href="search.php?sort=popular" class="section-link">Xem tất cả <i class="fas fa-arrow-right"></i></a>
    </header>

    <?php if (empty($popularSongs)): ?>
        <p class="empty-msg">Chưa có dữ liệu.</p>
    <?php else: ?>
        <div class="song-grid">
            <?php foreach ($popularSongs as $song) renderSongCard($song); ?>
        </div>
    <?php endif; ?>
</section>

<!-- =====================================================
     5. ĐÁNH GIÁ CAO
     ===================================================== -->
<section class="section section-v2">
    <header class="section-header">
        <h2 class="section-title"><i class="fas fa-star"></i> Đánh giá cao</h2>
        <a href="search.php?sort=best" class="section-link">Xem tất cả <i class="fas fa-arrow-right"></i></a>
    </header>

    <?php if (empty($bestRatedSongs)): ?>
        <p class="empty-msg">Chưa có bài hát nào được đánh giá.</p>
    <?php else: ?>
        <div class="song-grid">
            <?php foreach ($bestRatedSongs as $song) renderSongCard($song); ?>
        </div>
    <?php endif; ?>
</section>

<!-- =====================================================
     6. THỂ LOẠI NHẠC
     ===================================================== -->
<section class="section section-v2">
    <header class="section-header">
        <h2 class="section-title"><i class="fas fa-tags"></i> Thể loại nhạc</h2>
        <a href="#categories-all" class="section-link">Xem tất cả <i class="fas fa-arrow-right"></i></a>
    </header>

    <?php if (empty($categories)): ?>
        <p class="empty-msg">Chưa có thể loại nào.</p>
    <?php else: ?>
        <div class="category-grid">
            <?php foreach ($categories as $cat):
                $key  = strtolower(trim($cat['name']));
                $icon = $catIconMap[$key] ?? 'fa-music';
            ?>
                <div class="category-card-v2">
                    <div class="category-card-top">
                        <div class="category-icon-circle">
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                        <span class="category-count-badge"><?php echo (int)$cat['song_count']; ?> bài</span>
                    </div>
                    <h3 class="category-card-name"><?php echo htmlspecialchars($cat['name']); ?></h3>
                    <p class="category-card-desc" title="<?php echo htmlspecialchars($cat['description'] ?? ''); ?>">
                        <?php echo htmlspecialchars($cat['description'] ?? '—'); ?>
                    </p>
                    <a href="category.php?id=<?php echo (int)$cat['id']; ?>" class="btn btn-ghost btn-sm category-card-btn">
                        Khám phá <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- =====================================================
     7. CA SĨ NỔI BẬT
     ===================================================== -->
<section class="section section-v2">
    <header class="section-header">
        <h2 class="section-title"><i class="fas fa-microphone-alt"></i> Ca sĩ nổi bật</h2>
        <a href="#singers-all" class="section-link">Xem tất cả <i class="fas fa-arrow-right"></i></a>
    </header>

    <?php if (empty($singers)): ?>
        <p class="empty-msg">Chưa có ca sĩ nào.</p>
    <?php else: ?>
        <div class="singer-grid">
            <?php foreach ($singers as $s):
                $songCount  = (int)($s['song_count'] ?? 0);
                $totalViews = (int)($s['total_views'] ?? 0);
            ?>
                <div class="singer-card singer-card-v2">
                    <img class="singer-card-avatar"
                         src="/music_website/assets/images/<?php echo htmlspecialchars($s['image'] ?? 'default_singer.jpg'); ?>"
                         alt="<?php echo htmlspecialchars($s['name']); ?>"
                         loading="lazy"
                         onerror="this.src='/music_website/assets/images/default_singer.jpg'">
                    <h4 class="singer-card-name" title="<?php echo htmlspecialchars($s['name']); ?>">
                        <?php echo htmlspecialchars($s['name']); ?>
                    </h4>
                    <p class="singer-card-stats">
                        <?php echo $songCount; ?> bài hát · <?php echo number_format($totalViews); ?> lượt nghe
                    </p>
                    <a href="singer.php?id=<?php echo (int)$s['id']; ?>" class="btn btn-ghost btn-sm singer-card-btn">
                        Xem ca sĩ
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- =====================================================
     8. PLAYLIST CÔNG KHAI
     ===================================================== -->
<?php if (!empty($plPublic)): ?>
<section class="section section-v2">
    <header class="section-header">
        <h2 class="section-title"><i class="fas fa-list-ul"></i> Playlist công khai</h2>
        <a href="playlist.php" class="section-link">Xem tất cả <i class="fas fa-arrow-right"></i></a>
    </header>

    <div class="public-playlist-grid">
        <?php
        // Pre-defined gradients for variety
        $plGradients = [
            'linear-gradient(135deg, #e94560 0%, #903749 100%)',
            'linear-gradient(135deg, #0f3460 0%, #533483 100%)',
            'linear-gradient(135deg, #ff6b6b 0%, #6a0572 100%)',
            'linear-gradient(135deg, #16213e 0%, #e94560 100%)',
        ];
        foreach ($plPublic as $idx => $pl):
            $owner = !empty($pl['full_name']) ? $pl['full_name'] : ($pl['username'] ?? 'Người dùng');
            $grad  = $plGradients[$idx % count($plGradients)];
        ?>
            <div class="playlist-card-v2">
                <a href="playlist.php?action=view&id=<?php echo (int)$pl['id']; ?>"
                   class="playlist-card-cover"
                   style="background: <?php echo $grad; ?>;">
                    <i class="fas fa-music"></i>
                </a>
                <div class="playlist-card-body">
                    <h4 class="playlist-card-name" title="<?php echo htmlspecialchars($pl['name']); ?>">
                        <a href="playlist.php?action=view&id=<?php echo (int)$pl['id']; ?>">
                            <?php echo htmlspecialchars($pl['name']); ?>
                        </a>
                    </h4>
                    <p class="playlist-card-meta">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($owner); ?>
                        &nbsp;·&nbsp;
                        <i class="fas fa-music"></i> <?php echo (int)$pl['song_count']; ?> bài
                    </p>
                    <a href="playlist.php?action=view&id=<?php echo (int)$pl['id']; ?>"
                       class="btn btn-primary btn-sm playlist-card-btn">
                        <i class="fas fa-play"></i> Phát
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
