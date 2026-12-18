<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$endpoint = $_GET['endpoint'] ?? '';
$method   = $_SERVER['REQUEST_METHOD'];

function sendResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode([
        'success' => $code === 200,
        'data'    => $data,
        'time'    => date('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function sendError($message, $code = 400) {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'error'   => $message,
        'time'    => date('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    switch ($endpoint) {

        case 'books':
            $page     = max(1, (int)($_GET['page'] ?? 1));
            $perPage  = min(50, max(1, (int)($_GET['per_page'] ?? 12)));
            $offset   = ($page - 1) * $perPage;
            $category = trim($_GET['category'] ?? '');
            $type     = trim($_GET['type'] ?? '');
            $search   = trim($_GET['search'] ?? '');

            $where  = ["b.is_published = 1"];
            $params = [];
            if ($category) { $where[] = "c.slug = ?"; $params[] = $category; }
            if ($type)     { $where[] = "b.type = ?"; $params[] = $type; }
            if ($search) {
                $where[]  = "(b.title LIKE ? OR b.author LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            $whereSQL = implode(' AND ', $where);

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM books b
                                        LEFT JOIN categories c ON b.category_id = c.id
                                        WHERE $whereSQL");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT b.id, b.title, b.description, b.author, b.language,
                                          b.type, b.cover_image, b.file_path, b.downloads, b.created_at,
                                          c.name AS category_name, c.slug AS category_slug
                                   FROM books b
                                   LEFT JOIN categories c ON b.category_id = c.id
                                   WHERE $whereSQL
                                   ORDER BY b.created_at DESC
                                   LIMIT $perPage OFFSET $offset");
            $stmt->execute($params);
            $books = $stmt->fetchAll();

            foreach ($books as &$book) {
                $ref = encodeId($book['id']);
                $book['ref']         = $ref;
                $book['cover_url']   = $book['cover_image'] ? UPLOAD_URL . 'covers/' . $book['cover_image'] : null;
                $book['thumb_url']   = $book['cover_image'] ? SITE_URL . '/api/thumb.php?ref=' . $ref : null;
                $book['description'] = mb_substr(strip_tags($book['description'] ?? ''), 0, 160, 'UTF-8');

                $pdf = UPLOAD_PATH . 'books/' . $book['file_path'];
                $book['file_size'] = is_file($pdf) ? filesize($pdf) : 0;
                unset($book['file_path']);
            }
            unset($book);

            sendResponse([
                'books'       => $books,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int)ceil($total / $perPage),
            ]);
            break;

        case 'book':
            $ref = trim($_GET['ref'] ?? '');
            $id  = $ref ? decodeId($ref) : 0;
            if (!$id) sendError('Book not found', 404);

            $stmt = $pdo->prepare("SELECT b.*, c.name AS category_name
                                   FROM books b
                                   LEFT JOIN categories c ON b.category_id = c.id
                                   WHERE b.id = ? AND b.is_published = 1");
            $stmt->execute([$id]);
            $book = $stmt->fetch();
            if (!$book) sendError('Book not found', 404);

            $book['ref']       = encodeId($book['id']);
            $book['cover_url'] = $book['cover_image'] ? UPLOAD_URL . 'covers/' . $book['cover_image'] : null;
            $book['thumb_url'] = $book['cover_image'] ? SITE_URL . '/api/thumb.php?ref=' . $book['ref'] . '&w=600' : null;

            $pdf = UPLOAD_PATH . 'books/' . $book['file_path'];
            $book['file_size'] = is_file($pdf) ? filesize($pdf) : 0;
            unset($book['file_path']);   // the PDF link is only given by the download endpoint

            sendResponse($book);
            break;

        case 'download':
            if ($method !== 'POST') sendError('Method not allowed', 405);

            $input = json_decode(file_get_contents('php://input'), true);
            $email = trim($input['email'] ?? '');
            $ref   = trim($input['ref'] ?? '');
            $id    = $ref ? decodeId($ref) : 0;

            if (!$id) sendError('Invalid book reference');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) sendError('Valid email required');

            $book = $pdo->prepare("SELECT file_path, title FROM books WHERE id = ? AND is_published = 1");
            $book->execute([$id]);
            $bookData = $book->fetch();
            if (!$bookData) sendError('Book not found', 404);

            saveVisitorEmail($pdo, $email);
            $pdo->prepare("INSERT INTO download_logs (book_id, email) VALUES (?, ?)")->execute([$id, $email]);
            $pdo->prepare("UPDATE books SET downloads = downloads + 1 WHERE id = ?")->execute([$id]);

            $pdf = UPLOAD_PATH . 'books/' . $bookData['file_path'];
            sendResponse([
                'pdf_url'   => UPLOAD_URL . 'books/' . $bookData['file_path'],
                'title'     => $bookData['title'],
                'file_size' => is_file($pdf) ? filesize($pdf) : 0,
                'message'   => 'Download ready',
            ]);
            break;

        case 'categories':
            $stmt = $pdo->query("SELECT c.*, COUNT(b.id) AS book_count
                                 FROM categories c
                                 LEFT JOIN books b ON c.id = b.category_id AND b.is_published = 1
                                 GROUP BY c.id
                                 ORDER BY c.name ASC");
            sendResponse($stmt->fetchAll());
            break;

        case 'news':
            $page    = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 10;
            $offset  = ($page - 1) * $perPage;

            $total = (int)$pdo->query("SELECT COUNT(*) FROM news WHERE is_published = 1")->fetchColumn();

            $stmt = $pdo->prepare("SELECT n.id, n.title, n.cover_image, n.content, n.created_at,
                                          (SELECT COUNT(*) FROM news_images ni WHERE ni.news_id = n.id) AS photo_count
                                   FROM news n
                                   WHERE n.is_published = 1
                                   ORDER BY n.created_at DESC
                                   LIMIT $perPage OFFSET $offset");
            $stmt->execute();
            $articles = $stmt->fetchAll();

            foreach ($articles as &$article) {
                $article['cover_url']   = $article['cover_image']
                    ? SITE_URL . '/api/news-thumb.php?id=' . $article['id'] . '&w=300'
                    : null;
                $article['excerpt']     = mb_substr(strip_tags($article['content']), 0, 140, 'UTF-8');
                $article['photo_count'] = (int)$article['photo_count'];
                unset($article['content'], $article['cover_image']);
            }
            unset($article);

            sendResponse([
                'articles'    => $articles,
                'total'       => $total,
                'page'        => $page,
                'total_pages' => (int)ceil($total / $perPage),
            ]);
            break;

        case 'news_detail':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) sendError('Article not found', 404);

            $stmt = $pdo->prepare("SELECT id, title, content, cover_image, created_at
                                   FROM news WHERE id = ? AND is_published = 1");
            $stmt->execute([$id]);
            $article = $stmt->fetch();
            if (!$article) sendError('Article not found', 404);

            $article['cover_url'] = $article['cover_image']
                ? SITE_URL . '/api/news-thumb.php?id=' . $article['id'] . '&w=600'
                : null;
            unset($article['cover_image']);

            $imgStmt = $pdo->prepare("SELECT id FROM news_images WHERE news_id = ? ORDER BY sort_order ASC, id ASC");
            $imgStmt->execute([$id]);
            $article['images'] = [];
            foreach ($imgStmt->fetchAll(PDO::FETCH_COLUMN) as $gid) {
                $article['images'][] = [
                    'id'        => (int)$gid,
                    'thumb_url' => SITE_URL . '/api/news-thumb.php?g=' . $gid . '&w=300',
                    'full_url'  => SITE_URL . '/api/news-thumb.php?g=' . $gid . '&w=1000',
                ];
            }

            sendResponse($article);
            break;

        case 'prayer_times':
            $city  = trim($_GET['city'] ?? 'Yangon');
            $month = (int)($_GET['month'] ?? date('n'));
            $day   = (int)($_GET['day'] ?? date('j'));

            $stmt = $pdo->prepare("SELECT * FROM prayer_times WHERE city = ? AND month = ? AND day = ?");
            $stmt->execute([$city, $month, $day]);
            $times = $stmt->fetch();

            if ($times) {
                $times['source'] = 'database';
            } else {
                $url = 'http://api.aladhan.com/v1/timingsByCity/' . date('d-m-Y') .
                       '?city=' . urlencode($city) . '&country=Myanmar&method=3';
                $ctx = stream_context_create(['http' => ['timeout' => 3]]);
                $res = @file_get_contents($url, false, $ctx);
                if ($res) {
                    $data = json_decode($res, true);
                    if ($data && ($data['code'] ?? 0) === 200) {
                        $t = $data['data']['timings'];
                        $times = [
                            'city'    => $city,
                            'month'   => $month,
                            'day'     => $day,
                            'imsaak'  => $t['Imsak'],
                            'fajr'    => $t['Fajr'],
                            'sunrise' => $t['Sunrise'],
                            'dhuhr'   => $t['Dhuhr'],
                            'sunset'  => $t['Sunset'],
                            'maghrib' => $t['Maghrib'],
                            'source'  => 'api',
                        ];
                    }
                }
            }
            if (!$times) sendError('Prayer times not available');
            sendResponse($times);
            break;

        case 'islamic_date':
            $url = 'http://api.aladhan.com/v1/gToH/' . date('d-m-Y');
            $ctx = stream_context_create(['http' => ['timeout' => 3]]);
            $res = @file_get_contents($url, false, $ctx);
            if (!$res) sendError('Islamic date unavailable');

            $data = json_decode($res, true);
            if (!$data || ($data['code'] ?? 0) !== 200) sendError('Islamic date unavailable');

            sendResponse($data['data']['hijri']);
            break;

        case 'events':
            $stmt = $pdo->query("SELECT * FROM islamic_events
                                 WHERE gregorian_date >= CURDATE() AND is_published = 1
                                 ORDER BY gregorian_date ASC
                                 LIMIT 10");
            sendResponse($stmt->fetchAll());
            break;

        case 'announcement':
            $stmt = $pdo->query("SELECT * FROM announcements
                                 WHERE is_active = 1
                                 AND (expires_at IS NULL OR expires_at >= CURDATE())
                                 ORDER BY created_at DESC
                                 LIMIT 1");
            $ann = $stmt->fetch();
            sendResponse($ann ?: null);
            break;

        case 'subscribe':
            if ($method !== 'POST') sendError('Method not allowed', 405);

            $input = json_decode(file_get_contents('php://input'), true);
            $email = trim($input['email'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) sendError('Valid email required');

            if (!emailExists($pdo, $email)) {
                $pdo->prepare("INSERT INTO visitor_emails (email, is_subscriber) VALUES (?, 1)")->execute([$email]);
            } else {
                $pdo->prepare("UPDATE visitor_emails SET is_subscriber = 1 WHERE email = ?")->execute([$email]);
            }
            sendResponse(['message' => 'Subscribed successfully']);
            break;

        case 'stats':
            sendResponse([
                'total_books'     => (int)$pdo->query("SELECT COUNT(*) FROM books WHERE is_published = 1")->fetchColumn(),
                'total_downloads' => (int)$pdo->query("SELECT COALESCE(SUM(downloads), 0) FROM books")->fetchColumn(),
                'total_news'      => (int)$pdo->query("SELECT COUNT(*) FROM news WHERE is_published = 1")->fetchColumn(),
            ]);
            break;

        case 'videos':
            $page    = max(1, (int)($_GET['page'] ?? 1));
            $perPage = min(30, max(1, (int)($_GET['per_page'] ?? 12)));
            $offset  = ($page - 1) * $perPage;
            $search  = trim($_GET['search'] ?? '');
            $cat     = trim($_GET['category'] ?? '');

            $labels = [
                'history'          => 'History',
                'aqeedah'          => 'Aqeedah',
                'ahkam'            => 'Ahkam',
                'akhlaaq'          => 'Akhlaaq',
                'quran-tafsir'     => 'Quran & Tafsir',
                'seerah'           => 'Seerah',
                'panel-discussion' => 'Panel Discussion',
                'lecture'          => 'Lecture',
                'other'            => 'Other',
            ];
            $hasCat = (bool)$pdo->query("SHOW COLUMNS FROM videos LIKE 'category'")->fetch();

            $where  = ["is_published = 1"];
            $params = [];
            if ($search) {
                $where[]  = "(title LIKE ? OR description LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            if ($hasCat && $cat !== '' && isset($labels[$cat])) {
                $where[]  = "category = ?";
                $params[] = $cat;
            }
            $whereSQL = implode(' AND ', $where);

            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE $whereSQL");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $catCol = $hasCat ? 'category' : 'NULL AS category';
            $stmt = $pdo->prepare("SELECT id, title, description, youtube_id, created_at, $catCol
                                   FROM videos
                                   WHERE $whereSQL
                                   ORDER BY created_at DESC
                                   LIMIT $perPage OFFSET $offset");
            $stmt->execute($params);

            $clean = [];
            foreach ($stmt->fetchAll() as $v) {
                if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $v['youtube_id'])) continue;
                $v['thumb_url']     = 'https://img.youtube.com/vi/' . $v['youtube_id'] . '/mqdefault.jpg';
                $v['description']   = mb_substr(strip_tags($v['description'] ?? ''), 0, 160, 'UTF-8');
                $v['category_name'] = ($v['category'] && isset($labels[$v['category']])) ? $labels[$v['category']] : null;
                $clean[] = $v;
            }

            $cats = [];
            if ($hasCat) {
                $rows = $pdo->query("SELECT category, COUNT(*) AS n FROM videos
                                     WHERE is_published = 1 AND category IS NOT NULL AND category != ''
                                     GROUP BY category")->fetchAll();
                foreach ($rows as $r) {
                    if (isset($labels[$r['category']])) {
                        $cats[] = ['slug' => $r['category'], 'name' => $labels[$r['category']], 'count' => (int)$r['n']];
                    }
                }
            }

            sendResponse([
                'videos'      => $clean,
                'categories'  => $cats,
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => (int)ceil($total / $perPage),
            ]);
            break;

                case 'app_ping':
            if ($method !== 'POST') sendError('Method not allowed', 405);

            $in  = json_decode(file_get_contents('php://input'), true) ?: [];
            $iid = strtolower(trim($in['install_id'] ?? ''));
            if (!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $iid)) {
                sendError('Invalid id');
            }
            $ver   = substr(preg_replace('/[^0-9A-Za-z._-]/', '', (string)($in['app_version'] ?? '')), 0, 20);
            $os    = substr(preg_replace('/[^0-9A-Za-z._-]/', '', (string)($in['android_version'] ?? '')), 0, 20);
            $brand = substr(preg_replace('/[^0-9A-Za-z ._-]/', '', (string)($in['brand'] ?? '')), 0, 50);
            $now   = date('Y-m-d H:i:s');

            $upd = $pdo->prepare("UPDATE app_installs
                                  SET last_seen = ?, launches = launches + 1,
                                      app_version = ?, android_version = ?, brand = ?
                                  WHERE install_id = ?");
            $upd->execute([$now, $ver, $os, $brand, $iid]);

            if ($upd->rowCount() === 0) {
                // first time this phone appears: work out the country once, never store the address
                require_once __DIR__ . '/../includes/tracker.php';
                $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                    $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
                }
                $country = '';
                $code    = '';
                if (filter_var($ip, FILTER_VALIDATE_IP) && !in_array($ip, ['127.0.0.1', '::1'], true)) {
                    $g       = getCountryFromIP($ip);
                    $country = $g['country'] ?? '';
                    $code    = $g['code'] ?? '';
                }
                $pdo->prepare("INSERT IGNORE INTO app_installs
                               (install_id, app_version, android_version, brand, country, country_code, launches, first_seen, last_seen)
                               VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)")
                    ->execute([$iid, $ver, $os, $brand, $country, $code, $now, $now]);
            }
            sendResponse(['ok' => true]);
            break;
            
            default:
            sendResponse([
                'name'      => 'Myanmar Muslim API',
                'version'   => '1.1',
                'endpoints' => [
                    'books', 'book', 'download', 'categories', 'news', 'news_detail',
                    'prayer_times', 'islamic_date', 'events', 'announcement',
                    'subscribe', 'stats', 'videos',
                ],
            ]);
            break;
    }
} catch (Throwable $e) {
    sendError('Server error', 500);
}