<?php
require_once __DIR__ . '/includes/db.php';

$pageTitle = 'CPS — интернет-каталог магазина электроники';
$categories = $pdo->query('SELECT c.id, c.name, c.description, COUNT(p.id) AS product_count
    FROM cps_categories c
    LEFT JOIN cps_products p ON p.category_id IN (
        SELECT child.id FROM cps_categories child WHERE child.id = c.id OR child.parent_id = c.id
    )
    WHERE c.parent_id IS NULL
    GROUP BY c.id ORDER BY c.name')->fetchAll();

$popular = getProducts($pdo, ['sort' => 'popular', 'page' => 1]);
$popularProducts = array_slice($popular['items'], 0, 6);

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div>
        <span class="eyebrow">Техника для повседневной жизни</span>
        <h1>Интернет-каталог магазина электроники CPS</h1>
        <p>Сравнивайте характеристики, выбирайте подходящие устройства и находите актуальные предложения.</p>
        <a class="button" href="catalog.php">Перейти в каталог</a>
    </div>
    <form class="hero-search" action="catalog.php" method="get">
        <label for="quick-search">Что вы ищете?</label>
        <div class="search-line">
            <input id="quick-search" name="search" type="search" placeholder="Например, смартфон Samsung">
            <button type="submit">Найти</button>
        </div>
    </form>
</section>

<section class="section">
    <div class="section-heading">
        <div><span class="eyebrow">Разделы каталога</span><h2>Популярные категории</h2></div>
        <a href="categories.php">Все категории →</a>
    </div>
    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-card" href="catalog.php?category_id=<?= (int)$category['id'] ?>">
                <span class="category-symbol">⌘</span>
                <h3><?= e($category['name']) ?></h3>
                <span><?= (int)$category['product_count'] ?> товаров</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="section-heading">
        <div><span class="eyebrow">Выбор покупателей</span><h2>Популярные товары</h2></div>
        <a href="catalog.php?sort=popular">Весь каталог →</a>
    </div>
    <div class="product-grid">
        <?php foreach ($popularProducts as $product): ?>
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
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
