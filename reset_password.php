<?php
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_ui.php';

if (is_logged_in()) {
    redirect('profile.php');
}

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$tokenHash = hash('sha256', $token);
$now = date('Y-m-d H:i:s');

$stmt = $pdo->prepare(
    "SELECT pr.id, pr.user_id FROM password_resets pr
     JOIN users u ON u.id = pr.user_id
     WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > ? AND u.status = 'active' LIMIT 1"
);
$stmt->execute([$tokenHash, $now]);
$reset = preg_match('/^[a-f0-9]{64}$/', $token) ? $stmt->fetch() : false;

if (!$reset) {
    flash_set('danger', t('Ссылка для сброса недействительна или устарела. Запросите новую.'));
    redirect('forgot_password.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (strlen($password) < 8) {
        $error = t('Пароль должен содержать минимум 8 символов.');
    } elseif ($password !== $confirm) {
        $error = t('Пароли не совпадают.');
    } else {
        $pdo->beginTransaction();
        try {
            $claim = $pdo->prepare('UPDATE password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL AND expires_at > ?');
            $claim->execute([$now, $reset['id'], $now]);
            if ($claim->rowCount() !== 1) {
                throw new RuntimeException('token already used');
            }
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_BCRYPT), $reset['user_id']]);
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$reset['user_id']]);
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            flash_set('danger', t('Ссылка для сброса недействительна или устарела. Запросите новую.'));
            redirect('forgot_password.php');
        }
        flash_set('success', t('Пароль изменён. Теперь вы можете войти.'));
        redirect('login.php');
    }
}

auth_page_start(t('Новый пароль'), t('Восстановление пароля'));
?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="field">
        <label><?= e(t('Новый пароль')) ?></label>
        <input type="password" name="password" autocomplete="new-password" minlength="8" required autofocus>
      </div>
      <div class="field">
        <label><?= e(t('Повторите пароль')) ?></label>
        <input type="password" name="password_confirm" autocomplete="new-password" minlength="8" required>
      </div>
      <button class="btn btn-primary btn-block" type="submit"><?= e(t('Сохранить пароль')) ?></button>
    </form>

    <p class="auth-switch"><a href="<?= BASE_URL ?>/login.php">← <?= e(t('Вернуться ко входу')) ?></a></p>
<?php auth_page_end(); ?>
