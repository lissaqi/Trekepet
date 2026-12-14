<?php
// index.php — главная страница «ТрекеPet»
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$user = current_user($pdo);
$articles = $pdo->query('SELECT * FROM Articles ORDER BY created_at DESC LIMIT 6')->fetchAll();

$upcomingReminders = [];
if ($user) {
    $upcomingReminders = array_slice(get_upcoming_reminders($pdo, (int)$user['id_user'], $user['role'], 14), 0, 3);
}

$leadArticle = $articles[0] ?? null;
$sideArticles = $leadArticle ? array_slice($articles, 1) : [];

$monthsRu = [
    1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
    5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
    9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря',
];

$articleDateLabel = static function (?string $createdAt) use ($monthsRu): string {
    if (empty($createdAt)) {
        return '';
    }
    $ts = strtotime($createdAt);
    if (!$ts) {
        return '';
    }
    return (int)date('j', $ts) . ' ' . $monthsRu[(int)date('n', $ts)];
};

$readingMinutes = static function (string $content): int {
    $text = trim((string)preg_replace('/\s+/u', ' ', strip_tags($content)));
    return max(2, (int)ceil(mb_strlen($text) / 900));
};

$articlePlaceholder = '/trekepet/assets/img/article-placeholder.svg';

$leadExcerpt = '';
$leadImage = $articlePlaceholder;
$leadDateLabel = '';
$leadMinutes = 0;
if ($leadArticle) {
    $leadExcerpt = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)$leadArticle['content'])));
    if (mb_strlen($leadExcerpt) > 190) {
        $leadExcerpt = rtrim(mb_substr($leadExcerpt, 0, 190)) . '…';
    }
    $leadImage = !empty($leadArticle['image_url']) ? $leadArticle['image_url'] : $articlePlaceholder;
    $leadDateLabel = $articleDateLabel($leadArticle['created_at'] ?? null);
    $leadMinutes = $readingMinutes((string)$leadArticle['content']);
}

$pageTitle = 'ТрекеPet — уход за питомцем';
$bodyClass = 'landing-page-body';
$extraStyles = ['/trekepet/assets/css/home.css?v=' . (int)@filemtime(__DIR__ . '/assets/css/home.css')];
require_once __DIR__ . '/includes/header.php';
?>

<div class="landing-v2">
    <!-- Главный экран -->
    <section class="home-hero" aria-labelledby="hero-title">
        <img class="home-hero__photo" src="/trekepet/assets/img/hero.jpg" alt="Домашний питомец в тёплом вечернем свете" fetchpriority="high">
        <div class="home-hero__inner">
            <p class="home-hero__kicker">Ветпаспорт · дневник · напоминания</p>
            <h1 id="hero-title">Вся жизнь питомца.<br><em>В одном месте.</em></h1>
            <p class="home-hero__lead">Прививки, визиты к врачу, вес, кормления и прогулки — в одном профиле, который видят все члены семьи. Без бумажных паспортов и забытых таблеток.</p>

            <div class="home-hero__actions">
                <?php if ($user && $user['role'] === 'Admin'): ?>
                    <a href="/trekepet/modules/admin/index.php" class="home-btn home-btn--gold">Админ-панель</a>
                    <a href="/trekepet/articles.php" class="home-btn home-btn--on-photo">Статьи</a>
                <?php elseif ($user): ?>
                    <a href="/trekepet/modules/pets/dashboard.php" class="home-btn home-btn--gold">Перейти в кабинет</a>
                    <a href="/trekepet/modules/pets/add_pet.php" class="home-btn home-btn--on-photo">Добавить питомца</a>
                <?php else: ?>
                    <a href="/trekepet/register.php" class="home-btn home-btn--gold">Начать бесплатно</a>
                    <a href="/trekepet/login.php" class="home-btn home-btn--on-photo">Войти</a>
                <?php endif; ?>
            </div>
        </div>

        <dl class="home-hero__facts" aria-label="Что даёт сервис">
            <div>
                <dt>01</dt>
                <dd>Единый профиль питомца</dd>
            </div>
            <div>
                <dt>02</dt>
                <dd>Общий доступ для семьи</dd>
            </div>
            <div>
                <dt>03</dt>
                <dd>Напоминания без пропусков</dd>
            </div>
        </dl>
    </section>

    <?php if ($user && $user['role'] !== 'Admin'): ?>
    <!-- Ближайшие напоминания: ведомость, а не карточки -->
    <section class="home-reminders" aria-labelledby="home-reminders-title">
        <div class="home-wrap">
            <div class="home-section-head">
                <div>
                    <p class="home-eyebrow">Ближайшие 14 дней</p>
                    <h2 id="home-reminders-title">Напоминания</h2>
                </div>
                <a href="/trekepet/modules/pets/dashboard.php" class="home-link">Все задачи <span aria-hidden="true">&rarr;</span></a>
            </div>

            <?php if ($upcomingReminders): ?>
                <ul class="home-ledger">
                    <?php foreach ($upcomingReminders as $reminder): ?>
                        <li class="home-ledger__row">
                            <time datetime="<?= e($reminder['next_date']->format('Y-m-d\TH:i')) ?>">
                                <strong><?= e($reminder['next_date']->format('d.m')) ?></strong>
                                <span><?= e($reminder['next_date']->format('H:i')) ?></span>
                            </time>
                            <div class="home-ledger__body">
                                <h3><?= e($reminder['title']) ?></h3>
                                <p><?= e($reminder['pet_name']) ?></p>
                            </div>
                            <span class="home-status<?= $reminder['is_overdue'] ? ' is-overdue' : '' ?>">
                                <?= e(reminder_status_label($reminder['next_date'])) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="home-empty">Ближайших напоминаний нет. Добавьте первое в календаре питомца.</p>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Зачем это нужно -->
    <section class="home-manifesto" aria-labelledby="manifesto-title">
        <div class="home-wrap">
            <div>
                <p class="home-eyebrow">Зачем это нужно</p>
                <h2 id="manifesto-title">Питомец не умеет напоминать.<br><em>Сервис умеет.</em></h2>
            </div>
            <div class="home-manifesto__note">
                <p>Мы собрали разрозненные заметки, бумажный ветпаспорт и семейные чаты в одну спокойную систему. Каждый видит актуальную картину — и никто не кормит собаку дважды.</p>
            </div>
        </div>
    </section>

    <!-- Что внутри: описание сервиса -->
    <section class="home-between" aria-labelledby="between-title">
        <div class="home-wrap home-between__grid">
            <div class="home-between__intro">
                <p class="home-eyebrow home-eyebrow--light">Что внутри</p>
                <h2 id="between-title">Забота — это не помнить всё.<br><span>Это знать, где посмотреть.</span></h2>
                <p>Один профиль на всю семью: расписание ухода, медкарта, вес и статьи — в одном спокойном месте. Каждый видит актуальную картину и понимает, что уже сделано.</p>
                <p>Планировщик напомнит о кормлениях, прогулках и лекарствах. Семейный доступ покажет близким актуальный статус дел, ветпаспорт соберёт прививки и визиты к врачу в одну хронологию, а графики веса помогут вовремя заметить изменения.</p>
                <p>Доступ для врача открывается по вашему решению, статьи и подсказки всегда под рукой — не нужно пересматривать десятки чатов, чтобы вспомнить важное.</p>
            </div>

            <figure class="home-between__figure">
                <img class="home-between__puppy" src="/trekepet/assets/img/form-kitty-cutout.png" alt="">
            </figure>
        </div>
    </section>

    <?php if ($leadArticle): ?>
    <!-- Статьи: большая статья и список -->
    <section class="home-articles" aria-labelledby="home-articles-title">
        <div class="home-wrap">
            <div class="home-section-head">
                <div>
                    <p class="home-eyebrow">Статьи</p>
                    <h2 id="home-articles-title">Коротко о важном</h2>
                </div>
                <a href="/trekepet/articles.php" class="home-link">Все статьи <span aria-hidden="true">&rarr;</span></a>
            </div>

            <div class="home-articles__grid">
                <article class="home-lead">
                    <a class="home-lead__link" href="/trekepet/article.php?id=<?= (int)$leadArticle['id_article'] ?>">
                        <div class="home-lead__img"
                             role="img"
                             aria-label="Обложка статьи: <?= e($leadArticle['title']) ?>"
                             style="background-image: url('<?= e($leadImage) ?>'), url('<?= e($articlePlaceholder) ?>');"></div>
                        <span class="home-lead__tag">
                            <?php if ($leadDateLabel): ?><?= e($leadDateLabel) ?> · <?php endif; ?><?= (int)$leadMinutes ?> мин
                        </span>
                        <h3><?= e($leadArticle['title']) ?></h3>
                        <?php if ($leadExcerpt): ?><p><?= e($leadExcerpt) ?></p><?php endif; ?>
                    </a>
                </article>

                <?php if ($sideArticles): ?>
                <div class="home-mini-list">
                    <?php foreach ($sideArticles as $sideArticle): ?>
                        <?php
                        $sideDateLabel = $articleDateLabel($sideArticle['created_at'] ?? null);
                        $sideImage = !empty($sideArticle['image_url']) ? $sideArticle['image_url'] : $articlePlaceholder;
                        ?>
                        <a class="home-mini" href="/trekepet/article.php?id=<?= (int)$sideArticle['id_article'] ?>">
                            <span class="home-mini__thumb" aria-hidden="true"
                                  style="background-image: url('<?= e($sideImage) ?>'), url('<?= e($articlePlaceholder) ?>');"></span>
                            <span>
                                <?php if ($sideDateLabel): ?><time datetime="<?= e(date('Y-m-d', strtotime((string)$sideArticle['created_at']))) ?>"><?= e($sideDateLabel) ?></time><?php endif; ?>
                                <span class="home-mini__title"><?= e($sideArticle['title']) ?></span>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!$user): ?>
    <!-- Призыв к действию: только для гостей -->
    <section class="home-cta" aria-labelledby="home-cta-title">
        <div class="home-cta__inner">
            <h2 id="home-cta-title">Начните заботиться спокойно</h2>
            <p>Регистрация занимает минуту. Первого питомца можно добавить сразу — бесплатно и без карты.</p>
            <a href="/trekepet/register.php" class="home-btn home-btn--primary">Создать профиль питомца</a>
        </div>
    </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
