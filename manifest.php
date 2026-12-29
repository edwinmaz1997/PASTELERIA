<?php
require __DIR__ . '/app/boot.php';
$b = business(); $n = $b['name'] ?? pset('name', 'Mesa Lista'); $logo = $b['logo'] ?? pset('logo');
header('Content-Type: application/manifest+json; charset=utf-8');
echo json_encode(['name' => $n, 'short_name' => mb_substr($n, 0, 14), 'start_url' => 'index.php', 'scope' => './', 'display' => 'standalone', 'background_color' => '#e9eef4', 'theme_color' => $b['color2'] ?? pset('color2', '#1f3d4d'),
    'icons' => $logo ? [['src' => img($logo), 'sizes' => 'any', 'type' => ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($logo, PATHINFO_EXTENSION)]]] : [['src' => 'assets/icon.png', 'sizes' => '512x512', 'type' => 'image/png']]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
