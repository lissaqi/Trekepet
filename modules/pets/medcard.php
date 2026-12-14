<?php
// modules/pets/medcard.php
// Оставлен для совместимости со старыми ссылками: ведёт на вкладку «Медкарта».
require_once '../../config/db.php';
require_once '../../includes/auth.php';

require_login();
$petId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
if ($petId <= 0) {
    redirect('/trekepet/modules/pets/dashboard.php');
}
require_pet_access($pdo, $petId, false);
redirect('/trekepet/modules/pets/view_pet.php?id=' . $petId . '&tab=medcard');
