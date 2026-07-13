<?php
/**
 * API REST panier — actions : add, update, remove, get
 * Retourne JSON
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart.php';

session_start_secure();
header('Content-Type: application/json; charset=utf-8');

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_GET['action'] ?? 'get';

try {
    switch ($action) {
        case 'add':
            $pid = (int) ($input['product_id'] ?? 0);
            $qty = (int) ($input['qty']        ?? 1);
            if ($pid < 1 || $qty < 1) throw new InvalidArgumentException('Paramètres invalides.');
            $ok = Cart::add($pid, $qty);
            echo json_encode([
                'success' => $ok,
                'count'   => Cart::count(),
                'message' => $ok ? 'Produit ajouté.' : 'Stock insuffisant.',
            ]);
            break;

        case 'update':
            $pid = (int) ($input['product_id'] ?? 0);
            $qty = (int) ($input['qty']        ?? 0);
            if ($pid < 1) throw new InvalidArgumentException('Produit invalide.');
            Cart::update($pid, $qty);
            echo json_encode([
                'success'       => true,
                'count'         => Cart::count(),
                'item_subtotal' => format_price($qty * (int) getPriceForProduct($pid)),
                'total'         => format_price(Cart::total()),
                'shipping'      => Cart::shipping() ? format_price(Cart::shipping()) : 'Gratuite',
            ]);
            break;

        case 'remove':
            $pid = (int) ($input['product_id'] ?? 0);
            if ($pid < 1) throw new InvalidArgumentException('Produit invalide.');
            Cart::remove($pid);
            echo json_encode([
                'success'  => true,
                'count'    => Cart::count(),
                'total'    => format_price(Cart::total()),
                'shipping' => Cart::shipping() ? format_price(Cart::shipping()) : 'Gratuite',
            ]);
            break;

        case 'get':
        default:
            echo json_encode([
                'success' => true,
                'count'   => Cart::count(),
                'items'   => Cart::getItems(),
                'total'   => format_price(Cart::total()),
            ]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

/** Récupère le prix unitaire d'un produit (en centimes) */
function getPriceForProduct(int $id): int
{
    $stmt = db()->prepare("SELECT price_cents FROM products WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    return (int) ($stmt->fetchColumn() ?: 0);
}
