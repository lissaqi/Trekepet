<?php
// includes/header.php
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'ТрекеPet — уход за питомцем';
$needCalendar = $needCalendar ?? false;
$bodyClass = $bodyClass ?? '';
$extraStyles = $extraStyles ?? [];
$currentRole = $_SESSION['user_role'] ?? null;
$isLoggedIn = !empty($_SESSION['user_id']);

// Open Graph и метаданные. Страница может переопределить любое значение до подключения шапки.
$ogTitle = $ogTitle ?? $pageTitle;
$ogDescription = $ogDescription ?? 'ТрекеPet — единый цифровой профиль питомца, дневник здоровья, медкарта, напоминания и семейный доступ.';
$ogType = $ogType ?? 'website';
$ogImage = $ogImage ?? '/trekepet/assets/img/og-default.jpg';
$ogUrl = $ogUrl ?? absolute_url($_SERVER['REQUEST_URI'] ?? '/trekepet/index.php');
$robots = $robots ?? 'index,follow';
$metaDescription = $metaDescription ?? $ogDescription;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="robots" content="<?= e($robots) ?>">
    <link rel="canonical" href="<?= e($ogUrl) ?>">
    <meta property="og:site_name" content="ТрекеPet">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:title" content="<?= e($ogTitle) ?>">
    <meta property="og:description" content="<?= e($ogDescription) ?>">
    <meta property="og:image" content="<?= e(absolute_url($ogImage)) ?>">
    <meta property="og:url" content="<?= e($ogUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($ogTitle) ?>">
    <meta name="twitter:description" content="<?= e($ogDescription) ?>">
    <meta name="twitter:image" content="<?= e(absolute_url($ogImage)) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/trekepet/assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <?php foreach ($extraStyles as $styleHref): ?>
        <link rel="stylesheet" href="<?= e($styleHref) ?>">
    <?php endforeach; ?>
    <?php if ($needCalendar): ?>
        <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.8/locales/ru.global.min.js"></script>
    <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
    <header class="main-header">
        <div class="logo">
            <img src="/trekepet/assets/img/logo.png" alt="Логотип ТрекеPet">
            <a href="/trekepet/index.php">ТрекеPet</a>
        </div>

        <button class="burger-menu" id="burgerMenu" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="mainNav">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav class="main-nav" id="mainNav" aria-label="Основная навигация">
            <a href="/trekepet/articles.php">Статьи</a>

            <?php if ($isLoggedIn): ?>
                <?php if ($currentRole === 'Admin'): ?>
                    <a href="/trekepet/modules/admin/index.php">Админ-панель</a>
                <?php endif; ?>

                <?php if ($currentRole !== 'Admin'): ?>
                    <a href="/trekepet/modules/pets/dashboard.php">
                        <?= $currentRole === 'Vet' ? 'Кабинет врача' : 'Мой кабинет' ?>
                    </a>
                <?php endif; ?>
                <a href="/trekepet/logout.php" class="btn-logout">Выйти</a>
            <?php else: ?>
                <a href="/trekepet/login.php">Войти</a>
                <a href="/trekepet/register.php" class="btn-register">Регистрация</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="container">
        <?php render_flashes(); ?>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const burgerMenu = document.getElementById('burgerMenu');
                const mainNav = document.getElementById('mainNav');

                if (burgerMenu && mainNav) {
                    burgerMenu.addEventListener('click', function () {
                        const opened = mainNav.classList.toggle('active');
                        burgerMenu.classList.toggle('active', opened);
                        burgerMenu.setAttribute('aria-expanded', opened ? 'true' : 'false');
                        burgerMenu.setAttribute('aria-label', opened ? 'Закрыть меню' : 'Открыть меню');
                    });

                    mainNav.querySelectorAll('a').forEach(function (link) {
                        link.addEventListener('click', function () {
                            mainNav.classList.remove('active');
                            burgerMenu.classList.remove('active');
                            burgerMenu.setAttribute('aria-expanded', 'false');
                            burgerMenu.setAttribute('aria-label', 'Открыть меню');
                        });
                    });
                }
            });
        </script>
