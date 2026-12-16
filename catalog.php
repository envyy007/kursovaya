<?php
require_once __DIR__ . '/includes/db.php';

$pageTitle = 'Каталог товаров CPS';
$filters = [
    'category_id' => (int)($_GET['category_id'] ?? 0),
    'price_min' => trim($_GET['price_min'] ?? ''),
    'price_max' => trim($_GET['price_max'] ?? ''),
    'brand' => trim($_GET['brand'] ?? ''),
    'in_stock' => !empty($_GET['in_stock']) ? 1 : 0,
    'search' => trim($_GET['search'] ?? ''),
    'sort' => $_GET['sort'] ?? 'popular',
    'page' => max(1, (int)($_GET['page'] ?? 1))
];

$products = getProducts($pdo, $filters);
$categories = getCategoryTree($pdo);
$categoryCounts = getCategoryCounts($pdo);
$brands = $pdo->query("SELECT DISTINCT value FROM cps_characteristics WHERE name = 'Бренд' ORDER BY value")->fetchAll(PDO::FETCH_COLUMN);
$queryForPages = $_GET;
unset($queryForPages['page']);

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div><span class="eyebrow">Подберите устройство</span><h1>Каталог товаров</h1></div>
    <span class="muted">Найдено: <?= (int)$products['total'] ?></span>
</div>

<div class="catalog-layout">
    <aside class="filter-panel">
        <h2>Фильтры</h2>
        <form method="get" action="catalog.php" class="filter-form">
            <label>Категория</label>
            <select name="category_id">
                <option value="0">Все категории</option>
                <?php foreach (getFlatCategories($pdo) as $category): ?>
                    <option value="<?= (int)$category['id'] ?>" <?= $filters['category_id'] === (int)$category['id'] ? 'selected' : '' ?>>
                        <?= str_repeat('— ', (int)$category['level']) . e($category['name']) ?> (<?= (int)($categoryCounts[$category['id']] ?? 0) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Цена, ₽</label>
            <div class="price-fields">
                <input type="number" min="0" step="0.01" name="price_min" placeholder="От" value="<?= e($filters['price_min']) ?>">
                <input type="number" min="0" step="0.01" name="price_max" placeholder="До" value="<?= e($filters['price_max']) ?>">
            </div>

            <label for="brand">Бренд</label>
            <select id="brand" name="brand">
                <option value="">Все бренды</option>
                <?php foreach ($brands as $brand): ?>
                    <option value="<?= e($brand) ?>" <?= $filters['brand'] === $brand ? 'selected' : '' ?>><?= e($brand) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="checkbox-label">
                <input type="checkbox" name="in_stock" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>>
                Только в наличии
            </label>
            <input type="hidden" name="search" value="<?= e($filters['search']) ?>">
            <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
            <button type="submit" class="button button-full">Применить</button>
            <a class="button button-light button-full" href="catalog.php">Сбросить</a>
        </form>
    </aside>

    <section class="catalog-results">
        <form method="get" action="catalog.php" class="catalog-toolbar">
            <?php foreach (['category_id', 'price_min', 'price_max', 'brand', 'in_stock'] as $key): ?>
                <?php if (!empty($_GET[$key])): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($_GET[$key]) ?>"><?php endif; ?>
            <?php endforeach; ?>
            <input type="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Поиск по названию и характеристикам">
            <select name="sort" onchange="this.form.submit()">
                <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>По популярности</option>
                <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Сначала дешевле</option>
                <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Сначала дороже</option>
                <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>По названию</option>
            </select>
            <button class="button button-small" type="submit">Найти</button>
        </form>

        <?php if (!$products['items']): ?>
            <div class="empty-state">
                <h2>Товары не найдены</h2>
                <p>Попробуйте изменить условия поиска или сбросить фильтры.</p>
                <a class="button" href="catalog.php">Сбросить фильтры</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products['items'] as $product): ?>
                    <article class="product-card">
                        <a class="product-photo" href="product.php?id=<?= (int)$product['id'] ?>">
                            <img src="<?= e(product_image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                            <?php if ($product['has_promo']): ?><span class="sale-badge">Акция</span><?php endif; ?>
                        </a>
                        <div class="product-info">
                            <span class="muted"><?= e($product['category_name']) ?></span>
                            <h3><a href="product.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a></h3>
                            <strong class="price"><?= money($product['price']) ?></strong>
                            <span class="<?= $product['quantity'] > 0 ? 'stock' : 'out-stock' ?>">
                                <?= $product['quantity'] > 0 ? 'В наличии' : 'Нет в наличии' ?>
                            </span>
                            <a class="button button-light button-small" href="product.php?id=<?= (int)$product['id'] ?>">Подробнее</a>
                    <?php render_cart_button((int)$product['id'], (int)$product['quantity']); ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php render_pagination($products['page'], $products['pages'], $queryForPages); ?>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
