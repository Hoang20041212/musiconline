<?php require_once 'includes/header.php';

$keyword = trim($_GET['q'] ?? '');
$category_id = intval($_GET['category'] ?? 0);
$sort = $_GET['sort'] ?? '';
$show_all = isset($_GET['all']) || !empty($keyword) || $category_id > 0 || !empty($sort);
$songs = [];

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Tiêu đề theo sort mode
$titles = [
    'top'      => ['title' => 'Bài hát nổi bật',     'icon' => 'fa-fire',        'order' => 'avg_rating DESC, total_ratings DESC'],
    'latest'   => ['title' => 'Bài hát mới nhất',    'icon' => 'fa-clock',       'order' => 'songs.created_at DESC'],
    'popular'  => ['title' => 'Nghe nhiều nhất',     'icon' => 'fa-chart-line',  'order' => 'songs.views DESC'],
    'best'     => ['title' => 'Đánh giá cao',        'icon' => 'fa-star',        'order' => 'total_ratings DESC, avg_rating DESC'],
];
$current_title = $titles[$sort] ?? null;

if ($show_all) {
    $sql = "SELECT songs.*, singers.name as singer_name, categories.name as category_name,
            COALESCE(AVG(ratings.rating), 0) as avg_rating,
            COUNT(ratings.id) as total_ratings
            FROM songs 
            LEFT JOIN singers ON songs.singer_id = singers.id 
            LEFT JOIN categories ON songs.category_id = categories.id
            LEFT JOIN ratings ON songs.id = ratings.song_id
            WHERE (songs.status = 'approved' OR songs.status IS NULL)";
    $params = [];

    if (!empty($keyword)) {
        $sql .= " AND (songs.title LIKE ? OR singers.name LIKE ? OR categories.name LIKE ?)";
        $s = "%$keyword%";
        $params = [$s, $s, $s];
    }

    if ($category_id > 0) {
        $sql .= " AND songs.category_id = ?";
        $params[] = $category_id;
    }

    $sql .= " GROUP BY songs.id";

    if ($current_title) {
        if (in_array($sort, ['top','best'])) {
            $sql .= " HAVING avg_rating > 0";
        }
        $sql .= " ORDER BY " . $current_title['order'];
    } else {
        $sql .= " ORDER BY songs.created_at DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $songs = $stmt->fetchAll();
}
?>

<section class="section section-v2">
    <header class="section-header">
        <h2 class="section-title">
            <?php if ($current_title): ?>
                <i class="fas <?php echo $current_title['icon']; ?>"></i> <?php echo $current_title['title']; ?>
            <?php else: ?>
                <i class="fas fa-search"></i> Tìm kiếm bài hát
            <?php endif; ?>
        </h2>
    </header>

    <form method="GET" action="search.php" class="search-form" data-spa-skip>
        <input type="text" name="q" placeholder="Nhập tên bài hát, ca sĩ hoặc thể loại..." value="<?php echo htmlspecialchars($keyword); ?>">
        <select name="category" class="search-select">
            <option value="0">-- Tất cả thể loại --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="sort" class="search-select">
            <option value="">-- Sắp xếp --</option>
            <option value="latest"  <?php echo $sort==='latest'?'selected':''; ?>>Mới nhất</option>
            <option value="popular" <?php echo $sort==='popular'?'selected':''; ?>>Nghe nhiều nhất</option>
            <option value="top"     <?php echo $sort==='top'?'selected':''; ?>>Đánh giá cao nhất</option>
            <option value="best"    <?php echo $sort==='best'?'selected':''; ?>>Nhiều đánh giá nhất</option>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tìm kiếm</button>
    </form>

    <div class="filter-tags">
        <span>Lọc nhanh:</span>
        <a href="search.php?all=1" class="filter-tag <?php echo $category_id == 0 && empty($keyword) && empty($sort) ? 'active' : ''; ?>">Tất cả</a>
        <?php foreach ($categories as $cat): ?>
            <a href="search.php?category=<?php echo $cat['id']; ?>" class="filter-tag <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                <?php echo htmlspecialchars($cat['name']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($show_all): ?>
        <p class="search-result-info">
            <?php
            $info_parts = [];
            if (!empty($keyword)) $info_parts[] = 'Từ khóa: <strong>"'.htmlspecialchars($keyword).'"</strong>';
            if ($category_id > 0) {
                foreach ($categories as $c) if ($c['id'] == $category_id) $info_parts[] = 'Thể loại: <strong>'.htmlspecialchars($c['name']).'</strong>';
            }
            if ($current_title) $info_parts[] = 'Sắp xếp: <strong>'.$current_title['title'].'</strong>';
            echo implode(' · ', $info_parts);
            ?>
            <?php if (!empty($info_parts)): ?>—<?php endif; ?>
            <strong><?php echo count($songs); ?></strong> kết quả
        </p>

        <div class="song-grid">
            <?php if (empty($songs)): ?>
                <p>Không tìm thấy bài hát nào phù hợp.</p>
            <?php else: foreach ($songs as $song): ?>
                <div class="song-card song-card-v2">
                    <div class="song-card-cover">
                        <a href="song.php?id=<?php echo $song['id']; ?>" class="song-card-cover-link" tabindex="-1">
                            <img src="/music_website/assets/images/<?php echo htmlspecialchars($song['image']); ?>"
                                 alt="<?php echo htmlspecialchars($song['title']); ?>"
                                 onerror="this.src='/music_website/assets/images/default.jpg'">
                        </a>
                        <div class="song-card-overlay">
                            <div class="song-card-actions">
                                <a href="song.php?id=<?php echo $song['id']; ?>" class="song-action-btn song-action-play" title="Phát">
                                    <i class="fas fa-play"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="song-card-info">
                        <h3 class="song-card-title" title="<?php echo htmlspecialchars($song['title']); ?>">
                            <a href="song.php?id=<?php echo $song['id']; ?>"><?php echo htmlspecialchars($song['title']); ?></a>
                        </h3>
                        <p class="song-card-singer"><?php echo htmlspecialchars($song['singer_name'] ?? 'Unknown'); ?></p>
                        <div class="song-card-meta">
                            <?php if ($song['avg_rating'] > 0): ?>
                                <span class="song-card-rating"><i class="fas fa-star"></i> <?php echo number_format($song['avg_rating'], 1); ?></span>
                            <?php endif; ?>
                            <span class="song-card-views"><i class="fas fa-headphones"></i> <?php echo number_format($song['views']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>
