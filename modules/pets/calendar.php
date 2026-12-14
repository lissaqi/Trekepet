<?php
// modules/pets/calendar.php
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
$canWrite = can_access_pet($pdo, $petId, (int)$user['id_user'], $user['role'], true);

$stmt = $pdo->prepare('SELECT * FROM Pets WHERE id_pet = ? LIMIT 1');
$stmt->execute([$petId]);
$pet = $stmt->fetch();
if (!$pet) {
    abort_403('Питомец не найден.');
}

$remindersStmt = $pdo->prepare('SELECT * FROM Reminders WHERE id_pet = ? ORDER BY is_active DESC, remind_date ASC');
$remindersStmt->execute([$petId]);
$reminders = $remindersStmt->fetchAll();
$now = new DateTimeImmutable('now');

$editReminder = null;
if (!empty($_GET['edit_reminder']) && $canWrite) {
    $editId = (int)$_GET['edit_reminder'];
    foreach ($reminders as $reminder) {
        if ((int)$reminder['id_reminder'] === $editId) {
            $editReminder = $reminder;
            break;
        }
    }
}

$pageTitle = 'Календарь: ' . $pet['name'] . ' — ТрекеPet';
$needCalendar = true;
$robots = 'noindex,nofollow';
require_once '../../includes/header.php';
?>

<div class="dashboard-header">
    <h2 class="page-title">Календарь: <?= e($pet['name']) ?></h2>
    <div class="header-actions">
        <a href="/trekepet/modules/pets/view_pet.php?id=<?= $petId ?>" class="btn-secondary-custom small-btn">К питомцу</a>
        <a href="/trekepet/modules/pets/dashboard.php" class="text-link">&larr; Назад</a>
    </div>
</div>

<div class="diary-layout">
    <div>
        <?php if ($canWrite): ?>
            <div class="event-form-container">
                <h3><?= $editReminder ? 'Редактировать напоминание' : 'Добавить напоминание' ?></h3>
                <form method="POST" action="reminder_actions.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editReminder ? 'update' : 'add' ?>">
                    <input type="hidden" name="pet_id" value="<?= $petId ?>">
                    <?php if ($editReminder): ?>
                        <input type="hidden" name="reminder_id" value="<?= (int)$editReminder['id_reminder'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="reminder-title">Текст напоминания</label>
                        <input id="reminder-title" type="text" name="title" required maxlength="100" placeholder="Например: Ревакцинация" value="<?= e($editReminder['title'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="reminder-date">Дата и время</label>
                        <input id="reminder-date" type="datetime-local" name="remind_date" required value="<?= e($editReminder ? date('Y-m-d\TH:i', strtotime($editReminder['remind_date'])) : date('Y-m-d\TH:i')) ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="repeat-interval">Повторять каждые</label>
                            <input id="repeat-interval" type="number" min="1" max="365" name="repeat_interval" placeholder="Без повторения" value="<?= e($editReminder['repeat_interval'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="repeat-unit">Период</label>
                            <select id="repeat-unit" name="repeat_unit">
                                <option value="">Не повторять</option>
                                <option value="day" <?= (($editReminder['repeat_unit'] ?? '') === 'day') ? 'selected' : '' ?>>Дней</option>
                                <option value="week" <?= (($editReminder['repeat_unit'] ?? '') === 'week') ? 'selected' : '' ?>>Недель</option>
                                <option value="month" <?= (($editReminder['repeat_unit'] ?? '') === 'month') ? 'selected' : '' ?>>Месяцев</option>
                                <option value="year" <?= (($editReminder['repeat_unit'] ?? '') === 'year') ? 'selected' : '' ?>>Лет</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="repeat-until">Повторять до (необязательно)</label>
                        <input id="repeat-until" type="date" name="repeat_until" value="<?= e($editReminder['repeat_until'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn-submit"><?= $editReminder ? 'Сохранить' : 'Добавить' ?></button>
                    <?php if ($editReminder): ?>
                        <div class="form-cancel"><a href="?id=<?= $petId ?>">Отмена</a></div>
                    <?php endif; ?>
                </form>
            </div>
        <?php else: ?>
            <div class="message info">Вы просматриваете календарь в режиме чтения.</div>
        <?php endif; ?>

        <h3 class="section-subtitle">Напоминания</h3>
        <?php if ($reminders): ?>
            <div class="reminder-list">
                <?php foreach ($reminders as $reminder): ?>
                    <?php $next = reminder_next_date($reminder, $now); ?>
                    <div class="reminder-item <?= (int)$reminder['is_active'] === 1 ? '' : 'is-inactive' ?>">
                        <div>
                            <div class="rem-title">🔔 <?= e($reminder['title']) ?></div>
                            <div class="rem-meta">
                                <?php if ((int)$reminder['is_active'] !== 1): ?>
                                    Отключено
                                <?php elseif ($next): ?>
                                    <?= e(format_datetime($next->format('Y-m-d H:i:s'))) ?> — <?= e(reminder_status_label($next, $now)) ?>
                                <?php else: ?>
                                    Повторение завершено
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($reminder['repeat_interval']) && !empty($reminder['repeat_unit'])): ?>
                                <div class="small-muted">
                                    Повтор: каждые <?= (int)$reminder['repeat_interval'] ?> <?= e(['day' => 'дн.', 'week' => 'нед.', 'month' => 'мес.', 'year' => 'г.'][$reminder['repeat_unit']] ?? '') ?>
                                    <?= !empty($reminder['repeat_until']) ? ', до ' . e(date('d.m.Y', strtotime($reminder['repeat_until']))) : '' ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if ($canWrite): ?>
                            <div class="reminder-actions">
                                <a href="?id=<?= $petId ?>&edit_reminder=<?= (int)$reminder['id_reminder'] ?>" class="text-link">Изменить</a>
                                <form method="POST" action="reminder_actions.php" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                    <input type="hidden" name="reminder_id" value="<?= (int)$reminder['id_reminder'] ?>">
                                    <button type="submit" class="link-button"><?= (int)$reminder['is_active'] === 1 ? 'Отключить' : 'Включить' ?></button>
                                </form>
                                <form method="POST" action="reminder_actions.php" class="inline-form" onsubmit="return confirm('Удалить напоминание?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="pet_id" value="<?= $petId ?>">
                                    <input type="hidden" name="reminder_id" value="<?= (int)$reminder['id_reminder'] ?>">
                                    <button type="submit" class="link-danger">Удалить</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><p>Напоминаний пока нет.</p></div>
        <?php endif; ?>
    </div>

    <div>
        <div class="calendar-container">
            <div id="calendar"></div>
        </div>
        <p class="small-muted">Календарь показывает события дневника и ближайшие напоминания. Повторяющиеся напоминания отображаются ближайшей датой.</p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const calendarEl = document.getElementById('calendar');
        if (!calendarEl) return;
        if (typeof FullCalendar === 'undefined') {
            calendarEl.innerHTML = '<div class="empty-state"><p>Календарь недоступен: не удалось загрузить библиотеку. Проверьте подключение к интернету и обновите страницу.</p></div>';
            return;
        }
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'ru',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,listWeek'
            },
            buttonText: { today: 'Сегодня', month: 'Месяц', week: 'Неделя', list: 'Список' },
            displayEventTime: false,
            eventDisplay: 'block',
            events: '/trekepet/api/get_calendar_data.php?pet_id=<?= $petId ?>',
            eventClick: function (info) {
                alert(info.event.title + '\n' + info.event.start.toLocaleString('ru-RU'));
            }
        });
        calendar.render();
    });
</script>

<?php require_once '../../includes/footer.php'; ?>
