<?php
require_once __DIR__ . '/includes/db.php';

// Удаляем данные авторизации, затем очищаем cookie, чтобы браузер забыл старый ID сессии.
unset($_SESSION['client_id']);
session_regenerate_id(true);
set_message('Вы вышли из личного кабинета.');
redirect('index.php');
