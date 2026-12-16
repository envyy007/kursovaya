<?php
require_once __DIR__ . '/includes/db.php';

$id = max(0, (int)($_GET['id'] ?? 0));
$product = getProductById($pdo, $id);
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Товар не найден';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><h1>Товар не найден</h1><a class="button" href="catalog.php">Вернуться в каталог</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Журнал просмотров используется для простой сортировки популярных товаров в каталоге.
$view = $pdo->prepare('INSERT INTO cps_views (product_id) VALUES (?)');
$view->execute([$id]);

$photosQuery = $pdo->prepare('SELECT filename FROM cps_product_images WHERE product_id = ? ORDER BY id');
$photosQuery->execute([$id]);
$photos = $photosQuery->fetchAll(PDO::FETCH_COLUMN);
$characteristics = getProductCharacteristics($pdo, $id);
$promotion = getProductPromotion($pdo, $id);
$favorite = false;

if (current_client_id()) {
    $check = $pdo->prepare('SELECT id FROM cps_favorites WHERE client_id = ? AND product_id = ?');
    $check->execute([current_client_id(), $id]);
    $favorite = (bool)$check->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['favorite_action'])) {
    require_client();
    verify_csrf();
    if ($_POST['favorite_action'] === 'add') {
        $statement = $pdo->prepare('INSERT IGNORE INTO cps_favorites (client_id, product_id) VALUES (?, ?)');
        $statement->execute([current_client_id(), $id]);
        set_message('Товар добавлен в избранное.');
    } else {
        $statement = $pdo->prepare('DELETE FROM cps_favorites WHERE client_id = ? AND product_id = ?');
        $statement->execute([current_client_id(), $id]);
        set_message('Товар удалён из избранного.');
    }
    redirect('product.php?id=' . $id);
}

$pageTitle = $product['name'] . ' — CPS';
$mainImage = product_image_url($product['image']);
$categoryLinks = [];
$categoryId = (int)$product['category_id'];
$categoryRows = $pdo->query('SELECT id, name, parent_id FROM cps_categories')->fetchAll();
$byId = [];
foreach ($categoryRows as $row) {
    $byId[(int)$row['id']] = $row;
}
while (isset($byId[$categoryId])) {
    array_unshift($categoryLinks, $byId[$categoryId]);
    $parent = $byId[$categoryId]['parent_id'];
    if ($parent === null) {
        break;
    }
    $categoryId = (int)$parent;
}

require __DIR__ . '/includes/header.php';
?>
<nav class="breadcrumbs">
    <a href="index.php">Главная</a>
    <?php foreach ($categoryLinks as $category): ?>
        <span>›</span><a href="catalog.php?category_id=<?= (int)$category['id'] ?>"><?= e($category['name']) ?></a>
    <?php endforeach; ?>
    <span>›</span><span><?= e($product['name']) ?></span>
</nav>

<div class="product-detail">
    <section class="gallery">
        <img class="gallery-main" id="gallery-main" src="<?= e($mainImage) ?>" alt="<?= e($product['name']) ?>">
        <div class="gallery-thumbs">
            <button type="button" class="thumb active" data-image="<?= e($mainImage) ?>">
                <img src="<?= e($mainImage) ?>" alt="Главное фото">
            </button>
            <?php foreach ($photos as $photo): ?>
                <button type="button" class="thumb" data-image="<?= e(product_image_url($photo)) ?>">
                    <img src="<?= e(product_image_url($photo)) ?>" alt="Дополнительное фото">
                </button>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="product-description">
        <span class="eyebrow"><?= e($product['category_name']) ?></span>
        <h1><?= e($product['name']) ?></h1>
        <?php if ($promotion): ?>
            <p class="promotion-note">Акция «<?= e($promotion['name']) ?>»: скидка <?= e($promotion['discount']) ?>%</p>
            <p><del class="muted"><?= money($product['price']) ?></del></p>
            <strong class="price big-price"><?= money(discounted_price($product['price'], $promotion['discount'])) ?></strong>
        <?php else: ?>
            <strong class="price big-price"><?= money($product['price']) ?></strong>
        <?php endif; ?>
        <p class="<?= $product['quantity'] > 0 ? 'stock' : 'out-stock' ?>">
            <?= $product['quantity'] > 0 ? 'В наличии: ' . (int)$product['quantity'] . ' шт.' : 'Нет в наличии' ?>
        </p>
        <p><?= nl2br(e($product['description'])) ?></p>
        <?php if ((int)$product['quantity'] > 0): ?>
            <form class="product-buy-form" action="cart.php" method="post">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <label for="buy-quantity">Количество</label>
                <input id="buy-quantity" type="number" name="quantity" value="1" min="1" max="<?= (int)$product['quantity'] ?>">
                <button class="button" type="submit">В корзину</button>
            </form>
        <?php else: ?>
            <p class="out-stock">Товар временно недоступен для заказа.</p>
        <?php endif; ?>
        <?php if (current_client_id()): ?>
            <form method="post">
                <?php csrf_field(); ?>
                <input type="hidden" name="favorite_action" value="<?= $favorite ? 'remove' : 'add' ?>">
                <button class="button" type="submit"><?= $favorite ? 'Убрать из избранного' : 'Добавить в избранное' ?></button>
            </form>
        <?php else: ?>
            <a class="button button-light" href="login.php">Войдите, чтобы добавить в избранное</a>
        <?php endif; ?>
    </section>
</div>

<section class="section">
    <h2>Характеристики</h2>
    <?php if ($characteristics): ?>
        <table class="data-table characteristics-table">
            <tbody>
            <?php foreach ($characteristics as $item): ?>
                <tr><th><?= e($item['name']) ?></th><td><?= e($item['value']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">Характеристики пока не добавлены.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
