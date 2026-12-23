<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_ui.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}
if (!REGISTRATION_ENABLED) {
    flash_set('warning', t('Регистрация отключена.'));
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (rate_blocked('register', '')) {
        $error = t('Слишком много запросов. Попробуйте позже.');
    } elseif (trim($_POST['website'] ?? '') !== '' || !verify_captcha($_POST['captcha'] ?? '')) {
        $error = t('Проверка безопасности не пройдена. Обновите код и попробуйте снова.');
    } elseif ($name === '' || mb_strlen($name) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $error = t('Укажите имя, корректный email и пароль.');
    } elseif (strlen($password) < 8) {
        $error = t('Пароль должен содержать минимум 8 символов.');
    } elseif ($password !== $confirm) {
        $error = t('Пароли не совпадают.');
    } else {
        rate_hit('register', '', 10, 3600, 3600);
        $exists = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            $error = t('Пользователь с таким email уже существует.');
        } else {
            $roleId = (int)$pdo->query("SELECT id FROM roles WHERE name = 'employee' LIMIT 1")->fetchColumn();
            $pdo->prepare("INSERT INTO users (full_name, email, password, role_id, status) VALUES (?, ?, ?, ?, 'inactive')")
                ->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), $roleId]);
            flash_set('success', t('Заявка отправлена. Аккаунт будет активирован HR или администратором после проверки.'));
            redirect('login.php');
        }
    }
}

auth_page_start(t('Регистрация'), t('Создать аккаунт'));
?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label><?= e(t('Полное имя')) ?></label>
        <input type="text" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" maxlength="150" autocomplete="name" required autofocus>
      </div>
      <div class="field">
        <label>Email</label>
        <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" maxlength="150" autocomplete="email" required>
      </div>
      <div class="field">
        <label><?= e(t('Пароль')) ?></label>
        <input type="password" name="password" autocomplete="new-password" minlength="8" required>
      </div>
      <div class="field">
        <label><?= e(t('Подтвердите пароль')) ?></label>
        <input type="password" name="password_confirm" autocomplete="new-password" minlength="8" required>
      </div>
      <?php auth_captcha_box(); ?>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('Зарегистрироваться')) ?></button>
    </form>

    <?php auth_social_buttons(); ?>

    <p class="auth-switch"><?= e(t('Уже есть аккаунт?')) ?> <a href="<?= BASE_URL ?>/login.php"><?= e(t('Войти')) ?></a></p>
<?php auth_page_end(); ?>
