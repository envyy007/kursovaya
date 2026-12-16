<?php
// Подключение запускается в самом начале каждой страницы, пока браузеру ещё ничего не отправлено.
if (session_status() === PHP_SESSION_NONE) {
    // HttpOnly не даёт обычному JavaScript читать идентификатор сессии.
    // Secure включается автоматически, когда сайт открыт через HTTPS.
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
    session_start();
}

date_default_timezone_set('Europe/Moscow');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

try {
    // PDO отделяет SQL-команду от пользовательских значений и сообщает об ошибках исключениями.
    $dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=' . $config['db_charset'];
    $pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $exception) {
    // Подробности подключения не показываем посетителю: они могут раскрыть имя базы и другие настройки.
    http_response_code(500);
    exit('Не удалось подключиться к базе данных. Проверьте настройки в config.php и импортируйте sql/cps.sql.');
}
