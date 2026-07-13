<?php

/**

 * Fonctions utilitaires de l'application

 */


require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../config/app.php';


// ─────────────────────────────────────────────────────────────────────

// FORMATAGE

// ─────────────────────────────────────────────────────────────────────


/**

 * Formate un montant en centimes vers la devise affichée

 * Ex: 9999 → "99,99 €"

 */

function format_price(int $cents, string $currency = APP_CURRENCY): string

{

    // XOF (FCFA) n'a pas de sous-unité : on divise par 100 mais on arrondit à l'entier

    $amount = (int) round($cents / 100);

    return number_format($amount, 0, ',', ' ') . ' ' . APP_CURRENCY_SIGN;

}


/**

 * Calcule la réduction en pourcentage entre deux prix

 */

function discount_percent(int $originalCents, int $saleCents): int

{

    if ($originalCents <= 0) return 0;

    return (int) round((($originalCents - $saleCents) / $originalCents) * 100);

}


/**

 * Génère un slug SEO-friendly depuis une chaîne

 */

function slugify(string $text): string

{

    $text = mb_strtolower($text, 'UTF-8');

    $text = str_replace(

        ['à','â','ä','é','è','ê','ë','î','ï','ô','ö','ù','û','ü','ç','ñ'],

        ['a','a','a','e','e','e','e','i','i','o','o','u','u','u','c','n'],

        $text

    );

    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);

    $text = preg_replace('/[\s-]+/', '-', $text);

    return trim($text, '-');

}


/**

 * Génère un numéro de commande unique

 */

function generate_order_number(): string

{

    return 'ORD-' . date('Y') . '-' . str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);

}


/**

 * Échappe le HTML pour l'affichage sécurisé (XSS)

 */

function e(string $text): string

{

    return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

}


/**

 * Formate une date MySQL en format lisible

 */

function format_date(string $date, string $format = 'd/m/Y'): string

{

    return date($format, strtotime($date));

}


/**

 * Formate une date MySQL en format long

 */

function format_datetime(string $date): string

{

    return date('d/m/Y à H:i', strtotime($date));

}


// ─────────────────────────────────────────────────────────────────────

// PRODUITS

// ─────────────────────────────────────────────────────────────────────


/**

 * Récupère tous les produits actifs avec leur image principale et stock

 */
function get_products(array $options = []): array
{
    $where   = ['p.is_active = 1'];
    $params  = [];
    $orderBy = 'p.created_at DESC';

    $limit  = isset($options['limit']) ? (int)$options['limit'] : PRODUCTS_PER_PAGE;
    $offset = isset($options['offset']) ? (int)$options['offset'] : 0;

    // Catégorie
    if (!empty($options['category_id'])) {
        $where[] = 'p.category_id = :cat_id';
        $params[':cat_id'] = (int)$options['category_id'];
    }

    // Produits mis en avant
    if (!empty($options['featured'])) {
        $where[] = 'p.is_featured = 1';
    }

    // Recherche
    if (!empty($options['search'])) {

        $where[] = '(
            p.name LIKE :search_name
            OR p.description LIKE :search_desc
            OR p.tags LIKE :search_tags
        )';

        $search = '%' . trim($options['search']) . '%';

        $params[':search_name'] = $search;
        $params[':search_desc'] = $search;
        $params[':search_tags'] = $search;
    }

    // Prix minimum
    if (!empty($options['min_price'])) {
        $where[] = 'p.price_cents >= :min_price';
        $params[':min_price'] = ((int)$options['min_price']) * 100;
    }

    // Prix maximum
    if (!empty($options['max_price'])) {
        $where[] = 'p.price_cents <= :max_price';
        $params[':max_price'] = ((int)$options['max_price']) * 100;
    }

    // Tri
    if (!empty($options['sort'])) {

        switch ($options['sort']) {

            case 'price_asc':
                $orderBy = 'p.price_cents ASC';
                break;

            case 'price_desc':
                $orderBy = 'p.price_cents DESC';
                break;

            case 'name':
                $orderBy = 'p.name ASC';
                break;

            default:
                $orderBy = 'p.created_at DESC';
        }
    }

    $whereStr = implode(' AND ', $where);

    $sql = "
        SELECT 
            p.*,
            s.quantity,
            s.low_stock_threshold,
            pi.image_url AS primary_image,
            c.name AS category_name

        FROM products p

        LEFT JOIN stock s 
            ON s.product_id = p.id

        LEFT JOIN product_images pi 
            ON pi.product_id = p.id 
            AND pi.is_primary = 1

        LEFT JOIN categories c 
            ON c.id = p.category_id

        WHERE {$whereStr}

        ORDER BY {$orderBy}

        LIMIT :limit OFFSET :offset
    ";

    $stmt = db()->prepare($sql);

    // Bind dynamique
    foreach ($params as $key => $value) {

        if (is_int($value)) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }

    // LIMIT/OFFSET
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    return $stmt->fetchAll();
}


/**

 * Compte les produits pour la pagination

 */
function count_products(array $options = []): int
{
    $where  = ['p.is_active = 1'];
    $params = [];

    // Catégorie
    if (!empty($options['category_id'])) {
        $where[] = 'p.category_id = :cat_id';
        $params[':cat_id'] = (int)$options['category_id'];
    }

    // Recherche
    if (!empty($options['search'])) {

        $where[] = '(
            p.name LIKE :search_name
            OR p.description LIKE :search_desc
            OR p.tags LIKE :search_tags
        )';

        $search = '%' . trim($options['search']) . '%';

        $params[':search_name'] = $search;
        $params[':search_desc'] = $search;
        $params[':search_tags'] = $search;
    }

    // Prix minimum
    if (!empty($options['min_price'])) {
        $where[] = 'p.price_cents >= :min_price';
        $params[':min_price'] = ((int)$options['min_price']) * 100;
    }

    // Prix maximum
    if (!empty($options['max_price'])) {
        $where[] = 'p.price_cents <= :max_price';
        $params[':max_price'] = ((int)$options['max_price']) * 100;
    }

    $whereStr = implode(' AND ', $where);

    $sql = "
        SELECT COUNT(*)
        FROM products p
        WHERE {$whereStr}
    ";

    $stmt = db()->prepare($sql);

    foreach ($params as $key => $value) {

        if (is_int($value)) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
    }

    $stmt->execute();

    return (int)$stmt->fetchColumn();
}


/**

 * Récupère un produit par son slug avec images et stock

 */

function get_product_by_slug(string $slug): ?array

{

    $stmt = db()->prepare(

        "SELECT p.*, s.quantity, s.version, s.low_stock_threshold,

                c.name AS category_name, c.slug AS category_slug

         FROM products p

         LEFT JOIN stock s ON s.product_id = p.id

         LEFT JOIN categories c ON c.id = p.category_id

         WHERE p.slug = :slug AND p.is_active = 1

         LIMIT 1"

    );

    $stmt->execute([':slug' => $slug]);

    $product = $stmt->fetch();

    if (!$product) return null;


    // Images

    $imgStmt = db()->prepare(

        "SELECT * FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, sort_order ASC"

    );

    $imgStmt->execute([':id' => $product['id']]);

    $product['images'] = $imgStmt->fetchAll();

    $product['primary_image'] = $product['images'][0]['image_url'] ?? '';


    return $product;

}


/**

 * Récupère un produit par son ID (admin)

 */

function get_product_by_id(int $id): ?array

{

    $stmt = db()->prepare(

        "SELECT p.*, s.quantity, s.version, s.low_stock_threshold

         FROM products p

         LEFT JOIN stock s ON s.product_id = p.id

         WHERE p.id = :id LIMIT 1"

    );

    $stmt->execute([':id' => $id]);

    $product = $stmt->fetch();

    if (!$product) return null;


    $imgStmt = db()->prepare("SELECT * FROM product_images WHERE product_id = :id ORDER BY is_primary DESC, sort_order ASC");

    $imgStmt->execute([':id' => $id]);

    $product['images'] = $imgStmt->fetchAll();

    $product['primary_image'] = $product['images'][0]['image_url'] ?? '';


    return $product;

}


// ─────────────────────────────────────────────────────────────────────

// CATÉGORIES

// ─────────────────────────────────────────────────────────────────────


function get_categories(): array

{

    $stmt = db()->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name");

    return $stmt->fetchAll();

}


function get_category_by_slug(string $slug): ?array

{

    $stmt = db()->prepare("SELECT * FROM categories WHERE slug = :slug AND is_active = 1 LIMIT 1");

    $stmt->execute([':slug' => $slug]);

    return $stmt->fetch() ?: null;

}


// ─────────────────────────────────────────────────────────────────────

// COMMANDES

// ─────────────────────────────────────────────────────────────────────


function get_order_by_id(int $id, ?int $userId = null): ?array

{

    $sql = "SELECT o.*, u.email, u.first_name, u.last_name

            FROM orders o

            JOIN users u ON u.id = o.user_id

            WHERE o.id = :id";

    $params = [':id' => $id];


    if ($userId !== null) {

        $sql .= ' AND o.user_id = :uid';

        $params[':uid'] = $userId;

    }


    $stmt = db()->prepare($sql . ' LIMIT 1');

    $stmt->execute($params);

    $order = $stmt->fetch();

    if (!$order) return null;


    $itemStmt = db()->prepare("SELECT * FROM order_items WHERE order_id = :id");

    $itemStmt->execute([':id' => $id]);

    $order['items'] = $itemStmt->fetchAll();


    return $order;

}


function get_orders_by_user(int $userId): array

{

    $stmt = db()->prepare(

        "SELECT o.*, COUNT(oi.id) AS item_count

         FROM orders o

         LEFT JOIN order_items oi ON oi.order_id = o.id

         WHERE o.user_id = :uid

         GROUP BY o.id

         ORDER BY o.created_at DESC"

    );

    $stmt->execute([':uid' => $userId]);

    return $stmt->fetchAll();

}


/**

 * Label couleur pour le statut de commande

 */


// ─────────────────────────────────────────────────────────────────────

// STOCK — Verrou optimiste

// ─────────────────────────────────────────────────────────────────────


/**

 * Décrémente le stock avec verrouillage optimiste (max 3 tentatives)

 * Lève une Exception si stock insuffisant ou conflit de concurrence non résolu

 */

function decrement_stock_optimistic(int $productId, int $qty, int $orderId): void

{

    $maxRetries = 3;

    $attempt    = 0;


    while ($attempt < $maxRetries) {

        $attempt++;


        // 1. Lire le stock courant

        $stmt = db()->prepare("SELECT quantity, version FROM stock WHERE product_id = :pid FOR UPDATE");

        $stmt->execute([':pid' => $productId]);

        $stock = $stmt->fetch();


        if (!$stock) {

            throw new RuntimeException("Stock introuvable pour le produit #{$productId}");

        }

        if ($stock['quantity'] < $qty) {

            throw new RuntimeException("Stock insuffisant (disponible: {$stock['quantity']}, demandé: {$qty})");

        }


        // 2. UPDATE conditionnel sur la version (verrou optimiste)

        $updateStmt = db()->prepare(

            "UPDATE stock

             SET quantity = quantity - :qty, version = version + 1

             WHERE product_id = :pid AND version = :ver"

        );

        $updateStmt->execute([

            ':qty' => $qty,

            ':pid' => $productId,

            ':ver' => $stock['version'],

        ]);


        if ($updateStmt->rowCount() === 1) {

            // Succès — enregistrer le mouvement de stock

            $mvStmt = db()->prepare(

                "INSERT INTO stock_movements (product_id, quantity_change, type, reference_id, reference_type, note)

                 VALUES (:pid, :qty, 'sale', :ref, 'order', 'Vente commande')"

            );

            $mvStmt->execute([':pid' => $productId, ':qty' => -$qty, ':ref' => $orderId]);

            return;

        }


        // Conflit de version — attente exponentielle avant retry

        usleep(50000 * (2 ** ($attempt - 1)));   // 50ms, 100ms, 200ms

    }


    throw new RuntimeException("Conflit de concurrence non résolu après {$maxRetries} tentatives (produit #{$productId})");

}


// ─────────────────────────────────────────────────────────────────────

// UTILITAIRES

// ─────────────────────────────────────────────────────────────────────


/**

 * Redirige vers une URL et arrête l'exécution

 */

function redirect(string $url): never

{

    header('Location: ' . $url);

    exit;

}


/**

 * Stocke un message flash en session

 */

function flash(string $type, string $message): void

{

    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];

}


/**

 * Affiche et vide les messages flash

 */

function display_flash(): string

{

    if (empty($_SESSION['flash'])) return '';


    $html = '';

    foreach ($_SESSION['flash'] as $f) {

        $type = in_array($f['type'], ['success','error','warning','info']) ? $f['type'] : 'info';

        $html .= '<div class="alert alert-' . $type . '">' . e($f['message']) . '</div>';

    }

    $_SESSION['flash'] = [];

    return $html;

}


/**

 * Génère et retourne un token CSRF, stocké en session

 */

function csrf_token(): string

{

    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    }

    return $_SESSION['csrf_token'];

}


/**

 * Valide le token CSRF soumis dans un formulaire POST

 */

function verify_csrf(): bool

{

    $token = $_POST['csrf_token'] ?? '';

    return !empty($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);

}


/**

 * Construit des paramètres d'URL en préservant les filtres existants

 */

function url_with_params(array $newParams, array $current = []): string

{

    $params = array_merge($current ?: $_GET, $newParams);

    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);

    return '?' . http_build_query($params);

}


/**

 * Retourne le texte tronqué à une longueur max

 */

function truncate(string $text, int $maxLen = 100): string

{

    $clean = strip_tags($text);

    if (mb_strlen($clean) <= $maxLen) return $clean;

    return mb_substr($clean, 0, $maxLen) . '…';

}


/**

 * Statistiques admin rapides

 */

function get_admin_stats(): array

{

    $pdo = db();


    $revenue = $pdo->query(

        "SELECT COALESCE(SUM(total_cents), 0) FROM orders WHERE status NOT IN ('cancelled','refunded')"

    )->fetchColumn();


    $orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

    $customers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

    $products = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();


    $lowStock = $pdo->query(

        "SELECT COUNT(*) FROM stock WHERE quantity <= low_stock_threshold"

    )->fetchColumn();


    $recentOrders = $pdo->query(

        "SELECT o.*, u.first_name, u.last_name, u.email

         FROM orders o JOIN users u ON u.id = o.user_id

         ORDER BY o.created_at DESC LIMIT 8"

    )->fetchAll();


    $monthRevenue = $pdo->query(

        "SELECT COALESCE(SUM(total_cents), 0) FROM orders

         WHERE status NOT IN ('cancelled','refunded')

         AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())"

    )->fetchColumn();


    return compact('revenue', 'orders', 'customers', 'products', 'lowStock', 'recentOrders', 'monthRevenue');

}


/**

 * Badge de paiement — toujours "Paiement à la livraison" (espèces)

 */

function payment_method_badge(string $method = 'cash_on_delivery', ?string $phone = null): string

{

    return '<span class="badge badge-success" style="font-size:.75rem">💵 Paiement à la livraison</span>';

}


function order_status_badge(string $status): string

{

    $map = [

        'pending'    => ['⏳ En attente',    'badge-warning'],

        'paid'       => ['✅ Payée',          'badge-success'],

        'processing' => ['⚙ En traitement',  'badge-info'],

        'fulfilled'  => ['📦 Expédiée',      'badge-info'],

        'delivered'  => ['🏠 Livrée',        'badge-success'],

        'cancelled'  => ['❌ Annulée',       'badge-danger'],

        'refunded'   => ['↩ Remboursée',     'badge-secondary'],

    ];

    [$text, $class] = $map[$status] ?? [$status, 'badge-secondary'];

    return '<span class="badge ' . $class . '">' . $text . '</span>';

} 
