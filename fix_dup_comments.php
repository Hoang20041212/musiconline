<?php
require_once 'config/database.php';

// Xóa bình luận trùng (cùng user, cùng bài, cùng nội dung, giữ lại cái mới nhất)
$pdo->exec("DELETE c1 FROM comments c1
    INNER JOIN comments c2
    WHERE c1.id < c2.id
    AND c1.user_id = c2.user_id
    AND c1.song_id = c2.song_id
    AND c1.content = c2.content");

$deleted = $pdo->query("SELECT ROW_COUNT()")->fetchColumn();
echo "Deleted duplicate comments. Done!";
