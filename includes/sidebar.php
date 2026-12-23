<?php
$user = current_user();
$role = $user['role'] ?? 'employee';
$current = basename($_SERVER['SCRIPT_NAME']);
function nav_active(string $file, string $current): string {
    return $current === $file ? 'active' : '';
}
?>
<aside class="sidebar" id="main-sidebar">
  <div class="brand"><span class="mark">🧩</span> <span class="text">HR<span>MS</span></span></div>

  <nav class="sidebar-nav">
  <a href="<?= BASE_URL ?>/dashboard.php" class="<?= nav_active('dashboard.php', $current) ?>"><span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg></span> <span class="label-text"><?= e(t('Дашборд')) ?></span></a>

  <div class="section-label label-text"><?= e(t('Кадры')) ?></div>
  <a href="<?= BASE_URL ?>/employees/list.php" class="<?= str_contains($_SERVER['SCRIPT_NAME'],'employees') ? 'active' : '' ?>"><span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"/><path d="M4.5 20c1-4 4-6 7.5-6s6.5 2 7.5 6"/></svg></span> <span class="label-text"><?= e(t('Сотрудники')) ?></span></a>
  <?php if (in_array($role, ['admin', 'hr'], true)): ?>
  <a href="<?= BASE_URL ?>/departments/list.php" class="<?= str_contains($_SERVER['SCRIPT_NAME'],'departments') ? 'active' : '' ?>"><span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M4 21V6l8-3 8 3v15"/><path d="M4 21h16"/><path d="M9 21v-5h6v5"/><path d="M9 10h.01M15 10h.01M9 14h.01M15 14h.01"/></svg></span> <span class="label-text"><?= e(t('Отделы')) ?></span></a>
  <?php endif; ?>

  <div class="section-label label-text"><?= e(t('Учёт времени')) ?></div>
  <a href="<?= BASE_URL ?>/attendance/index.php" class="<?= str_contains($_SERVER['SCRIPT_NAME'],'attendance') ? 'active' : '' ?>"><span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/></svg></span> <span class="label-text"><?= e(t('Посещаемость')) ?></span></a>
  <a href="<?= BASE_URL ?>/leave/list.php" class="<?= str_contains($_SERVER['SCRIPT_NAME'],'leave') ? 'active' : '' ?>"><span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="3.5" y="5" width="17" height="15" rx="2.2"/><path d="M3.5 9.5h17M8 3v4M16 3v4"/></svg></span> <span class="label-text"><?= e(t('Отпуска')) ?></span></a>

  <?php if ($role === 'admin'): ?>
  <div class="section-label label-text"><?= e(t('Финансы')) ?></div>
  <a href="<?= BASE_URL ?>/payroll/list.php" class="<?= str_contains($_SERVER['SCRIPT_NAME'],'payroll') ? 'active' : '' ?>"><span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="2.5" y="6" width="19" height="13" rx="2.2"/><path d="M2.5 10.5h19"/><path d="M6 15h4"/></svg></span> <span class="label-text"><?= e(t('Зарплата')) ?></span></a>
  <?php endif; ?>

  <?php if ($role === 'admin'): ?>
  <div class="section-label label-text"><?= e(t('Система')) ?></div>
  <a href="<?= BASE_URL ?>/users/list.php" class="<?= str_contains($_SERVER['SCRIPT_NAME'],'users') ? 'active' : '' ?>"><span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 13.5a7.6 7.6 0 0 0 0-3l2-1.6-2-3.4-2.4.7a7.6 7.6 0 0 0-2.6-1.5L14 2h-4l-.4 2.7a7.6 7.6 0 0 0-2.6 1.5l-2.4-.7-2 3.4 2 1.6a7.6 7.6 0 0 0 0 3l-2 1.6 2 3.4 2.4-.7a7.6 7.6 0 0 0 2.6 1.5L10 22h4l.4-2.7a7.6 7.6 0 0 0 2.6-1.5l2.4.7 2-3.4-2-1.6z"/></svg></span> <span class="label-text"><?= e(t('Пользователи')) ?></span></a>
  <?php endif; ?>
  </nav>

  <div class="sidebar-account">
    <a href="<?= BASE_URL ?>/profile.php"><span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.6"/><path d="M4.5 20c1-4 4-6 7.5-6s6.5 2 7.5 6"/></svg></span> <span class="label-text"><?= e(t('Мой профиль')) ?></span></a>
    <form method="post" action="<?= BASE_URL ?>/logout.php">
      <?= csrf_field() ?>
      <button type="submit" class="logout"><span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg></span> <span class="label-text"><?= e(t('Выйти')) ?></span></button>
    </form>
  </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>
