<?php
// register.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (!empty($_SESSION['user_id']) && current_user($pdo)) {
    redirect(($_SESSION['user_role'] ?? '') === 'Admin'
        ? '/trekepet/modules/admin/index.php'
        : '/trekepet/modules/pets/dashboard.php');
}

$error = '';
$name = '';
$email = '';
$role = 'Owner';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role = (string)($_POST['role'] ?? 'Owner');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Пожалуйста, заполните все поля.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Некорректный формат Email.';
    } elseif (mb_strlen($password) < 6) {
        $error = 'Пароль должен содержать минимум 6 символов.';
    } else {
        $allowedRoles = ['Owner', 'Vet'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'Owner';
        }

        $stmt = $pdo->prepare('SELECT id_user FROM Users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);

        if ($stmt->fetchColumn()) {
            $error = 'Пользователь с таким Email уже существует.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO Users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            if ($insert->execute([$name, $email, $hash, $role])) {
                flash('success', 'Регистрация прошла успешно. Теперь вы можете войти в систему.');
                redirect('/trekepet/login.php');
            }
            $error = 'Ошибка при регистрации. Попробуйте позже.';
        }
    }
}

$pageTitle = 'Регистрация — ТрекеPet';
$bodyClass = 'auth-page';
$robots = 'noindex,nofollow';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-scene">
    <div class="auth-scene-inner">
        <div class="auth-scene-head">
            <h1 class="auth-scene-title">Регистрация в <span class="auth-mark">ТрекеPet</span></h1>
            <p class="auth-scene-lead">Создайте аккаунт владельца или ветеринара — это займёт меньше минуты.</p>
        </div>

        <div class="auth-container">
            <h2>Создать аккаунт</h2>

            <?php if ($error): ?>
                <div class="message error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="register-role">Кто вы?</label>
                    <select id="register-role" name="role" required>
                        <option value="Owner" <?= $role === 'Owner' ? 'selected' : '' ?>>Владелец питомца</option>
                        <option value="Vet" <?= $role === 'Vet' ? 'selected' : '' ?>>Ветеринарный врач</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="register-name">Ваше имя</label>
                    <input id="register-name" type="text" name="name" required placeholder="Иван Иванов" value="<?= e($name) ?>" autocomplete="name">
                </div>
                <div class="form-group">
                    <label for="register-email">Email</label>
                    <input id="register-email" type="email" name="email" required placeholder="example@mail.ru" value="<?= e($email) ?>" autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="register-password">Пароль</label>
                    <input id="register-password" type="password" name="password" required placeholder="Минимум 6 символов" autocomplete="new-password">
                </div>
                <button type="submit" class="btn-submit">Зарегистрироваться</button>
            </form>

            <div class="auth-link">
                Уже есть аккаунт? <a href="/trekepet/login.php">Войти</a>
            </div>
        </div>
    </div>

    <img class="auth-puppy" src="/trekepet/assets/img/form-puppy-cutout1.png" alt="" aria-hidden="true">

</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
