<?php
// Общие настройки проекта. На хостинге измените только параметры подключения к базе данных.
$config = [
    'db_host' => '127.0.0.1',
    'db_name' => 'cps',
    'db_user' => 'root',
    'db_password' => '',
    'db_charset' => 'utf8mb4',
    'site_name' => 'CPS — магазин электроники',
    'base_url' => '', // Например, '/cps' если проект лежит во вложенной папке сайта.
    'upload_dir' => __DIR__ . '/uploads/',
    'upload_url' => 'uploads/',
    'max_upload_size' => 2 * 1024 * 1024
];
