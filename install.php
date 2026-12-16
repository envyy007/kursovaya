<?php
require_once __DIR__ . '/includes/db.php';

// Скрипт предназначен для одного запуска после импорта SQL. При наличии админов повторная установка запрещена.
$staffCount = (int)$pdo->query('SELECT COUNT(*) FROM cps_users')->fetchColumn();
$clientCount = (int)$pdo->query('SELECT COUNT(*) FROM cps_clients')->fetchColumn();

if ($staffCount > 0) {
    exit('Установка уже выполнена. Для безопасности удалите install.php с сервера.');
}

try {
    $pdo->beginTransaction();

    // Пароли генерируются функцией PHP и сохраняются только в виде стойкого хеша.
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $clientHash = password_hash('client123', PASSWORD_DEFAULT);

    $admin = $pdo->prepare('INSERT INTO cps_users (full_name, login, password_hash, role) VALUES (?, ?, ?, ?)');
    $admin->execute(['Администратор CPS', 'admin', $adminHash, 'admin']);

    if ($clientCount === 0) {
        $client = $pdo->prepare('INSERT INTO cps_clients (full_name, phone, email, address, password_hash)
            VALUES (?, ?, ?, ?, ?)');
        $client->execute([
            'Демо-покупатель',
            '+7 900 000-00-00',
            'client@cps.local',
            'г. Москва',
            $clientHash
        ]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    exit('Не удалось создать демонстрационные учётные записи. Проверьте импорт базы данных.');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Установка CPS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container narrow">
    <section class="panel">
        <h1>Установка завершена</h1>
        <p>Созданы демонстрационные учётные записи.</p>
        <p><strong>Администратор:</strong> логин admin, пароль admin123.</p>
        <p><strong>Покупатель:</strong> client@cps.local, пароль client123.</p>
        <p class="message error">Сразу удалите файл install.php и смените пароль администратора.</p>
        <a class="button" href="index.php">Перейти на сайт</a>
    </section>
</main>
</body>
</html>
