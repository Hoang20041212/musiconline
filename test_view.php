<?php
require_once 'config/database.php';

// Test API view action
$song_id = 9;
$pdo->prepare("UPDATE songs SET views = views + 1 WHERE id = ?")->execute([$song_id]);
$views = $pdo->prepare("SELECT views FROM songs WHERE id=?");
$views->execute([$song_id]);
echo "Song $song_id views: " . $views->fetchColumn();

// Check all songs views
echo "\n\nAll songs:\n";
$all = $pdo->query("SELECT id, title, views FROM songs ORDER BY id DESC LIMIT 10")->fetchAll();
foreach ($all as $s) {
    echo "ID:{$s['id']} | {$s['title']} | views:{$s['views']}\n";
}
