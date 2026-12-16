<?php
require_once __DIR__ . '/../includes/db.php';
require_staff();
$pageTitle = 'Панель управления — CPS';
$stats = [
    'Товары' => (int)$pdo->query('SELECT COUNT(*) FROM cps_products')->fetchColumn(),
    'Категории' => (int)$pdo->query('SELECT COUNT(*) FROM cps_categories')->fetchColumn(),
    'Покупатели' => (int)$pdo->query('SELECT COUNT(*) FROM cps_clients')->fetchColumn(),
    'Просмотры' => (int)$pdo->query('SELECT COUNT(*) FROM cps_views')->fetchColumn()
];
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Рабочее место</span><h1>Здравствуйте, <?= e($_SESSION['staff_name'] ?? 'сотрудник') ?>!</h1></div><span class="status active"><?= e($_SESSION['staff_role']) ?></span></div>
<div class="category-grid">
    <?php foreach ($stats as $label => $value): ?>
        <div class="category-card"><span class="eyebrow"><?= e($label) ?></span><h2><?= $value ?></h2></div>
    <?php endforeach; ?>
</div>
<div class="panel section">
    <h2>Быстрые действия</h2>
    <div class="form-actions">
        <a class="button" href="products.php?action=add">Добавить товар</a>
        <a class="button button-light" href="categories.php?action=add">Добавить категорию</a>
        <a class="button button-light" href="promotions.php?action=add">Создать акцию</a>
        <a class="button button-light" href="reports.php">Открыть отчёты</a>
    </div>
    <p class="muted">Раздел сотрудников доступен только пользователям с ролью «admin».</p>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
