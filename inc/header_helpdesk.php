<?php
if (!isset($nav)) {
    $nav = '';
}
if (!isset($pageTitle)) {
    $pageTitle = 'Сервис заявок';
}
$hdUser = auth_user();
$hdUnread = $hdUser ? unread_notifications_count((int) $hdUser['id']) : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#152a45">
  <title><?php echo h($pageTitle); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=PT+Sans:ital,wght@0,400;0,600;0,700;1,400&family=PT+Serif:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo h(url('style.css')); ?>">
</head>
<body>

<header class="site-header">
  <div class="wrap">
    <h1 class="site-title"><a href="<?php echo h(url('index.php')); ?>" class="header-link">ООО ТО «РАКУРС»</a></h1>
    <p class="site-sub">Сервис обработки заявок</p>
    <?php if ($hdUser): ?>
    <p class="user-bar">
      <?php echo h($hdUser['full_name']); ?>
      <span class="role-badge role-<?php echo h($hdUser['role']); ?>"><?php echo h(role_label($hdUser['role'])); ?></span>
      <a href="<?php echo h(url('helpdesk/logout.php')); ?>" class="link-quiet">Выйти</a>
    </p>
    <?php endif; ?>
  </div>
</header>

<div class="wrap<?php echo in_array($nav, ['login', 'register'], true) ? ' wrap--auth' : ''; ?>">
  <?php if (!in_array($nav, ['login', 'register'], true)): ?>
  <ul class="tabs">
    <li><a href="<?php echo h(url('index.php')); ?>">Сайт</a></li>
    <?php if ($hdUser): ?>
    <li><a href="<?php echo h(url('helpdesk/tickets.php')); ?>" class="<?php echo $nav === 'tickets' ? 'active' : ''; ?>">Заявки</a></li>
    <li><a href="<?php echo h(url('helpdesk/ticket_new.php')); ?>" class="<?php echo $nav === 'new' ? 'active' : ''; ?>">Новая заявка</a></li>
    <li>
      <a href="<?php echo h(url('helpdesk/notifications.php')); ?>" class="<?php echo $nav === 'notify' ? 'active' : ''; ?>">
        Уведомления<?php if ($hdUnread > 0): ?><span class="badge-count"><?php echo (int) $hdUnread; ?></span><?php endif; ?>
      </a>
    </li>
    <?php else: ?>
    <li><a href="<?php echo h(url('helpdesk/login.php')); ?>" class="<?php echo $nav === 'login' ? 'active' : ''; ?>">Вход</a></li>
    <li><a href="<?php echo h(url('helpdesk/register.php')); ?>" class="<?php echo $nav === 'register' ? 'active' : ''; ?>">Регистрация</a></li>
    <?php endif; ?>
  </ul>
  <?php endif; ?>
