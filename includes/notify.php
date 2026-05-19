<?php
function sendNotification($pdo, $user_id, $type, $message, $link = null) {
    if (!$user_id) return;
    $pdo->prepare("INSERT INTO notifications (user_id, type, message, link) VALUES (?,?,?,?)")
        ->execute([$user_id, $type, $message, $link]);
}
