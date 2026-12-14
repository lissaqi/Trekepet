<?php
// api/get_calendar_data.php
require_once '../config/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user($pdo);
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Требуется авторизация']);
    exit;
}

$petId = isset($_GET['pet_id']) ? (int)$_GET['pet_id'] : 0;

if ($petId > 0) {
    if (!can_access_pet($pdo, $petId, (int)$user['id_user'], $user['role'], false)) {
        http_response_code(403);
        echo json_encode(['error' => 'Нет доступа к питомцу']);
        exit;
    }
    $petIds = [$petId];
} else {
    $petIds = get_accessible_pet_ids($pdo, (int)$user['id_user'], $user['role']);
}

if (!$petIds) {
    echo json_encode([]);
    exit;
}

$placeholders = implode(',', array_fill(0, count($petIds), '?'));
$events = [];

$eventsStmt = $pdo->prepare("
    SELECT e.*, p.name AS pet_name
      FROM Events e
      JOIN Pets p ON p.id_pet = e.id_pet
     WHERE e.id_pet IN ($placeholders)
     ORDER BY e.event_date ASC
");
$eventsStmt->execute($petIds);
foreach ($eventsStmt->fetchAll() as $event) {
    $isMedical = $event['event_type'] === 'Медицинское' || in_array($event['category'], ['medication', 'vet_visit'], true);
    $color = $isMedical ? '#F6D5D1' : '#D8EEE8';
    $border = $isMedical ? '#E8B4AC' : '#B9E7D6';
    $textColor = $isMedical ? '#7A1F16' : '#145C43';
    $prefix = $petId === 0 ? '[' . $event['pet_name'] . '] ' : '';
    $events[] = [
        'id' => 'event_' . $event['id_event'],
        'title' => $prefix . category_label($event['category']) . ': ' . mb_substr((string)$event['description'], 0, 40),
        'start' => $event['event_date'],
        'backgroundColor' => $color,
        'borderColor' => $border,
        'textColor' => $textColor,
        'allDay' => false,
    ];
}

$remStmt = $pdo->prepare("
    SELECT r.*, p.name AS pet_name
      FROM Reminders r
      JOIN Pets p ON p.id_pet = r.id_pet
     WHERE r.id_pet IN ($placeholders)
       AND r.is_active = 1
     ORDER BY r.remind_date ASC
");
$remStmt->execute($petIds);
$now = new DateTimeImmutable('now');
foreach ($remStmt->fetchAll() as $reminder) {
    $next = reminder_next_date($reminder, $now);
    if (!$next) {
        continue;
    }
    $prefix = $petId === 0 ? '[' . $reminder['pet_name'] . '] ' : '';
    $events[] = [
        'id' => 'reminder_' . $reminder['id_reminder'],
        'title' => $prefix . '🔔 ' . $reminder['title'],
        'start' => $next->format('Y-m-d H:i:s'),
        'backgroundColor' => '#FFE3BF',
        'borderColor' => '#FFB74D',
        'textColor' => '#7A4210',
    ];
}

echo json_encode($events, JSON_UNESCAPED_UNICODE);
