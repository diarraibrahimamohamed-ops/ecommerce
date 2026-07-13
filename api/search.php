<?php
/**
 * API de recherche auto-suggestion produits
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$q     = trim($_GET['q']     ?? '');
$limit = min(10, max(1, (int) ($_GET['limit'] ?? 6)));

if (strlen($q) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$stmt = db()->prepare(
    "SELECT p.id, p.name, p.slug, p.price_cents, pi.image_url AS image
     FROM products p
     LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
     WHERE p.is_active = 1
       AND (p.name LIKE :q OR p.tags LIKE :q OR p.sku LIKE :q)
     LIMIT :lim"
);
$stmt->bindValue(':q',   '%' . $q . '%');
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->execute();

$results = array_map(fn($p) => [
    'id'    => $p['id'],
    'name'  => $p['name'],
    'slug'  => $p['slug'],
    'price' => format_price((int) $p['price_cents']),
    'image' => $p['image'] ?: '',
], $stmt->fetchAll());

echo json_encode(['results' => $results]);
