<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($pageTitle) ? h($pageTitle) : 'Сайт гостиницы' ?></title>
  <link rel="stylesheet" href="/site4/style.css">
</head>
<body>
  <header class="topbar">
    <nav>
      <a href="/site4/index.php">Главная</a>
      <a href="/site4/info.php">О проекте</a>
      <a href="/site4/gallery.php">Галерея</a>
      <a href="/site4/temp_rooms.php">Управление номерами</a>
      <a href="/site4/booking.php">Бронь</a>
      <a href="/site4/guestbook.php">Гостевая</a>
      <a href="/site4/contacts.php">Контакты</a>
      <?php if (isAuth()): ?>
        <a href="/site4/profile.php">Личный кабинет</a>
        <a href="/site4/logout.php">Выход</a>
      <?php else: ?>
        <a href="/site4/login.php">Вход</a>
        <a href="/site4/register.php">Регистрация</a>
      <?php endif; ?>
    </nav>
  </header>
  <main class="container">
