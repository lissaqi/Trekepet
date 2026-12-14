<?php
// article.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$currentUser = current_user($pdo);
$id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

$article = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT a.*, u.name AS admin_name FROM Articles a JOIN Users u ON a.id_admin = u.id_user WHERE a.id_article = ? LIMIT 1');
    $stmt->execute([$id]);
    $article = $stmt->fetch();
}

if (!$article) {
    http_response_code(404);
    $pageTitle = 'Статья не найдена — ТрекеPet';
    $ogTitle = 'Статья не найдена — ТрекеPet';
    $ogDescription = 'Запрошенная статья не найдена. Откройте раздел полезных статей ТрекеPet.';
    $robots = 'noindex,nofollow';
    $ogUrl = absolute_url('/trekepet/articles.php');
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><h2>Статья не найдена</h2><p><a href="/trekepet/articles.php">Вернуться к статьям</a></p></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $article['title'] . ' — ТрекеPet';
$ogTitle = $article['title'];
$ogType = 'article';
$ogUrl = absolute_url('/trekepet/article.php?id=' . (int)$article['id_article']);
$ogImage = !empty($article['image_url']) ? $article['image_url'] : '/trekepet/assets/img/og-default.jpg';

$articleText = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)$article['content'])));
if (mb_strlen($articleText) > 180) {
    $articleText = rtrim(mb_substr($articleText, 0, 180)) . '…';
}
$ogDescription = $articleText !== '' ? $articleText : 'Полезная статья о здоровье и уходе за питомцем на ТрекеPet.';
$metaDescription = $ogDescription;

require_once __DIR__ . '/includes/header.php';
?>

<div class="article-page-container">
    <a href="/trekepet/articles.php" class="back-link">&larr; Вернуться к статьям</a>

    <?php if ($currentUser && $currentUser['role'] === 'Admin'): ?>
        <p><a href="/trekepet/modules/admin/articles.php?edit_id=<?= (int)$article['id_article'] ?>" class="text-link">Редактировать статью</a></p>
    <?php endif; ?>

    <div class="article-header">
        <h1><?= e($article['title']) ?></h1>
        <div class="article-meta">
            <span>Автор: <?= e($article['admin_name']) ?></span>
            <span>|</span>
            <span>Опубликовано: <?= e(date('d.m.Y', strtotime($article['created_at']))) ?></span>
        </div>
    </div>

    <?php if (!empty($article['image_url'])): ?>
        <div class="article-cover" style="background-image: url('<?= e($article['image_url'] ?: '/trekepet/assets/img/article-placeholder.svg') ?>'), url('/trekepet/assets/img/article-placeholder.svg');"></div>
    <?php endif; ?>

    <div class="article-body">
        <?= nl2br(e($article['content'])) ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
