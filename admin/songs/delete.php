<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/notify.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    // Lấy thông tin trước khi xóa
    $info = $pdo->prepare("SELECT title, uploaded_by FROM songs WHERE id=?");
    $info->execute([$id]);
    $song = $info->fetch();

    $pdo->prepare("DELETE FROM songs WHERE id=?")->execute([$id]);

    // Thông báo cho người đăng (nếu có)
    if ($song && $song['uploaded_by']) {
        sendNotification($pdo, $song['uploaded_by'], 'deleted',
            "Bài hát \"{$song['title']}\" của bạn đã bị admin xóa.",
            "/music_website/profile.php");
    }
}
header('Location: index.php');
exit();
