<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_ui.php';

if (is_logged_in()) {
    redirect('profile.php');
}

const RESET_TTL_SECONDS = 3600;

$error = '';
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (rate_blocked('reset', $email) || rate_blocked('reset-ip', '')) {
        $error = t('Слишком много запросов. Попробуйте позже.');
    } elseif (trim($_POST['website'] ?? '') !== '' || !verify_captcha($_POST['captcha'] ?? '')) {
        $error = t('Проверка безопасности не пройдена. Обновите код и попробуйте снова.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = t('Укажите корректный email.');
    } else {
        rate_hit('reset', $email, 3, 900, 900);
        rate_hit('reset-ip', '', 15, 3600, 3600);

        $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = ? OR expires_at < ?')
                ->execute([$user['id'], date('Y-m-d H:i:s')]);
            $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                ->execute([$user['id'], hash('sha256', $token), date('Y-m-d H:i:s', time() + RESET_TTL_SECONDS)]);

            $link = site_url('reset_password.php') . '?token=' . $token;
            $subject = t('Сброс пароля') . ' — ' . APP_NAME;
            $html = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#1c2c42">'
                . '<h2>🧩 ' . e(APP_NAME) . '</h2>'
                . '<p>' . e(t('Вы запросили сброс пароля в системе HRMS. Нажмите на кнопку ниже, чтобы задать новый пароль. Ссылка действует 1 час.')) . '</p>'
                . '<p style="margin:24px 0"><a href="' . e($link) . '" style="background:#398bd8;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:bold">' . e(t('Сбросить пароль')) . '</a></p>'
                . '<p style="font-size:12px;color:#667">' . e($link) . '</p>'
                . '<p style="font-size:13px;color:#667">' . e(t('Если вы не запрашивали сброс, просто проигнорируйте это письмо.')) . '</p></div>';
            $text = t('Вы запросили сброс пароля в системе HRMS. Нажмите на кнопку ниже, чтобы задать новый пароль. Ссылка действует 1 час.') . "\n\n" . $link . "\n\n" . t('Если вы не запрашивали сброс, просто проигнорируйте это письмо.');

            if (!send_mail($user['email'], $subject, $html, $text)) {
                error_log('HRMS: could not send password reset e-mail to user #' . $user['id']);
                if (APP_DEBUG) {
                    flash_set('warning', 'DEBUG (mail not sent): ' . $link);
                }
            }
        }
        $sent = true;
    }
}

auth_page_start(t('Восстановление пароля'), t('Введите email — мы отправим ссылку для сброса пароля.'));
?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($sent): ?>
      <div class="alert alert-success"><?= e(t('Если такой email зарегистрирован, мы отправили на него письмо со ссылкой для сброса пароля. Ссылка действует 1 час.')) ?></div>
    <?php else: ?>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="field">
          <label>Email</label>
          <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email" required autofocus>
        </div>
        <?php auth_captcha_box(); ?>
        <button class="btn btn-primary btn-block" type="submit"><?= e(t('Отправить ссылку')) ?></button>
      </form>
      <?php auth_social_buttons(); ?>
    <?php endif; ?>

    <p class="auth-switch"><a href="<?= BASE_URL ?>/login.php">← <?= e(t('Вернуться ко входу')) ?></a></p>
<?php auth_page_end(); ?>
