<?php
$src = __DIR__ . '/new-logo.png.png';
$out = __DIR__ . '/new-logo-compressed.png';

$info = getimagesize($src);
echo "Original dimensions: {$info[0]}x{$info[1]}\n";
echo "Original size: " . round(filesize($src) / 1024, 1) . " KB\n";

$img = imagecreatefrompng($src);
$w = imagesx($img);
$h = imagesy($img);

// A logo only ever renders at ~80px tall in the UI — 500px max dimension
// is already generous headroom for retina displays, and keeps the request
// small (this is likely what tipped a 500 on Render's free-tier container).
$maxDim = 500;
$scale = min(1, $maxDim / max($w, $h));
$newW = (int) round($w * $scale);
$newH = (int) round($h * $scale);

$resized = imagecreatetruecolor($newW, $newH);
imagealphablending($resized, false);
imagesavealpha($resized, true);
$transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
imagefill($resized, 0, 0, $transparent);
imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $w, $h);

imagepng($resized, $out, 9);
imagedestroy($resized);
imagedestroy($img);

echo "Resized to {$newW}x{$newH}, new size: " . round(filesize($out) / 1024, 1) . " KB\n";
