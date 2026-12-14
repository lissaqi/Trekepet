<?php
// modules/pets/edit_pet.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

require_login();
$user = current_user();

$petId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
if ($petId <= 0) {
    redirect('/trekepet/modules/pets/dashboard.php');
}
require_pet_manage($pdo, $petId);

$stmt = $pdo->prepare('SELECT * FROM Pets WHERE id_pet = ? LIMIT 1');
$stmt->execute([$petId]);
$pet = $stmt->fetch();
if (!$pet) {
    abort_403('Питомец не найден.');
}

$error = '';
$oldWeight = $pet['weight'] !== null && $pet['weight'] !== '' ? (float)$pet['weight'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $pet['name'] = trim((string)($_POST['name'] ?? ''));
    $pet['species'] = trim((string)($_POST['species'] ?? ''));
    $pet['breed'] = trim((string)($_POST['breed'] ?? ''));
    $pet['birth_date'] = trim((string)($_POST['birth_date'] ?? ''));
    $pet['weight'] = trim((string)($_POST['weight'] ?? ''));
    $pet['avatar_url'] = trim((string)($_POST['avatar_url'] ?? ''));
    $sterilizedRaw = $_POST['is_sterilized'] ?? '';
    $pet['is_sterilized'] = ($sterilizedRaw === '1') ? 1 : (($sterilizedRaw === '0') ? 0 : null);

    if ($pet['name'] === '' || $pet['species'] === '') {
        $error = "Поля «Кличка» и «Вид» обязательны для заполнения.";
    } elseif (!in_array($pet['species'], species_list(), true)) {
        $error = 'Выберите вид питомца из списка.';
    } elseif ($pet['birth_date'] !== '' && (!strtotime($pet['birth_date']) || $pet['birth_date'] > date('Y-m-d'))) {
        $error = 'Дата рождения указана некорректно.';
    } elseif ($pet['weight'] !== '' && (!is_numeric($pet['weight']) || (float)$pet['weight'] < PET_WEIGHT_MIN || (float)$pet['weight'] > PET_WEIGHT_MAX)) {
        $error = 'Вес должен быть числом от 0,01 до 150 кг.';
    } elseif (!is_valid_http_url($pet['avatar_url'])) {
        $error = 'Ссылка на фото должна начинаться с http:// или https://.';
    } else {
        $newWeight = $pet['weight'] !== '' ? (float)$pet['weight'] : null;

        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare('UPDATE Pets SET name = ?, species = ?, breed = ?, birth_date = ?, weight = ?, is_sterilized = ?, avatar_url = ? WHERE id_pet = ?');
            $update->execute([
                $pet['name'],
                $pet['species'],
                $pet['breed'] !== '' ? $pet['breed'] : null,
                $pet['birth_date'] !== '' ? $pet['birth_date'] : null,
                $newWeight,
                $pet['is_sterilized'],
                $pet['avatar_url'] !== '' ? $pet['avatar_url'] : null,
                $petId,
            ]);

            if ($newWeight !== null && $newWeight !== $oldWeight) {
                $weightStmt = $pdo->prepare('INSERT INTO Weight_Log (id_pet, weight, measured_at) VALUES (?, ?, NOW())');
                $weightStmt->execute([$petId, $newWeight]);
            }

            $pdo->commit();
            flash('success', 'Профиль питомца обновлён.');
            redirect('/trekepet/modules/pets/view_pet.php?id=' . $petId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('edit_pet error: ' . $e->getMessage());
            $error = 'Не удалось сохранить изменения. Попробуйте позже.';
        }
    }
}

$pageTitle = 'Редактирование питомца — ТрекеPet';
$robots = 'noindex,nofollow';
require_once '../../includes/header.php';
?>

<div class="auth-container pet-form-container">
    <h2>Редактирование: <?= e($pet['name']) ?></h2>

    <?php if ($error): ?>
        <div class="message error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <?= csrf_field() ?>
        <?php $showVetSelect = false; require __DIR__ . '/_pet_form_fields.php'; ?>
        <button type="submit" class="btn-submit">Сохранить изменения</button>
        <div class="form-cancel">
            <a href="/trekepet/modules/pets/view_pet.php?id=<?= $petId ?>">Отмена</a>
        </div>
    </form>

    <div class="danger-zone">
        <h3>Удаление питомца</h3>
        <p>Будут удалены все записи дневника, напоминания, история веса и доступы к питомцу. Действие необратимо.</p>
        <form method="POST" action="/trekepet/modules/pets/pet_actions.php" onsubmit="return confirm('Точно удалить питомца и все связанные данные?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_pet">
            <input type="hidden" name="pet_id" value="<?= $petId ?>">
            <button type="submit" class="btn-danger">Удалить питомца</button>
        </form>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
