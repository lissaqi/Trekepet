<?php
// modules/pets/reminder_actions.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/trekepet/modules/pets/dashboard.php');
}

verify_csrf();

$action = (string)($_POST['action'] ?? '');
$petId = (int)($_POST['pet_id'] ?? 0);
if ($petId <= 0) {
    flash('error', 'Питомец не указан.');
    redirect('/trekepet/modules/pets/dashboard.php');
}

require_pet_access($pdo, $petId, true);
$baseUrl = '/trekepet/modules/pets/calendar.php?id=' . $petId;

$validDateTime = static function (string $value): bool {
    if ($value === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    return $dt instanceof DateTime && $dt->format('Y-m-d\TH:i') === $value;
};

try {
    if ($action === 'delete' || $action === 'toggle') {
        $reminderId = (int)($_POST['reminder_id'] ?? 0);
        $check = $pdo->prepare('SELECT * FROM Reminders WHERE id_reminder = ? AND id_pet = ?');
        $check->execute([$reminderId, $petId]);
        $reminder = $check->fetch();
        if (!$reminder) {
            flash('error', 'Напоминание не найдено.');
            redirect($baseUrl);
        }

        if ($action === 'delete') {
            $delete = $pdo->prepare('DELETE FROM Reminders WHERE id_reminder = ? AND id_pet = ?');
            $delete->execute([$reminderId, $petId]);
            flash('success', 'Напоминание удалено.');
        } else {
            $update = $pdo->prepare('UPDATE Reminders SET is_active = ? WHERE id_reminder = ? AND id_pet = ?');
            $update->execute([(int)$reminder['is_active'] === 1 ? 0 : 1, $reminderId, $petId]);
            flash('success', (int)$reminder['is_active'] === 1 ? 'Напоминание отключено.' : 'Напоминание включено.');
        }
        redirect($baseUrl);
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $remindDate = trim((string)($_POST['remind_date'] ?? ''));
    $repeatIntervalRaw = trim((string)($_POST['repeat_interval'] ?? ''));
    $repeatUnit = (string)($_POST['repeat_unit'] ?? '');
    $repeatUntil = trim((string)($_POST['repeat_until'] ?? ''));

    if ($title === '' || !$validDateTime($remindDate)) {
        flash('error', 'Заполните текст напоминания и корректные дату и время.');
        redirect($baseUrl);
    }

    if (!in_array($repeatUnit, ['day', 'week', 'month', 'year'], true)) {
        $repeatUnit = null;
    }
    $repeatInterval = null;
    if ($repeatUnit !== null && $repeatIntervalRaw !== '' && is_numeric($repeatIntervalRaw) && (int)$repeatIntervalRaw > 0) {
        $repeatInterval = min(365, (int)$repeatIntervalRaw);
    } else {
        $repeatUnit = null;
    }

    if ($repeatUntil !== '') {
        $untilDate = DateTime::createFromFormat('Y-m-d', $repeatUntil);
        if (!$untilDate || $untilDate->format('Y-m-d') !== $repeatUntil) {
            flash('error', 'Некорректная дата окончания повторений.');
            redirect($baseUrl);
        }
        if (substr($repeatUntil, 0, 10) < substr($remindDate, 0, 10)) {
            flash('error', 'Дата окончания повторений не может быть раньше первого напоминания.');
            redirect($baseUrl);
        }
    } else {
        $repeatUntil = null;
    }

    $remindDate = str_replace('T', ' ', $remindDate);

    if ($action === 'add') {
        $insert = $pdo->prepare('INSERT INTO Reminders (id_event, id_pet, title, remind_date, repeat_interval, repeat_unit, repeat_until, is_active) VALUES (NULL, ?, ?, ?, ?, ?, ?, 1)');
        $insert->execute([$petId, $title, $remindDate, $repeatInterval, $repeatUnit, $repeatUntil]);
        flash('success', 'Напоминание добавлено.');
        redirect($baseUrl);
    }

    if ($action === 'update') {
        $reminderId = (int)($_POST['reminder_id'] ?? 0);
        $check = $pdo->prepare('SELECT id_reminder FROM Reminders WHERE id_reminder = ? AND id_pet = ?');
        $check->execute([$reminderId, $petId]);
        if (!$check->fetchColumn()) {
            flash('error', 'Напоминание не найдено.');
            redirect($baseUrl);
        }
        $update = $pdo->prepare('UPDATE Reminders SET title = ?, remind_date = ?, repeat_interval = ?, repeat_unit = ?, repeat_until = ?, is_active = 1 WHERE id_reminder = ? AND id_pet = ?');
        $update->execute([$title, $remindDate, $repeatInterval, $repeatUnit, $repeatUntil, $reminderId, $petId]);
        flash('success', 'Напоминание обновлено.');
        redirect($baseUrl);
    }

    flash('error', 'Неизвестное действие.');
    redirect($baseUrl);
} catch (Throwable $e) {
    error_log('reminder_actions error: ' . $e->getMessage());
    flash('error', 'Не удалось сохранить напоминание. Попробуйте позже.');
    redirect($baseUrl);
}
