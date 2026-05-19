<?php
require_once 'config/database.php';
$pdo->exec("DELETE FROM ratings");
$pdo->exec("UPDATE comments SET rating = NULL");
echo "Done! Cleared all ratings.";
