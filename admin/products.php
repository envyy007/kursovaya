<?php
require_once __DIR__ . '/../includes/db.php';
require_staff();

$action = $_GET['action'] ?? '';
$id = max(0, (int)($_GET['id'] ?? 0));
$errors = [];
$data = ['name'=>'','description'=>'','price'=>'','quantity'=>'0','category_id'=>'','supplier_id'=>'','image'=>''];

if ($action === 'edit' && $id) {
    $product = getProductById($pdo, $id);
    if (!$product) {
        set_message('Товар не найден.', 'error');
        redirect('products.php');
    }
    $data = $product;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $postAction = $_POST['form_action'] ?? 'save';
    if ($postAction === 'delete') {
        $deleteId = max(0, (int)($_POST['id'] ?? 0));
        $statement = $pdo->prepare('SELECT image FROM cps_products WHERE id = ?');
        $statement->execute([$deleteId]);
        $mainImage = $statement->fetchColumn();
        $photoQuery = $pdo->prepare('SELECT filename FROM cps_product_images WHERE product_id = ?');
        $photoQuery->execute([$deleteId]);
        foreach ($photoQuery->fetchAll(PDO::FETCH_COLUMN) as $photo) delete_uploaded_image($photo, $config);
        if ($mainImage) delete_uploaded_image($mainImage, $config);
        $delete = $pdo->prepare('DELETE FROM cps_products WHERE id = ?');
        $delete->execute([$deleteId]);
        set_message($delete->rowCount() ? 'Товар удалён.' : 'Товар не найден.', $delete->rowCount() ? 'success' : 'error');
        redirect('products.php');
    }

    $id = max(0, (int)($_POST['id'] ?? 0));
    $data = [
        'name'=>trim($_POST['name'] ?? ''),
        'description'=>trim($_POST['description'] ?? ''),
        'price'=>trim($_POST['price'] ?? ''),
        'quantity'=>trim($_POST['quantity'] ?? ''),
        'category_id'=>(int)($_POST['category_id'] ?? 0),
        'supplier_id'=>(int)($_POST['supplier_id'] ?? 0),
        'image'=>$_POST['old_image'] ?? ''
    ];
    if ($data['name'] === '') $errors[] = 'Введите название товара.';
    if (!is_numeric($data['price']) || (float)$data['price'] < 0) $errors[] = 'Цена должна быть числом не меньше нуля.';
    if (filter_var($data['quantity'], FILTER_VALIDATE_INT) === false || (int)$data['quantity'] < 0) $errors[] = 'Количество должно быть целым числом не меньше нуля.';
    $checkCategory = $pdo->prepare('SELECT id FROM cps_categories WHERE id = ?');
    $checkCategory->execute([$data['category_id']]);
    if (!$checkCategory->fetch()) $errors[] = 'Выберите существующую категорию.';
    $checkSupplier = $pdo->prepare('SELECT id FROM cps_suppliers WHERE id = ?');
    $checkSupplier->execute([$data['supplier_id']]);
    if (!$checkSupplier->fetch()) $errors[] = 'Выберите существующего поставщика.';

    $newMain = null;
    if (!$errors && !empty($_FILES['image']['name'])) {
        $uploaded = upload_image($_FILES['image'], $config);
        if ($uploaded['error']) $errors[] = $uploaded['error'];
        else $newMain = $uploaded['filename'];
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($id) {
                $sql = 'UPDATE cps_products SET name=?, description=?, price=?, quantity=?, category_id=?, supplier_id=?, image=? WHERE id=?';
                $statement = $pdo->prepare($sql);
                $statement->execute([$data['name'], $data['description'], $data['price'], $data['quantity'], $data['category_id'], $data['supplier_id'], $newMain ?: $data['image'], $id]);
            } else {
                $sql = 'INSERT INTO cps_products (name, description, price, quantity, category_id, supplier_id, image) VALUES (?, ?, ?, ?, ?, ?, ?)';
                $statement = $pdo->prepare($sql);
                $statement->execute([$data['name'], $data['description'], $data['price'], $data['quantity'], $data['category_id'], $data['supplier_id'], $newMain]);
                $id = (int)$pdo->lastInsertId();
            }

            // Характеристики перезаписываются целиком: фиксированные пять пар проще поддерживать, чем динамические поля.
            $pdo->prepare('DELETE FROM cps_characteristics WHERE product_id = ?')->execute([$id]);
            $names = $_POST['characteristic_name'] ?? [];
            $values = $_POST['characteristic_value'] ?? [];
            $insertChar = $pdo->prepare('INSERT INTO cps_characteristics (product_id, name, value) VALUES (?, ?, ?)');
            for ($i = 0; $i < 5; $i++) {
                $charName = trim($names[$i] ?? '');
                $charValue = trim($values[$i] ?? '');
                if ($charName !== '' && $charValue !== '') $insertChar->execute([$id, $charName, $charValue]);
            }

            // Для галереи сохраняем не более трёх новых дополнительных фотографий.
            if (!empty($_FILES['additional_images']['name'][0])) {
                $photoCount = 0;
                foreach ($_FILES['additional_images']['name'] as $index => $unused) {
                    if ($photoCount >= 3) break;
                    if (empty($_FILES['additional_images']['name'][$index])) continue;
                    $upload = [
                        'name'=>$_FILES['additional_images']['name'][$index],
                        'type'=>$_FILES['additional_images']['type'][$index],
                        'tmp_name'=>$_FILES['additional_images']['tmp_name'][$index],
                        'error'=>$_FILES['additional_images']['error'][$index],
                        'size'=>$_FILES['additional_images']['size'][$index]
                    ];
                    $result = upload_image($upload, $config);
                    if ($result['error']) {
                        $errors[] = $result['error'];
                        break;
                    }
                    $pdo->prepare('INSERT INTO cps_product_images (product_id, filename) VALUES (?, ?)')->execute([$id, $result['filename']]);
                    $photoCount++;
                }
            }

            if ($errors) {
                $pdo->rollBack();
                if ($newMain) delete_uploaded_image($newMain, $config);
            } else {
                $pdo->commit();
                if ($newMain && $data['image']) delete_uploaded_image($data['image'], $config);
                set_message('Данные товара сохранены.');
                redirect('products.php');
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($newMain) delete_uploaded_image($newMain, $config);
            $errors[] = 'Не удалось сохранить товар. Проверьте данные и повторите попытку.';
        }
    }
}

$pageTitle = $action ? 'Форма товара — CPS' : 'Товары — CPS';
$categories = getFlatCategories($pdo);
$suppliers = $pdo->query('SELECT id, name FROM cps_suppliers ORDER BY name')->fetchAll();
$existingChars = [];
$existingPhotos = [];
if ($action === 'edit' && $id) {
    $existingChars = getProductCharacteristics($pdo, $id);
    $photos = $pdo->prepare('SELECT filename FROM cps_product_images WHERE product_id = ?');
    $photos->execute([$id]);
    $existingPhotos = $photos->fetchAll(PDO::FETCH_COLUMN);
}
require __DIR__ . '/../includes/admin_header.php';
?>
<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="page-heading"><h1><?= $id ? 'Редактировать товар' : 'Добавить товар' ?></h1><a href="products.php">← К списку</a></div>
<form class="panel" method="post" enctype="multipart/form-data">
    <?php if ($errors): ?><div class="message error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="old_image" value="<?= e($data['image']) ?>">
    <div class="form-grid">
        <div class="form-field"><label>Название *</label><input name="name" value="<?= e($data['name']) ?>" required></div>
        <div class="form-field"><label>Цена, ₽ *</label><input type="number" min="0" step="0.01" name="price" value="<?= e($data['price']) ?>" required></div>
        <div class="form-field"><label>Количество *</label><input type="number" min="0" step="1" name="quantity" value="<?= e($data['quantity']) ?>" required></div>
        <div class="form-field"><label>Категория *</label><select name="category_id" required><option value="">Выберите</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)$data['category_id']===(int)$category['id']?'selected':'' ?>><?= str_repeat('— ', $category['level']) . e($category['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-field"><label>Поставщик *</label><select name="supplier_id" required><option value="">Выберите</option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int)$supplier['id'] ?>" <?= (int)$data['supplier_id']===(int)$supplier['id']?'selected':'' ?>><?= e($supplier['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-field"><label>Главное фото (JPG, PNG, WebP; до 2 МБ)</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></div>
    </div>
    <div class="form-field"><label>Описание</label><textarea name="description" rows="4"><?= e($data['description']) ?></textarea></div>
    <?php if ($data['image']): $currentImageUrl = product_image_url($data['image']); ?><p class="muted">Текущее фото: <a href="<?= e(preg_match('~^https?://~i', $currentImageUrl) ? $currentImageUrl : '../' . $currentImageUrl) ?>" target="_blank" rel="noopener">открыть</a>. Новое загруженное фото заменит его.</p><?php endif; ?>
    <div class="form-field"><label>Дополнительные фотографии (до 3 новых)</label><input type="file" name="additional_images[]" multiple accept=".jpg,.jpeg,.png,.webp"></div>
    <?php if ($existingPhotos): ?><p class="muted">В галерее уже есть: <?= count($existingPhotos) ?> фото. При сохранении можно добавить ещё.</p><?php endif; ?>
    <h3>Характеристики</h3>
    <div class="form-grid">
        <?php for ($i=0;$i<5;$i++): ?>
            <div class="form-field"><label>Название <?= $i+1 ?></label><input name="characteristic_name[]" value="<?= e($existingChars[$i]['name'] ?? '') ?>" placeholder="<?= $i===0?'Бренд':'Например, Память' ?>"></div>
            <div class="form-field"><label>Значение <?= $i+1 ?></label><input name="characteristic_value[]" value="<?= e($existingChars[$i]['value'] ?? '') ?>" placeholder="<?= $i===0?'Samsung':'Например, 128 ГБ' ?>"></div>
        <?php endfor; ?>
    </div>
    <div class="form-actions"><button class="button" type="submit">Сохранить товар</button><a class="button button-light" href="products.php">Отмена</a></div>
</form>
<?php else: ?>
<div class="page-heading"><h1>Товары</h1><a class="button" href="products.php?action=add">Добавить новый товар</a></div>
<form class="catalog-toolbar" method="get">
    <input type="search" name="search" value="<?= e($_GET['search'] ?? '') ?>" placeholder="Поиск по названию">
    <select name="category_id"><option value="">Все категории</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($_GET['category_id'] ?? 0)===(int)$category['id']?'selected':'' ?>><?= str_repeat('— ', $category['level']) . e($category['name']) ?></option><?php endforeach; ?></select>
    <button class="button" type="submit">Фильтр</button>
</form>
<?php
$where = []; $params = [];
if (!empty($_GET['search'])) { $where[]='p.name LIKE ?'; $params[]='%'.trim($_GET['search']).'%'; }
if (!empty($_GET['category_id'])) { $where[]='p.category_id = ?'; $params[]=(int)$_GET['category_id']; }
$whereSql = $where ? ' WHERE '.implode(' AND ',$where) : '';
$count = $pdo->prepare('SELECT COUNT(*) FROM cps_products p'.$whereSql); $count->execute($params); $total=(int)$count->fetchColumn();
$page=max(1,(int)($_GET['page'] ?? 1)); $perPage=15; $offset=($page-1)*$perPage;
$list=$pdo->prepare('SELECT p.*, c.name category_name, s.name supplier_name FROM cps_products p JOIN cps_categories c ON c.id=p.category_id JOIN cps_suppliers s ON s.id=p.supplier_id'.$whereSql.' ORDER BY p.id DESC LIMIT ? OFFSET ?');
foreach($params as $i=>$value) $list->bindValue($i+1,$value);
$list->bindValue(count($params)+1,$perPage,PDO::PARAM_INT); $list->bindValue(count($params)+2,$offset,PDO::PARAM_INT); $list->execute();
?>
<div class="table-wrap"><table class="data-table"><thead><tr><th>ID</th><th>Название</th><th>Категория</th><th>Цена</th><th>Остаток</th><th>Поставщик</th><th>Действия</th></tr></thead><tbody>
<?php foreach($list->fetchAll() as $item): ?><tr>
<td><?= (int)$item['id'] ?></td><td><?= e($item['name']) ?></td><td><?= e($item['category_name']) ?></td><td><?= money($item['price']) ?></td><td><?= (int)$item['quantity'] ?></td><td><?= e($item['supplier_name']) ?></td>
<td><div class="table-actions"><a href="products.php?action=edit&id=<?= (int)$item['id'] ?>">Редактировать</a>
<form method="post" data-confirm="Удалить товар и его характеристики/фото?"><?php csrf_field(); ?><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="button button-small" type="submit">Удалить</button></form></div></td>
</tr><?php endforeach; ?>
</tbody></table></div>
<?php render_pagination($page,max(1,(int)ceil($total/$perPage)),$_GET); ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
