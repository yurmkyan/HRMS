# HRMS

Небольшая HR-система на чистом PHP + MySQL. Без фреймворков и composer, только PHP и PDO.
Ещё есть портативная сборка под Windows — один exe на SQLite, ничего ставить не надо.

## Что умеет

- Вход по email/паролю и через Google, роли: admin, hr, manager, employee
- Сотрудники, отделы, посещаемость (приход/уход), заявки на отпуск, зарплата
- Регистрация с подтверждением от HR/админа, восстановление пароля по почте
- Капча и лимит попыток на странице входа

## Запуск

Нужен PHP 8+ (pdo_mysql, gd, mbstring, curl) и MySQL/MariaDB.

1. База:

```bash
mysql -u root -p < database/schema.sql
```

Создастся база `hrms_db` и админ: **admin@example.com / Demo123!**

Демо-данные по желанию: `mysql -u root -p < database/seed.sql`
(пароль у всех демо-аккаунтов `Demo123!`: hr@example.com, manager@example.com, employee1@example.com и т.д.)

2. Подключение к БД — в `config/config.php` (DB_HOST, DB_USER, DB_PASS).
Если сайт живёт в подпапке, там же задать `BASE_URL`, например `/hrms`.

3. Запуск:

```bash
php -S localhost:8000 router.php
```

Открыть http://localhost:8000. Для продакшена просто направить документ-рут на папку проекта.

Для отладки можно поставить `HRMS_DEBUG=1`, тогда ошибки показываются на странице.
Настройки БД также берутся из переменных окружения: HRMS_DB_HOST, HRMS_DB_NAME, HRMS_DB_USER, HRMS_DB_PASS.

## Google-вход и почта

Все ключи и пароли хранятся в `config/config.local.php` (файл в .gitignore).
Шаблон — `config/config.local.example.php`, скопировать и заполнить.

Google: в console.cloud.google.com создать OAuth client ID (Web application),
в Authorized redirect URIs прописать `http://localhost:8000/oauth/callback.php`.
Адрес должен совпадать с тем, по которому реально открывается сайт —
localhost и 127.0.0.1 для Google разные вещи. Пока приложение в статусе Testing,
входить могут только почты из списка Test users.

```php
define('HRMS_GOOGLE_CLIENT_ID', '...apps.googleusercontent.com');
define('HRMS_GOOGLE_CLIENT_SECRET', 'GOCSPX-...');
define('HRMS_APP_URL', 'http://localhost:8000');
```

Если человек входит через Google первый раз, создаётся неактивный аккаунт с ролью employee —
HR или админ активирует его в карточке сотрудника. Регистрацию можно вообще выключить: `HRMS_REGISTRATION=0`.

Почта для сброса пароля (пример Gmail, нужен именно App Password, не обычный пароль):

```php
define('HRMS_MAIL_FROM', 'you@gmail.com');
define('HRMS_SMTP_HOST', 'smtp.gmail.com');
define('HRMS_SMTP_PORT', '587');
define('HRMS_SMTP_USER', 'you@gmail.com');
define('HRMS_SMTP_PASS', 'app-password');
define('HRMS_SMTP_SECURE', 'tls');
```

Если SMTP_HOST пустой, письма уходят через обычный `mail()`.
Ссылка сброса живёт час и одноразовая. При `HRMS_DEBUG=1`, если почта не отправилась,
ссылка показывается прямо на странице — удобно локально.

## Портативная версия

`dist/HRMS.exe` — внутри PHP 8.3 + SQLite + само приложение. Работает на Windows 10/11 x64
без установки, интернета и MySQL. При первом запуске распаковывается в
`%LOCALAPPDATA%\HRMSPortable`, там же лежат база и все данные. Окно отдельное,
без адресной строки, управление через значок в трее. Закрыл окно — сервер остановился.

Демо-вход: **admin@example.com / Demo123!**

Google-вход работает, если перед сборкой создать `config/config.portable.php` с ключами OAuth-клиента типа **Desktop app**
(ключи от Web application туда класть нельзя). Нужен интернет. Новый аккаунт в портативной версии активируется сразу.
Сброс пароля по почте в портативной версии не работает — SMTP в сборку не кладу.

Собрать самому:

```powershell
powershell -ExecutionPolicy Bypass -File build\build.ps1
```

Нужен OSPanel с модулем PHP-8.3, компилятор C# уже есть в Windows (.NET Framework 4).

## Роли

- **admin** — всё, включая зарплату и управление ролями
- **hr** — сотрудники, отделы, отпуска; может редактировать employee и менять им оклад
- **manager** — сотрудники и посещаемость своего отдела, одобрение отпусков
- **employee** — своя посещаемость, заявки на отпуск, профиль

Удаление сотрудника — это деактивация, история посещаемости и зарплаты сохраняется.
Себя удалить/деактивировать нельзя.

## Старая база

Если база создавалась до появления Google-входа и сброса пароля, добавить таблицы:

```bash
mysql -u root -p hrms_db < database/migration_auth.sql
```

В свежем schema.sql они уже есть.

## Мелочи

- Пароли — bcrypt, запросы — prepared statements, формы — с CSRF-токеном
- Страницы входа переведены на ru/hy/en, переключатель в шапке
- Зарплата считается по окладу за период, можно добавлять бонусы и удержания

Используйте как хотите.
[Privacy Policy](PRIVACY.md)
