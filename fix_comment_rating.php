<?php
require_once 'config/database.php';
try {
    $pdo->exec("ALTER TABLE comments ADD COLUMN rating TINYINT DEFAULT NULL AFTER content");
    echo "Added rating column to comments.\n";
} catch (PDOException $e) {
    echo "Already exists: " . $e->getMessage() . "\n";
}
echo "Done!";
