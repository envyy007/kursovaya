<?php
require_once __DIR__ . '/includes/db.php';

$orderId = (int)($_SESSION['last_order_id'] ?? 0);
if ($orderId < 1) {
    redirect('cart.php');
}

$orderQuery = $pdo->prepare('SELECT * FROM cps_orders WHERE id = ?');
$orderQuery->execute([$orderId]);
$order = $orderQuery->fetch();
if (!$order) {
    unset($_SESSION['last_order_id']);
    redirect('cart.php');
}

$itemsQuery = $pdo->prepare('SELECT product_name, unit_price, quantity, line_total FROM cps_order_items WHERE order_id = ? ORDER BY id');
$itemsQuery->execute([$orderId]);
$items = $itemsQuery->fetchAll();
unset($_SESSION['last_order_id']);

$pageTitle = 'Бронирование оформлено — CPS';
require __DIR__ . '/includes/header.php';
?>
<section class="order-success">
    <div class="order-success-mark">✓</div>
    <span class="eyebrow">Заявка сохранена</span>
    <h1>Спасибо! Заказ забронирован.</h1>
    <p>Номер бронирования: <strong>№<?= (int)$order['id'] ?></strong></p>
    <div class="order-meta">
        <div><span class="muted">Получение</span><br><strong><?= $order['fulfillment_method'] === 'pickup' ? 'Самовывоз' : 'Доставка' ?></strong></div>
        <div><span class="muted">Статус</span><br><strong>Новая заявка</strong></div>
        <?php if ($order['fulfillment_method'] === 'delivery'): ?>
            <div style="grid-column:1/-1"><span class="muted">Адрес доставки</span><br><strong><?= e($order['delivery_address']) ?></strong></div>
        <?php endif; ?>
    </div>
    <h2>Состав заказа</h2>
    <?php foreach ($items as $item): ?>
        <div class="checkout-item">
            <span><?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?></span>
            <strong><?= money($item['line_total']) ?></strong>
        </div>
    <?php endforeach; ?>
    <div class="cart-summary"><strong>Итого: <?= money($order['total']) ?></strong></div>
    <p class="muted">Онлайн-оплата не требуется. Заявка сохранена в базе магазина.</p>
    <a class="button" href="catalog.php">Вернуться в каталог</a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
