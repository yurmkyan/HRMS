<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/oauth.php';

$provider = 'google';
if (!oauth_configured($provider)) {
    redirect('login.php');
}

$saved = $_SESSION['oauth_state'] ?? null;
unset($_SESSION['oauth_state']);

if (isset($_GET['error'])) {
    flash_set('warning', t('Вход отменён.'));
    redirect('login.php');
}

$stateOk = is_array($saved)
    && ($saved['provider'] ?? '') === $provider
    && (int)($saved['created'] ?? 0) >= time() - 600
    && hash_equals((string)($saved['value'] ?? ''), (string)($_GET['state'] ?? ''));
$code = (string)($_GET['code'] ?? '');

if (!$stateOk || $code === '') {
    flash_set('danger', t('Не удалось войти через Google. Попробуйте ещё раз.'));
    redirect('login.php');
}

$profile = oauth_fetch_profile($provider, $code, (string)($saved['verifier'] ?? ''));
if (!$profile) {
    flash_set('danger', t('Не удалось войти через Google. Попробуйте ещё раз.'));
    redirect('login.php');
}

$result = oauth_resolve_user($pdo, $provider, $profile);
switch ($result['status']) {
    case 'ok':
        login_user($result['user']);
        redirect('dashboard.php');
    case 'pending':
        flash_set('warning', t('Ваш аккаунт ожидает активации HR или администратором.'));
        break;
    case 'no_email':
        flash_set('danger', t('Google не передал подтверждённый email. Войдите другим способом.'));
        break;
    default:
        flash_set('danger', t('Регистрация отключена.'));
}
redirect('login.php');
