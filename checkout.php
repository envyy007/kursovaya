<?php
require_once __DIR__ . '/includes/db.php';

$cart = get_cart_products($pdo);
if (!$cart['items']) {
    set_message('Сначала добавьте товары в корзину.', 'error');
    redirect('cart.php');
}

$errors = [];
$data = [
    'customer_name' => '',
    'phone' => '',
    'email' => '',
    'fulfillment_method' => 'pickup',
    'delivery_address' => ''
];

if (current_client_id()) {
    $clientQuery = $pdo->prepare('SELECT full_name, phone, email, address FROM cps_clients WHERE id = ?');
    $clientQuery->execute([current_client_id()]);
    $client = $clientQuery->fetch();
    if ($client) {
        $data['customer_name'] = $client['full_name'];
        $data['phone'] = $client['phone'];
        $data['email'] = $client['email'];
        $data['delivery_address'] = $client['address'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = [
        'customer_name' => trim($_POST['customer_name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'fulfillment_method' => $_POST['fulfillment_method'] ?? 'pickup',
        'delivery_address' => trim($_POST['delivery_address'] ?? '')
    ];

    if ($data['customer_name'] === '') $errors[] = 'Укажите имя и фамилию.';
    if ($data['phone'] === '') $errors[] = 'Укажите номер телефона.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Укажите корректный email.';
    if (!in_array($data['fulfillment_method'], ['pickup', 'delivery'], true)) $errors[] = 'Выберите способ получения.';
    if ($data['fulfillment_method'] === 'delivery' && $data['delivery_address'] === '') {
        $errors[] = 'Для доставки укажите адрес.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $cartSession = $_SESSION['cart'] ?? [];
            $ids = [];
            foreach ($cartSession as $id => $quantity) {
                if ((int)$id > 0 && (int)$quantity > 0) $ids[] = (int)$id;
            }
            if (!$ids) {
                throw new RuntimeException('Корзина пуста.');
            }

            // Блокируем строки товаров до завершения транзакции, чтобы два клиента
            // не смогли одновременно забронировать последний остаток.
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $lock = $pdo->prepare(
                'SELECT p.id, p.name, p.price, p.quantity,
                    COALESCE((
                        SELECT pr.discount
                        FROM cps_promotions pr
                        JOIN cps_promotion_products pp ON pp.promotion_id = pr.id
                        WHERE pp.product_id = p.id AND pr.date_start <= CURDATE() AND pr.date_end >= CURDATE()
                        ORDER BY pr.discount DESC LIMIT 1
                    ), 0) AS active_discount
                 FROM cps_products p WHERE p.id IN (' . $marks . ') ORDER BY p.id FOR UPDATE'
            );
            $lock->execute($ids);
            $products = [];
            foreach ($lock->fetchAll() as $product) {
                $products[(int)$product['id']] = $product;
            }

            $orderLines = [];
            $total = 0.0;
            foreach ($cartSession as $id => $quantity) {
                $id = (int)$id;
                $quantity = (int)$quantity;
                if ($id < 1 || $quantity < 1) continue;
                if (!isset($products[$id])) {
                    $errors[] = 'Один из товаров больше не существует. Обновите корзину.';
                    continue;
                }
                if ((int)$products[$id]['quantity'] < $quantity) {
                    $errors[] = 'Недостаточно товара «' . $products[$id]['name'] . '». Доступно: ' . (int)$products[$id]['quantity'] . ' шт.';
                    continue;
                }
                $originalPrice = (float)$products[$id]['price'];
                $discount = (float)$products[$id]['active_discount'];
                $unitPrice = $discount > 0 ? discounted_price($originalPrice, $discount) : $originalPrice;
                $lineTotal = $unitPrice * $quantity;
                $orderLines[] = [
                    'id' => $id,
                    'name' => $products[$id]['name'],
                    'price' => $unitPrice,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal
                ];
                $total += $lineTotal;
            }

            if ($errors || !$orderLines) {
                $pdo->rollBack();
            } else {
                $clientId = current_client_id();
                if ($clientId) {
                    $clientExists = $pdo->prepare('SELECT id FROM cps_clients WHERE id = ?');
                    $clientExists->execute([$clientId]);
                    if (!$clientExists->fetchColumn()) $clientId = null;
                }

                $insertOrder = $pdo->prepare(
                    'INSERT INTO cps_orders
                    (client_id, customer_name, phone, email, fulfillment_method, delivery_address, total)
                    VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $insertOrder->execute([
                    $clientId,
                    $data['customer_name'],
                    $data['phone'],
                    $data['email'],
                    $data['fulfillment_method'],
                    $data['fulfillment_method'] === 'delivery' ? $data['delivery_address'] : null,
                    $total
                ]);
                $orderId = (int)$pdo->lastInsertId();

                $insertLine = $pdo->prepare(
                    'INSERT INTO cps_order_items
                    (order_id, product_id, product_name, unit_price, quantity, line_total)
                    VALUES (?, ?, ?, ?, ?, ?)'
                );
                $reserveStock = $pdo->prepare(
                    'UPDATE cps_products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?'
                );

                foreach ($orderLines as $line) {
                    $insertLine->execute([
                        $orderId, $line['id'], $line['name'], $line['price'], $line['quantity'], $line['line_total']
                    ]);
                    $reserveStock->execute([$line['quantity'], $line['id'], $line['quantity']]);
                    if ($reserveStock->rowCount() !== 1) {
                        throw new RuntimeException('Остаток одного из товаров изменился. Повторите бронирование.');
                    }
                }

                $pdo->commit();
                $_SESSION['cart'] = [];
                $_SESSION['last_order_id'] = $orderId;
                redirect('order_success.php');
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (!$errors) {
                $errors[] = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Не удалось сохранить бронирование. Проверьте подключение к базе данных и повторите попытку.';
            }
        }
    }
}

$cart = get_cart_products($pdo);
$pageTitle = 'Бронирование — CPS';
require __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div><span class="eyebrow">Последний шаг</span><h1>Бронирование товаров</h1></div>
    <a href="cart.php">← Вернуться в корзину</a>
</section>

<div class="checkout-layout">
    <form class="panel" method="post">
        <h2>Контактные данные</h2>
        <?php if ($errors): ?>
            <div class="message error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?php csrf_field(); ?>
        <div class="form-field">
            <label for="customer_name">Имя и фамилия *</label>
            <input id="customer_name" name="customer_name" value="<?= e($data['customer_name']) ?>" required>
        </div>
        <div class="form-grid">
            <div class="form-field">
                <label for="phone">Телефон *</label>
                <input id="phone" name="phone" type="tel" value="<?= e($data['phone']) ?>" required>
            </div>
            <div class="form-field">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" value="<?= e($data['email']) ?>" required>
            </div>
        </div>

        <h2>Способ получения</h2>
        <div class="fulfillment-options">
            <label class="fulfillment-option">
                <input type="radio" name="fulfillment_method" value="pickup" <?= $data['fulfillment_method'] === 'pickup' ? 'checked' : '' ?>>
                <span><strong>Самовывоз</strong><span class="muted">Забрать заказ самостоятельно.</span></span>
            </label>
            <label class="fulfillment-option">
                <input type="radio" name="fulfillment_method" value="delivery" <?= $data['fulfillment_method'] === 'delivery' ? 'checked' : '' ?>>
                <span><strong>Доставка</strong><span class="muted">Указать адрес доставки.</span></span>
            </label>
        </div>
        <div class="form-field" id="delivery-address-field">
            <label for="delivery_address">Адрес доставки</label>
            <textarea id="delivery_address" name="delivery_address" rows="3" placeholder="Город, улица, дом, квартира"><?= e($data['delivery_address']) ?></textarea>
        </div>
        <p class="muted">Оплата на сайте не производится. После отправки заявки товары будут зарезервированы, а заказ сохранится в системе.</p>
        <button class="button" type="submit">Забронировать заказ</button>
    </form>

    <aside class="panel checkout-summary">
        <h2>Ваш заказ</h2>
        <?php foreach ($cart['items'] as $item): ?>
            <div class="checkout-item">
                <span><?= e($item['name']) ?> × <?= (int)$item['cart_quantity'] ?></span>
                <strong><?= money($item['line_total']) ?></strong>
            </div>
        <?php endforeach; ?>
        <div class="cart-summary"><strong>Итого: <?= money($cart['total']) ?></strong></div>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
