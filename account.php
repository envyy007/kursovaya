<?php
require_once __DIR__ . '/includes/db.php';
require_client();
$pageTitle = 'Личный кабинет — CPS';
$errors = [];
$statement = $pdo->prepare('SELECT id, full_name, phone, email, address FROM cps_clients WHERE id = ?');
$statement->execute([current_client_id()]);
$client = $statement->fetch();
if (!$client) {
    unset($_SESSION['client_id']);
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';

    if ($name === '' || $phone === '' || $address === '') $errors[] = 'Заполните ФИО, телефон и адрес.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Введите корректный email.';

    $emailCheck = $pdo->prepare('SELECT id FROM cps_clients WHERE email = ? AND id <> ?');
    $emailCheck->execute([$email, current_client_id()]);
    if ($emailCheck->fetch()) $errors[] = 'Этот email уже используется другим покупателем.';

    if ($newPassword !== '') {
        if (strlen($newPassword) < 6) $errors[] = 'Новый пароль должен содержать минимум 6 символов.';
        $passwordQuery = $pdo->prepare('SELECT password_hash FROM cps_clients WHERE id = ?');
        $passwordQuery->execute([current_client_id()]);
        $hash = $passwordQuery->fetchColumn();
        if (!password_verify($currentPassword, $hash)) $errors[] = 'Для смены пароля укажите текущий пароль правильно.';
    }

    if (!$errors) {
        if ($newPassword !== '') {
            $update = $pdo->prepare('UPDATE cps_clients SET full_name=?, phone=?, email=?, address=?, password_hash=? WHERE id=?');
            $update->execute([$name, $phone, $email, $address, password_hash($newPassword, PASSWORD_DEFAULT), current_client_id()]);
        } else {
            $update = $pdo->prepare('UPDATE cps_clients SET full_name=?, phone=?, email=?, address=? WHERE id=?');
            $update->execute([$name, $phone, $email, $address, current_client_id()]);
        }
        set_message('Данные личного кабинета обновлены.');
        redirect('account.php');
    }
    $client = array_merge($client, ['full_name'=>$name, 'phone'=>$phone, 'email'=>$email, 'address'=>$address]);
}

$favorites = $pdo->prepare('SELECT p.id, p.name, p.price FROM cps_favorites f JOIN cps_products p ON p.id=f.product_id WHERE f.client_id=? ORDER BY f.id DESC');
$favorites->execute([current_client_id()]);
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">Ваш профиль</span><h1>Личный кабинет</h1></div></div>
<form class="form-card" method="post">
    <h2>Личные данные</h2>
    <?php if ($errors): ?><div class="message error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php csrf_field(); ?>
    <?php foreach (['full_name'=>'ФИО','phone'=>'Телефон','email'=>'Email','address'=>'Адрес'] as $key=>$label): ?>
        <div class="form-field"><label><?= e($label) ?></label><input name="<?= e($key) ?>" value="<?= e($client[$key]) ?>" required></div>
    <?php endforeach; ?>
    <h2>Смена пароля</h2>
    <p class="muted">Оставьте поля пустыми, если не хотите менять пароль.</p>
    <div class="form-grid">
        <div class="form-field"><label>Текущий пароль</label><input type="password" name="current_password"></div>
        <div class="form-field"><label>Новый пароль</label><input type="password" name="new_password" minlength="6"></div>
    </div>
    <button class="button" type="submit">Сохранить</button>
</form>
<section class="section panel">
    <h2>Моё избранное</h2>
    <?php $saved = $favorites->fetchAll(); ?>
    <?php if (!$saved): ?><p>Список пока пуст.</p><?php else: ?>
        <?php foreach ($saved as $item): ?><p><a href="product.php?id=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a> — <?= money($item['price']) ?></p><?php endforeach; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
