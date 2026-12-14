<?php
// modules/admin/index.php
// Единый раздел админ-панели: статьи и пользователи во вкладках.
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_role(['Admin']);

$tab = (string)($_GET['tab'] ?? 'articles');
if (!in_array($tab, ['articles', 'users'], true)) {
    $tab = 'articles';
}

// Сначала обрабатываем POST и собираем разметку раздела в буфер.
// Так редиректы после сохранения работают до вывода шапки.
$adminEmbedded = true;
ob_start();
if ($tab === 'users') {
    require __DIR__ . '/users.php';
} else {
    require __DIR__ . '/articles.php';
}
$adminContent = ob_get_clean();

$pageTitle = 'Админ-панель — ТрекеPet';
$robots = 'noindex,nofollow';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="admin-shell">
    <div class="dashboard-header">
        <div>
            <h2 class="page-title">Админ-панель</h2>
            <p class="small-muted">Управление статьями и пользователями в одном разделе.</p>
        </div>
        <a href="/trekepet/index.php" class="btn-secondary-custom small-btn">На сайт</a>
    </div>

    <nav class="admin-tabs" data-admin-tabs aria-label="Разделы админ-панели">
        <a href="?tab=articles" class="admin-tab <?= $tab === 'articles' ? 'active' : '' ?>" <?= $tab === 'articles' ? 'aria-current="page"' : '' ?>>Статьи</a>
        <a href="?tab=users" class="admin-tab <?= $tab === 'users' ? 'active' : '' ?>" <?= $tab === 'users' ? 'aria-current="page"' : '' ?>>Пользователи</a>
    </nav>

    <?= $adminContent ?>
</div>

<script src="/trekepet/assets/js/admin.js?v=<?= (int)@filemtime(__DIR__ . '/../../assets/js/admin.js') ?>"></script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
