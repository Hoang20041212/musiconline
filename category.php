<?php require_once 'includes/header.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    header('Location: index.php');
    exit();
}

// Lấy bài hát theo thể loại với thông tin đánh giá
$stmt = $pdo->prepare("SELECT songs.*, singers.name as singer_name, 
                       COALESCE(AVG(ratings.rating), 0) as avg_rating
                       FROM songs 
                       LEFT JOIN singers ON songs.singer_id = singers.id 
                       LEFT JOIN ratings ON songs.id = ratings.song_id
                       WHERE songs.category_id = ? 
                       GROUP BY songs.id
                       ORDER BY songs.created_at DESC");
$stmt->execute([$id]);
$songs = $stmt->fetchAll();

// Lấy tất cả thể loại để hiển thị sidebar
$all_categories = $pdo->query("SELECT categories.*, COUNT(songs.id) as song_count FROM categories LEFT JOIN songs ON categories.id = songs.category_id GROUP BY categories.id ORDER BY name")->fetchAll();
?>

<section class="section">
    <h2><i class="fas fa-folder-open"></i> Thể loại: <?php echo htmlspecialchars($category['name']); ?></h2>
    <p style="color:#aaa;margin-bottom:20px;"><?php echo htmlspecialchars($category['description']); ?> — <?php echo count($songs); ?> bài hát</p>
    
    <!-- Lọc nhanh các thể loại khác -->
    <div class="filter-tags">
        <span>Thể loại khác:</span>
        <?php foreach ($all_categories as $cat): ?>
            <a href="category.php?id=<?php echo $cat['id']; ?>" class="filter-tag <?php echo $cat['id'] == $id ? 'active' : ''; ?>">
                <?php echo htmlspecialchars($cat['name']); ?> (<?php echo $cat['song_count']; ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <div class="song-grid">
        <?php if (empty($songs)): ?>
            <p>Chưa có bài hát nào trong thể loại này.</p>
        <?php else:
            foreach ($songs as $song): ?>
                <div class="song-card">
                    <a href="song.php?id=<?php echo $song['id']; ?>">
                        <img src="assets/images/<?php echo htmlspecialchars($song['image']); ?>" alt="<?php echo htmlspecialchars($song['title']); ?>">
                        <div class="song-card-info">
                            <h3><?php echo htmlspecialchars($song['title']); ?></h3>
                            <p class="singer-name"><?php echo htmlspecialchars($song['singer_name'] ?? 'Unknown'); ?></p>
                            <p class="song-meta-info">
                                <span><i class="fas fa-eye"></i> <?php echo number_format($song['views']); ?></span>
                                <?php if ($song['avg_rating'] > 0): ?>
                                    <span><i class="fas fa-star"></i> <?php echo round($song['avg_rating'], 1); ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </a>
                </div>
            <?php endforeach;
        endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
