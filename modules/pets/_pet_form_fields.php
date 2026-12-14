<?php
// modules/pets/_pet_form_fields.php
// Общие поля формы создания/редактирования питомца.
$pet = $pet ?? [];
$vets = $vets ?? [];
$showVetSelect = $showVetSelect ?? false;
$sterilizedValue = $pet['is_sterilized'] ?? null;
$sterilizedValue = $sterilizedValue === null ? '' : (string)(int)$sterilizedValue;
?>

<div class="form-group">
    <label for="pet-name">Кличка *</label>
    <input id="pet-name" type="text" name="name" required maxlength="50" placeholder="Например: Рекс" value="<?= e($pet['name'] ?? '') ?>">
</div>

<div class="form-group">
    <label for="pet-species">Вид *</label>
    <select id="pet-species" name="species" required>
        <option value="" disabled <?= empty($pet['species']) ? 'selected' : '' ?>>Выберите вид</option>
        <?php foreach (species_list() as $species): ?>
            <option value="<?= e($species) ?>" <?= (($pet['species'] ?? '') === $species) ? 'selected' : '' ?>><?= e($species) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="form-group">
    <label for="pet-breed">Порода</label>
    <input id="pet-breed" type="text" name="breed" maxlength="50" placeholder="Например: Корги" value="<?= e($pet['breed'] ?? '') ?>">
</div>

<div class="form-group">
    <label for="pet-birth-date">Дата рождения</label>
    <input id="pet-birth-date" type="date" name="birth_date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($pet['birth_date'] ?? '') ?>">
    <small class="form-hint">Необязательно. Не может быть в будущем.</small>
</div>

<div class="form-group">
    <label for="pet-weight">Текущий вес (кг)</label>
    <input id="pet-weight" type="number" step="0.01" min="0.01" max="150" name="weight" placeholder="Например: 12.5" value="<?= e($pet['weight'] ?? '') ?>">
    <small class="form-hint">Необязательно. Допустимо от 0,01 до 150 кг.</small>
</div>

<div class="form-group">
    <label for="pet-sterilized">Стерилизация</label>
    <select id="pet-sterilized" name="is_sterilized">
        <option value="" <?= $sterilizedValue === '' ? 'selected' : '' ?>>Неизвестно</option>
        <option value="1" <?= $sterilizedValue === '1' ? 'selected' : '' ?>>Да</option>
        <option value="0" <?= $sterilizedValue === '0' ? 'selected' : '' ?>>Нет</option>
    </select>
</div>

<div class="form-group">
    <label for="pet-avatar">Ссылка на фото (URL)</label>
    <input id="pet-avatar" type="url" name="avatar_url" maxlength="255" placeholder="https://example.com/dog.jpg" value="<?= e($pet['avatar_url'] ?? '') ?>">
    <small class="form-hint">Необязательно. Только ссылка http:// или https://.</small>
</div>

<?php if ($showVetSelect): ?>
    <div class="form-group vet-select-group">
        <label for="pet-vet">Прикрепить ветеринара</label>
        <select id="pet-vet" name="id_vet">
            <option value="">Без врача</option>
            <?php foreach ($vets as $vet): ?>
                <option value="<?= (int)$vet['id_user'] ?>"><?= e($vet['name']) ?> (<?= e($vet['email']) ?>)</option>
            <?php endforeach; ?>
        </select>
        <small class="form-hint">Врач получит доступ к медкарте питомца. Доступ можно отозвать на странице питомца.</small>
    </div>
<?php endif; ?>
