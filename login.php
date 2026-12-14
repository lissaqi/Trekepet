<?php
// login.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (!empty($_SESSION['user_id'])) {
    $existing = current_user($pdo);
    if ($existing) {
        redirect($existing['role'] === 'Admin'
            ? '/trekepet/modules/admin/index.php'
            : '/trekepet/modules/pets/dashboard.php');
    }
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Введите Email и пароль.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный Email.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM Users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Неверный Email или пароль.';
        } elseif ((int)$user['is_blocked'] === 1) {
            $error = 'Ваш аккаунт заблокирован. Обратитесь к администратору.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id_user'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            flash('success', 'Вы успешно вошли в систему.');
            if ($user['role'] === 'Admin') {
                redirect('/trekepet/modules/admin/index.php');
            }
            redirect('/trekepet/modules/pets/dashboard.php');
        }
    }
}

$pageTitle = 'Вход — ТрекеPet';
$bodyClass = 'auth-page';
$robots = 'noindex,nofollow';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-scene">
    <div class="auth-scene-inner">
        <div class="auth-scene-head">
            <h1 class="auth-scene-title">Вход в <span class="auth-mark">ТрекеPet</span></h1>
            <p class="auth-scene-lead">Дневник здоровья, медкарта и напоминания — всё о питомце в одном месте.</p>
        </div>

        <div class="auth-container">
            <h2>Вход в систему</h2>

            <?php if ($error): ?>
                <div class="message error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="login-email">Email</label>
                    <input id="login-email" type="email" name="email" required placeholder="example@mail.ru" value="<?= e($email) ?>" autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="login-password">Пароль</label>
                    <input id="login-password" type="password" name="password" required placeholder="Ваш пароль" autocomplete="current-password">
                </div>
                <button type="submit" class="btn-submit">Войти</button>
            </form>

            <div class="auth-link">
                Нет аккаунта? <a href="/trekepet/register.php">Зарегистрироваться</a>
            </div>
        </div>
    </div>

    <img class="auth-puppy" src="/trekepet/assets/img/form-puppy-cutout1.png" alt="" aria-hidden="true">
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
