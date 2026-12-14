<?php
// modules/pets/dashboard.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

require_login();
$user = current_user();

if ($user['role'] === 'Admin') {
    redirect('/trekepet/modules/admin/index.php');
}

$pets = get_accessible_pets($pdo, (int)$user['id_user'], $user['role']);
$petIds = array_map(static fn(array $pet): int => (int)$pet['id_pet'], $pets);
$isVet = $user['role'] === 'Vet';

$eventsWeek = 0;
if ($petIds) {
    $placeholders = implode(',', array_fill(0, count($petIds), '?'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Events WHERE id_pet IN ($placeholders) AND event_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $stmt->execute($petIds);
    $eventsWeek = (int)$stmt->fetchColumn();
}

$upcoming = get_upcoming_reminders($pdo, (int)$user['id_user'], $user['role'], 30);

$pageTitle = $isVet ? 'Кабинет врача — ТрекеPet' : 'Мои питомцы — ТрекеPet';
$needCalendar = true;
$robots = 'noindex,nofollow';
require_once '../../includes/header.php';
?>

<div class="dashboard-wrapper">
    <div class="dashboard-header-custom">
        <div>
            <p class="dashboard-kicker"><?= $isVet ? 'Кабинет врача' : 'Личный кабинет' ?></p>
            <h2><?= $isVet ? 'Доступные ' : 'Мои ' ?><span class="dashboard-mark">питомцы</span></h2>
            <p class="small-muted">
                <?= $isVet ? 'Питомцы, к медкартам которых владельцы выдали вам активный доступ.' : 'Профили, дневник, медкарта и статистика в одном месте.' ?>
            </p>
        </div>
        <?php if (!$isVet): ?>
            <a href="add_pet.php" class="btn-add-custom">+ Добавить питомца</a>
        <?php endif; ?>
    </div>

    <div class="dashboard-stats">
        <div class="stat-card">
            <span class="stat-dot" aria-hidden="true"></span>
            <div class="stat-copy">
                <strong><?= count($pets) ?></strong>
                <span class="stat-label"><?= $isVet ? 'Доступных питомцев' : 'Питомцев' ?></span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-dot" aria-hidden="true"></span>
            <div class="stat-copy">
                <strong><?= $eventsWeek ?></strong>
                <span class="stat-label">Событий за 7 дней</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-dot" aria-hidden="true"></span>
            <div class="stat-copy">
                <strong><?= count($upcoming) ?></strong>
                <span class="stat-label">Напоминаний на 30 дней</span>
            </div>
        </div>
    </div>

    <?php if ($pets): ?>
        <div class="pets-grid-custom">
            <?php foreach ($pets as $pet): ?>
                <?php $canManage = (int)$pet['id_owner'] === (int)$user['id_user']; ?>
                <div class="pet-card-custom">
                    <div class="pet-card-photo">
                        <div class="pet-card-photo-fallback" aria-hidden="true">
                            <span><?= e(mb_substr($pet['name'], 0, 1)) ?></span>
                        </div>
                        <?php if (!empty($pet['avatar_url'])): ?>
                            <img src="<?= e($pet['avatar_url']) ?>" alt="Фото питомца <?= e($pet['name']) ?>" class="pet-card-photo-img" loading="lazy" onerror="this.style.display='none';">
                        <?php endif; ?>
                        <span class="pet-photo-badge"><?= e($pet['species']) ?></span>
                    </div>

                    <div class="pet-card-body">
                        <div class="pet-card-heading">
                            <h3><?= e($pet['name']) ?></h3>
                            <p><?= e($pet['species']) ?><?= !empty($pet['breed']) ? ', ' . e($pet['breed']) : '' ?></p>
                        </div>

                        <div class="pet-chips">
                            <?php if (!empty($pet['birth_date'])): ?>
                                <span>Возраст: <?= e(pet_age($pet['birth_date'])) ?: '—' ?></span>
                            <?php endif; ?>
                            <span>Вес: <?= $pet['weight'] !== null ? e($pet['weight']) . ' кг' : '—' ?></span>
                            <span>Стерилизация: <?= $pet['is_sterilized'] === null ? 'неизвестно' : ((int)$pet['is_sterilized'] === 1 ? 'да' : 'нет') ?></span>
                        </div>

                        <?php if (!empty($pet['vet_name'])): ?>
                            <p class="pet-vet-note"><strong>Врач:</strong> <?= e($pet['vet_name']) ?></p>
                        <?php endif; ?>

                        <div class="pet-actions">
                            <a href="view_pet.php?id=<?= (int)$pet['id_pet'] ?>&tab=diary" class="btn-view-custom">Дневник <span aria-hidden="true">&rarr;</span></a>
                            <a href="view_pet.php?id=<?= (int)$pet['id_pet'] ?>&tab=medcard" class="btn-medcard-custom">Медкарта</a>
                        </div>

                        <div class="pet-card-links">
                            <a href="view_pet.php?id=<?= (int)$pet['id_pet'] ?>&tab=stats">Статистика</a>
                            <?php if ($canManage): ?>
                                <a href="edit_pet.php?id=<?= (int)$pet['id_pet'] ?>">Редактировать</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <?php if ($isVet): ?>
                <h3>Пока нет доступных питомцев</h3>
                <p>Когда владелец выдаст вам доступ к медкарте, питомец появится в этом списке.</p>
            <?php else: ?>
                <h3>Пора создать первый профиль</h3>
                <p>Добавьте питомца, чтобы вести дневник, медкарту, напоминания и график веса.</p>
                <a href="add_pet.php" class="btn-primary-custom">Добавить питомца</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="dashboard-reminders">
        <div class="section-heading-row">
            <h2 class="section-subtitle">Ближайшие напоминания</h2>
            <a href="/trekepet/modules/pets/dashboard.php" class="text-link">Обновить</a>
        </div>
        <?php if ($upcoming): ?>
            <div class="reminder-list">
                <?php foreach (array_slice($upcoming, 0, 10) as $reminder): ?>
                    <div class="reminder-item <?= $reminder['is_overdue'] ? 'is-overdue' : '' ?>">
                        <div class="rem-main">
                            <div class="rem-title"><?= e($reminder['title']) ?> <span class="badge"><?= e($reminder['pet_name']) ?></span></div>
                            <div class="rem-meta"><?= e(format_datetime($reminder['next_date']->format('Y-m-d H:i:s'))) ?></div>
                        </div>
                        <div class="reminder-status <?= $reminder['is_overdue'] ? 'is-overdue' : '' ?>">
                            <?= e(reminder_status_label($reminder['next_date'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state compact"><p>Ближайших напоминаний нет. Добавьте их в календаре питомца.</p></div>
        <?php endif; ?>
    </section>

    <div class="calendar-header-custom">
        <h2 class="section-subtitle">Общий календарь</h2>
    </div>
    <div class="calendar-container">
        <div id="dashboard-calendar"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('dashboard-calendar');
        if (!calendarEl) return;
        if (typeof FullCalendar === 'undefined') {
            calendarEl.innerHTML = '<div class="empty-state"><p>Календарь недоступен: не удалось загрузить библиотеку. Проверьте подключение к интернету.</p></div>';
            return;
        }
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'ru',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,listWeek'
            },
            buttonText: { today: 'Сегодня', month: 'Месяц', week: 'Неделя', list: 'Список' },
            displayEventTime: false,
            eventDisplay: 'block',
            events: '/trekepet/api/get_calendar_data.php',
            eventClick: function (info) {
                alert(info.event.title + '\n' + info.event.start.toLocaleString('ru-RU'));
            }
        });
        calendar.render();
    });
</script>

<?php require_once '../../includes/footer.php'; ?>
