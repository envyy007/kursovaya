<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Категории товаров — CPS';
$tree = getCategoryTree($pdo);
$counts = getCategoryCounts($pdo);

function printCategoryTree($items, $counts)
{
    if (!$items) {
        return;
    }
    echo '<ul class="category-tree">';
    foreach ($items as $item) {
        echo '<li><a href="catalog.php?category_id=' . (int)$item['id'] . '"><strong>' . e($item['name']) .
            '</strong> <span class="muted">(' . (int)($counts[$item['id']] ?? 0) . ')</span></a>';
        if (!empty($item['children'])) {
            printCategoryTree($item['children'], $counts);
        }
        echo '</li>';
    }
    echo '</ul>';
}
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading"><div><span class="eyebrow">Структура каталога</span><h1>Категории товаров</h1></div></section>
<div class="panel">
    <p class="muted">Число рядом с категорией учитывает товары в её подкатегориях.</p>
    <?php printCategoryTree($tree, $counts); ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
