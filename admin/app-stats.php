<?php
require_once 'auth.php';
require_once '../includes/functions.php';

$ready = true;
try {
    $pdo->query("SELECT 1 FROM app_downloads LIMIT 1");
    $pdo->query("SELECT 1 FROM app_installs LIMIT 1");
} catch (Throwable $e) {
    $ready = false;
}

$rows = function ($sql, $params = []) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
};
$count = function ($sql, $params = []) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return (int)$s->fetchColumn();
};

$bars = function ($items, $total, $prefix = '') {
    if (!$items) return '<p class="text-gray-400 text-sm text-center py-6">No data yet.</p>';
    $out = '<div class="space-y-3">';
    foreach ($items as $it) {
        $p = $total ? round($it['n'] / $total * 100) : 0;
        $out .= '<div><div class="flex justify-between text-sm mb-1"><span class="text-gray-700">'
              . clean($prefix . $it['label']) . '</span><span class="font-bold text-primary">' . (int)$it['n']
              . ' <span class="text-xs text-gray-400 font-normal">(' . $p . '%)</span></span></div>'
              . '<div class="w-full bg-gray-100 rounded-full h-1.5"><div class="bg-primary h-1.5 rounded-full" style="width:' . $p . '%"></div></div></div>';
    }
    return $out . '</div>';
};

if ($ready) {
    $today = date('Y-m-d 00:00:00');
    $d7    = date('Y-m-d H:i:s', time() - 7 * 86400);
    $d30   = date('Y-m-d H:i:s', time() - 30 * 86400);
    $start = date('Y-m-d 00:00:00', strtotime('-29 days'));

    $dlTotal  = $count("SELECT COUNT(*) FROM app_downloads");
    $dlUnique = $count("SELECT COUNT(DISTINCT ip_hash) FROM app_downloads");
    $dl30     = $count("SELECT COUNT(*) FROM app_downloads WHERE downloaded_at >= ?", [$d30]);
    $dlToday  = $count("SELECT COUNT(*) FROM app_downloads WHERE downloaded_at >= ?", [$today]);

    $devTotal = $count("SELECT COUNT(*) FROM app_installs");
    $actToday = $count("SELECT COUNT(*) FROM app_installs WHERE last_seen >= ?", [$today]);
    $act7     = $count("SELECT COUNT(*) FROM app_installs WHERE last_seen >= ?", [$d7]);
    $act30    = $count("SELECT COUNT(*) FROM app_installs WHERE last_seen >= ?", [$d30]);
    $new7     = $count("SELECT COUNT(*) FROM app_installs WHERE first_seen >= ?", [$d7]);

    $versions  = $rows("SELECT COALESCE(NULLIF(app_version,''),'unknown') AS label, COUNT(*) AS n
                        FROM app_installs GROUP BY label ORDER BY n DESC LIMIT 8");
    $androids  = $rows("SELECT COALESCE(NULLIF(android_version,''),'unknown') AS label, COUNT(*) AS n
                        FROM app_installs GROUP BY label ORDER BY n DESC LIMIT 8");
    $brands    = $rows("SELECT COALESCE(NULLIF(brand,''),'unknown') AS label, COUNT(*) AS n
                        FROM app_installs GROUP BY label ORDER BY n DESC LIMIT 8");
    $countries = $rows("SELECT country AS label, COUNT(*) AS n FROM app_installs
                        WHERE country IS NOT NULL AND country NOT IN ('', 'Unknown')
                        GROUP BY country ORDER BY n DESC LIMIT 10");

    $dlMap = [];
    foreach ($rows("SELECT DATE(downloaded_at) AS d, COUNT(*) AS n FROM app_downloads
                    WHERE downloaded_at >= ? GROUP BY DATE(downloaded_at)", [$start]) as $r) {
        $dlMap[$r['d']] = (int)$r['n'];
    }
    $inMap = [];
    foreach ($rows("SELECT DATE(first_seen) AS d, COUNT(*) AS n FROM app_installs
                    WHERE first_seen >= ? GROUP BY DATE(first_seen)", [$start]) as $r) {
        $inMap[$r['d']] = (int)$r['n'];
    }
    $labels = $dlData = $inData = [];
    for ($i = 29; $i >= 0; $i--) {
        $d        = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('M d', strtotime($d));
        $dlData[] = $dlMap[$d] ?? 0;
        $inData[] = $inMap[$d] ?? 0;
    }
}

$nav = [
    ['dashboard.php',     'fas fa-tachometer-alt', 'Dashboard'],
    ['books.php',         'fas fa-book',           'Manage Books'],
    ['news.php',          'fas fa-newspaper',      'Manage News'],
    ['videos.php',        'fab fa-youtube',        'Manage Videos'],
    ['subscribers.php',   'fas fa-envelope',       'Subscribers'],
    ['downloads.php',     'fas fa-download',       'Download Logs'],
    ['analytics.php',     'fas fa-chart-bar',      'Website Analytics'],
    ['app-stats.php',     'fab fa-android',        'App Stats'],
    ['settings.php',      'fas fa-cog',            'Settings'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>App Stats - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: {
            primary: { DEFAULT: '#1a6b3c', dark: '#0f4a28' },
            gold: { DEFAULT: '#c9a84c' }
        }}}}
    </script>
</head>
<body class="bg-gray-100">

<nav class="bg-primary text-white px-6 py-4 flex justify-between items-center shadow">
    <div class="flex items-center gap-3">
        <i class="fas fa-mosque text-gold text-xl"></i>
        <span class="font-bold text-lg">Myanmar Muslim Admin</span>
    </div>
    <div class="flex items-center gap-3">
        <a href="dashboard.php" class="text-green-200 hover:text-white text-sm"><i class="fas fa-tachometer-alt mr-1"></i>Dashboard</a>
        <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white text-sm px-4 py-2 rounded-lg transition"><i class="fas fa-sign-out-alt mr-1"></i>Logout</a>
    </div>
</nav>

<div class="flex">
    <aside class="w-64 min-h-screen bg-white shadow-md hidden md:block flex-shrink-0">
        <nav class="p-4 space-y-1">
            <?php foreach ($nav as $n): ?>
            <a href="<?= $n[0] ?>" class="flex items-center gap-3 px-4 py-3 rounded-lg transition
               <?= $n[0] === 'app-stats.php' ? 'bg-green-50 text-primary font-medium' : 'hover:bg-green-50 text-gray-700 hover:text-primary' ?>">
                <i class="<?= $n[1] ?> w-5"></i><?= $n[2] ?>
            </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="flex-1 p-6 overflow-x-hidden">
        <h1 class="text-2xl font-bold text-gray-800 mb-6"><i class="fab fa-android text-primary mr-2"></i>App Stats</h1>

        <?php if (!$ready): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            The statistics tables are missing. Run the two CREATE TABLE commands in phpMyAdmin first.
        </div>
        <?php else: ?>

        <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">APK downloads from the website</h2>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-primary">
                <p class="text-sm text-gray-500">Total downloads</p>
                <p class="text-3xl font-bold text-primary"><?= number_format($dlTotal) ?></p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-teal-500">
                <p class="text-sm text-gray-500">Different visitors</p>
                <p class="text-3xl font-bold text-teal-600"><?= number_format($dlUnique) ?></p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-blue-500">
                <p class="text-sm text-gray-500">Last 30 days</p>
                <p class="text-3xl font-bold text-blue-600"><?= number_format($dl30) ?></p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-orange-500">
                <p class="text-sm text-gray-500">Today</p>
                <p class="text-3xl font-bold text-orange-500"><?= number_format($dlToday) ?></p>
            </div>
        </div>

        <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-3">Phones using the app</h2>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-primary">
                <p class="text-sm text-gray-500">Phones (total)</p>
                <p class="text-3xl font-bold text-primary"><?= number_format($devTotal) ?></p>
                <p class="text-xs text-gray-400 mt-1">+<?= number_format($new7) ?> new this week</p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-pink-500">
                <p class="text-sm text-gray-500">Active today</p>
                <p class="text-3xl font-bold text-pink-600"><?= number_format($actToday) ?></p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-purple-500">
                <p class="text-sm text-gray-500">Active, 7 days</p>
                <p class="text-3xl font-bold text-purple-600"><?= number_format($act7) ?></p>
            </div>
            <div class="bg-white rounded-xl p-5 shadow-sm border-l-4 border-indigo-500">
                <p class="text-sm text-gray-500">Active, 30 days</p>
                <p class="text-3xl font-bold text-indigo-600"><?= number_format($act30) ?></p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 mb-8">
            <h2 class="font-bold text-gray-800 mb-4">Last 30 days</h2>
            <canvas id="appChart" height="90"></canvas>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4"><i class="fas fa-code-branch text-primary mr-2"></i>App versions</h2>
                <?= $bars($versions, $devTotal, 'Version ') ?>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4"><i class="fab fa-android text-primary mr-2"></i>Android versions</h2>
                <?= $bars($androids, $devTotal, 'Android ') ?>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4"><i class="fas fa-mobile-screen text-primary mr-2"></i>Phone brands</h2>
                <?= $bars($brands, $devTotal) ?>
            </div>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4"><i class="fas fa-globe text-primary mr-2"></i>Countries</h2>
                <?= $bars($countries, $devTotal) ?>
            </div>
        </div>

        <p class="text-xs text-gray-400">
            These are phones, not people: someone with two phones counts twice, and someone who reinstalls counts as a new phone.
            Counting starts when a phone first opens the app after the update that includes the counter.
        </p>

        <script>
        new Chart(document.getElementById('appChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: [
                    { label: 'APK downloads', data: <?= json_encode($dlData) ?>, backgroundColor: 'rgba(26,107,60,0.75)', borderRadius: 4 },
                    { label: 'New phones',    data: <?= json_encode($inData) ?>, backgroundColor: 'rgba(201,168,76,0.8)', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } }
            }
        });
        </script>
        <?php endif; ?>
    </main>
</div>
</body>
</html>