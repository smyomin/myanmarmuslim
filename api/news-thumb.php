<?php
require_once '../includes/config.php';

ini_set('memory_limit', '256M');

function notFound() {
    http_response_code(404);
    exit;
}

$w = (int)($_GET['w'] ?? 300);
if (!in_array($w, [300, 600, 1000], true)) {
    $w = 300;
}

$src = null;
$key = null;

if (isset($_GET['g'])) {                       // a gallery photo
    $gid  = (int)$_GET['g'];
    $stmt = $pdo->prepare("SELECT ni.image FROM news_images ni
                           JOIN news n ON n.id = ni.news_id
                           WHERE ni.id = ? AND n.is_published = 1");
    $stmt->execute([$gid]);
    $row = $stmt->fetch();
    if (!$row) notFound();
    $src = UPLOAD_PATH . 'news/' . basename($row['image']);
    $key = 'g' . $gid;
} elseif (isset($_GET['id'])) {                // an article cover
    $nid  = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT cover_image FROM news WHERE id = ? AND is_published = 1");
    $stmt->execute([$nid]);
    $row = $stmt->fetch();
    if (!$row || !$row['cover_image']) notFound();
    $src = UPLOAD_PATH . 'news/' . basename($row['cover_image']);
    $key = 'n' . $nid;
} else {
    notFound();
}

if (isset($_GET['debug'])) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "src=$src\nexists=" . (is_file($src) ? 'yes' : 'no') . "\nkey=$key";
    exit;
}
if (!is_file($src)) notFound();

$cacheDir = UPLOAD_PATH . 'thumbs/';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}
$cacheFile = $cacheDir . $key . '_' . $w . '_' . filemtime($src) . '.jpg';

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
    $nw = min($w, $sw);                         // never enlarge a small photo
    $nh = (int)round($sh * ($nw / $sw));

    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $sw, $sh);

    if (is_writable($cacheDir)) {
        imagejpeg($out, $cacheFile, 75);
    } else {
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=604800');
        imagejpeg($out, null, 75);
        exit;
    }
}

header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=604800');
header('Content-Length: ' . filesize($cacheFile));
readfile($cacheFile);