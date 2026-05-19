<?php
require_once 'config/database.php';
// Đảm bảo tất cả admin không bị ban
$pdo->exec("UPDATE users SET is_banned=0, ban_until=NULL, ban_reason=NULL WHERE role='admin'");
echo "Done! All admin accounts unbanned.";
