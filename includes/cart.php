<?php
/**
 * Gestion du panier (stocké en session)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

class Cart
{
    private static string $KEY = 'cart_items';

    /** Retourne les items bruts du panier {product_id => qty} */
    public static function getRaw(): array
    {
        return $_SESSION[self::$KEY] ?? [];
    }

    /** Ajoute ou incrémente un produit dans le panier */
    public static function add(int $productId, int $qty = 1): bool
    {
        // Vérifier disponibilité stock
        $stmt = db()->prepare(
            "SELECT s.quantity FROM stock s
             JOIN products p ON p.id = s.product_id
             WHERE s.product_id = :id AND p.is_active = 1 LIMIT 1"
        );
        $stmt->execute([':id' => $productId]);
        $stock = $stmt->fetchColumn();

        if ($stock === false || $stock < 1) return false;

        $current = $_SESSION[self::$KEY][$productId] ?? 0;
        $newQty  = $current + $qty;

        if ($newQty > $stock) $newQty = $stock;   // Ne pas dépasser le stock

        $_SESSION[self::$KEY][$productId] = $newQty;
        return true;
    }

    /** Met à jour la quantité d'un produit (0 = supprime) */
    public static function update(int $productId, int $qty): void
    {
        if ($qty <= 0) {
            unset($_SESSION[self::$KEY][$productId]);
        } else {
            $_SESSION[self::$KEY][$productId] = $qty;
        }
    }

    /** Supprime un produit du panier */
    public static function remove(int $productId): void
    {
        unset($_SESSION[self::$KEY][$productId]);
    }

    /** Vide le panier */
    public static function clear(): void
    {
        $_SESSION[self::$KEY] = [];
    }

    /** Nombre total d'articles dans le panier */
    public static function count(): int
    {
        return array_sum(self::getRaw());
    }

    /** Retourne les détails complets des articles du panier */
    public static function getItems(): array
    {
        $raw = self::getRaw();
        if (empty($raw)) return [];

        $ids = array_keys($raw);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmt = db()->prepare(
            "SELECT p.id, p.name, p.slug, p.price_cents, p.sku,
                    pi.image_url AS image, s.quantity AS stock_qty
             FROM products p
             LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
             LEFT JOIN stock s ON s.product_id = p.id
             WHERE p.id IN ({$placeholders}) AND p.is_active = 1"
        );
        $stmt->execute($ids);
        $products = $stmt->fetchAll();

        $items = [];
        foreach ($products as $p) {
            $qty = $raw[$p['id']] ?? 0;
            if ($qty < 1) continue;
            $items[] = [
                'product'     => $p,
                'quantity'    => $qty,
                'subtotal'    => $p['price_cents'] * $qty,
            ];
        }
        return $items;
    }

    /** Calcule le sous-total en centimes */
    public static function subtotal(): int
    {
        $total = 0;
        foreach (self::getItems() as $item) {
            $total += $item['subtotal'];
        }
        return $total;
    }

    /** Calcule les frais de livraison en centimes */
    public static function shipping(): int
    {
        $subtotal = self::subtotal();
        return $subtotal >= SHIPPING_FREE_THRESHOLD_CENTS ? 0 : SHIPPING_STANDARD_CENTS;
    }

    /** Calcule la TVA en centimes */
    public static function tax(): int
    {
        return (int) round(self::subtotal() * TAX_RATE);
    }

    /** Calcule le total final en centimes */
    public static function total(): int
    {
        return self::subtotal() + self::shipping();
    }

    /** Retourne true si le panier est vide */
    public static function isEmpty(): bool
    {
        return empty(self::getRaw());
    }
}
