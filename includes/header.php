<?php
// Общая шапка публичных страниц. Она использует уже запущенную сессию из includes/db.php.
$pageTitle = $pageTitle ?? 'CPS — каталог электроники';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="index.php">CPS<span>.</span></a>
        <button class="menu-toggle" type="button" aria-label="Открыть меню">☰</button>
        <nav class="main-nav">
            <a href="index.php">Главная</a>
            <a href="catalog.php">Каталог товаров</a>
            <a href="categories.php">Категории</a>
            <a href="promotions.php">Акции</a>
            <a href="favorites.php">Избранное</a>
            <?php if (current_client_id()): ?>
                <a href="account.php">Личный кабинет</a>
                <a href="logout.php">Выход</a>
            <?php else: ?>
                <a href="login.php">Вход</a>
                <a href="register.php">Регистрация</a>
            <?php endif; ?>
            <?php if (is_staff()): ?>
                <a class="nav-admin" href="admin/index.php">Админ-панель</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">
    <?php show_message(); ?>
