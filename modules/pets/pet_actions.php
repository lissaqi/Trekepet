<?php
// modules/pets/pet_actions.php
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

$stmt = $pdo->prepare('SELECT * FROM Pets WHERE id_pet = ? LIMIT 1');
$stmt->execute([$petId]);
$pet = $stmt->fetch();
if (!$pet) {
    flash('error', 'Питомец не найден.');
    redirect('/trekepet/modules/pets/dashboard.php');
}

$isManager = can_manage_pet($pdo, $petId, (int)$user['id_user']);
$canWrite = can_access_pet($pdo, $petId, (int)$user['id_user'], $user['role'], true);
$baseUrl = '/trekepet/modules/pets/view_pet.php?id=' . $petId;

$validDateTime = static function (string $value): bool {
    if ($value === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    return $dt instanceof DateTime && $dt->format('Y-m-d\TH:i') === $value;
};

try {
    switch ($action) {
        case 'add_event':
        case 'update_event':
            if (!$canWrite) {
                abort_403('Добавлять записи в дневник может владелец или член семьи.');
            }
            $category = (string)($_POST['category'] ?? 'other');
            $categories = event_categories();
            if (!isset($categories[$category])) {
                $category = 'other';
            }
            $description = trim((string)($_POST['description'] ?? ''));
            $eventDate = trim((string)($_POST['event_date'] ?? ''));
            if ($description === '' || !$validDateTime($eventDate)) {
                flash('error', 'Заполните описание и корректные дату и время события.');
                redirect($baseUrl . '&tab=diary');
            }

            if ($action === 'add_event') {
                $insert = $pdo->prepare('INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by) VALUES (?, ?, ?, ?, ?, ?)');
                $insert->execute([$petId, category_event_type($category), $category, $description, $eventDate, (int)$user['id_user']]);
                flash('success', 'Запись добавлена в дневник.');
            } else {
                $eventId = (int)($_POST['event_id'] ?? 0);
                $check = $pdo->prepare('SELECT id_event FROM Events WHERE id_event = ? AND id_pet = ?');
                $check->execute([$eventId, $petId]);
                if (!$check->fetchColumn()) {
                    flash('error', 'Запись не найдена.');
                    redirect($baseUrl . '&tab=diary');
                }
                $update = $pdo->prepare('UPDATE Events SET event_type = ?, category = ?, description = ?, event_date = ? WHERE id_event = ? AND id_pet = ?');
                $update->execute([category_event_type($category), $category, $description, $eventDate, $eventId, $petId]);
                flash('success', 'Запись обновлена.');
            }
            redirect($baseUrl . '&tab=diary');

        case 'toggle_event_done':
            if (!$canWrite) {
                abort_403('Отмечать записи выполненными может владелец или член семьи.');
            }
            $eventId = (int)($_POST['event_id'] ?? 0);
            $doneStmt = $pdo->prepare('SELECT is_done FROM Events WHERE id_event = ? AND id_pet = ? LIMIT 1');
            $doneStmt->execute([$eventId, $petId]);
            $doneRow = $doneStmt->fetch();
            if (!$doneRow) {
                flash('error', 'Запись не найдена.');
                redirect($baseUrl . '&tab=diary');
            }
            $newDone = (int)$doneRow['is_done'] === 1 ? 0 : 1;
            $updateDone = $pdo->prepare('UPDATE Events SET is_done = ?, done_at = ? WHERE id_event = ? AND id_pet = ?');
            $updateDone->execute([$newDone, $newDone ? date('Y-m-d H:i:s') : null, $eventId, $petId]);
            flash('success', $newDone ? 'Запись отмечена выполненной.' : 'Отметка выполнения снята.');
            redirect($baseUrl . '&tab=diary');

        case 'delete_event':
            if (!$canWrite) {
                abort_403('Удалять записи может владелец или член семьи.');
            }
            $eventId = (int)($_POST['event_id'] ?? 0);
            $delete = $pdo->prepare('DELETE FROM Events WHERE id_event = ? AND id_pet = ?');
            $delete->execute([$eventId, $petId]);
            flash('success', 'Запись удалена.');
            redirect($baseUrl . '&tab=diary');

        case 'add_weight':
            if (!$canWrite) {
                abort_403('Добавлять взвешивания может владелец или член семьи.');
            }
            $weight = trim((string)($_POST['weight'] ?? ''));
            $measuredAt = trim((string)($_POST['measured_at'] ?? ''));
            if (!is_numeric($weight) || (float)$weight < PET_WEIGHT_MIN || (float)$weight > PET_WEIGHT_MAX || !$validDateTime($measuredAt)) {
                flash('error', 'Укажите вес от 0,01 до 150 кг и корректную дату измерения.');
                redirect($baseUrl . '&tab=stats');
            }

            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO Weight_Log (id_pet, weight, measured_at) VALUES (?, ?, ?)');
            $insert->execute([$petId, (float)$weight, str_replace('T', ' ', $measuredAt)]);
            $latest = $pdo->prepare('SELECT weight FROM Weight_Log WHERE id_pet = ? ORDER BY measured_at DESC, id_weight DESC LIMIT 1');
            $latest->execute([$petId]);
            $latestWeight = $latest->fetchColumn();
            if ($latestWeight !== false) {
                $update = $pdo->prepare('UPDATE Pets SET weight = ? WHERE id_pet = ?');
                $update->execute([(float)$latestWeight, $petId]);
            }
            $pdo->commit();

            flash('success', 'Взвешивание добавлено.');
            redirect($baseUrl . '&tab=stats');

        case 'delete_weight':
            if (!$canWrite) {
                abort_403('Удалять взвешивания может владелец или член семьи.');
            }
            $weightId = (int)($_POST['weight_id'] ?? 0);
            $pdo->beginTransaction();
            $delete = $pdo->prepare('DELETE FROM Weight_Log WHERE id_weight = ? AND id_pet = ?');
            $delete->execute([$weightId, $petId]);
            $latest = $pdo->prepare('SELECT weight FROM Weight_Log WHERE id_pet = ? ORDER BY measured_at DESC, id_weight DESC LIMIT 1');
            $latest->execute([$petId]);
            $latestWeight = $latest->fetchColumn();
            $update = $pdo->prepare('UPDATE Pets SET weight = ? WHERE id_pet = ?');
            $update->execute([$latestWeight === false ? null : (float)$latestWeight, $petId]);
            $pdo->commit();

            flash('success', 'Взвешивание удалено.');
            redirect($baseUrl . '&tab=stats');

        case 'invite_family':
            if (!$isManager) {
                abort_403('Приглашать членов семьи может только владелец питомца.');
            }
            $familyEmail = trim((string)($_POST['family_email'] ?? ''));
            if (!filter_var($familyEmail, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Введите корректный Email.');
                redirect($baseUrl . '&tab=medcard');
            }
            $familyStmt = $pdo->prepare('SELECT id_user FROM Users WHERE email = ? AND is_blocked = 0 LIMIT 1');
            $familyStmt->execute([$familyEmail]);
            $familyUser = $familyStmt->fetch();
            if (!$familyUser) {
                flash('error', 'Пользователь с таким Email не найден.');
                redirect($baseUrl . '&tab=medcard');
            }
            if ((int)$familyUser['id_user'] === (int)$pet['id_owner']) {
                flash('error', 'Этот пользователь уже является владельцем питомца.');
                redirect($baseUrl . '&tab=medcard');
            }
            $check = $pdo->prepare('SELECT 1 FROM Family_Access WHERE id_user = ? AND id_pet = ?');
            $check->execute([(int)$familyUser['id_user'], $petId]);
            if ($check->fetchColumn()) {
                flash('error', 'Этот пользователь уже имеет семейный доступ.');
                redirect($baseUrl . '&tab=medcard');
            }
            $insert = $pdo->prepare('INSERT INTO Family_Access (id_user, id_pet) VALUES (?, ?)');
            $insert->execute([(int)$familyUser['id_user'], $petId]);
            flash('success', 'Пользователь добавлен в семейный доступ.');
            redirect($baseUrl . '&tab=medcard');

        case 'remove_family':
            if (!$isManager) {
                abort_403('Удалять семейный доступ может только владелец питомца.');
            }
            $familyUserId = (int)($_POST['family_user_id'] ?? 0);
            $delete = $pdo->prepare('DELETE FROM Family_Access WHERE id_user = ? AND id_pet = ?');
            $delete->execute([$familyUserId, $petId]);
            flash('success', 'Семейный доступ удалён.');
            redirect($baseUrl . '&tab=medcard');

        case 'grant_vet':
            if (!$isManager) {
                abort_403('Выдавать доступ ветеринару может только владелец питомца.');
            }
            $vetId = (int)($_POST['vet_id'] ?? 0);
            $accessType = (string)($_POST['access_type'] ?? 'permanent');
            $expiresAt = trim((string)($_POST['expires_at'] ?? ''));
            if (!in_array($accessType, ['temporary', 'permanent'], true)) {
                $accessType = 'permanent';
            }
            if ($accessType === 'temporary') {
                if (!$validDateTime($expiresAt) || strtotime($expiresAt) <= time()) {
                    flash('error', 'Для временного доступа укажите будущую дату и время окончания.');
                    redirect($baseUrl . '&tab=medcard');
                }
                $expiresAt = str_replace('T', ' ', $expiresAt);
            } else {
                $expiresAt = null;
            }
            $vetStmt = $pdo->prepare("SELECT id_user FROM Users WHERE id_user = ? AND role = 'Vet' AND is_blocked = 0");
            $vetStmt->execute([$vetId]);
            if (!$vetStmt->fetchColumn()) {
                flash('error', 'Выберите зарегистрированного ветеринара.');
                redirect($baseUrl . '&tab=medcard');
            }
            $existing = $pdo->prepare('SELECT id_vet FROM Vet_Access WHERE id_vet = ? AND id_pet = ?');
            $existing->execute([$vetId, $petId]);
            if ($existing->fetchColumn()) {
                $update = $pdo->prepare('UPDATE Vet_Access SET access_type = ?, expires_at = ?, is_active = 1, revoked_at = NULL, granted_at = NOW() WHERE id_vet = ? AND id_pet = ?');
                $update->execute([$accessType, $expiresAt, $vetId, $petId]);
            } else {
                $insert = $pdo->prepare('INSERT INTO Vet_Access (id_vet, id_pet, access_type, expires_at, is_active) VALUES (?, ?, ?, ?, 1)');
                $insert->execute([$vetId, $petId, $accessType, $expiresAt]);
            }
            flash('success', 'Доступ ветеринару выдан.');
            redirect($baseUrl . '&tab=medcard');

        case 'revoke_vet':
            if (!$isManager) {
                abort_403('Отзывать доступ ветеринара может только владелец питомца.');
            }
            $vetId = (int)($_POST['vet_id'] ?? 0);
            $update = $pdo->prepare('UPDATE Vet_Access SET is_active = 0, revoked_at = NOW() WHERE id_vet = ? AND id_pet = ?');
            $update->execute([$vetId, $petId]);
            flash('success', 'Доступ ветеринара отозван.');
            redirect($baseUrl . '&tab=medcard');

        case 'add_comment':
            if ($user['role'] !== 'Vet' || !can_access_pet($pdo, $petId, (int)$user['id_user'], 'Vet', false)) {
                abort_403('Оставлять комментарии к медкарте может только ветеринар с активным доступом.');
            }
            $comment = trim((string)($_POST['comment'] ?? ''));
            $eventId = (int)($_POST['event_id'] ?? 0);
            if ($comment === '') {
                flash('error', 'Комментарий не может быть пустым.');
                redirect($baseUrl . '&tab=medcard');
            }
            if ($eventId > 0) {
                $eventCheck = $pdo->prepare('SELECT id_event FROM Events WHERE id_event = ? AND id_pet = ?');
                $eventCheck->execute([$eventId, $petId]);
                if (!$eventCheck->fetchColumn()) {
                    $eventId = 0;
                }
            }
            $insert = $pdo->prepare('INSERT INTO Vet_Comments (id_pet, id_event, id_vet, comment) VALUES (?, ?, ?, ?)');
            $insert->execute([$petId, $eventId ?: null, (int)$user['id_user'], $comment]);
            flash('success', 'Комментарий добавлен.');
            redirect($baseUrl . '&tab=medcard');

        case 'delete_comment':
            $commentId = (int)($_POST['comment_id'] ?? 0);
            $commentStmt = $pdo->prepare('SELECT * FROM Vet_Comments WHERE id_comment = ? AND id_pet = ?');
            $commentStmt->execute([$commentId, $petId]);
            $commentRow = $commentStmt->fetch();
            if (!$commentRow) {
                flash('error', 'Комментарий не найден.');
                redirect($baseUrl . '&tab=medcard');
            }
            if (!$isManager && (int)$commentRow['id_vet'] !== (int)$user['id_user']) {
                abort_403('Удалить комментарий может владелец питомца или его автор.');
            }
            $delete = $pdo->prepare('DELETE FROM Vet_Comments WHERE id_comment = ? AND id_pet = ?');
            $delete->execute([$commentId, $petId]);
            flash('success', 'Комментарий удалён.');
            redirect($baseUrl . '&tab=medcard');

        case 'delete_pet':
            if (!$isManager) {
                abort_403('Удалить питомца может только его владелец.');
            }
            $delete = $pdo->prepare('DELETE FROM Pets WHERE id_pet = ?');
            $delete->execute([$petId]);
            flash('success', 'Питомец и связанные данные удалены.');
            redirect('/trekepet/modules/pets/dashboard.php');

        default:
            flash('error', 'Неизвестное действие.');
            redirect($baseUrl);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('pet_actions error: ' . $e->getMessage());
    flash('error', 'Не удалось выполнить действие. Попробуйте позже.');
    redirect($baseUrl);
}
