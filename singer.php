<?php require_once 'includes/header.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM singers WHERE id = ?");
$stmt->execute([$id]);
$singer = $stmt->fetch();

if (!$singer) {
    header('Location: index.php');
    exit();
}

// Lấy bài hát của ca sĩ với đánh giá
$stmt = $pdo->prepare("SELECT songs.*, categories.name as category_name,
                       COALESCE(AVG(ratings.rating), 0) as avg_rating
                       FROM songs 
                       LEFT JOIN categories ON songs.category_id = categories.id 
                       LEFT JOIN ratings ON songs.id = ratings.song_id
                       WHERE songs.singer_id = ? 
                       GROUP BY songs.id
                       ORDER BY songs.views DESC");
$stmt->execute([$id]);
$songs = $stmt->fetchAll();

// Tổng lượt nghe
$total_views = array_sum(array_column($songs, 'views'));
?>

<section class="section">
    <div class="singer-info">
        <img src="assets/images/<?php echo htmlspecialchars($singer['image']); ?>" alt="<?php echo htmlspecialchars($singer['name']); ?>" class="singer-avatar" onerror="this.src='assets/images/default_singer.jpg'">
        <div>
            <h2><?php echo htmlspecialchars($singer['name']); ?></h2>
            <p style="color:#aaa;margin:10px 0;"><?php echo htmlspecialchars($singer['bio']); ?></p>
            <p style="color:#888;"><i class="fas fa-music"></i> <?php echo count($songs); ?> bài hát &nbsp;|&nbsp; <i class="fas fa-eye"></i> <?php echo number_format($total_views); ?> lượt nghe</p>
        </div>
    </div>
    
    <h3 style="color:#e94560;margin-bottom:15px;"><i class="fas fa-list"></i> Danh sách bài hát</h3>
    <div class="song-grid">
        <?php if (empty($songs)): ?>
            <p>Chưa có bài hát nào.</p>
        <?php else:
            foreach ($songs as $song): ?>
                <div class="song-card">
                    <a href="song.php?id=<?php echo $song['id']; ?>">
                        <img src="assets/images/<?php echo htmlspecialchars($song['image']); ?>" alt="<?php echo htmlspecialchars($song['title']); ?>">
                        <div class="song-card-info">
                            <h3><?php echo htmlspecialchars($song['title']); ?></h3>
                            <p class="singer-name"><?php echo htmlspecialchars($song['category_name'] ?? ''); ?></p>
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
