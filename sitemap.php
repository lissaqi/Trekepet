<?php
// sitemap.php
// Динамическая карта сайта: главная, каталог статей и все опубликованные статьи.
// Отдаёт XML в формате sitemaps.org. При добавлении статьи файл обновляется автоматически.

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $https ? 'https' : 'http';

$host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
$host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host) ?: 'localhost';

// dirname() в Windows может вернуть «\» вместо «/», поэтому оба разделителя
// приводятся к прямому слешу до вычисления базового пути.
$scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/sitemap.php'));
$basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($basePath === '.' || $basePath === '/') {
    $basePath = '';
}

$baseUrl = $scheme . '://' . $host . $basePath;

/**
 * Время изменения файла. Если файл недоступен, возвращается текущий момент.
 */
function sitemap_file_time(string $path): int
{
    $time = @filemtime($path);
    return $time !== false ? $time : time();
}

/**
 * Дата в формате sitemap (W3C). null означает «текущий момент».
 */
function sitemap_date(?int $time = null): string
{
    return date('Y-m-d', $time ?? time());
}

/**
 * Экранирование значения для XML.
 */
function sitemap_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

// Главная страница и каталог статей показывают публикации, поэтому их
// дата изменения — максимум из времени правки шаблонов и даты последней статьи.
$listTime = max(
    sitemap_file_time(__DIR__ . '/index.php'),
    sitemap_file_time(__DIR__ . '/articles.php')
);

$articles = [];
try {
    $stmt = $pdo->query('SELECT id_article, created_at FROM Articles ORDER BY created_at DESC, id_article DESC');
    $articles = $stmt->fetchAll();
} catch (Throwable $e) {
    // Если таблица статей недоступна, отдаём хотя бы статические страницы.
    error_log('Sitemap error: ' . $e->getMessage());
}

foreach ($articles as $article) {
    $created = strtotime((string)$article['created_at']);
    if ($created !== false && $created > $listTime) {
        $listTime = $created;
    }
}

$urls = [
    [
        'loc' => $baseUrl . '/',
        'lastmod' => sitemap_date($listTime),
    ],
    [
        'loc' => $baseUrl . '/articles.php',
        'lastmod' => sitemap_date($listTime),
    ],
];

foreach ($articles as $article) {
    $created = strtotime((string)$article['created_at']);
    $urls[] = [
        'loc' => $baseUrl . '/article.php?id=' . (int)$article['id_article'],
        'lastmod' => sitemap_date($created !== false ? $created : null),
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $url) {
    echo "    <url>\n";
    echo '        <loc>' . sitemap_escape($url['loc']) . "</loc>\n";
    echo '        <lastmod>' . sitemap_escape($url['lastmod']) . "</lastmod>\n";
    echo "    </url>\n";
}
echo "</urlset>\n";
