<?php
require_once __DIR__ . '/paths.php';
if (!isset($nav)) {
    $nav = '';
}
if (!isset($pageTitle)) {
    $pageTitle = 'ООО ТО «РАКУРС»';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#152a45">
  <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=PT+Sans:ital,wght@0,400;0,600;0,700;1,400&family=PT+Serif:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo htmlspecialchars(url('style.css'), ENT_QUOTES, 'UTF-8'); ?>">
</head>
<body>

<header class="site-header">
  <div class="wrap">
    <h1 class="site-title">ООО ТО «РАКУРС»</h1>
    <p class="site-sub">Общество с ограниченной ответственностью</p>
  </div>
</header>

<div class="wrap">
  <ul class="tabs">
    <li><a href="<?php echo htmlspecialchars(url('index.php'), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $nav === 'index' ? 'active' : ''; ?>">Организация</a></li>
    <li><a href="<?php echo htmlspecialchars(url('activities.php'), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $nav === 'activities' ? 'active' : ''; ?>">Виды деятельности</a></li>
    <li><a href="<?php echo htmlspecialchars(url('contacts.php'), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $nav === 'contacts' ? 'active' : ''; ?>">Контакты</a></li>
    <li><a href="<?php echo htmlspecialchars(url('helpdesk/login.php'), ENT_QUOTES, 'UTF-8'); ?>" class="<?php echo $nav === 'helpdesk' ? 'active' : ''; ?>">Заявки</a></li>
  </ul>
