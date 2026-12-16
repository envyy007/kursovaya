<?php
require_once __DIR__ . '/../includes/db.php';
unset($_SESSION['staff_id'], $_SESSION['staff_name'], $_SESSION['staff_role']);
session_regenerate_id(true);
set_message('Вы вышли из панели управления.');
redirect('../index.php');
