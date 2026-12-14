<?php
// modules/admin/articles.php
$adminEmbedded = $adminEmbedded ?? false;
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_role(['Admin']);
$user = current_user();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add' || $action === 'update') {
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $imageUrl = trim((string)($_POST['image_url'] ?? ''));

        if ($title === '' || $content === '') {
            $error = 'Заполните заголовок и текст статьи.';
        } elseif (!is_valid_http_url($imageUrl)) {
            $error = 'Ссылка на картинку должна начинаться с http:// или https://.';
        } else {
            if ($action === 'add') {
                $stmt = $pdo->prepare('INSERT INTO Articles (id_admin, title, content, image_url) VALUES (?, ?, ?, ?)');
                $stmt->execute([(int)$user['id_user'], $title, $content, $imageUrl !== '' ? $imageUrl : null]);
                flash('success', 'Статья опубликована.');
                redirect('/trekepet/modules/admin/index.php?tab=articles');
            }

            $articleId = (int)($_POST['article_id'] ?? 0);
            $check = $pdo->prepare('SELECT id_article FROM Articles WHERE id_article = ?');
            $check->execute([$articleId]);
            if (!$check->fetchColumn()) {
                flash('error', 'Статья не найдена.');
                redirect('/trekepet/modules/admin/index.php?tab=articles');
            }

            $update = $pdo->prepare('UPDATE Articles SET title = ?, content = ?, image_url = ? WHERE id_article = ?');
            $update->execute([$title, $content, $imageUrl !== '' ? $imageUrl : null, $articleId]);
            flash('success', 'Статья обновлена.');
            redirect('/trekepet/modules/admin/index.php?tab=articles');
        }
    } elseif ($action === 'delete') {
        $articleId = (int)($_POST['article_id'] ?? 0);
        $delete = $pdo->prepare('DELETE FROM Articles WHERE id_article = ?');
        $delete->execute([$articleId]);
        flash('success', 'Статья удалена.');
        redirect('/trekepet/modules/admin/index.php?tab=articles');
    }
}

$editArticle = null;
if (!empty($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $stmt = $pdo->prepare('SELECT * FROM Articles WHERE id_article = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editArticle = $stmt->fetch();
}

$articles = $pdo->query('SELECT * FROM Articles ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Управление статьями — ТрекеPet';
if (!$adminEmbedded) {
    require_once '../../includes/header.php';
}
?>

<?php if (!$adminEmbedded): ?>
<div class="dashboard-header">
    <h2 class="page-title">Панель управления статьями</h2>
    <a href="/trekepet/index.php" class="btn-secondary-custom small-btn">На сайт</a>
</div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="message error"><?= e($error) ?></div>
<?php endif; ?>

<div class="diary-layout">
    <div class="event-form-container">
        <h3><?= $editArticle ? 'Редактировать статью' : 'Новая статья' ?></h3>
        <form method="POST" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editArticle ? 'update' : 'add' ?>">
            <?php if ($editArticle): ?>
                <input type="hidden" name="article_id" value="<?= (int)$editArticle['id_article'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="article-title">Заголовок</label>
                <input id="article-title" type="text" name="title" maxlength="200" required placeholder="О чём статья?" value="<?= e($editArticle['title'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="article-image">Ссылка на картинку (URL)</label>
                <input id="article-image" type="url" name="image_url" placeholder="https://site.com/image.jpg" value="<?= e($editArticle['image_url'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="article-content">Текст статьи</label>
                <textarea id="article-content" name="content" rows="10" required placeholder="Пишите текст здесь..."><?= e($editArticle['content'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn-submit"><?= $editArticle ? 'Сохранить изменения' : 'Опубликовать' ?></button>
            <?php if ($editArticle): ?>
                <div class="form-cancel"><a href="/trekepet/modules/admin/index.php?tab=articles">Отмена</a></div>
            <?php endif; ?>
        </form>
    </div>

    <div>
        <h3 class="section-subtitle">Опубликованные статьи</h3>
        <div class="admin-list">
            <?php if ($articles): ?>
                <?php foreach ($articles as $article): ?>
                    <div class="admin-list-item">
                        <div>
                            <h4><?= e($article['title']) ?></h4>
                            <span class="small-muted"><?= e(format_datetime($article['created_at'], 'd.m.Y')) ?></span>
                        </div>
                        <div class="admin-list-actions">
                            <a href="/trekepet/article.php?id=<?= (int)$article['id_article'] ?>" target="_blank" rel="noopener" class="text-link">Посмотреть</a>
                            <a href="?tab=articles&amp;edit_id=<?= (int)$article['id_article'] ?>" class="text-link">Изменить</a>
                            <form method="POST" action="" class="inline-form" onsubmit="return confirm('Точно удалить статью?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="article_id" value="<?= (int)$article['id_article'] ?>">
                                <button type="submit" class="link-danger">Удалить</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><p>Вы ещё не написали ни одной статьи.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$adminEmbedded) { require_once '../../includes/footer.php'; } ?>
