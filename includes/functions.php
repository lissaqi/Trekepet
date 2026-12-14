<?php
// includes/functions.php
// Общие вспомогательные функции приложения «ТрекеPet»

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// Допустимый диапазон веса питомца (кг) — единый для форм и серверных проверок.
if (!defined('PET_WEIGHT_MIN')) {
    define('PET_WEIGHT_MIN', 0.01);
}
if (!defined('PET_WEIGHT_MAX')) {
    define('PET_WEIGHT_MAX', 150.0);
}

if (!function_exists('redirect')) {
    function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        if (!isset($_SESSION['flashes']) || !is_array($_SESSION['flashes'])) {
            $_SESSION['flashes'] = [];
        }
        $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('get_flashes')) {
    function get_flashes(): array
    {
        $flashes = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);
        return is_array($flashes) ? $flashes : [];
    }
}

if (!function_exists('render_flashes')) {
    function render_flashes(): void
    {
        foreach (get_flashes() as $flash) {
            $type = $flash['type'] === 'success' ? 'success' : 'error';
            echo '<div class="message ' . $type . '">' . e($flash['message']) . '</div>';
        }
    }
}

if (!function_exists('abort_403')) {
    function abort_403(string $message = 'Доступ запрещён.'): void
    {
        http_response_code(403);
        require_once __DIR__ . '/header.php';
        echo '<div class="message error">' . e($message) . '</div>';
        echo '<p><a href="/trekepet/index.php">Вернуться на главную</a></p>';
        require_once __DIR__ . '/footer.php';
        exit;
    }
}

if (!function_exists('species_list')) {
    function species_list(): array
    {
        return ['Собака', 'Кошка', 'Грызун', 'Птица', 'Рептилия', 'Другое'];
    }
}

if (!function_exists('event_categories')) {
    function event_categories(): array
    {
        return [
            'feeding' => 'Кормление',
            'walking' => 'Выгул',
            'hygiene' => 'Гигиена',
            'medication' => 'Лекарства',
            'vet_visit' => 'Визит к врачу',
            'other' => 'Другое',
        ];
    }
}

if (!function_exists('category_label')) {
    function category_label(?string $category): string
    {
        $categories = event_categories();
        return $categories[$category] ?? 'Другое';
    }
}

if (!function_exists('category_event_type')) {
    function category_event_type(string $category): string
    {
        return in_array($category, ['medication', 'vet_visit'], true) ? 'Медицинское' : 'Рутинное';
    }
}

if (!function_exists('absolute_url')) {
    function absolute_url(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'trekepet.ru';

        return $scheme . '://' . $host . '/' . ltrim($path, '/');
    }
}

if (!function_exists('is_valid_http_url')) {
    function is_valid_http_url(string $url): bool
    {
        if ($url === '') {
            return true;
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }
}

if (!function_exists('pet_age')) {
    function pet_age(?string $birthDate): string
    {
        if (empty($birthDate)) {
            return '';
        }
        try {
            $birth = new DateTimeImmutable($birthDate);
        } catch (Exception $e) {
            return '';
        }
        $now = new DateTimeImmutable('today');
        if ($birth > $now) {
            return '';
        }
        $diff = $birth->diff($now);
        if ($diff->y > 0) {
            return $diff->y . ' ' . plural_ru($diff->y, ['год', 'года', 'лет']);
        }
        if ($diff->m > 0) {
            return $diff->m . ' ' . plural_ru($diff->m, ['месяц', 'месяца', 'месяцев']);
        }
        return 'меньше месяца';
    }
}

if (!function_exists('plural_ru')) {
    function plural_ru(int $number, array $forms): string
    {
        $n = abs($number) % 100;
        $n1 = $n % 10;
        if ($n > 10 && $n < 20) {
            return $forms[2];
        }
        if ($n1 > 1 && $n1 < 5) {
            return $forms[1];
        }
        if ($n1 === 1) {
            return $forms[0];
        }
        return $forms[2];
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $value, string $format = 'd.m.Y H:i'): string
    {
        if (empty($value)) {
            return '—';
        }
        $ts = strtotime($value);
        return $ts ? date($format, $ts) : '—';
    }
}

if (!function_exists('get_accessible_pets')) {
    /**
     * Возвращает питомцев, доступных пользователю согласно его роли.
     * Владелец/семья — свои и семейные; ветеринар — только активные Vet_Access.
     */
    function get_accessible_pets(PDO $pdo, int $userId, string $role): array
    {
        if ($role === 'Vet') {
            $stmt = $pdo->prepare("
                SELECT p.*,
                       (SELECT u.name
                          FROM Vet_Access va2
                          JOIN Users u ON u.id_user = va2.id_vet
                         WHERE va2.id_pet = p.id_pet
                           AND va2.id_vet = ?
                           AND va2.is_active = 1
                           AND (va2.expires_at IS NULL OR va2.expires_at > NOW())
                         LIMIT 1) AS vet_name
                  FROM Pets p
                 WHERE EXISTS (
                       SELECT 1 FROM Vet_Access va
                        WHERE va.id_pet = p.id_pet
                          AND va.id_vet = ?
                          AND va.is_active = 1
                          AND (va.expires_at IS NULL OR va.expires_at > NOW())
                 )
                 ORDER BY p.name ASC
            ");
            $stmt->execute([$userId, $userId]);
            return $stmt->fetchAll();
        }

        $stmt = $pdo->prepare("
            SELECT p.*,
                   (SELECT u.name
                      FROM Vet_Access va
                      JOIN Users u ON u.id_user = va.id_vet
                     WHERE va.id_pet = p.id_pet
                       AND va.is_active = 1
                       AND (va.expires_at IS NULL OR va.expires_at > NOW())
                     ORDER BY va.id_vet
                     LIMIT 1) AS vet_name
              FROM Pets p
             WHERE p.id_owner = ?
                OR EXISTS (
                    SELECT 1 FROM Family_Access fa
                     WHERE fa.id_pet = p.id_pet
                       AND fa.id_user = ?
                )
             ORDER BY p.name ASC
        ");
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }
}

if (!function_exists('get_accessible_pet_ids')) {
    function get_accessible_pet_ids(PDO $pdo, int $userId, string $role): array
    {
        return array_map(static fn(array $pet): int => (int)$pet['id_pet'], get_accessible_pets($pdo, $userId, $role));
    }
}

if (!function_exists('reminder_next_date')) {
    /**
     * Вычисляет ближайшую дату напоминания с учётом повторения.
     * Возвращает null, если повторение закончилось.
     */
    function reminder_next_date(array $reminder, ?DateTimeImmutable $now = null): ?DateTimeImmutable
    {
        $now = $now ?? new DateTimeImmutable('now');
        try {
            $base = new DateTimeImmutable((string)$reminder['remind_date']);
        } catch (Exception $e) {
            return null;
        }

        $interval = isset($reminder['repeat_interval']) ? (int)$reminder['repeat_interval'] : 0;
        $unit = $reminder['repeat_unit'] ?? null;
        if ($interval <= 0 || !in_array($unit, ['day', 'week', 'month', 'year'], true)) {
            return $base;
        }

        $until = null;
        if (!empty($reminder['repeat_until'])) {
            try {
                $until = new DateTimeImmutable((string)$reminder['repeat_until'] . ' 23:59:59');
            } catch (Exception $e) {
                $until = null;
            }
        }

        if ($until && $base > $until) {
            return null;
        }

        $current = $base;
        $guard = 0;
        while ($current < $now) {
            $current = $current->modify('+' . $interval . ' ' . $unit);
            if ($until && $current > $until) {
                return null;
            }
            if (++$guard > 10000) {
                return null;
            }
        }
        return $current;
    }
}

if (!function_exists('reminder_status_label')) {
    function reminder_status_label(DateTimeImmutable $date, ?DateTimeImmutable $now = null): string
    {
        $now = $now ?? new DateTimeImmutable('now');
        $today = $now->setTime(0, 0, 0);
        $target = $date->setTime(0, 0, 0);
        $diff = (int)$today->diff($target)->format('%r%a');
        if ($diff < 0) {
            return 'Просрочено';
        }
        if ($diff === 0) {
            return 'Сегодня';
        }
        if ($diff === 1) {
            return 'Завтра';
        }
        return 'Через ' . $diff . ' ' . plural_ru($diff, ['день', 'дня', 'дней']);
    }
}

if (!function_exists('get_upcoming_reminders')) {
    /**
     * Ближайшие напоминания по доступным питомцам.
     * Для повторяющихся напоминаний возвращается ближайшая будущая дата.
     */
    function get_upcoming_reminders(PDO $pdo, int $userId, string $role, int $days = 30): array
    {
        $ids = get_accessible_pet_ids($pdo, $userId, $role);
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("
            SELECT r.*, p.name AS pet_name
              FROM Reminders r
              JOIN Pets p ON p.id_pet = r.id_pet
             WHERE r.is_active = 1
               AND r.id_pet IN ($placeholders)
               AND (r.repeat_until IS NULL OR r.repeat_until >= CURDATE())
             ORDER BY r.remind_date ASC
        ");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        $now = new DateTimeImmutable('now');
        $limit = $now->modify('+' . $days . ' days');
        $overdueLimit = $now->modify('-30 days');
        $result = [];

        foreach ($rows as $row) {
            $next = reminder_next_date($row, $now);
            if (!$next) {
                continue;
            }
            $isRepeating = ((int)($row['repeat_interval'] ?? 0) > 0 && !empty($row['repeat_unit']));
            if ($next > $limit) {
                continue;
            }
            if (!$isRepeating && $next < $overdueLimit) {
                continue;
            }
            $row['next_date'] = $next;
            $row['is_overdue'] = $next < $now;
            $result[] = $row;
        }

        usort($result, static function (array $a, array $b): int {
            return $a['next_date'] <=> $b['next_date'];
        });

        return $result;
    }
}

if (!function_exists('weight_summary')) {
    function weight_summary(array $logs): array
    {
        if (!$logs) {
            return ['current' => null, 'min' => null, 'max' => null, 'avg' => null, 'delta' => null];
        }
        $weights = array_map(static fn(array $row): float => (float)$row['weight'], $logs);
        return [
            'current' => $weights[0],
            'min' => min($weights),
            'max' => max($weights),
            'avg' => array_sum($weights) / count($weights),
            'delta' => $weights[0] - $weights[count($weights) - 1],
        ];
    }
}
