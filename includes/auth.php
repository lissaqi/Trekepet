<?php
// includes/auth.php
// Аутентификация, сессия и единые проверки прав доступа.

require_once __DIR__ . '/functions.php';

if (!function_exists('auth_start_session')) {
    function auth_start_session(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

auth_start_session();

if (!function_exists('current_user')) {
    function current_user(?PDO $pdo = null): ?array
    {
        static $loaded = false;
        static $cached = null;

        if ($loaded) {
            return $cached;
        }

        if (empty($_SESSION['user_id'])) {
            $loaded = true;
            return null;
        }

        if ($pdo === null) {
            $pdo = $GLOBALS['pdo'] ?? null;
        }
        if (!$pdo instanceof PDO) {
            $loaded = true;
            return null;
        }

        $stmt = $pdo->prepare('SELECT id_user, email, name, role, is_blocked FROM Users WHERE id_user = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || (int)$user['is_blocked'] === 1) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            auth_start_session();
            flash('error', 'Ваш аккаунт заблокирован или не найден. Обратитесь к администратору.');
            $loaded = true;
            $cached = null;
            return null;
        }

        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        $loaded = true;
        $cached = $user;
        return $user;
    }
}

if (!function_exists('require_login')) {
    function require_login(): void
    {
        if (empty($_SESSION['user_id'])) {
            flash('error', 'Для доступа к этому разделу необходимо войти в систему.');
            redirect('/trekepet/login.php');
        }
        if (!current_user()) {
            redirect('/trekepet/login.php');
        }
    }
}

if (!function_exists('require_role')) {
    function require_role(array $roles): void
    {
        require_login();
        $user = current_user();
        if (!$user || !in_array($user['role'], $roles, true)) {
            abort_403('У вас недостаточно прав для доступа к этому разделу.');
        }
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        $user = current_user();
        return $user && $user['role'] === 'Admin';
    }
}

if (!function_exists('is_vet')) {
    function is_vet(): bool
    {
        $user = current_user();
        return $user && $user['role'] === 'Vet';
    }
}

if (!function_exists('is_owner')) {
    function is_owner(): bool
    {
        $user = current_user();
        return $user && $user['role'] === 'Owner';
    }
}

if (!function_exists('can_access_pet')) {
    /**
     * Проверяет доступ к питомцу.
     * $write = true разрешает только владельцу и члену семьи (совместное ведение).
     * Ветеринар всегда получает доступ только на чтение и только при активном Vet_Access.
     */
    function can_access_pet(PDO $pdo, int $petId, int $userId, string $role, bool $write = false): bool
    {
        if ($petId <= 0 || $userId <= 0) {
            return false;
        }

        $stmt = $pdo->prepare('SELECT id_owner FROM Pets WHERE id_pet = ? LIMIT 1');
        $stmt->execute([$petId]);
        $pet = $stmt->fetch();
        if (!$pet) {
            return false;
        }

        if ((int)$pet['id_owner'] === $userId) {
            return true;
        }

        $stmt = $pdo->prepare('SELECT 1 FROM Family_Access WHERE id_pet = ? AND id_user = ? LIMIT 1');
        $stmt->execute([$petId, $userId]);
        if ($stmt->fetchColumn()) {
            return true;
        }

        if ($role === 'Vet' && !$write) {
            $stmt = $pdo->prepare("
                SELECT 1
                  FROM Vet_Access
                 WHERE id_pet = ?
                   AND id_vet = ?
                   AND is_active = 1
                   AND (expires_at IS NULL OR expires_at > NOW())
                 LIMIT 1
            ");
            $stmt->execute([$petId, $userId]);
            if ($stmt->fetchColumn()) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('can_manage_pet')) {
    function can_manage_pet(PDO $pdo, int $petId, int $userId): bool
    {
        $stmt = $pdo->prepare('SELECT 1 FROM Pets WHERE id_pet = ? AND id_owner = ? LIMIT 1');
        $stmt->execute([$petId, $userId]);
        return (bool)$stmt->fetchColumn();
    }
}

if (!function_exists('require_pet_access')) {
    function require_pet_access(PDO $pdo, int $petId, bool $write = false): array
    {
        require_login();
        $user = current_user();
        if (!$user || !can_access_pet($pdo, $petId, (int)$user['id_user'], $user['role'], $write)) {
            abort_403('Питомец не найден или у вас нет прав на его просмотр.');
        }
        return $user;
    }
}

if (!function_exists('require_pet_manage')) {
    function require_pet_manage(PDO $pdo, int $petId): array
    {
        require_login();
        $user = current_user();
        if (!$user || !can_manage_pet($pdo, $petId, (int)$user['id_user'])) {
            abort_403('Управлять профилем питомца может только его владелец.');
        }
        return $user;
    }
}
