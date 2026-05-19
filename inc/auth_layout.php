<?php
/**
 * Общая обёртка страниц входа и регистрации.
 * Перед подключением задайте: $authTab, $authHeading, $authLead (опционально).
 */
if (!isset($authTab)) {
    $authTab = 'login';
}
if (!isset($authHeading)) {
    $authHeading = 'Добро пожаловать';
}
if (!isset($authLead)) {
    $authLead = '';
}
?>
<section class="auth-layout" aria-label="Авторизация">
  <aside class="auth-aside">
    <p class="auth-aside__badge">Сервис заявок</p>
    <h2 class="auth-aside__title">ООО ТО «РАКУРС»</h2>
    <p class="auth-aside__text">Создавайте заявки на дизайн, печать и сопутствующие услуги. Отслеживайте статус и переписку с менеджером в одном месте.</p>
    <ul class="auth-aside__list">
      <li>Личный кабинет клиента</li>
      <li>Уведомления о статусах</li>
      <li>История заявок и комментарии</li>
    </ul>
  </aside>

  <div class="auth-main">
    <nav class="auth-tabs" aria-label="Вход и регистрация">
      <a href="<?php echo h(url('helpdesk/login.php')); ?>" class="auth-tabs__link<?php echo $authTab === 'login' ? ' is-active' : ''; ?>">Вход</a>
      <a href="<?php echo h(url('helpdesk/register.php')); ?>" class="auth-tabs__link<?php echo $authTab === 'register' ? ' is-active' : ''; ?>">Регистрация</a>
    </nav>

    <h2 class="auth-heading"><?php echo h($authHeading); ?></h2>
    <?php if ($authLead !== ''): ?>
    <p class="auth-lead"><?php echo h($authLead); ?></p>
    <?php endif; ?>
