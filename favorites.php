<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Избранное — CPS';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_client();
    verify_csrf();
    $productId = max(0, (int)($_POST['product_id'] ?? 0));
    if ($productId > 0) {
        $delete = $pdo->prepare('DELETE FROM cps_favorites WHERE client_id = ? AND product_id = ?');
        $delete->execute([current_client_id(), $productId]);
        set_message('Товар удалён из избранного.');
    }
    redirect('favorites.php');
}

require __DIR__ . '/includes/header.php';
?>
<section class="page-heading"><div><span class="eyebrow">Сохранённые товары</span><h1>Избранное</h1></div></section>
<?php if (!current_client_id()): ?>
    <div class="empty-state"><h2>Войдите, чтобы пользоваться избранным</h2><p>Список избранного сохраняется в вашем аккаунте.</p><a class="button" href="login.php">Войти</a></div>
<?php else: ?>
    <?php
    $statement = $pdo->prepare('SELECT p.*, c.name AS category_name FROM cps_favorites f
        JOIN cps_products p ON p.id = f.product_id
        LEFT JOIN cps_categories c ON c.id = p.category_id
        WHERE f.client_id = ? ORDER BY f.id DESC');
    $statement->execute([current_client_id()]);
    $items = $statement->fetchAll();
    ?>
    <?php if (!$items): ?>
        <div class="empty-state"><h2>Пока ничего не добавлено</h2><a class="button" href="catalog.php">Открыть каталог</a></div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($items as $product): ?>
                <article class="product-card">
                    <a class="product-photo" href="product.php?id=<?= (int)$product['id'] ?>"><img src="<?= e(product_image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>"></a>
                    <div class="product-info">
                        <span class="muted"><?= e($product['category_name']) ?></span>
                        <h3><a href="product.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a></h3>
                        <strong class="price"><?= money($product['price']) ?></strong>
                        <form method="post" data-confirm="Убрать товар из избранного?">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                            <button class="button button-light button-small" type="submit">Убрать</button>
                        </form>
                        <?php render_cart_button((int)$product['id'], (int)$product['quantity']); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
