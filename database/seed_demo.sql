-- Демонстрационные данные «ТрекеPet».
-- Скрипт идемпотентен: повторный запуск не создаёт дубликаты.
-- Пароли: Admin123!, Owner123!, Family123!, Vet12345!

USE trekepet_db;

INSERT INTO Users (name, email, password_hash, role, is_blocked)
VALUES
    ('Администратор', 'admin@trekepet.ru', '$2y$10$Xop170pIbJ/3k87rj9BmI.UTO3FP3ak6eeAROtUK4goaT/agr0mX2', 'Admin', 0),
    ('Анна Владельцева', 'owner@trekepet.ru', '$2y$10$WcdI21uOtzLUecC2EYqOseZDkFMC.1QhqZvnJwyYOpkZl.tMBMuD.', 'Owner', 0),
    ('Мария Родственникова', 'family@trekepet.ru', '$2y$10$rGAniAe7scn3C6LJQ.CerOtyyvu1SdVttP6AAQfXbIcvCfNaJYG0m', 'Owner', 0),
    ('Игорь Ветров', 'vet@trekepet.ru', '$2y$10$9SiWjrkGh0f0x2O5cx1gZOpQAOuGDinTW0znJAuzWzNzSkXm1lv3W', 'Vet', 0)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role = VALUES(role),
    is_blocked = 0,
    blocked_at = NULL;

SET @owner_id = (SELECT id_user FROM Users WHERE email = 'owner@trekepet.ru' LIMIT 1);
SET @family_id = (SELECT id_user FROM Users WHERE email = 'family@trekepet.ru' LIMIT 1);
SET @vet_id = (SELECT id_user FROM Users WHERE email = 'vet@trekepet.ru' LIMIT 1);

INSERT INTO Pets (id_owner, name, species, breed, birth_date, weight, is_sterilized, avatar_url)
SELECT @owner_id, 'Барсик', 'Кошка', 'Британская короткошёрстная', '2022-04-12', 4.50, 1,
       'https://images.unsplash.com/photo-1574158622682-e40e69881006?auto=format&fit=crop&w=400&q=80'
 WHERE NOT EXISTS (
       SELECT 1 FROM Pets WHERE id_owner = @owner_id AND name = 'Барсик'
 );

SET @pet_created = ROW_COUNT();
SET @pet_id = (SELECT id_pet FROM Pets WHERE id_owner = @owner_id AND name = 'Барсик' ORDER BY id_pet LIMIT 1);

INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.20, DATE_SUB(NOW(), INTERVAL 60 DAY) FROM DUAL WHERE @pet_created = 1;
INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.35, DATE_SUB(NOW(), INTERVAL 30 DAY) FROM DUAL WHERE @pet_created = 1;
INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.30, DATE_SUB(NOW(), INTERVAL 14 DAY) FROM DUAL WHERE @pet_created = 1;
INSERT INTO Weight_Log (id_pet, weight, measured_at)
SELECT @pet_id, 4.50, DATE_SUB(NOW(), INTERVAL 2 DAY) FROM DUAL WHERE @pet_created = 1;

INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Рутинное', 'feeding', 'Утреннее кормление: 80 г влажного корма', DATE_SUB(NOW(), INTERVAL 1 DAY), @owner_id
 WHERE @pet_created = 1;
INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Рутинное', 'walking', 'Игры с игрушкой-удочкой, 20 минут', DATE_SUB(NOW(), INTERVAL 12 HOUR), @family_id
 WHERE @pet_created = 1;
INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Медицинское', 'medication', 'Антипаразитарная обработка (капли на холку)', DATE_SUB(NOW(), INTERVAL 3 DAY), @owner_id
 WHERE @pet_created = 1;
INSERT INTO Events (id_pet, event_type, category, description, event_date, created_by)
SELECT @pet_id, 'Медицинское', 'vet_visit', 'Плановый осмотр, ветеринар отметил здоровые зубы', DATE_SUB(NOW(), INTERVAL 10 DAY), @owner_id
 WHERE @pet_created = 1;

INSERT INTO Reminders (id_event, id_pet, title, remind_date, repeat_interval, repeat_unit, repeat_until, is_active)
SELECT NULL, @pet_id, 'Ревакцинация комплексной вакциной', DATE_ADD(NOW(), INTERVAL 3 DAY), NULL, NULL, NULL, 1
 WHERE @pet_created = 1;
INSERT INTO Reminders (id_event, id_pet, title, remind_date, repeat_interval, repeat_unit, repeat_until, is_active)
SELECT NULL, @pet_id, 'Обработка от паразитов', DATE_ADD(NOW(), INTERVAL 5 DAY), 1, 'month', DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 1
 WHERE @pet_created = 1;
INSERT INTO Reminders (id_event, id_pet, title, remind_date, repeat_interval, repeat_unit, repeat_until, is_active)
SELECT NULL, @pet_id, 'Купить корм', DATE_ADD(NOW(), INTERVAL 8 DAY), NULL, NULL, NULL, 1
 WHERE @pet_created = 1;

INSERT IGNORE INTO Family_Access (id_user, id_pet) VALUES (@family_id, @pet_id);

INSERT INTO Vet_Access (id_vet, id_pet, access_type, expires_at, is_active, revoked_at)
VALUES (@vet_id, @pet_id, 'permanent', NULL, 1, NULL)
ON DUPLICATE KEY UPDATE
    access_type = 'permanent',
    expires_at = NULL,
    is_active = 1,
    revoked_at = NULL;

INSERT INTO Vet_Comments (id_pet, id_event, id_vet, comment)
SELECT @pet_id, NULL, @vet_id,
       'Питомец здоров. Продолжайте ежемесячную обработку от паразитов и контроль веса раз в две недели.'
 WHERE @pet_created = 1;

INSERT INTO Articles (id_admin, title, content, image_url)
SELECT u.id_user, '10 правил здорового питания для кошек',
       'Сбалансированный рацион — основа здоровья кошки. В статье собраны базовые правила: подбирайте корм по возрасту и весу, не смешивайте промышленный и домашний рацион без консультации врача, следите за свежестью воды, ограничьте лакомства и не кормите питомца со стола.',
       'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=800&q=80'
  FROM Users u
 WHERE u.email = 'admin@trekepet.ru'
   AND NOT EXISTS (SELECT 1 FROM Articles WHERE title = '10 правил здорового питания для кошек' LIMIT 1);

INSERT INTO Articles (id_admin, title, content, image_url)
SELECT u.id_user, 'Как приучить собаку к прогулкам',
       'Регулярные прогулки важны не только для физической активности, но и для социализации. Начните с коротких выходов в спокойное время, поощряйте спокойное поведение, постепенно увеличивайте маршрут и всегда берите с собой воду и пакеты для уборки.',
       'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=800&q=80'
  FROM Users u
 WHERE u.email = 'admin@trekepet.ru'
   AND NOT EXISTS (SELECT 1 FROM Articles WHERE title = 'Как приучить собаку к прогулкам' LIMIT 1);

INSERT INTO Articles (id_admin, title, content, image_url)
SELECT u.id_user, 'Первая помощь питомцу: что важно знать',
       'При появлении тревожных симптомов сохраняйте спокойствие и не занимайтесь самолечением. Зафиксируйте время появления симптомов, ограничьте доступ к опасным предметам, свяжитесь с ветеринарной клиникой и следуйте рекомендациям врача. Для экстренных случаев заранее сохраните телефон ближайшей круглосуточной клиники.',
       'https://images.unsplash.com/photo-1548199973-03cce0bbc87b?auto=format&fit=crop&w=800&q=80'
  FROM Users u
 WHERE u.email = 'admin@trekepet.ru'
   AND NOT EXISTS (SELECT 1 FROM Articles WHERE title = 'Первая помощь питомцу: что важно знать' LIMIT 1);
