<?php
require_once __DIR__ . '/../includes/db.php';
$pageTitle = 'Вход сотрудника — CPS';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $statement = $pdo->prepare('SELECT id, full_name, password_hash, role FROM cps_users WHERE login = ?');
    $statement->execute([$login]);
    $staff = $statement->fetch();
    if ($staff && password_verify($password, $staff['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['staff_id'] = (int)$staff['id'];
        $_SESSION['staff_name'] = $staff['full_name'];
        $_SESSION['staff_role'] = $staff['role'];
        set_message('Добро пожаловать в панель управления.');
        redirect('index.php');
    }
    $error = 'Неверный логин или пароль.';
}
?>
<!DOCTYPE html>
<html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title><link rel="stylesheet" href="../assets/style.css"></head>
<body><main class="container admin-login">
<form class="form-card" method="post">
    <a class="logo" href="../index.php">CPS<span>.</span></a>
    <h1>Вход сотрудника</h1>
    <?php if ($error): ?><div class="message error"><?= e($error) ?></div><?php endif; ?>
    <?php csrf_field(); ?>
    <div class="form-field"><label for="login">Логин</label><input id="login" name="login" required autocomplete="username"></div>
    <div class="form-field"><label for="password">Пароль</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
    <button class="button" type="submit">Войти</button>
    <p class="muted"><a href="../index.php">На главную</a></p>
</form>
</main><script src="../assets/script.js"></script></body></html>
