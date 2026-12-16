<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Акции — CPS';
$promotions = $pdo->query('SELECT * FROM cps_promotions
    WHERE date_start <= CURDATE() AND date_end >= CURDATE()
    ORDER BY date_end ASC')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading"><div><span class="eyebrow">Специальные предложения</span><h1>Акции CPS</h1></div></section>
<?php if (!$promotions): ?>
    <div class="empty-state"><h2>Сейчас активных акций нет</h2><p>Загляните сюда позже.</p></div>
<?php endif; ?>
<?php foreach ($promotions as $promotion): ?>
    <?php
    $statement = $pdo->prepare('SELECT p.id, p.name, p.price, p.image, p.quantity
        FROM cps_products p
        JOIN cps_promotion_products pp ON pp.product_id = p.id
        WHERE pp.promotion_id = ? ORDER BY p.name');
    $statement->execute([$promotion['id']]);
    $products = $statement->fetchAll();
    ?>
    <section class="panel section">
        <div class="section-heading">
            <div><span class="eyebrow">Скидка <?= e($promotion['discount']) ?>%</span><h2><?= e($promotion['name']) ?></h2></div>
            <span class="status active">Активна до <?= e(date('d.m.Y', strtotime($promotion['date_end']))) ?></span>
        </div>
        <p><?= nl2br(e($promotion['description'])) ?></p>
        <p class="muted">Период: <?= e(date('d.m.Y', strtotime($promotion['date_start']))) ?> — <?= e(date('d.m.Y', strtotime($promotion['date_end']))) ?></p>
        <?php if ($products): ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <article class="product-card">
                        <a class="product-photo" href="product.php?id=<?= (int)$product['id'] ?>">
                            <img src="<?= e(product_image_url($product['image'])) ?>" alt="<?= e($product['name']) ?>">
                        </a>
                        <div class="product-info">
                            <h3><a href="product.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a></h3>
                            <del class="muted"><?= money($product['price']) ?></del>
                            <strong class="price"><?= money(discounted_price($product['price'], $promotion['discount'])) ?></strong>
                            <span class="<?= $product['quantity'] > 0 ? 'stock' : 'out-stock' ?>"><?= $product['quantity'] > 0 ? 'В наличии' : 'Нет в наличии' ?></span>
                            <?php render_cart_button((int)$product['id'], (int)$product['quantity']); ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted">К этой акции пока не привязаны товары.</p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
