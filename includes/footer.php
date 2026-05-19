    </main>

    <link rel="stylesheet" href="/music_website/assets/css/footer.css?v=2">

    <footer class="site-footer">
        <div class="footer-container">

            <!-- Cột 1: Logo + mô tả + social -->
            <div class="footer-column">
                <a href="/music_website/index.php" class="footer-logo">
                    <i class="fas fa-headphones"></i>
                    <span>Music Online</span>
                </a>
                <p class="footer-desc">Nghe nhạc miễn phí với cộng đồng yêu nhạc.</p>
                <div class="footer-social">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                </div>
            </div>

            <!-- Cột 2: Khám phá -->
            <div class="footer-column">
                <h4 class="footer-title">Khám phá</h4>
                <ul class="footer-links">
                    <li><a href="/music_website/index.php">Trang chủ</a></li>
                    <li><a href="/music_website/search.php">Tìm kiếm</a></li>
                    <li><a href="/music_website/playlist.php">Playlist</a></li>
                    <li><a href="/music_website/upload.php">Đăng nhạc</a></li>
                </ul>
            </div>

            <!-- Cột 3: Hỗ trợ -->
            <div class="footer-column">
                <h4 class="footer-title">Hỗ trợ</h4>
                <ul class="footer-links">
                    <li><a href="/music_website/terms.php">Điều khoản</a></li>
                    <li><a href="#">Chính sách bảo mật</a></li>
                    <li><a href="#">Liên hệ</a></li>
                </ul>
            </div>

            <!-- Cột 4: Về chúng tôi -->
            <div class="footer-column">
                <h4 class="footer-title">Về chúng tôi</h4>
                <p class="footer-desc">Nghe nhạc miễn phí với cộng đồng yêu nhạc. Khám phá, đánh giá và chia sẻ những bài hát yêu thích cùng bạn bè.</p>
            </div>

        </div>

        <div class="footer-bottom">
            <span>&copy; <?php echo date('Y'); ?> Music Online. All rights reserved.</span>
            <span>SVTH: Phan Nhật Huy Hoàng &mdash; MSSV: 2224802010425</span>
        </div>
    </footer>

    <!-- Persistent Music Player -->
    <div id="persistent-player" class="persistent-player" style="display:none;">

        <!-- Playlist panel -->
        <div id="pp-playlist" class="pp-playlist" style="display:none;"></div>

        <!-- Player bar -->
        <div class="pp-bar">
            <!-- Info -->
            <div class="pp-info">
                <img id="pp-cover" src="/music_website/assets/images/default.jpg" alt="">
                <div class="pp-meta">
                    <span id="pp-title">Chưa có bài hát</span>
                    <span id="pp-singer"></span>
                </div>
            </div>

            <!-- Controls -->
            <div class="pp-center">
                <div class="pp-controls">
                    <button id="pp-shuffle" title="Ngẫu nhiên"><i class="fas fa-random"></i></button>
                    <button id="pp-prev"    title="Bài trước"><i class="fas fa-step-backward"></i></button>
                    <button id="pp-play"    title="Phát/Dừng"><i class="fas fa-play"></i></button>
                    <button id="pp-next"    title="Bài tiếp"><i class="fas fa-step-forward"></i></button>
                    <button id="pp-repeat"  title="Lặp lại"><i class="fas fa-redo"></i></button>
                </div>
                <div class="pp-progress-wrap">
                    <span id="pp-current">0:00</span>
                    <div class="pp-progress-bar" id="pp-progress-bar">
                        <div class="pp-progress-fill" id="pp-progress-fill"></div>
                    </div>
                    <span id="pp-duration">0:00</span>
                </div>
            </div>

            <!-- Right -->
            <div class="pp-right">
                <button id="pp-list"  title="Danh sách phát"><i class="fas fa-list-ul"></i></button>
                <div class="pp-volume">
                    <i id="pp-vol-icon" class="fas fa-volume-up"></i>
                    <input type="range" id="pp-volume" min="0" max="100" value="80">
                </div>
                <button id="pp-close" title="Đóng"><i class="fas fa-times"></i></button>
            </div>
        </div>

        <!-- Hidden players -->
        <iframe id="pp-sc-iframe" src="about:blank" allow="autoplay"
                style="display:none;width:1px;height:1px;position:absolute;left:-9999px;"></iframe>
        <audio id="pp-audio" style="display:none;"></audio>
    </div>

    <script src="https://w.soundcloud.com/player/api.js"></script>
    <script src="/music_website/assets/js/main.js?v=2"></script>
    <script src="/music_website/assets/js/player.js?v=2"></script>
    <script src="/music_website/assets/js/spa.js?v=2"></script>
</body>
</html>
