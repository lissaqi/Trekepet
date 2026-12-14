<?php
// modules/pets/view_pet.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

require_login();
$user = current_user();

$petId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
if ($petId <= 0) {
    redirect('/trekepet/modules/pets/dashboard.php');
}

require_pet_access($pdo, $petId, false);

$isManager = can_manage_pet($pdo, $petId, (int)$user['id_user']);
$canWrite = can_access_pet($pdo, $petId, (int)$user['id_user'], $user['role'], true);
$isVet = $user['role'] === 'Vet';

$tab = (string)($_GET['tab'] ?? 'diary');
if (!in_array($tab, ['diary', 'medcard', 'stats'], true)) {
    $tab = 'diary';
}

$stmt = $pdo->prepare('SELECT * FROM Pets WHERE id_pet = ? LIMIT 1');
$stmt->execute([$petId]);
$pet = $stmt->fetch();
if (!$pet) {
    abort_403('Питомец не найден.');
}

$vetStmt = $pdo->prepare("
    SELECT va.*, u.name, u.email
      FROM Vet_Access va
      JOIN Users u ON u.id_user = va.id_vet
     WHERE va.id_pet = ?
     ORDER BY va.is_active DESC, u.name ASC
");
$vetStmt->execute([$petId]);
$vets = $vetStmt->fetchAll();

$familyStmt = $pdo->prepare("
    SELECT fa.id_user, u.name, u.email
      FROM Family_Access fa
      JOIN Users u ON u.id_user = fa.id_user
     WHERE fa.id_pet = ?
     ORDER BY u.name ASC
");
$familyStmt->execute([$petId]);
$familyMembers = $familyStmt->fetchAll();

$availableVets = [];
if ($isManager) {
    $availableVets = $pdo->query("SELECT id_user, name, email FROM Users WHERE role = 'Vet' AND is_blocked = 0 ORDER BY name")->fetchAll();
}

$eventsStmt = $pdo->prepare("
    SELECT e.*, u.name AS author_name
      FROM Events e
      LEFT JOIN Users u ON u.id_user = e.created_by
     WHERE e.id_pet = ?
     ORDER BY e.event_date DESC, e.id_event DESC
");
$eventsStmt->execute([$petId]);
$events = $eventsStmt->fetchAll();

$medicalEvents = array_values(array_filter($events, static function (array $event): bool {
    return $event['event_type'] === 'Медицинское' || in_array($event['category'], ['medication', 'vet_visit'], true);
}));

$weightStmt = $pdo->prepare('SELECT * FROM Weight_Log WHERE id_pet = ? ORDER BY measured_at DESC, id_weight DESC');
$weightStmt->execute([$petId]);
$weightLogs = $weightStmt->fetchAll();
$weightStats = weight_summary($weightLogs);

$commentsStmt = $pdo->prepare("
    SELECT c.*, u.name AS vet_name, e.description AS event_description
      FROM Vet_Comments c
      JOIN Users u ON u.id_user = c.id_vet
      LEFT JOIN Events e ON e.id_event = c.id_event
     WHERE c.id_pet = ?
     ORDER BY c.created_at DESC, c.id_comment DESC
");
$commentsStmt->execute([$petId]);
$comments = $commentsStmt->fetchAll();

$remindersCountStmt = $pdo->prepare('SELECT COUNT(*) FROM Reminders WHERE id_pet = ? AND is_active = 1');
$remindersCountStmt->execute([$petId]);
$remindersCount = (int)$remindersCountStmt->fetchColumn();

$editEvent = null;
if (!empty($_GET['edit_event']) && $canWrite) {
    $editId = (int)$_GET['edit_event'];
    foreach ($events as $event) {
        if ((int)$event['id_event'] === $editId) {
            $editEvent = $event;
            break;
        }
    }
}

$chartData = [];
foreach (array_reverse($weightLogs) as $log) {
    $chartData[] = [
        'date' => date('Y-m-d', strtotime($log['measured_at'])),
        'label' => date('d.m.y', strtotime($log['measured_at'])),
        'weight' => (float)$log['weight'],
    ];
}

$ownerStmt = $pdo->prepare("
    SELECT u.id_user, u.name, u.email
      FROM Pets p
      JOIN Users u ON u.id_user = p.id_owner
     WHERE p.id_pet = ?
     LIMIT 1
");
$ownerStmt->execute([$petId]);
$owner = $ownerStmt->fetch() ?: ['id_user' => 0, 'name' => 'Владелец', 'email' => ''];

$activeVets = array_values(array_filter($vets, static function (array $vet): bool {
    return (int)$vet['is_active'] === 1;
}));
$revokedVets = array_values(array_filter($vets, static function (array $vet): bool {
    return (int)$vet['is_active'] !== 1;
}));

$commentsByEvent = [];
foreach ($comments as $comment) {
    if (!empty($comment['id_event'])) {
        $commentsByEvent[(int)$comment['id_event']][] = $comment;
    }
}

$eventsCount = count($events);
$doneCount = count(array_filter($events, static function (array $event): bool {
    return (int)($event['is_done'] ?? 0) === 1;
}));
$medicalCount = count($medicalEvents);
$commentsCount = count($comments);
$accessCount = 1 + count($activeVets) + count($familyMembers);

$categoryClasses = [
    'feeding' => 'feed',
    'walking' => 'walk',
    'hygiene' => 'care',
    'medication' => 'med',
    'vet_visit' => 'med',
];

$initialOf = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '';
    return mb_strtoupper($first . $second);
};

$petInitial = mb_strtoupper(mb_substr($pet['name'], 0, 1));
$sterilizedText = $pet['is_sterilized'] === null ? 'неизвестно' : ((int)$pet['is_sterilized'] === 1 ? 'да' : 'нет');

$bodyClass = 'pet-page';
$extraStyles = ['/trekepet/assets/css/pet.css?v=' . (int)@filemtime(__DIR__ . '/../../assets/css/pet.css')];
$pageTitle = $pet['name'] . ' — ТрекеPet';
$robots = 'noindex,nofollow';
require_once '../../includes/header.php';
?>

<div class="pbc" data-pet-id="<?= $petId ?>">
    <header class="ph-top">
        <div class="ph-id">
            <div class="ph-avatar">
                <?php if (!empty($pet['avatar_url'])): ?>
                    <img src="<?= e($pet['avatar_url']) ?>" alt="Фото питомца <?= e($pet['name']) ?>" onerror="this.remove();">
                <?php endif; ?>
                <span class="ph-avatar__letter" aria-hidden="true"><?= e($petInitial) ?></span>
            </div>
            <div>
                <p class="ph-kicker">Питомец</p>
                <h1><?= e($pet['name']) ?></h1>
                <p class="ph-meta">
                    <span><?= e($pet['species']) ?><?= !empty($pet['breed']) ? ', ' . e($pet['breed']) : '' ?></span>
                    <?php if (!empty($pet['birth_date'])): ?>
                        <span>Дата рождения: <?= e(date('d.m.Y', strtotime($pet['birth_date']))) ?><?= pet_age($pet['birth_date']) ? ' (' . e(pet_age($pet['birth_date'])) . ')' : '' ?></span>
                    <?php endif; ?>
                    <span>Вес: <?= $pet['weight'] !== null ? e((float)$pet['weight']) . ' кг' : '—' ?></span>
                    <span>Стерилизация: <?= e($sterilizedText) ?></span>
                </p>
            </div>
        </div>
        <div class="ph-actions">
            <a class="ph-btn" href="/trekepet/modules/pets/dashboard.php">&larr; <?= $isVet ? 'Кабинет врача' : 'Мои питомцы' ?></a>
            <a class="ph-btn ph-btn--gold" href="/trekepet/modules/pets/calendar.php?id=<?= $petId ?>">Календарь <span class="ph-count"><?= $remindersCount ?></span></a>
            <?php if ($isManager): ?>
                <a class="ph-btn" href="/trekepet/modules/pets/edit_pet.php?id=<?= $petId ?>">Редактировать</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="ph-tabs-row">
        <div class="ph-tabs" data-tabs role="tablist" aria-label="Разделы питомца" aria-orientation="horizontal">
            <a id="tab-diary" href="?id=<?= $petId ?>&amp;tab=diary" role="tab" data-tab="diary"
               aria-controls="panel-diary" aria-selected="<?= $tab === 'diary' ? 'true' : 'false' ?>"
               aria-label="Дневник, записей: <?= $eventsCount ?>">Дневник <span aria-hidden="true"><?= $eventsCount ?></span></a>
            <a id="tab-medcard" href="?id=<?= $petId ?>&amp;tab=medcard" role="tab" data-tab="medcard"
               aria-controls="panel-medcard" aria-selected="<?= $tab === 'medcard' ? 'true' : 'false' ?>"
               aria-label="Медкарта, записей: <?= $medicalCount ?>">Медкарта <span aria-hidden="true"><?= $medicalCount ?></span></a>
            <a id="tab-stats" href="?id=<?= $petId ?>&amp;tab=stats" role="tab" data-tab="stats"
               aria-controls="panel-stats" aria-selected="<?= $tab === 'stats' ? 'true' : 'false' ?>">Статистика</a>
        </div>
        <p class="ph-updated">
            <?php if ($events): ?>
                Последняя запись: <?= e(date('d.m.Y', strtotime($events[0]['event_date']))) ?>
            <?php endif; ?>
        </p>
    </div>

    <div class="pb-swipe" data-swipe>

        <!-- ДНЕВНИК -->
        <section id="panel-diary" data-panel="diary" role="tabpanel" aria-labelledby="tab-diary" tabindex="0" <?= $tab === 'diary' ? '' : 'hidden' ?>>
            <div class="pb-sheet">
                <header class="pb-sheet__head">
                    <div>
                        <p class="pb-eyebrow">Дневник</p>
                        <h2>Что произошло</h2>
                    </div>
                    <p class="pb-sheet__meta">
                        <?= $eventsCount ?> <?= e(plural_ru($eventsCount, ['запись', 'записи', 'записей'])) ?>
                        <?php if ($eventsCount): ?> · выполнено <?= $doneCount ?><?php endif; ?>
                        <?php if ($events): ?> · последняя <?= e(date('d.m', strtotime($events[0]['event_date']))) ?><?php endif; ?>
                    </p>
                </header>

                <?php if ($canWrite): ?>
                    <details class="pb-compose" <?= $editEvent ? 'open' : '' ?>>
                        <summary>
                            <?= $editEvent ? 'Редактировать запись' : '+ Добавить запись' ?>
                            <span>кормление, прогулка, лекарство…</span>
                        </summary>
                        <form method="POST" action="pet_actions.php" class="pb-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= $editEvent ? 'update_event' : 'add_event' ?>">
                            <input type="hidden" name="pet_id" value="<?= $petId ?>">
                            <?php if ($editEvent): ?>
                                <input type="hidden" name="event_id" value="<?= (int)$editEvent['id_event'] ?>">
                            <?php endif; ?>
                            <div class="pb-field">
                                <label for="event-category">Категория</label>
                                <select id="event-category" name="category" required>
                                    <?php foreach (event_categories() as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= (($editEvent['category'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="pb-field">
                                <label for="event-date">Дата и время</label>
                                <input id="event-date" type="datetime-local" name="event_date" required value="<?= e($editEvent ? date('Y-m-d\TH:i', strtotime($editEvent['event_date'])) : date('Y-m-d\TH:i')) ?>">
                            </div>
                            <div class="pb-field pb-field--full">
                                <label for="event-description">Что произошло</label>
                                <textarea id="event-description" name="description" rows="3" required placeholder="Например: съел 200 г корма"><?= e($editEvent['description'] ?? '') ?></textarea>
                            </div>
                            <div class="pb-form__actions">
                                <button type="submit" class="pb-submit"><?= $editEvent ? 'Сохранить' : 'Добавить' ?></button>
                                <?php if ($editEvent): ?>
                                    <a class="pb-cancel" href="?id=<?= $petId ?>&amp;tab=diary">Отмена</a>
                                <?php endif; ?>
                                <p class="pb-form__note">Запись увидят все, у кого есть доступ.</p>
                            </div>
                        </form>
                    </details>
                <?php else: ?>
                    <p class="pb-readonly">Вы просматриваете дневник в режиме чтения. Ветеринар не может изменять записи владельца.</p>
                <?php endif; ?>

                <?php if ($events): ?>
                    <div class="pb-log">
                        <?php foreach ($events as $event): ?>
                            <?php
                            $eventTs = strtotime($event['event_date']);
                            $catClass = $categoryClasses[$event['category'] ?? ''] ?? 'other';
                            $isDone = (int)($event['is_done'] ?? 0) === 1;
                            ?>
                            <article class="pb-entry<?= $canWrite ? '' : ' pb-entry--readonly' ?><?= $isDone ? ' is-done' : '' ?>">
                                <div class="pb-entry__when">
                                    <strong><?= e(date('d.m', $eventTs)) ?></strong>
                                    <span><?= e(date('H:i', $eventTs)) ?></span>
                                </div>
                                <div>
                                    <p class="pb-cat pb-cat--<?= e($catClass) ?>"><?= e(category_label($event['category'])) ?></p>
                                    <p class="pb-entry__text"><?= nl2br(e($event['description'])) ?></p>
                                    <?php if ($isDone): ?>
                                        <p class="pb-done-note">
                                            Выполнено<?php if (!empty($event['done_at'])): ?> · <?= e(date('d.m, H:i', strtotime($event['done_at']))) ?><?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                    <p class="pb-entry__by"><?= $event['author_name'] ? e($event['author_name']) : '' ?></p>
                                </div>
                                <?php if ($canWrite): ?>
                                    <div class="pb-entry__tools">
                                        <form method="POST" action="pet_actions.php" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_event_done">
                                            <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                            <input type="hidden" name="event_id" value="<?= (int)$event['id_event'] ?>">
                                            <button type="submit" class="pb-done-toggle" aria-pressed="<?= $isDone ? 'true' : 'false' ?>" title="<?= $isDone ? 'Снять отметку выполнения' : 'Отметить запись выполненной' ?>">
                                                <span aria-hidden="true"><?= $isDone ? '✓' : '○' ?></span> <?= $isDone ? 'Выполнено' : 'Отметить' ?>
                                            </button>
                                        </form>
                                        <a href="?id=<?= $petId ?>&amp;tab=diary&amp;edit_event=<?= (int)$event['id_event'] ?>">Изменить</a>
                                        <form method="POST" action="pet_actions.php" class="inline-form" onsubmit="return confirm('Удалить запись из дневника?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_event">
                                            <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                            <input type="hidden" name="event_id" value="<?= (int)$event['id_event'] ?>">
                                            <button type="submit" class="is-danger">Удалить</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="pb-empty">В дневнике пока нет записей.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- МЕДКАРТА -->
        <section id="panel-medcard" data-panel="medcard" role="tabpanel" aria-labelledby="tab-medcard" tabindex="0" <?= $tab === 'medcard' ? '' : 'hidden' ?>>
            <div class="pb-sheet">
                <header class="pb-sheet__head">
                    <div>
                        <p class="pb-eyebrow">Медкарта</p>
                        <h2>История здоровья</h2>
                    </div>
                    <p class="pb-sheet__meta">
                        <?= $medicalCount ?> <?= e(plural_ru($medicalCount, ['запись', 'записи', 'записей'])) ?> · <?= $commentsCount ?> <?= e(plural_ru($commentsCount, ['комментарий', 'комментария', 'комментариев'])) ?> ·
                        <a class="pb-meta-link" href="#mc-access"><?= $accessCount ?> <?= e(plural_ru($accessCount, ['человек', 'человека', 'человек'])) ?> с доступом</a>
                    </p>
                </header>

                <section class="pb-sec" aria-labelledby="mc-treatment-title">
                    <header class="pb-sec__head">
                        <span class="pb-sec__num">01</span>
                        <h3 id="mc-treatment-title">История лечения</h3>
                        <span><?= $medicalCount ?> <?= e(plural_ru($medicalCount, ['запись', 'записи', 'записей'])) ?></span>
                    </header>

                    <?php if ($medicalEvents): ?>
                        <?php foreach ($medicalEvents as $event): ?>
                            <?php
                            $eventTs = strtotime($event['event_date']);
                            $eventComments = $commentsByEvent[(int)$event['id_event']] ?? [];
                            $refComment = $eventComments[0] ?? null;
                            ?>
                            <article class="mc-record">
                                <div class="mc-record__date">
                                    <strong><?= e(date('d.m', $eventTs)) ?></strong>
                                    <span><?= e(date('H:i', $eventTs)) ?></span>
                                </div>
                                <div>
                                    <div class="mc-record__top">
                                        <p class="pb-cat pb-cat--med"><?= e(category_label($event['category'])) ?></p>
                                        <span class="mc-record__who"><?= $event['author_name'] ? e($event['author_name']) : '' ?></span>
                                    </div>
                                    <p class="mc-record__text"><?= nl2br(e($event['description'])) ?></p>
                                    <?php if ($refComment): ?>
                                        <a class="mc-record__ref" href="#mc-comment-<?= (int)$refComment['id_comment'] ?>">Комментарий врача · <?= e(date('d.m', strtotime($refComment['created_at']))) ?> &rarr;</a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="pb-empty">Медицинских записей пока нет.</p>
                    <?php endif; ?>
                </section>

                <section class="pb-sec" aria-labelledby="mc-comments-title">
                    <header class="pb-sec__head">
                        <span class="pb-sec__num">02</span>
                        <h3 id="mc-comments-title">Комментарии врача</h3>
                        <span><?= $commentsCount ?></span>
                    </header>

                    <?php if ($comments): ?>
                        <div class="mc-comments">
                            <?php foreach ($comments as $comment): ?>
                                <article class="mc-comment" id="mc-comment-<?= (int)$comment['id_comment'] ?>">
                                    <header>
                                        <strong><?= e($comment['vet_name']) ?></strong>
                                        <time datetime="<?= e(date('Y-m-d', strtotime($comment['created_at']))) ?>"><?= e(date('d.m.Y', strtotime($comment['created_at']))) ?></time>
                                    </header>
                                    <p><?= nl2br(e($comment['comment'])) ?></p>
                                    <?php if (!empty($comment['event_description'])): ?>
                                        <p class="mc-comment__ref">К записи: <?= e(mb_substr($comment['event_description'], 0, 80)) ?></p>
                                    <?php endif; ?>
                                    <?php if ($isManager || (int)$comment['id_vet'] === (int)$user['id_user']): ?>
                                        <div class="mc-comment__tools">
                                            <form method="POST" action="pet_actions.php" class="inline-form" onsubmit="return confirm('Удалить комментарий?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_comment">
                                                <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                                <input type="hidden" name="comment_id" value="<?= (int)$comment['id_comment'] ?>">
                                                <button type="submit">Удалить</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="pb-empty">Комментариев пока нет.</p>
                    <?php endif; ?>

                    <?php if ($isVet): ?>
                        <details class="pb-add mc-comment-add">
                            <summary>+ Оставить комментарий</summary>
                            <form method="POST" action="pet_actions.php" class="pb-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add_comment">
                                <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                <div class="pb-field">
                                    <label for="comment-event">К медицинской записи</label>
                                    <select id="comment-event" name="event_id">
                                        <option value="">Ко всей медкарте</option>
                                        <?php foreach ($medicalEvents as $event): ?>
                                            <option value="<?= (int)$event['id_event'] ?>"><?= e(format_datetime($event['event_date'], 'd.m.Y')) ?> — <?= e(mb_substr($event['description'], 0, 50)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="pb-field pb-field--full">
                                    <label for="comment-text">Комментарий</label>
                                    <textarea id="comment-text" name="comment" rows="4" required placeholder="Рекомендации по лечению или наблюдению"></textarea>
                                </div>
                                <div class="pb-form__actions">
                                    <button type="submit" class="pb-submit">Отправить</button>
                                </div>
                            </form>
                        </details>
                    <?php endif; ?>
                </section>

                <section class="pb-sec" id="mc-access" aria-labelledby="mc-access-title">
                    <header class="pb-sec__head">
                        <span class="pb-sec__num">03</span>
                        <h3 id="mc-access-title">Доступ</h3>
                        <span><?= $accessCount ?> <?= e(plural_ru($accessCount, ['человек', 'человека', 'человек'])) ?></span>
                    </header>

                    <p class="mc-lead">Врач видит карту и оставляет комментарии, но не меняет записи. Доступ можно отозвать в любой момент — временный закроется автоматически.</p>

                    <ul class="mc-people">
                        <?php foreach ($activeVets as $vet): ?>
                            <li class="mc-row mc-row--vet">
                                <span class="mc-row__avatar" aria-hidden="true"><?= e($initialOf($vet['name'])) ?></span>
                                <div class="mc-row__body">
                                    <strong class="mc-row__name"><?= e($vet['name']) ?></strong>
                                    <p class="mc-row__meta">
                                        <span class="mc-row__role">
                                            <?php if ($vet['access_type'] === 'temporary' && !empty($vet['expires_at'])): ?>
                                                Ветеринар · чтение до <?= e(date('d.m.Y', strtotime($vet['expires_at']))) ?>
                                            <?php else: ?>
                                                Ветеринар · только чтение
                                            <?php endif; ?>
                                        </span> ·
                                        <span class="mc-row__email"><?= e($vet['email']) ?></span>
                                    </p>
                                </div>
                                <?php if ($isManager): ?>
                                    <form method="POST" action="pet_actions.php" class="inline-form" onsubmit="return confirm('Отозвать доступ ветеринара?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="revoke_vet">
                                        <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                        <input type="hidden" name="vet_id" value="<?= (int)$vet['id_vet'] ?>">
                                        <button type="submit" class="mc-row__action">Отозвать</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>

                        <li class="mc-row mc-row--owner">
                            <span class="mc-row__avatar" aria-hidden="true"><?= e($initialOf($owner['name'])) ?></span>
                            <div class="mc-row__body">
                                <strong class="mc-row__name"><?= e($owner['name']) ?></strong>
                                <p class="mc-row__meta"><span class="mc-row__role">Владелец · полный доступ</span><?php if (!empty($owner['email'])): ?> · <span class="mc-row__email"><?= e($owner['email']) ?></span><?php endif; ?></p>
                            </div>
                        </li>

                        <?php foreach ($familyMembers as $member): ?>
                            <li class="mc-row mc-row--family">
                                <span class="mc-row__avatar" aria-hidden="true"><?= e($initialOf($member['name'])) ?></span>
                                <div class="mc-row__body">
                                    <strong class="mc-row__name"><?= e($member['name']) ?></strong>
                                    <p class="mc-row__meta"><span class="mc-row__role">Семья · полный доступ</span> · <span class="mc-row__email"><?= e($member['email']) ?></span></p>
                                </div>
                                <?php if ($isManager): ?>
                                    <form method="POST" action="pet_actions.php" class="inline-form" onsubmit="return confirm('Удалить семейный доступ?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove_family">
                                        <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                        <input type="hidden" name="family_user_id" value="<?= (int)$member['id_user'] ?>">
                                        <button type="submit" class="mc-row__action">Удалить</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if ($revokedVets): ?>
                        <details class="mc-revoked">
                            <summary>Отозванные доступы <span><?= count($revokedVets) ?></span></summary>
                            <ul class="mc-people">
                                <?php foreach ($revokedVets as $vet): ?>
                                    <li class="mc-row mc-row--revoked">
                                        <span class="mc-row__avatar" aria-hidden="true"><?= e($initialOf($vet['name'])) ?></span>
                                        <div class="mc-row__body">
                                            <strong class="mc-row__name"><?= e($vet['name']) ?></strong>
                                            <p class="mc-row__meta">Доступ отозван<?= !empty($vet['revoked_at']) ? ' ' . e(date('d.m.Y', strtotime($vet['revoked_at']))) : '' ?> · <span class="mc-row__email"><?= e($vet['email']) ?></span></p>
                                        </div>
                                        <?php if ($isManager): ?>
                                            <form method="POST" action="pet_actions.php" class="inline-form" onsubmit="return confirm('Вернуть доступ ветеринара?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="grant_vet">
                                                <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                                <input type="hidden" name="vet_id" value="<?= (int)$vet['id_vet'] ?>">
                                                <input type="hidden" name="access_type" value="permanent">
                                                <button type="submit" class="mc-row__action">Вернуть</button>
                                            </form>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>

                    <?php if ($isManager): ?>
                        <div class="mc-adds">
                            <details class="pb-add">
                                <summary>+ Добавить ветеринара</summary>
                                <form method="POST" action="pet_actions.php" class="pb-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="grant_vet">
                                    <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                    <div class="pb-field">
                                        <label for="vet-id">Ветеринар</label>
                                        <select id="vet-id" name="vet_id" required>
                                            <option value="">Выберите врача</option>
                                            <?php foreach ($availableVets as $vet): ?>
                                                <option value="<?= (int)$vet['id_user'] ?>"><?= e($vet['name']) ?> (<?= e($vet['email']) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="pb-field">
                                        <label for="vet-access-type">Тип доступа</label>
                                        <select id="vet-access-type" name="access_type" required data-vet-access>
                                            <option value="permanent">Постоянный</option>
                                            <option value="temporary">Временный</option>
                                        </select>
                                    </div>
                                    <div class="pb-field" id="vet-expires-group" hidden>
                                        <label for="vet-expires">Доступ действует до</label>
                                        <input id="vet-expires" type="datetime-local" name="expires_at">
                                    </div>
                                    <div class="pb-form__actions">
                                        <button type="submit" class="pb-submit">Выдать доступ</button>
                                    </div>
                                </form>
                            </details>

                            <details class="pb-add">
                                <summary>+ Пригласить в семью</summary>
                                <form method="POST" action="pet_actions.php" class="pb-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="invite_family">
                                    <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                    <div class="pb-field">
                                        <label for="family-email">Email родственника или зооняни</label>
                                        <input id="family-email" type="email" name="family_email" required placeholder="family@example.com">
                                    </div>
                                    <div class="pb-form__actions">
                                        <button type="submit" class="pb-submit">Пригласить</button>
                                    </div>
                                </form>
                            </details>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </section>

        <!-- СТАТИСТИКА -->
        <section id="panel-stats" data-panel="stats" role="tabpanel" aria-labelledby="tab-stats" tabindex="0" <?= $tab === 'stats' ? '' : 'hidden' ?>>
            <div class="pb-sheet">
                <header class="pb-sheet__head">
                    <div>
                        <p class="pb-eyebrow">Статистика</p>
                        <h2>Вес и динамика</h2>
                    </div>
                    <p class="pb-sheet__meta">
                        <?= count($weightLogs) ?> <?= e(plural_ru(count($weightLogs), ['взвешивание', 'взвешивания', 'взвешиваний'])) ?>
                        <?php if ($weightLogs): ?> · последнее <?= e(date('d.m.Y', strtotime($weightLogs[0]['measured_at']))) ?><?php endif; ?>
                    </p>
                </header>

                <dl class="pb-metrics">
                    <div>
                        <dt>Сейчас</dt>
                        <dd><?= $weightStats['current'] !== null ? e(number_format($weightStats['current'], 2, ',', ' ')) . ' <em>кг</em>' : '—' ?></dd>
                    </div>
                    <div>
                        <dt>Минимум</dt>
                        <dd><?= $weightStats['min'] !== null ? e(number_format($weightStats['min'], 2, ',', ' ')) . ' <em>кг</em>' : '—' ?></dd>
                    </div>
                    <div>
                        <dt>Максимум</dt>
                        <dd><?= $weightStats['max'] !== null ? e(number_format($weightStats['max'], 2, ',', ' ')) . ' <em>кг</em>' : '—' ?></dd>
                    </div>
                    <div class="pb-metrics__delta">
                        <dt>Изменение</dt>
                        <dd class="<?= $weightStats['delta'] !== null && $weightStats['delta'] < 0 ? 'text-negative' : '' ?>">
                            <?= $weightStats['delta'] !== null ? ($weightStats['delta'] > 0 ? '+' : '') . e(number_format($weightStats['delta'], 2, ',', ' ')) . ' <em>кг</em>' : '—' ?>
                        </dd>
                    </div>
                </dl>

                <div class="pb-chart-block" data-chart-block>
                    <div class="pb-chart-head">
                        <h3>Динамика веса</h3>
                        <div class="pb-periods" role="group" aria-label="Период графика">
                            <button type="button" class="pb-period is-active" data-days="30" aria-pressed="true">30 дней</button>
                            <button type="button" class="pb-period" data-days="90" aria-pressed="false">90 дней</button>
                            <button type="button" class="pb-period" data-days="365" aria-pressed="false">Год</button>
                            <button type="button" class="pb-period" data-days="0" aria-pressed="false">Всё время</button>
                        </div>
                    </div>
                    <?php if ($chartData): ?>
                        <canvas id="weightChart" width="800" height="320" role="img" aria-label="График динамики веса">График динамики веса</canvas>
                        <p class="small-muted" id="chartEmpty" style="display:none;">За выбранный период данных недостаточно.</p>
                    <?php else: ?>
                        <p class="pb-empty">Добавьте первое взвешивание, чтобы построить график.</p>
                    <?php endif; ?>
                </div>

                <div class="pb-cols" style="margin-top: 30px;">
                    <div>
                        <h3>История взвешиваний</h3>
                        <?php if ($weightLogs): ?>
                            <table class="pb-table" aria-label="История взвешиваний">
                                <thead>
                                    <tr><th scope="col">Дата</th><th scope="col">Вес</th><?php if ($canWrite): ?><th scope="col" aria-label="Действия"></th><?php endif; ?></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($weightLogs as $log): ?>
                                    <tr>
                                        <td><?= e(format_datetime($log['measured_at'])) ?></td>
                                        <td class="num"><?= e(number_format((float)$log['weight'], 2, ',', ' ')) ?> кг</td>
                                        <?php if ($canWrite): ?>
                                            <td>
                                                <form method="POST" action="pet_actions.php" class="inline-form" onsubmit="return confirm('Удалить взвешивание?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_weight">
                                                    <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                                    <input type="hidden" name="weight_id" value="<?= (int)$log['id_weight'] ?>">
                                                    <button type="submit" class="pb-link">Удалить</button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="pb-empty">История взвешиваний пуста.</p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <?php if ($canWrite): ?>
                            <h3>Добавить взвешивание</h3>
                            <form method="POST" action="pet_actions.php" class="pb-form pb-form--stack">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add_weight">
                                <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                <div class="pb-field">
                                    <label for="weight-value">Вес, кг</label>
                                    <input id="weight-value" type="number" step="0.01" min="0.01" max="150" name="weight" required placeholder="12.5">
                                </div>
                                <div class="pb-field">
                                    <label for="weight-date">Дата и время</label>
                                    <input id="weight-date" type="datetime-local" name="measured_at" required value="<?= e(date('Y-m-d\TH:i')) ?>">
                                </div>
                                <div class="pb-form__actions">
                                    <button type="submit" class="pb-submit">Добавить</button>
                                </div>
                            </form>
                            <p class="pb-hint">Взвешивайте в одно и то же время — так график показывает реальную динамику, а не колебания после еды.</p>
                        <?php else: ?>
                            <h3>Взвешивания</h3>
                            <p class="pb-hint">Добавлять взвешивания может владелец или член семьи.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($chartData): ?>
                <script>
                    (function () {
                        const data = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        const canvas = document.getElementById('weightChart');
                        const emptyMessage = document.getElementById('chartEmpty');
                        if (!canvas) return;
                        const ctx = canvas.getContext('2d');
                        const buttons = Array.prototype.slice.call(document.querySelectorAll('.pb-period'));

                        function activeDays() {
                            const active = document.querySelector('.pb-period.is-active');
                            return active ? parseInt(active.dataset.days, 10) : 30;
                        }

                        function draw(days) {
                            if (!canvas.clientWidth) return;
                            const now = new Date();
                            const filtered = data.filter(function (point) {
                                if (!days) return true;
                                const d = new Date(point.date + 'T00:00:00');
                                return (now - d) / 86400000 <= days;
                            });

                            const dpr = window.devicePixelRatio || 1;
                            const cssWidth = canvas.clientWidth || 800;
                            const cssHeight = 320;
                            canvas.width = cssWidth * dpr;
                            canvas.height = cssHeight * dpr;
                            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                            ctx.clearRect(0, 0, cssWidth, cssHeight);

                            if (filtered.length < 2) {
                                if (emptyMessage) emptyMessage.style.display = 'block';
                                return;
                            }
                            if (emptyMessage) emptyMessage.style.display = 'none';

                            const padding = { top: 20, right: 20, bottom: 40, left: 55 };
                            const width = cssWidth - padding.left - padding.right;
                            const height = cssHeight - padding.top - padding.bottom;
                            const values = filtered.map(function (p) { return p.weight; });
                            let min = Math.min.apply(null, values);
                            let max = Math.max.apply(null, values);
                            if (min === max) { min -= 1; max += 1; }
                            const range = max - min;
                            min -= range * 0.1;
                            max += range * 0.1;

                            ctx.strokeStyle = '#E6D8BA';
                            ctx.lineWidth = 1;
                            ctx.font = '12px "Golos Text", sans-serif';
                            ctx.fillStyle = '#5C6C7B';
                            for (let i = 0; i <= 4; i++) {
                                const y = padding.top + (height / 4) * i;
                                ctx.beginPath();
                                ctx.moveTo(padding.left, y);
                                ctx.lineTo(padding.left + width, y);
                                ctx.stroke();
                                const value = max - ((max - min) / 4) * i;
                                const valueLabel = value.toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
                                ctx.fillText(valueLabel, 8, y + 4);
                            }

                            const xStep = filtered.length > 1 ? width / (filtered.length - 1) : width;
                            const points = filtered.map(function (p, i) {
                                return {
                                    x: padding.left + xStep * i,
                                    y: padding.top + height - ((p.weight - min) / (max - min)) * height
                                };
                            });

                            ctx.beginPath();
                            ctx.strokeStyle = '#1890F0';
                            ctx.lineWidth = 2.5;
                            points.forEach(function (point, i) {
                                if (i === 0) ctx.moveTo(point.x, point.y);
                                else ctx.lineTo(point.x, point.y);
                            });
                            ctx.stroke();

                            ctx.fillStyle = '#FFC000';
                            points.forEach(function (point) {
                                ctx.beginPath();
                                ctx.arc(point.x, point.y, 4, 0, Math.PI * 2);
                                ctx.fill();
                            });

                            ctx.fillStyle = '#5C6C7B';
                            const labelStep = Math.max(1, Math.ceil(filtered.length / 6));
                            const labelIndexes = [];
                            for (let i = 0; i < filtered.length; i += labelStep) {
                                labelIndexes.push(i);
                            }
                            if (labelIndexes[labelIndexes.length - 1] !== filtered.length - 1) {
                                labelIndexes.push(filtered.length - 1);
                            }

                            const labels = labelIndexes.map(function (i) {
                                const text = filtered[i].label;
                                const labelWidth = ctx.measureText(text).width;
                                const x = padding.left + xStep * i;
                                const left = Math.min(Math.max(0, x - labelWidth / 2), cssWidth - labelWidth - 4);
                                return { text: text, left: left, right: left + labelWidth };
                            });

                            const visibleLabels = [];
                            labels.forEach(function (item, index) {
                                const isLast = index === labels.length - 1;
                                if (!isLast) {
                                    const previous = visibleLabels[visibleLabels.length - 1];
                                    if (previous && item.left - previous.right < 10) return;
                                    visibleLabels.push(item);
                                    return;
                                }
                                while (visibleLabels.length > 1 && item.left - visibleLabels[visibleLabels.length - 1].right < 10) {
                                    visibleLabels.pop();
                                }
                                const previous = visibleLabels[visibleLabels.length - 1];
                                if (previous && item.left - previous.right < 10) return;
                                visibleLabels.push(item);
                            });

                            visibleLabels.forEach(function (item) {
                                ctx.fillText(item.text, item.left, cssHeight - 12);
                            });
                        }

                        buttons.forEach(function (button) {
                            button.addEventListener('click', function () {
                                buttons.forEach(function (b) {
                                    b.classList.toggle('is-active', b === button);
                                    b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
                                });
                                draw(parseInt(button.dataset.days, 10));
                            });
                        });

                        document.addEventListener('pet:tab', function (event) {
                            if (event.detail && event.detail.name === 'stats') {
                                draw(activeDays());
                            }
                        });

                        if (canvas.offsetParent !== null) {
                            draw(activeDays());
                        }

                        window.addEventListener('resize', function () {
                            if (canvas.offsetParent !== null) {
                                draw(activeDays());
                            }
                        });
                    })();
                </script>
            <?php endif; ?>
        </section>

    </div><!-- /.pb-swipe -->
</div>

<script src="/trekepet/assets/js/pet.js?v=<?= (int)@filemtime(__DIR__ . '/../../assets/js/pet.js') ?>"></script>

<?php require_once '../../includes/footer.php'; ?>
