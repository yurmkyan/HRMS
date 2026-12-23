<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/oauth.php';

$provider = 'google';
if (!oauth_configured($provider)) {
    flash_set('warning', t('Вход через Google ещё не настроен администратором.'));
    redirect('login.php');
}
header('Location: ' . oauth_authorize_url($provider));
exit;
