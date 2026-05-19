<?php
// Tạo ảnh bìa mặc định dạng SVG -> PNG bằng cách ghi file SVG
$covers = [
    'cover1.jpg' => ['color1' => '#e94560', 'color2' => '#c0392b', 'note' => '♪', 'label' => 'Pop'],
    'cover2.jpg' => ['color1' => '#3498db', 'color2' => '#1a5276', 'note' => '♫', 'label' => 'Ballad'],
    'cover3.jpg' => ['color1' => '#9b59b6', 'color2' => '#6c3483', 'note' => '♬', 'label' => 'Rock'],
    'cover4.jpg' => ['color1' => '#1abc9c', 'color2' => '#0e6655', 'note' => '♩', 'label' => 'EDM'],
    'cover5.jpg' => ['color1' => '#f39c12', 'color2' => '#b7770d', 'note' => '🎵', 'label' => 'Rap'],
];

foreach ($covers as $filename => $data) {
    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="300" height="300">
  <defs>
    <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" style="stop-color:{$data['color1']};stop-opacity:1" />
      <stop offset="100%" style="stop-color:{$data['color2']};stop-opacity:1" />
    </linearGradient>
  </defs>
  <rect width="300" height="300" fill="url(#g)"/>
  <circle cx="150" cy="130" r="70" fill="rgba(255,255,255,0.15)"/>
  <circle cx="150" cy="130" r="50" fill="rgba(255,255,255,0.1)"/>
  <text x="150" y="150" font-family="Arial" font-size="50" fill="white" text-anchor="middle" dominant-baseline="middle">♪</text>
  <text x="150" y="230" font-family="Arial" font-size="28" font-weight="bold" fill="white" text-anchor="middle">{$data['label']}</text>
  <text x="150" y="260" font-family="Arial" font-size="14" fill="rgba(255,255,255,0.7)" text-anchor="middle">Music Online</text>
</svg>
SVG;

    // Lưu dạng SVG trước
    $svg_path = 'assets/images/' . str_replace('.jpg', '.svg', $filename);
    file_put_contents($svg_path, $svg);
    echo "Created SVG: $svg_path\n";
}

echo "\nDone! SVG covers created. Rename .svg to use as covers or enable GD extension for JPG.";
