<?php
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $productId = max(0, (int)($_POST['product_id'] ?? 0));

    if ($action === 'add' && $productId > 0) {
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        $statement = $pdo->prepare('SELECT id, name, quantity FROM cps_products WHERE id = ?');
        $statement->execute([$productId]);
        $product = $statement->fetch();

        if (!$product || (int)$product['quantity'] < 1) {
            set_message('Этот товар сейчас недоступен.', 'error');
        } else {
            $current = (int)($_SESSION['cart'][$productId] ?? 0);
            $requested = $current + $quantity;
            $allowed = min((int)$product['quantity'], $requested);
            $_SESSION['cart'][$productId] = $allowed;
            if ($allowed < $requested) {
                set_message('В корзину добавлено доступное количество товара: ' . $allowed . ' шт.', 'error');
            } else {
                set_message('Товар добавлен в корзину.');
            }
        }
        redirect('cart.php');
    }

    if ($action === 'update' && $productId > 0) {
        $quantity = max(0, (int)($_POST['quantity'] ?? 0));
        if ($quantity === 0) {
            unset($_SESSION['cart'][$productId]);
            set_message('Товар удалён из корзины.');
        } else {
            $statement = $pdo->prepare('SELECT quantity FROM cps_products WHERE id = ?');
            $statement->execute([$productId]);
            $available = $statement->fetchColumn();
            if ($available === false || (int)$available < 1) {
                unset($_SESSION['cart'][$productId]);
                set_message('Товар больше недоступен и удалён из корзины.', 'error');
            } else {
                $_SESSION['cart'][$productId] = min($quantity, (int)$available);
                set_message('Количество обновлено.');
            }
        }
        redirect('cart.php');
    }

    if ($action === 'remove' && $productId > 0) {
        unset($_SESSION['cart'][$productId]);
        set_message('Товар удалён из корзины.');
        redirect('cart.php');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        set_message('Корзина очищена.');
        redirect('cart.php');
    }
}

$cart = get_cart_products($pdo);
$pageTitle = 'Корзина — CPS';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div><span class="eyebrow">Ваш заказ</span><h1>Корзина</h1></div>
    <span class="muted"><?= (int)$cart['count'] ?> шт.</span>
</section>

<?php if (!$cart['items']): ?>
    <div class="cart-empty">
        <h2>Корзина пока пуста</h2>
        <p class="muted">Добавьте товары из каталога, чтобы забронировать их.</p>
        <a class="button" href="catalog.php">Перейти в каталог</a>
    </div>
<?php else: ?>
    <div class="cart-list">
        <?php foreach ($cart['items'] as $item): ?>
            <article class="cart-item">
                <a class="cart-item-photo" href="product.php?id=<?= (int)$item['id'] ?>">
                    <img src="<?= e(product_image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                </a>
                <div class="cart-item-main">
                    <h3><a href="product.php?id=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a></h3>
                    <div class="muted">
                        <?php if ((float)$item['discount_percent'] > 0): ?><del><?= money($item['original_price']) ?></del> · <?php endif; ?>
                        <?= money($item['price']) ?> за шт.
                    </div>
                    <?php if (!$item['is_available']): ?>
                        <p class="out-stock">Доступно сейчас: <?= (int)$item['quantity'] ?> шт. Измените количество.</p>
                    <?php else: ?>
                        <p class="stock">В наличии: <?= (int)$item['quantity'] ?> шт.</p>
                    <?php endif; ?>
                </div>
                <div class="cart-item-side">
                    <form class="cart-quantity-form" method="post">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                        <input type="number" name="quantity" min="0" max="<?= (int)$item['quantity'] ?>" value="<?= (int)$item['cart_quantity'] ?>" aria-label="Количество">
                        <button class="button button-small" type="submit" aria-label="Обновить количество">↻</button>
                    </form>
                    <strong class="cart-item-total"><?= money($item['line_total']) ?></strong>
                    <form method="post">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                        <button class="button button-light button-small" type="submit">Удалить</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php
    $allAvailable = true;
    foreach ($cart['items'] as $item) {
        if (!$item['is_available']) $allAvailable = false;
    }
    ?>
    <div class="cart-summary">
        <strong>Итого: <?= money($cart['total']) ?></strong>
        <div class="cart-actions">
            <form method="post">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="clear">
                <button class="button button-light" type="submit">Очистить корзину</button>
            </form>
            <?php if ($allAvailable): ?>
                <a class="button" href="checkout.php">Забронировать</a>
            <?php else: ?>
                <button class="button" type="button" disabled>Проверьте количество</button>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
