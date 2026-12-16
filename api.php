<?php
require_once __DIR__ . '/includes/db.php';

// API использует ту же функцию и те же параметры фильтрации, что и обычный каталог.
$filters = [
    'category_id' => (int)($_GET['category_id'] ?? 0),
    'price_min' => trim($_GET['price_min'] ?? ''),
    'price_max' => trim($_GET['price_max'] ?? ''),
    'brand' => trim($_GET['brand'] ?? ''),
    'in_stock' => !empty($_GET['in_stock']) ? 1 : 0,
    'search' => trim($_GET['search'] ?? ''),
    'sort' => $_GET['sort'] ?? 'popular',
    'page' => max(1, (int)($_GET['page'] ?? 1))
];
$result = getProducts($pdo, $filters);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => true,
    'pagination' => [
        'page' => $result['page'],
        'per_page' => $result['per_page'],
        'total' => $result['total'],
        'pages' => $result['pages']
    ],
    'items' => $result['items']
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
