<?php
// В этом файле собраны небольшие функции, которые повторяются на нескольких страницах.

/** Безопасно превращает значение в текст для HTML. */
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Перенаправляет браузер и завершает выполнение текущего файла. */
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Сохраняет одноразовое сообщение до следующего открытия страницы. */
function set_message($message, $type = 'success')
{
    $_SESSION['message'] = ['text' => $message, 'type' => $type];
}

/** Показывает и сразу удаляет сообщение, чтобы оно не повторялось при обновлении страницы. */
function show_message()
{
    if (empty($_SESSION['message'])) {
        return;
    }
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
    echo '<div class="message ' . e($message['type']) . '">' . e($message['text']) . '</div>';
}

/** Возвращает CSRF-токен из сессии или создаёт новый случайный токен. */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Добавляет скрытое поле в POST-форму. */
function csrf_field()
{
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Проверяет, что POST-форма отправлена с токеном из текущей сессии.
 * Это мешает стороннему сайту незаметно отправить форму от имени вошедшего пользователя.
 */
function verify_csrf()
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Срок действия формы истёк. Вернитесь назад и повторите действие.');
    }
}

/** Возвращает ID покупателя из сессии или null для гостя. */
function current_client_id()
{
    return isset($_SESSION['client_id']) ? (int)$_SESSION['client_id'] : null;
}

/** Проверяет, вошёл ли сотрудник в административную часть. */
function is_staff()
{
    return !empty($_SESSION['staff_id']) && !empty($_SESSION['staff_role']);
}

/** Проверяет роль администратора. */
function is_admin()
{
    return is_staff() && $_SESSION['staff_role'] === 'admin';
}

/** Требует авторизацию покупателя. */
function require_client()
{
    if (!current_client_id()) {
        set_message('Сначала войдите в личный кабинет.', 'error');
        redirect('login.php');
    }
}

/**
 * Собирает ID выбранной категории и всех её потомков.
 * Рекурсия нужна, чтобы фильтр родительской категории показывал товары из вложенных разделов.
 */
function getSubcategoryIds($pdo, $id, &$result = [])
{
    $id = (int)$id;
    if ($id <= 0 || in_array($id, $result, true)) {
        return $result;
    }

    $result[] = $id;
    $statement = $pdo->prepare('SELECT id FROM cps_categories WHERE parent_id = ? ORDER BY name');
    $statement->execute([$id]);

    while ($child = $statement->fetch()) {
        getSubcategoryIds($pdo, (int)$child['id'], $result);
    }
    return $result;
}

/** Возвращает все категории в виде плоского списка с уровнем вложенности. */
function appendFlatCategories($categories, $parentId, $level, &$result)
{
    foreach ($categories as $category) {
        $isChild = $parentId === null
            ? $category['parent_id'] === null
            : (int)$category['parent_id'] === (int)$parentId;
        if ($isChild) {
            $category['level'] = $level;
            $result[] = $category;
            appendFlatCategories($categories, (int)$category['id'], $level + 1, $result);
        }
    }
}

/** Возвращает категории в порядке дерева, чтобы в форме были видны отступы вложенности. */
function getFlatCategories($pdo)
{
    $categories = $pdo->query('SELECT id, name, parent_id FROM cps_categories ORDER BY name')->fetchAll();
    $result = [];
    appendFlatCategories($categories, null, 0, $result);
    return $result;
}

/** Считает товары в каждой категории с учётом всех вложенных разделов. */
function getCategoryCounts($pdo)
{
    $statement = $pdo->query('SELECT id FROM cps_categories');
    $counts = [];
    foreach ($statement->fetchAll() as $row) {
        $ids = getSubcategoryIds($pdo, (int)$row['id']);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $countQuery = $pdo->prepare('SELECT COUNT(*) FROM cps_products WHERE category_id IN (' . $marks . ')');
        $countQuery->execute($ids);
        $counts[(int)$row['id']] = (int)$countQuery->fetchColumn();
    }
    return $counts;
}

/** Строит древовидный массив категорий для публичного списка. */
function buildCategoryTree($categories, $parentId = null)
{
    $branch = [];
    foreach ($categories as $category) {
        $isChild = $parentId === null
            ? $category['parent_id'] === null
            : (int)$category['parent_id'] === (int)$parentId;
        if ($isChild) {
            $category['children'] = buildCategoryTree($categories, (int)$category['id']);
            $branch[] = $category;
        }
    }
    return $branch;
}

/** Строит древовидный массив категорий для публичного списка. */
function getCategoryTree($pdo)
{
    $categories = $pdo->query('SELECT id, name, description, parent_id, image FROM cps_categories ORDER BY name')->fetchAll();
    return buildCategoryTree($categories, null);
}

/** Возвращает товары по набору фильтров для каталога и JSON API. */
function getProducts($pdo, $filters = [])
{
    // Значения по умолчанию позволяют вызывать функцию как из полного каталога,
    // так и с главной страницы, где часть фильтров не передаётся.
    $filters = array_merge([
        'category_id' => 0, 'price_min' => '', 'price_max' => '',
        'brand' => '', 'in_stock' => 0, 'search' => '', 'sort' => 'popular', 'page' => 1
    ], $filters);
    $where = [];
    $params = [];

    if (!empty($filters['category_id'])) {
        $categoryIds = getSubcategoryIds($pdo, (int)$filters['category_id']);
        if ($categoryIds) {
            $where[] = 'p.category_id IN (' . implode(',', array_fill(0, count($categoryIds), '?')) . ')';
            $params = array_merge($params, $categoryIds);
        }
    }
    if ($filters['price_min'] !== '' && $filters['price_min'] !== null && is_numeric($filters['price_min'])) {
        $where[] = 'p.price >= ?';
        $params[] = max(0, (float)$filters['price_min']);
    }
    if ($filters['price_max'] !== '' && $filters['price_max'] !== null && is_numeric($filters['price_max'])) {
        $where[] = 'p.price <= ?';
        $params[] = max(0, (float)$filters['price_max']);
    }
    if (!empty($filters['brand'])) {
        $where[] = "EXISTS (SELECT 1 FROM cps_characteristics chb WHERE chb.product_id = p.id AND chb.name = 'Бренд' AND chb.value = ?)";
        $params[] = $filters['brand'];
    }
    if (!empty($filters['in_stock'])) {
        $where[] = 'p.quantity > 0';
    }
    if (!empty($filters['search'])) {
        $where[] = "(p.name LIKE ? OR p.description LIKE ? OR EXISTS (
            SELECT 1 FROM cps_characteristics chs
            WHERE chs.product_id = p.id AND chs.value LIKE ?
        ))";
        $search = '%' . $filters['search'] . '%';
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }

    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $countStatement = $pdo->prepare('SELECT COUNT(*) FROM cps_products p' . $whereSql);
    $countStatement->execute($params);
    $total = (int)$countStatement->fetchColumn();

    // В ORDER BY передаётся только заранее заданная строка: $_GET напрямую в SQL не попадает.
    $sortOptions = [
        'price_asc' => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'name' => 'p.name ASC',
        'popular' => '(SELECT COUNT(*) FROM cps_views v WHERE v.product_id = p.id) DESC, p.created_at DESC'
    ];
    $sort = $filters['sort'] ?? 'popular';
    $orderSql = $sortOptions[$sort] ?? $sortOptions['popular'];

    $page = max(1, (int)($filters['page'] ?? 1));
    $perPage = 9;
    $offset = ($page - 1) * $perPage;

    $sql = 'SELECT p.*, c.name AS category_name,
            EXISTS (
                SELECT 1 FROM cps_promotion_products pp
                JOIN cps_promotions pr ON pr.id = pp.promotion_id
                WHERE pp.product_id = p.id AND pr.date_start <= CURDATE() AND pr.date_end >= CURDATE()
            ) AS has_promo
            FROM cps_products p
            LEFT JOIN cps_categories c ON c.id = p.category_id'
            . $whereSql . ' ORDER BY ' . $orderSql . ' LIMIT ? OFFSET ?';

    $statement = $pdo->prepare($sql);
    $position = 1;
    foreach ($params as $value) {
        $statement->bindValue($position++, $value);
    }
    $statement->bindValue($position++, $perPage, PDO::PARAM_INT);
    $statement->bindValue($position, $offset, PDO::PARAM_INT);
    $statement->execute();

    return [
        'items' => $statement->fetchAll(),
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => max(1, (int)ceil($total / $perPage))
    ];
}

/** Находит один товар по ID. */
function getProductById($pdo, $id)
{
    $statement = $pdo->prepare('SELECT p.*, c.name AS category_name, s.name AS supplier_name
        FROM cps_products p
        LEFT JOIN cps_categories c ON c.id = p.category_id
        LEFT JOIN cps_suppliers s ON s.id = p.supplier_id
        WHERE p.id = ?');
    $statement->execute([(int)$id]);
    return $statement->fetch();
}

/** Возвращает активную акцию для товара, если она есть. */
function getProductPromotion($pdo, $productId)
{
    $statement = $pdo->prepare('SELECT pr.* FROM cps_promotions pr
        JOIN cps_promotion_products pp ON pp.promotion_id = pr.id
        WHERE pp.product_id = ? AND pr.date_start <= CURDATE() AND pr.date_end >= CURDATE()
        ORDER BY pr.discount DESC LIMIT 1');
    $statement->execute([(int)$productId]);
    return $statement->fetch();
}

/** Рассчитывает цену с учётом скидки акции. */
function discounted_price($price, $discount)
{
    return round((float)$price * (100 - (float)$discount) / 100, 2);
}

/** Форматирует денежное значение в рублях. */
function money($value)
{
    return number_format((float)$value, 2, ',', ' ') . ' ₽';
}

/** Проверяет загруженную картинку и сохраняет её под случайным именем. */
function upload_image($file, $config)
{
    if (empty($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['filename' => null, 'error' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $config['max_upload_size']) {
        return ['filename' => null, 'error' => 'Файл не загружен или превышает размер 2 МБ.'];
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    if (!$imageInfo) {
        return ['filename' => null, 'error' => 'Загруженный файл не является изображением.'];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = $imageInfo['mime'] ?? '';
    if (!isset($allowed[$mime])) {
        return ['filename' => null, 'error' => 'Разрешены только JPG, PNG и WebP.'];
    }

    if (!is_dir($config['upload_dir'])) {
        mkdir($config['upload_dir'], 0755, true);
    }
    $filename = uniqid('cps_', true) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $config['upload_dir'] . $filename)) {
        return ['filename' => null, 'error' => 'Не удалось сохранить изображение. Проверьте права на папку uploads.'];
    }
    return ['filename' => $filename, 'error' => null];
}

/** Удаляет только файл внутри uploads, не трогая заглушку и чужие пути. */
function delete_uploaded_image($filename, $config)
{
    if (!$filename || basename($filename) !== $filename) {
        return;
    }
    $path = $config['upload_dir'] . $filename;
    if (is_file($path)) {
        unlink($path);
    }
}

/** Возвращает URL изображения товара или общую заглушку. */
function product_image_url($image)
{
    if (!$image) {
        return 'assets/no-image.svg';
    }
    if (preg_match('~^https?://~i', (string)$image)) {
        return (string)$image;
    }
    return 'uploads/' . rawurlencode($image);
}

/** Рисует пагинацию, не теряя остальные GET-фильтры. */
function render_pagination($page, $pages, $query)
{
    if ($pages <= 1) {
        return;
    }
    echo '<nav class="pagination" aria-label="Страницы каталога">';
    for ($i = 1; $i <= $pages; $i++) {
        $query['page'] = $i;
        $class = $i === (int)$page ? ' class="current"' : '';
        echo '<a' . $class . ' href="?' . e(http_build_query($query)) . '">' . $i . '</a>';
    }
    echo '</nav>';
}

/** Проверяет формат даты ГГГГ-ММ-ДД. */
function valid_date($date)
{
    $parsed = DateTime::createFromFormat('Y-m-d', (string)$date);
    return $parsed && $parsed->format('Y-m-d') === $date;
}

/** Возвращает безопасный список значений характеристик товара. */
function getProductCharacteristics($pdo, $productId)
{
    $statement = $pdo->prepare('SELECT name, value FROM cps_characteristics WHERE product_id = ? ORDER BY id');
    $statement->execute([(int)$productId]);
    return $statement->fetchAll();
}


/**
 * Количество единиц в корзине текущей сессии. Корзина доступна и гостям.
 */
function cart_count()
{
    $count = 0;
    foreach (($_SESSION['cart'] ?? []) as $quantity) {
        $count += max(0, (int)$quantity);
    }
    return $count;
}

/** Добавляет форму «В корзину» в карточку товара. */
function render_cart_button($productId, $available)
{
    if ((int)$available < 1) {
        echo '<button class="button button-small card-cart-button" type="button" disabled>Нет в наличии</button>';
        return;
    }
    echo '<form class="card-cart-form" action="cart.php" method="post">';
    csrf_field();
    echo '<input type="hidden" name="action" value="add">';
    echo '<input type="hidden" name="product_id" value="' . (int)$productId . '">';
    echo '<input type="hidden" name="quantity" value="1">';
    echo '<button class="button button-small" type="submit">В корзину</button>';
    echo '</form>';
}

/**
 * Загружает товары корзины из БД и рассчитывает суммы.
 * Название и цена берутся из текущих записей каталога.
 */
function get_cart_products($pdo)
{
    $cart = $_SESSION['cart'] ?? [];
    $ids = [];
    foreach ($cart as $id => $quantity) {
        $id = (int)$id;
        if ($id > 0 && (int)$quantity > 0) {
            $ids[] = $id;
        }
    }

    if (!$ids) {
        return ['items' => [], 'total' => 0.0, 'count' => 0];
    }

    $marks = implode(',', array_fill(0, count($ids), '?'));
    $statement = $pdo->prepare(
        'SELECT p.id, p.name, p.price, p.quantity, p.image,
                COALESCE((
                    SELECT pr.discount
                    FROM cps_promotions pr
                    JOIN cps_promotion_products pp ON pp.promotion_id = pr.id
                    WHERE pp.product_id = p.id AND pr.date_start <= CURDATE() AND pr.date_end >= CURDATE()
                    ORDER BY pr.discount DESC LIMIT 1
                ), 0) AS active_discount
         FROM cps_products p WHERE p.id IN (' . $marks . ')'
    );
    $statement->execute($ids);
    $found = [];
    foreach ($statement->fetchAll() as $product) {
        $id = (int)$product['id'];
        $requested = max(1, (int)($cart[$id] ?? $cart[(string)$id] ?? 1));
        $originalPrice = (float)$product['price'];
        $discount = (float)$product['active_discount'];
        $product['original_price'] = $originalPrice;
        $product['discount_percent'] = $discount;
        $product['price'] = $discount > 0 ? discounted_price($originalPrice, $discount) : $originalPrice;
        $product['cart_quantity'] = $requested;
        $product['line_total'] = (float)$product['price'] * $requested;
        $product['is_available'] = (int)$product['quantity'] >= $requested && (int)$product['quantity'] > 0;
        $found[$id] = $product;
    }

    foreach ($ids as $id) {
        if (!isset($found[$id])) {
            unset($_SESSION['cart'][$id]);
        }
    }

    $items = [];
    $total = 0.0;
    $count = 0;
    foreach ($ids as $id) {
        if (!isset($found[$id])) {
            continue;
        }
        $items[] = $found[$id];
        $total += $found[$id]['line_total'];
        $count += $found[$id]['cart_quantity'];
    }
    return ['items' => $items, 'total' => $total, 'count' => $count];
}

/** Закрывает административные страницы от посетителей без входа сотрудника. */
function require_staff()
{
    if (!is_staff()) {
        set_message('Войдите под учётной записью сотрудника.', 'error');
        redirect('login.php');
    }
}

/** Возвращает строку с датой, удобную для HTML-поля datetime-local. */
function datetime_local_value($value)
{
    return $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
}
