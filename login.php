<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_ui.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $captchaAnswer = $_POST['captcha'] ?? '';
    $honeypot = trim($_POST['website'] ?? '');

    if (login_rate_limited($email)) {
        $error = t('Слишком много попыток. Попробуйте позже.');
    } elseif ($honeypot !== '' || !verify_captcha($captchaAnswer)) {
        $error = t('Проверка безопасности не пройдена. Обновите код и попробуйте снова.');
    } elseif ($email === '' || $password === '') {
        $error = t('Введите email и пароль.');
    } else {
        $stmt = $pdo->prepare(
            'SELECT u.*, r.name AS role_name FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password'])) {
            login_rate_failure($email);
            $error = t('Неверный email или пароль.');
        } elseif ($row['status'] !== 'active') {
            $error = t('Учётная запись деактивирована. Обратитесь к администратору.');
        } else {
            login_rate_clear($email);
            login_user($row);
            redirect('dashboard.php');
        }
    }
}

auth_page_start(t('Вход'), t('Система управления персоналом — вход в аккаунт'));
?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (getenv('HRMS_PORTABLE') === '1'): ?>
      <div class="demo">
        <strong><?= e(t('Демо-доступ')) ?></strong><br>
        admin@hrms.local / Admin123!<br>
        hr@hrms.local · manager@hrms.local · employee@hrms.local / Demo123!
      </div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label>Email</label>
        <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="username" required autofocus>
      </div>
      <div class="field">
        <label><?= e(t('Пароль')) ?></label>
        <input type="password" name="password" autocomplete="current-password" required>
      </div>
      <div class="auth-row"><a href="<?= BASE_URL ?>/forgot_password.php"><?= e(t('Забыли пароль?')) ?></a></div>
      <?php auth_captcha_box(); ?>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('Войти')) ?></button>
    </form>

    <?php auth_social_buttons(); ?>

    <?php if (REGISTRATION_ENABLED): ?>
      <p class="auth-switch"><?= e(t('Нет аккаунта?')) ?> <a href="<?= BASE_URL ?>/register.php"><?= e(t('Регистрация')) ?></a></p>
    <?php endif; ?>
<?php auth_page_end(); ?>
