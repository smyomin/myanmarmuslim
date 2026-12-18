<?php
require_once '../includes/config.php';
require_once '../includes/app-release.php';

$apk = dirname(__DIR__) . '/downloads/' . APP_APK;
if (!is_file($apk)) {
    header('Location: ' . SITE_URL . '/pages/app.php');
    exit;
}

$ua    = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isBot = (bool)preg_match('/bot|crawl|spider|preview|facebookexternalhit|whatsapp|telegram|curl|wget|python|monitor/i', $ua);

if (!$isBot) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }
        $hash   = hash_hmac('sha256', $ip, DB_PASS . DB_NAME);
        $recent = date('Y-m-d H:i:s', time() - 600);

        // the same person tapping twice within 10 minutes counts once
        $seen = $pdo->prepare("SELECT 1 FROM app_downloads WHERE ip_hash = ? AND downloaded_at > ? LIMIT 1");
        $seen->execute([$hash, $recent]);
        if (!$seen->fetch()) {
            $pdo->prepare("INSERT INTO app_downloads (ip_hash, user_agent, version, downloaded_at) VALUES (?, ?, ?, ?)")
                ->execute([$hash, substr($ua, 0, 255), APP_VERSION, date('Y-m-d H:i:s')]);
        }
    } catch (Throwable $e) {
        // a statistics problem must never stop someone downloading
    }
}

header('Location: ' . SITE_URL . '/downloads/' . rawurlencode(APP_APK));
exit;