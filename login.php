<?php
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Вход — CPS';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $statement = $pdo->prepare('SELECT id, password_hash FROM cps_clients WHERE email = ?');
    $statement->execute([$email]);
    $client = $statement->fetch();

    if ($client && password_verify($password, $client['password_hash'])) {
        // Новый ID сессии после входа не позволяет использовать старый идентификатор гостя.
        session_regenerate_id(true);
        $_SESSION['client_id'] = (int)$client['id'];
        set_message('Вы успешно вошли в личный кабинет.');
        redirect('account.php');
    }
    $error = 'Неверный email или пароль.';
}
require __DIR__ . '/includes/header.php';
?>
<form class="form-card" method="post">
    <h1>Вход покупателя</h1>
    <?php if ($error): ?><div class="message error"><?= e($error) ?></div><?php endif; ?>
    <?php csrf_field(); ?>
    <div class="form-field"><label for="email">Email</label><input id="email" type="email" name="email" required autocomplete="email"></div>
    <div class="form-field"><label for="password">Пароль</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
    <button class="button" type="submit">Войти</button>
    <p class="muted">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
