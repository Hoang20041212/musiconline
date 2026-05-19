<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/notify.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'view':
        $song_id = intval($_POST['song_id'] ?? 0);
        if ($song_id > 0) {
            $pdo->prepare("UPDATE songs SET views = views + 1 WHERE id = ?")->execute([$song_id]);
            $views = $pdo->prepare("SELECT views FROM songs WHERE id=?");
            $views->execute([$song_id]);
            echo json_encode(['ok'=>true, 'views'=>intval($views->fetchColumn())]);
        } else {
            echo json_encode(['ok'=>false]);
        }
        break;

    case 'rate':
        if (!isLoggedIn()) { echo json_encode(['ok'=>false,'msg'=>'Chưa đăng nhập']); exit(); }
        $song_id = intval($_POST['song_id'] ?? 0);
        $rating  = intval($_POST['rating']  ?? 0);
        if ($song_id <= 0 || $rating < 1 || $rating > 5) {
            echo json_encode(['ok'=>false,'msg'=>'Dữ liệu không hợp lệ']); exit();
        }
        $pdo->prepare("INSERT INTO ratings (user_id, song_id, rating) VALUES (?,?,?) ON DUPLICATE KEY UPDATE rating=?")
            ->execute([$_SESSION['user_id'], $song_id, $rating, $rating]);
        // Lấy lại avg
        $stmt = $pdo->prepare("SELECT AVG(rating) as avg, COUNT(*) as total FROM ratings WHERE song_id=?");
        $stmt->execute([$song_id]);
        $r = $stmt->fetch();
        echo json_encode(['ok'=>true, 'avg'=>round($r['avg'],1), 'total'=>intval($r['total']), 'user_rating'=>$rating]);
        break;

    case 'comment':
        if (!isLoggedIn()) { echo json_encode(['ok'=>false,'msg'=>'Chưa đăng nhập']); exit(); }
        $song_id = intval($_POST['song_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        $rating  = intval($_POST['rating'] ?? 0);
        if ($song_id <= 0 || empty($content)) {
            echo json_encode(['ok'=>false,'msg'=>'Vui lòng nhập nội dung']); exit();
        }
        if (strlen($content) > 1000) {
            echo json_encode(['ok'=>false,'msg'=>'Bình luận quá dài']); exit();
        }

        // Kiểm tra user đã đánh giá bài này chưa
        $existRating = $pdo->prepare("SELECT id FROM ratings WHERE user_id=? AND song_id=?");
        $existRating->execute([$_SESSION['user_id'], $song_id]);
        $alreadyRated = $existRating->fetch();

        // Nếu đã đánh giá rồi thì không cho bình luận thêm
        if ($alreadyRated) {
            echo json_encode(['ok'=>false,'msg'=>'Bạn đã đánh giá bài hát này rồi. Không thể bình luận thêm.']); exit();
        }

        // Bắt buộc phải có sao
        if ($rating < 1 || $rating > 5) {
            echo json_encode(['ok'=>false,'msg'=>'Vui lòng chọn số sao trước khi bình luận.']); exit();
        }

        // Chỉ lưu rating nếu chưa đánh giá và có chọn sao
        $comment_rating = null;
        if (!$alreadyRated && $rating >= 1 && $rating <= 5) {
            $comment_rating = $rating;
            $pdo->prepare("INSERT INTO ratings (user_id, song_id, rating) VALUES (?,?,?)")
                ->execute([$_SESSION['user_id'], $song_id, $comment_rating]);
        }

        // Lưu bình luận
        $pdo->prepare("INSERT INTO comments (user_id, song_id, content, rating) VALUES (?,?,?,?)")
            ->execute([$_SESSION['user_id'], $song_id, $content, $comment_rating]);
        $cid = $pdo->lastInsertId();

        // Lấy thông tin user
        $uStmt = $pdo->prepare("SELECT full_name, username, avatar, role FROM users WHERE id=?");
        $uStmt->execute([$_SESSION['user_id']]);
        $uData = $uStmt->fetch();
        $displayName = !empty($uData['full_name']) ? $uData['full_name'] : $uData['username'];
        $avatar = $uData['avatar'] ?? 'default.jpg';

        // Gửi thông báo cho chủ bài hát (nếu không phải chính mình)
        $songOwner = $pdo->prepare("SELECT uploaded_by, title FROM songs WHERE id=?");
        $songOwner->execute([$song_id]);
        $songData = $songOwner->fetch();
        if ($songData && $songData['uploaded_by'] && $songData['uploaded_by'] != $_SESSION['user_id']) {
            $msg = $comment_rating
                ? "$displayName đã đánh giá {$comment_rating}★ và bình luận về bài hát \"{$songData['title']}\""
                : "$displayName đã bình luận về bài hát \"{$songData['title']}\"";
            sendNotification($pdo, $songData['uploaded_by'], 'comment', $msg, "/music_website/song.php?id=$song_id#comments");
        }

        // Lấy avg mới
        $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg, COUNT(*) as total FROM ratings WHERE song_id=?");
        $avgStmt->execute([$song_id]);
        $avgData = $avgStmt->fetch();
        echo json_encode([
            'ok'             => true,
            'id'             => $cid,
            'username'       => htmlspecialchars($displayName),
            'content'        => htmlspecialchars($content),
            'date'           => date('d/m/Y H:i'),
            'avatar'         => 'assets/images/' . $avatar,
            'comment_rating' => $comment_rating,
            'already_rated'  => false,
            'avg'            => $avgData['avg'] ? round($avgData['avg'],1) : null,
            'total'          => intval($avgData['total']),
            'is_admin'       => ($uData['role'] === 'admin')
        ]);
        break;

    default:
        echo json_encode(['ok'=>false,'msg'=>'Unknown action']);
}
