<?php
// config/db.php
// Настройки подключения к базе данных MySQL.

$host = getenv('TREKEPET_DB_HOST') ?: 'localhost';
$dbname = getenv('TREKEPET_DB_NAME') ?: 'trekepet_db';
$username = getenv('TREKEPET_DB_USER') ?: 'root';
$password = getenv('TREKEPET_DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Trekepet DB connection error: ' . $e->getMessage());
    http_response_code(500);
    exit('Внутренняя ошибка сервера. Попробуйте позже.');
}
