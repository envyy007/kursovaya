<?php
require_once __DIR__ . '/db.php';
require_staff();
$pageTitle = $pageTitle ?? 'Администрирование CPS';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="index.php">CPS<span>.</span> / Admin</a>
        <a href="../index.php">Открыть сайт</a>
    </div>
</header>
<main class="container main-content">
<?php show_message(); ?>
<div class="admin-layout">
    <aside class="admin-menu">
        <h3>Панель управления</h3>
        <a href="index.php">Сводка</a>
        <a href="products.php">Товары</a>
        <a href="categories.php">Категории</a>
        <a href="suppliers.php">Поставщики</a>
        <a href="promotions.php">Акции</a>
        <a href="reports.php">Отчёты</a>
        <?php if (is_admin()): ?><a href="users.php">Сотрудники</a><?php endif; ?>
        <a href="logout.php">Выйти из админки</a>
    </aside>
    <section class="admin-content">
