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
            <a class="cart-nav" href="cart.php" aria-label="Корзина" title="Корзина">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M3 3h2l2.2 11.1a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 7H6"/>
                    <circle cx="10" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>
                </svg>
                <?php if (cart_count() > 0): ?><span class="cart-count"><?= cart_count() ?></span><?php endif; ?>
            </a>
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
