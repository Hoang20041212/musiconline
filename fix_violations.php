<?php
require_once 'config/database.php';

// Thêm cột violation vào users
try { $pdo->exec("ALTER TABLE users ADD COLUMN violation_count INT DEFAULT 0"); } catch(Exception $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN is_flagged TINYINT(1) DEFAULT 0"); } catch(Exception $e) {}

// Đổi status enum của reports để hỗ trợ 'rejected'
try { $pdo->exec("ALTER TABLE reports MODIFY COLUMN status ENUM('pending','resolved','rejected','dismissed') DEFAULT 'pending'"); } catch(Exception $e) {}

// Tạo bảng violation_history
$pdo->exec("CREATE TABLE IF NOT EXISTS violation_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    report_id INT DEFAULT NULL,
    reason VARCHAR(255) NOT NULL,
    action VARCHAR(100) NOT NULL,
    note TEXT,
    handled_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB");

echo "Done! Violations tables ready.";
