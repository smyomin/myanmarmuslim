<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

ini_set('memory_limit', '256M');

$ref = trim($_GET['ref'] ?? '');
$id  = $ref ? decodeId($ref) : 0;
$w   = (int)($_GET['w'] ?? 300);
if (!in_array($w, [200, 300, 600], true)) {
    $w = 300;
}

function notFound() {
    http_response_code(404);
    exit;
}
if (!$id) notFound();

$stmt = $pdo->prepare("SELECT cover_image FROM books WHERE id = ? AND is_published = 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row || !$row['cover_image']) notFound();

$src = UPLOAD_PATH . 'covers/' . basename($row['cover_image']);
if (!is_file($src)) notFound();

$cacheDir = UPLOAD_PATH . 'thumbs/';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}
$cacheFile = $cacheDir . $id . '_' . $w . '_' . filemtime($src) . '.jpg';

if (!is_file($cacheFile)) {
    $info = @getimagesize($src);
    if (!$info || $info[0] * $info[1] > 36000000) notFound();

    switch ($info[2]) {
        case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($src); break;
        case IMAGETYPE_PNG:  $img = @imagecreatefrompng($src);  break;
        case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false; break;
        default:             $img = false;
    }
    if (!$img) notFound();

    $sw = imagesx($img);
    $sh = imagesy($img);
    $nw = min($w, $sw);                          // never enlarge
    $nh = (int)round($sh * ($nw / $sw));

    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $sw, $sh);

    if (is_writable($cacheDir)) {
        imagejpeg($out, $cacheFile, 72);
    } else {
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=604800');
        imagejpeg($out, null, 72);
        exit;
    }
}

header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=604800');
header('Content-Length: ' . filesize($cacheFile));
readfile($cacheFile);