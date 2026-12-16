<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Регистрация покупателя — CPS';
$errors = [];
$data = ['full_name' => '', 'phone' => '', 'email' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($data as $key => $value) {
        $data[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if ($data['full_name'] === '') $errors[] = 'Укажите ФИО.';
    if ($data['phone'] === '') $errors[] = 'Укажите телефон.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Введите корректный email.';
    if ($data['address'] === '') $errors[] = 'Укажите адрес.';
    if (strlen($password) < 6) $errors[] = 'Пароль должен содержать не менее 6 символов.';
    if ($password !== $confirm) $errors[] = 'Пароли не совпадают.';

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM cps_clients WHERE email = ?');
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            $errors[] = 'Покупатель с таким email уже зарегистрирован.';
        } else {
            $statement = $pdo->prepare('INSERT INTO cps_clients (full_name, phone, email, address, password_hash)
                VALUES (?, ?, ?, ?, ?)');
            $statement->execute([
                $data['full_name'], $data['phone'], $data['email'], $data['address'],
                password_hash($password, PASSWORD_DEFAULT)
            ]);
            session_regenerate_id(true);
            $_SESSION['client_id'] = (int)$pdo->lastInsertId();
            set_message('Регистрация прошла успешно. Добро пожаловать!');
            redirect('account.php');
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<form class="form-card" method="post">
    <h1>Регистрация</h1>
    <?php if ($errors): ?><div class="message error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php csrf_field(); ?>
    <?php foreach (['full_name' => 'ФИО', 'phone' => 'Телефон', 'email' => 'Email', 'address' => 'Адрес'] as $name => $label): ?>
        <div class="form-field"><label for="<?= e($name) ?>"><?= e($label) ?></label>
            <input id="<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($data[$name]) ?>" required <?= $name === 'email' ? 'type="email"' : 'type="text"' ?>>
        </div>
    <?php endforeach; ?>
    <div class="form-grid">
        <div class="form-field"><label for="password">Пароль</label><input id="password" type="password" name="password" required minlength="6"></div>
        <div class="form-field"><label for="password_confirm">Повторите пароль</label><input id="password_confirm" type="password" name="password_confirm" required minlength="6"></div>
    </div>
    <button class="button" type="submit">Создать аккаунт</button>
    <p class="muted">Уже есть аккаунт? <a href="login.php">Войти</a></p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
