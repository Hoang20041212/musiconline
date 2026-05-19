<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    // Không cho xóa admin
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $stmt->execute([$id]);
}
header('Location: index.php');
exit();
?>
