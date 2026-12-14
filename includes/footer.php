<?php
// includes/footer.php
?>
    </main>
    <footer class="main-footer main-footer-modern footer-warm">
        <div class="footer-inner">
            <div class="footer-brand">
                <a class="footer-logo" href="/trekepet/index.php">
                    <img src="/trekepet/assets/img/logo.png" alt="" class="log">
                    <span>ТрекеPet</span>
                </a>
                <p>Единый цифровой профиль питомца: здоровье, напоминания и семейный доступ в одном месте.</p>
            </div>

            <nav class="footer-col" aria-label="Разделы сайта">
                <h3>Сервис</h3>
                <a href="/trekepet/index.php">Главная</a>
                <a href="/trekepet/articles.php">Статьи</a>
                <a href="/trekepet/login.php">Войти</a>
                <a href="/trekepet/register.php">Регистрация</a>
            </nav>

            <?php $footerRole = $_SESSION['user_role'] ?? null; ?>
            <?php if ($footerRole === 'Admin'): ?>
                <nav class="footer-col" aria-label="Администрирование">
                    <h3>Администрирование</h3>
                    <a href="/trekepet/modules/admin/index.php">Админ-панель</a>
                    <a href="/trekepet/modules/admin/index.php?tab=users">Пользователи</a>
                    <a href="/trekepet/modules/admin/index.php?tab=articles">Статьи</a>
                </nav>
            <?php elseif ($footerRole): ?>
                <nav class="footer-col" aria-label="Личный кабинет">
                    <h3>Кабинет</h3>
                    <a href="/trekepet/modules/pets/dashboard.php"><?= $footerRole === 'Vet' ? 'Кабинет врача' : 'Мой кабинет' ?></a>
                    <?php if ($footerRole === 'Owner'): ?>
                        <a href="/trekepet/modules/pets/add_pet.php">Добавить питомца</a>
                    <?php endif; ?>
                    <a href="/trekepet/modules/pets/calendar.php">Календарь</a>
                    <a href="/trekepet/modules/pets/medcard.php">Медкарта</a>
                </nav>
            <?php else: ?>
                <nav class="footer-col" aria-label="Личный кабинет">
                    <h3>Кабинет</h3>
                    <a href="/trekepet/login.php">Войти в кабинет</a>
                    <a href="/trekepet/register.php">Регистрация</a>
                </nav>
            <?php endif; ?>

            <div class="footer-col footer-contact">
                <h3>Связь</h3>
                <a href="mailto:info@trekepet.ru">info@trekepet.ru</a>
                <p>Поможем разобраться с профилем питомца и напоминаниями.</p>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> «ТрекеPet». Все права защищены.</span>
            <a href="/trekepet/index.php">Наверх &uarr;</a>
        </div>
    </footer>
</body>
</html>
