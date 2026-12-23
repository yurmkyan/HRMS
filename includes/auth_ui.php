<?php
function auth_page_start(string $title, string $subtitle = ''): void {
    $lang = current_language();
    ?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23398bd8'/%3E%3Ctext x='32' y='44' font-family='Arial,sans-serif' font-size='34' font-weight='bold' fill='white' text-anchor='middle'%3EH%3C/text%3E%3C/svg%3E">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <h1>🧩 HRMS</h1>
    <div class="language-switcher" style="margin:0 0 16px auto;width:fit-content;">
      <span><?= e(t('Язык')) ?>:</span>
      <a href="<?= e(language_url('hy')) ?>" class="<?= $lang === 'hy' ? 'active' : '' ?>">Հայ</a>
      <a href="<?= e(language_url('ru')) ?>" class="<?= $lang === 'ru' ? 'active' : '' ?>">Рус</a>
      <a href="<?= e(language_url('en')) ?>" class="<?= $lang === 'en' ? 'active' : '' ?>">Eng</a>
    </div>
    <p class="sub"><?= e($subtitle !== '' ? $subtitle : $title) ?></p>
    <?php foreach (flash_get() as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
<?php
}

function auth_page_end(): void {
    ?>
  </div>
</div>
</body>
</html>
<?php
}

function auth_captcha_box(): void {
    captcha_code();
    ?>
      <div class="captcha-box">
        <div class="captcha-label"><?= e(t('Введите код с картинки')) ?></div>
        <div class="captcha-code"><img src="<?= BASE_URL ?>/captcha.php?v=<?= time() ?>" alt="<?= e(t('Изображение проверки')) ?>"></div>
        <input type="text" name="captcha" maxlength="5" autocomplete="off" required aria-label="<?= e(t('Код безопасности')) ?>">
        <input class="captcha-trap" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      </div>
<?php
}

function auth_social_buttons(): void {
    if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
        return;
    }
    $google = '<svg viewBox="0 0 18 18" aria-hidden="true"><path fill="#4285F4" d="M17.64 9.2045c0-.6381-.0573-1.2518-.1636-1.8409H9v3.4814h4.8436c-.2086 1.125-.8427 2.0782-1.7959 2.7164v2.2581h2.9087c1.7018-1.5668 2.6836-3.874 2.6836-6.615z"/><path fill="#34A853" d="M9 18c2.43 0 4.4673-.806 5.9564-2.1805l-2.9087-2.2581c-.8059.54-1.8368.859-3.0477.859-2.3441 0-4.3282-1.5831-5.0359-3.7104H.9574v2.3318C2.4382 15.9832 5.4818 18 9 18z"/><path fill="#FBBC05" d="M3.9641 10.71c-.18-.54-.2822-1.1168-.2822-1.71s.1023-1.17.2823-1.71V4.9582H.9573A8.9965 8.9965 0 0 0 0 9c0 1.4523.3477 2.8268.9573 4.0418L3.9641 10.71z"/><path fill="#EA4335" d="M9 3.5795c1.3214 0 2.5077.4541 3.4405 1.346l2.5813-2.5814C13.4632.8918 11.426 0 9 0 5.4818 0 2.4382 2.0168.9573 4.9582L3.9641 7.29C4.6718 5.1627 6.6559 3.5795 9 3.5795z"/></svg>';
    ?>
    <div class="auth-divider"><span><?= e(t('Или')) ?></span></div>
    <div class="social-buttons">
      <a class="btn btn-social" href="<?= BASE_URL ?>/oauth/start.php"><?= $google ?><span><?= e(t('Войти через Google')) ?></span></a>
    </div>
<?php
}
