-- Tạo database
CREATE DATABASE IF NOT EXISTS music_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE music_db;

-- Bảng users (Đăng ký / đăng nhập tài khoản)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    avatar VARCHAR(255) DEFAULT 'default.jpg',
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bảng categories (Thể loại nhạc)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bảng singers (Ca sĩ)
CREATE TABLE IF NOT EXISTS singers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    bio TEXT,
    image VARCHAR(255) DEFAULT 'default.jpg',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bảng songs (Bài hát)
CREATE TABLE IF NOT EXISTS songs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    singer_id INT,
    category_id INT,
    file_path VARCHAR(255) DEFAULT '',
    soundcloud_url VARCHAR(500) DEFAULT NULL,
    image VARCHAR(255) DEFAULT 'default.jpg',
    lyrics TEXT,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (singer_id) REFERENCES singers(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Bảng comments (Bình luận bài hát)
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    song_id INT NOT NULL,
    content TEXT NOT NULL,
    is_hidden TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Bảng ratings (Đánh giá bài hát 1-5 sao)
CREATE TABLE IF NOT EXISTS ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    song_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_rating (user_id, song_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================

-- Admin mặc định (username: admin, password: admin123)
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@music.com', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy', 'Administrator', 'admin');

-- User mẫu (password: 123456)
INSERT INTO users (username, email, password, full_name, role) VALUES
('user1', 'user1@gmail.com', '$2y$10$wOWIkVKRn1gTHx.tF1yoROKNe7SSNaEWPC9tYLFPqtzMhgCw7x3lm', 'Nguyễn Văn A', 'user'),
('user2', 'user2@gmail.com', '$2y$10$wOWIkVKRn1gTHx.tF1yoROKNe7SSNaEWPC9tYLFPqtzMhgCw7x3lm', 'Trần Thị B', 'user');

-- Thể loại nhạc
INSERT INTO categories (name, description) VALUES
('Pop', 'Nhạc Pop - Nhạc đại chúng phổ biến'),
('Rock', 'Nhạc Rock - Nhạc mạnh mẽ, sôi động'),
('Ballad', 'Nhạc Ballad - Nhạc trữ tình, nhẹ nhàng'),
('Rap', 'Nhạc Rap - Nhạc nói, hip-hop'),
('EDM', 'Electronic Dance Music - Nhạc điện tử'),
('Acoustic', 'Nhạc Acoustic - Nhạc mộc, guitar'),
('R&B', 'Rhythm and Blues - Nhạc R&B');

-- Ca sĩ
INSERT INTO singers (name, bio) VALUES
('Sơn Tùng MTP', 'Ca sĩ, nhạc sĩ nổi tiếng Việt Nam. Được biết đến với nhiều bản hit như Lạc Trôi, Hãy Trao Cho Anh, Chạy Ngay Đi.'),
('Đen Vâu', 'Rapper nổi tiếng Việt Nam với phong cách rap mộc mạc, gần gũi. Các bài hit: Đưa nhau đi trốn, Bài này chill phết.'),
('Hòa Minzy', 'Ca sĩ trẻ tài năng với giọng hát nội lực. Nổi tiếng với Rời Bỏ, Không Thể Cùng Nhau Suốt Kiếp.'),
('Jack', 'Ca sĩ, nhạc sĩ Gen Z nổi tiếng. Hit: Hoa Hải Đường, Bạc Phận, Là 1 Thằng Con Trai.'),
('Bích Phương', 'Ca sĩ nổi tiếng với nhiều bản hit viral. Bùa Yêu, Đi Đu Đưa Đi.');

-- Bài hát mẫu
INSERT INTO songs (title, singer_id, category_id, file_path, lyrics, views) VALUES
('Lạc Trôi', 1, 1, 'demo.mp3', 'Lạc trôi vào cõi chiêm bao\nNơi cơn mơ chẳng có nhau\nLạc trôi vào miền ký ức\nNơi tình yêu chẳng bao giờ phai...', 15000),
('Hãy Trao Cho Anh', 1, 1, 'demo.mp3', 'Hãy trao cho anh\nCơn mưa ngang qua\nHãy trao cho anh\nNhững gì em có...', 25000),
('Đưa Nhau Đi Trốn', 2, 4, 'demo.mp3', 'Đưa nhau đi trốn\nNơi nào cũng được\nĐưa nhau đi trốn\nKhỏi phố phường ồn ào...', 18000),
('Bài Này Chill Phết', 2, 4, 'demo.mp3', 'Bài này chill phết\nNghe mà thấy lòng nhẹ nhàng\nBài này chill phết\nNhư gió chiều nhẹ bay...', 20000),
('Rời Bỏ', 3, 3, 'demo.mp3', 'Rời bỏ là khi ta không còn yêu\nRời bỏ là khi tim đã nguội lạnh\nRời bỏ nhưng lòng vẫn còn vấn vương...', 12000),
('Hoa Hải Đường', 4, 1, 'demo.mp3', 'Hoa hải đường nở rộ bên hiên\nNhư nụ cười em ngày ấy\nHoa hải đường rơi nhẹ bên thềm...', 30000),
('Bùa Yêu', 5, 1, 'demo.mp3', 'Bùa yêu bùa yêu\nAi đã bỏ bùa yêu\nKhiến anh mê mệt\nKhiến anh điên đảo...', 22000),
('Chạy Ngay Đi', 1, 5, 'demo.mp3', 'Chạy ngay đi\nChạy ngay đi\nĐừng quay đầu lại\nChạy ngay đi...', 28000);

-- Đánh giá mẫu
INSERT INTO ratings (user_id, song_id, rating) VALUES
(2, 1, 5), (2, 2, 4), (2, 3, 5), (2, 6, 5),
(3, 1, 4), (3, 4, 5), (3, 5, 4), (3, 7, 5);

-- Bình luận mẫu
INSERT INTO comments (user_id, song_id, content) VALUES
(2, 1, 'Bài hát hay quá, nghe hoài không chán!'),
(3, 1, 'MV đẹp, nhạc hay, Sơn Tùng quá đỉnh!'),
(2, 6, 'Jack hát hay quá, giai điệu rất bắt tai.'),
(3, 4, 'Đen Vâu rap chill phết thật, nghe là nghiện.'),
(2, 7, 'Bùa Yêu là bài hit quốc dân luôn!');
