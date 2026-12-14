<?php
// modules/admin/users.php
$adminEmbedded = $adminEmbedded ?? false;
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

require_role(['Admin']);
$currentUser = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $targetId = (int)($_POST['user_id'] ?? 0);

    $targetStmt = $pdo->prepare('SELECT * FROM Users WHERE id_user = ? LIMIT 1');
    $targetStmt->execute([$targetId]);
    $target = $targetStmt->fetch();

    if (!$target) {
        flash('error', 'Пользователь не найден.');
        redirect('/trekepet/modules/admin/index.php?tab=users');
    }

    if ($action === 'block' || $action === 'unblock') {
        if ($targetId === (int)$currentUser['id_user']) {
            flash('error', 'Нельзя заблокировать самого себя.');
            redirect('/trekepet/modules/admin/index.php?tab=users');
        }

        if ($action === 'block' && $target['role'] === 'Admin') {
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'Admin' AND is_blocked = 0")->fetchColumn();
            if ($adminCount <= 1) {
                flash('error', 'Нельзя заблокировать последнего активного администратора.');
                redirect('/trekepet/modules/admin/index.php?tab=users');
            }
        }

        $stmt = $pdo->prepare('UPDATE Users SET is_blocked = ?, blocked_at = ? WHERE id_user = ?');
        $stmt->execute([$action === 'block' ? 1 : 0, $action === 'block' ? date('Y-m-d H:i:s') : null, $targetId]);
        flash('success', $action === 'block' ? 'Пользователь заблокирован.' : 'Пользователь разблокирован.');
        redirect('/trekepet/modules/admin/index.php?tab=users');
    }

    if ($action === 'change_role') {
        $newRole = (string)($_POST['role'] ?? '');
        if (!in_array($newRole, ['Owner', 'Vet', 'Admin'], true)) {
            flash('error', 'Некорректная роль.');
            redirect('/trekepet/modules/admin/index.php?tab=users');
        }
        if ($targetId === (int)$currentUser['id_user'] && $newRole !== 'Admin') {
            flash('error', 'Нельзя снять роль администратора с самого себя.');
            redirect('/trekepet/modules/admin/index.php?tab=users');
        }
        if ($target['role'] === 'Admin' && $newRole !== 'Admin') {
            $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM Users WHERE role = 'Admin' AND is_blocked = 0")->fetchColumn();
            if ($adminCount <= 1) {
                flash('error', 'Нельзя снять роль с последнего активного администратора.');
                redirect('/trekepet/modules/admin/index.php?tab=users');
            }
        }
        $stmt = $pdo->prepare('UPDATE Users SET role = ? WHERE id_user = ?');
        $stmt->execute([$newRole, $targetId]);
        flash('success', 'Роль пользователя изменена.');
        redirect('/trekepet/modules/admin/index.php?tab=users');
    }

    flash('error', 'Неизвестное действие.');
    redirect('/trekepet/modules/admin/index.php?tab=users');
}

$q = trim((string)($_GET['q'] ?? ''));
$roleFilter = (string)($_GET['role'] ?? '');
$statusFilter = (string)($_GET['status'] ?? '');

$sql = 'SELECT * FROM Users WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($roleFilter, ['Owner', 'Vet', 'Admin'], true)) {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}
if ($statusFilter === 'blocked') {
    $sql .= ' AND is_blocked = 1';
} elseif ($statusFilter === 'active') {
    $sql .= ' AND is_blocked = 0';
}
$sql .= ' ORDER BY id_user ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Управление пользователями — ТрекеPet';
if (!$adminEmbedded) {
    require_once '../../includes/header.php';
}
?>

<?php if (!$adminEmbedded): ?>
<div class="dashboard-header">
    <h2 class="page-title">Управление пользователями</h2>
    <a href="/trekepet/modules/admin/index.php?tab=articles" class="btn-secondary-custom small-btn">К статьям</a>
</div>
<?php endif; ?>

<form method="GET" action="" class="filters-row">
    <?php if ($adminEmbedded): ?>
        <input type="hidden" name="tab" value="users">
    <?php endif; ?>
    <input type="search" name="q" placeholder="Поиск по имени или Email" value="<?= e($q) ?>">
    <select name="role">
        <option value="">Все роли</option>
        <option value="Owner" <?= $roleFilter === 'Owner' ? 'selected' : '' ?>>Владелец</option>
        <option value="Vet" <?= $roleFilter === 'Vet' ? 'selected' : '' ?>>Ветеринар</option>
        <option value="Admin" <?= $roleFilter === 'Admin' ? 'selected' : '' ?>>Администратор</option>
    </select>
    <select name="status">
        <option value="">Все статусы</option>
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Активные</option>
        <option value="blocked" <?= $statusFilter === 'blocked' ? 'selected' : '' ?>>Заблокированные</option>
    </select>
    <button type="submit" class="btn-secondary-custom small-btn">Применить</button>
    <a href="/trekepet/modules/admin/index.php?tab=users" class="text-link">Сбросить</a>
</form>

<?php if ($users): ?>
    <div class="table-wrap">
        <table class="data-table users-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Имя</th>
                <th>Email</th>
                <th>Роль</th>
                <th>Статус</th>
                <th>Регистрация</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $userRow): ?>
                <tr class="<?= (int)$userRow['is_blocked'] === 1 ? 'row-blocked' : '' ?>">
                    <td><?= (int)$userRow['id_user'] ?></td>
                    <td><?= e($userRow['name']) ?></td>
                    <td><?= e($userRow['email']) ?></td>
                    <td>
                        <form method="POST" action="" class="inline-form role-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="change_role">
                            <input type="hidden" name="user_id" value="<?= (int)$userRow['id_user'] ?>">
                            <select name="role" aria-label="Роль пользователя <?= e($userRow['email']) ?>">
                                <option value="Owner" <?= $userRow['role'] === 'Owner' ? 'selected' : '' ?>>Владелец</option>
                                <option value="Vet" <?= $userRow['role'] === 'Vet' ? 'selected' : '' ?>>Ветеринар</option>
                                <option value="Admin" <?= $userRow['role'] === 'Admin' ? 'selected' : '' ?>>Администратор</option>
                            </select>
                            <button type="submit" class="link-button">Сменить</button>
                        </form>
                    </td>
                    <td><?= (int)$userRow['is_blocked'] === 1 ? '<span class="status-badge blocked">Заблокирован</span>' : '<span class="status-badge active">Активен</span>' ?></td>
                    <td><?= e(format_datetime($userRow['created_at'], 'd.m.Y')) ?></td>
                    <td>
                        <form method="POST" action="" class="inline-form" onsubmit="return confirm('<?= (int)$userRow['is_blocked'] === 1 ? 'Разблокировать пользователя?' : 'Заблокировать пользователя?' ?>');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= (int)$userRow['is_blocked'] === 1 ? 'unblock' : 'block' ?>">
                            <input type="hidden" name="user_id" value="<?= (int)$userRow['id_user'] ?>">
                            <button type="submit" class="<?= (int)$userRow['is_blocked'] === 1 ? 'link-button' : 'link-danger' ?>">
                                <?= (int)$userRow['is_blocked'] === 1 ? 'Разблокировать' : 'Заблокировать' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state"><p>Пользователи не найдены.</p></div>
<?php endif; ?>

<?php if (!$adminEmbedded) { require_once '../../includes/footer.php'; } ?>
