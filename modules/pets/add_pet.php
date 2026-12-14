<?php
// modules/pets/add_pet.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';

require_role(['Owner']);
$user = current_user();

$error = '';
$pet = [
    'name' => '',
    'species' => '',
    'breed' => '',
    'birth_date' => '',
    'weight' => '',
    'is_sterilized' => null,
    'avatar_url' => '',
];

$vets = $pdo->query("SELECT id_user, name, email FROM Users WHERE role = 'Vet' AND is_blocked = 0 ORDER BY name")->fetchAll();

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
    $vetId = (int)($_POST['id_vet'] ?? 0);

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
        if ($vetId > 0) {
            $vetStmt = $pdo->prepare("SELECT id_user FROM Users WHERE id_user = ? AND role = 'Vet' AND is_blocked = 0");
            $vetStmt->execute([$vetId]);
            if (!$vetStmt->fetchColumn()) {
                $vetId = 0;
            }
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO Pets (id_owner, name, species, breed, birth_date, weight, is_sterilized, avatar_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                (int)$user['id_user'],
                $pet['name'],
                $pet['species'],
                $pet['breed'] !== '' ? $pet['breed'] : null,
                $pet['birth_date'] !== '' ? $pet['birth_date'] : null,
                $pet['weight'] !== '' ? (float)$pet['weight'] : null,
                $pet['is_sterilized'],
                $pet['avatar_url'] !== '' ? $pet['avatar_url'] : null,
            ]);

            $newPetId = (int)$pdo->lastInsertId();

            if ($pet['weight'] !== '') {
                $weightStmt = $pdo->prepare('INSERT INTO Weight_Log (id_pet, weight, measured_at) VALUES (?, ?, NOW())');
                $weightStmt->execute([$newPetId, (float)$pet['weight']]);
            }

            if ($vetId > 0) {
                $accessStmt = $pdo->prepare("INSERT INTO Vet_Access (id_vet, id_pet, access_type, is_active) VALUES (?, ?, 'permanent', 1)");
                $accessStmt->execute([$vetId, $newPetId]);
            }

            $pdo->commit();
            flash('success', 'Питомец успешно добавлен.');
            redirect('/trekepet/modules/pets/view_pet.php?id=' . $newPetId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('add_pet error: ' . $e->getMessage());
            $error = 'Не удалось сохранить питомца. Попробуйте позже.';
        }
    }
}

$pageTitle = 'Новый питомец — ТрекеPet';
$robots = 'noindex,nofollow';
require_once '../../includes/header.php';
?>

<div class="auth-container pet-form-container">
    <h2>Новый питомец</h2>

    <?php if ($error): ?>
        <div class="message error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <?= csrf_field() ?>
        <?php $showVetSelect = true; require __DIR__ . '/_pet_form_fields.php'; ?>
        <button type="submit" class="btn-submit">Сохранить профиль</button>
        <div class="form-cancel">
            <a href="/trekepet/modules/pets/dashboard.php">Отмена</a>
        </div>
    </form>
</div>

<?php require_once '../../includes/footer.php'; ?>
