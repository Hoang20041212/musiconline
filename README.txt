============================================================
 ĐỒ ÁN: WEBSITE NGHE NHẠC TRỰC TUYẾN - MUSICONLINE
============================================================
 SVTH : Phan Nhat Huy Hoang
 MSSV : 2224802010425
 Cong nghe : PHP 8 + MySQL 8 (XAMPP) + HTML5/CSS3/JavaScript
============================================================


1. CAU TRUC THU MUC NOP BAI
------------------------------------------------------------
NopBaiCao/
├── Data/                  Script co so du lieu
│   └── music_db.sql
├── Src/                   Toan bo ma nguon website
│   ├── admin/             Trang quan tri
│   ├── assets/            CSS / JS / images / music
│   ├── config/            Ket noi CSDL
│   ├── includes/          Header, footer, auth, notify
│   ├── docs/              Use case, sequence, class, ERD
│   ├── index.php          Trang chu
│   ├── login.php / register.php / logout.php
│   ├── song.php / singer.php / category.php / search.php
│   ├── playlist.php / upload.php / profile.php
│   ├── notifications.php / report.php / terms.php
│   └── api.php
└── README.txt             File nay


2. YEU CAU MOI TRUONG
------------------------------------------------------------
- Windows / macOS / Linux co cai XAMPP 8.x
- PHP >= 8.0
- MySQL / MariaDB >= 10.4
- Trinh duyet: Google Chrome hoac Coc Coc (zoom 100%)


3. CAI DAT CO SO DU LIEU
------------------------------------------------------------
B1. Khoi dong XAMPP, bat 2 dich vu: Apache va MySQL.

B2. Mo phpMyAdmin: http://localhost/phpmyadmin

B3. Tao database moi ten "music_db"
    (charset: utf8mb4_unicode_ci).

B4. Chon database music_db -> tab Import ->
    chon file Data/music_db.sql -> nhan Go.

    Sau khi import xong se co cac bang:
    users, categories, singers, songs, comments, ratings,
    playlists, playlist_songs, notifications, reports,
    violation_history.


4. TRIEN KHAI MA NGUON
------------------------------------------------------------
B1. Sao chep TOAN BO noi dung thu muc Src/
    vao thu muc cua XAMPP:
        C:\xampp\htdocs\music_website\

    Cau truc cuoi cung:
        C:\xampp\htdocs\music_website\index.php
        C:\xampp\htdocs\music_website\admin\...

B2. Mo file Src/config/database.php (hoac duong dan tuong ung)
    de kiem tra thong tin ket noi:

        $host     = 'localhost';
        $dbname   = 'music_db';
        $username = 'root';
        $password = '';

    Neu MySQL cua ban dat password thi sua lai cho phu hop.

B3. Mo trinh duyet va vao:
        http://localhost/music_website/


5. TAI KHOAN MAU
------------------------------------------------------------
- Quan tri:
        Tai khoan: admin
        Mat khau : admin123
        Trang quan tri: http://localhost/music_website/admin/

- Nguoi dung thuong:
        Tai khoan: user1     /  Mat khau: 123456
        Tai khoan: user2     /  Mat khau: 123456


6. CHUC NANG CHINH
------------------------------------------------------------
A. Phia nguoi dung:
   - Dang ky / dang nhap (bat buoc dong y dieu khoan).
   - Nghe nhac truc tuyen (HTML5 audio + SoundCloud Widget).
   - Player co dinh, song xuyen trang nho dieu huong SPA.
   - Tim kiem, loc theo the loai, xem trang ca si.
   - Danh gia 1-5 sao + binh luan (1 lan/bai/user).
   - Tao / quan ly playlist ca nhan.
   - Dang bai hat (cho admin duyet).
   - Bao cao binh luan / bao cao bai hat.
   - Xem va xoa thong bao.

B. Phia quan tri:
   - Dashboard thong ke.
   - Quan ly bai hat / ca si / the loai (CRUD).
   - Duyet bai nguoi dung dang.
   - Quan ly binh luan & danh gia.
   - Xu ly bao cao voi 6 hanh dong:
        + Xoa noi dung va khoa tai khoan
        + Xoa noi dung va canh cao
        + Chi xoa noi dung
        + Chi canh cao
        + Gan co tai khoan
        + Khong vi pham
   - Quan ly nguoi dung: xem chi tiet, khoa tam thoi /
     vinh vien, mo khoa, dat lai mat khau, lich su vi pham.


7. RANG BUOC NGHIEP VU
------------------------------------------------------------
- 1 user chi danh gia 1 lan/bai (UNIQUE KEY).
- Binh luan bat buoc kem danh gia sao.
- Bao cao binh luan KHONG co ly do "Vi pham ban quyen".
- Bao cao bai hat CO ly do "Vi pham ban quyen".
- Admin KHONG the khoa admin khac va KHONG tu khoa minh.
- Bai hat user dang phai duoc duyet (status=approved)
  moi hien thi cong khai.
- Tai khoan khoa tam thoi tu dong mo khi het han ban_until.


8. CAU TRUC TAI LIEU TRONG Src/docs/
------------------------------------------------------------
- usecase.puml                Use case tong quat (PlantUML)
- usecase_description.md      Mo ta chi tiet use case

Render bang VS Code + extension PlantUML (Alt+D)
hoac dan vao https://www.plantuml.com/plantuml


9. XU LY SU CO THONG GAP
------------------------------------------------------------
* Loi: "Could not connect to MySQL"
  -> Bat MySQL trong XAMPP, kiem tra config/database.php.

* Loi: phat nhac khong duoc
  -> Bai hat dung file MP3 mau (assets/music/demo.mp3),
     bai SoundCloud yeu cau co Internet.

* Loi: "Access denied for user 'root'"
  -> Sua password trong config/database.php cho khop
     voi MySQL cua ban.

* Khong vao duoc trang admin
  -> Dam bao da dang nhap bang tai khoan admin/admin123.


10. THONG TIN LIEN HE
------------------------------------------------------------
SVTH : Phan Nhat Huy Hoang
MSSV : 2224802010425
Email: [dien email cua ban]
Truong: Dai hoc Thu Dau Mot

============================================================
