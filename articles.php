<?php
// articles.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$currentUser = current_user($pdo);
$stmt = $pdo->query('SELECT * FROM Articles ORDER BY created_at DESC');
$articles = $stmt->fetchAll();

$pageTitle = 'Полезные статьи — ТрекеPet';
require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-header">
    <h2 class="page-title">Полезные статьи</h2>
    <?php if ($currentUser && $currentUser['role'] === 'Admin'): ?>
        <a href="/trekepet/modules/admin/articles.php" class="btn-add-custom">Управление статьями</a>
    <?php endif; ?>
</div>

<div class="articles-grid">
    <?php if (count($articles) > 0): ?>
        <?php foreach ($articles as $article): ?>
            <div class="article-card">
                <div class="article-card-img" style="background-image: url('<?= e($article['image_url'] ?: '/trekepet/assets/img/article-placeholder.svg') ?>'), url('/trekepet/assets/img/article-placeholder.svg');"></div>
                <div class="article-card-content">
                    <h3 class="article-card-title"><?= e($article['title']) ?></h3>
                    <p class="article-card-excerpt"><?= e(mb_substr((string)$article['content'], 0, 90)) ?>...</p>
                    <a href="/trekepet/article.php?id=<?= (int)$article['id_article'] ?>" class="article-card-btn">Читать далее &rarr;</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>Пока нет опубликованных статей.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
