<?php
// Tạo ảnh default bằng cách download từ placeholder service
$images = [
    'assets/images/default.jpg'        => 'https://placehold.co/300x300/0f3460/e94560?text=Music',
    'assets/images/default_singer.jpg' => 'https://placehold.co/300x300/16213e/e94560?text=Singer',
];

foreach ($images as $dest => $url) {
    $data = @file_get_contents($url);
    if ($data) {
        file_put_contents($dest, $data);
        echo "Created: $dest\n";
    } else {
        // Fallback: tạo file SVG
        $name = strpos($dest, 'singer') !== false ? 'Singer' : 'Music';
        $color = strpos($dest, 'singer') !== false ? '16213e' : '0f3460';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300">
  <rect width="300" height="300" fill="#' . $color . '"/>
  <circle cx="150" cy="120" r="60" fill="#e94560" opacity="0.3"/>
  <text x="150" y="130" font-family="Arial" font-size="48" fill="#e94560" text-anchor="middle">♪</text>
  <text x="150" y="200" font-family="Arial" font-size="22" font-weight="bold" fill="#ffffff" text-anchor="middle">' . $name . '</text>
</svg>';
        // Lưu SVG
        $svg_dest = str_replace('.jpg', '.svg', $dest);
        file_put_contents($svg_dest, $svg);
        echo "Created SVG fallback: $svg_dest\n";
    }
}
echo "Done!";
