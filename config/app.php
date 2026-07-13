<?php
/**
 * Configuration globale de l'application
 * ob_start() permet les redirects même après output HTML
 */
ob_start();  // Buffer output — permet header() à tout moment

// ─── Identité du site ─────────────────────────────────────────────────
define('APP_NAME',        'ShopFlow');
define('APP_TAGLINE',     'Commandez en ligne, payez à la livraison');
define('APP_URL',         'http://localhost/ecommerce');   // ← adapter selon votre config
define('APP_VERSION',     '1.0.0');

// ─── Localisation ─────────────────────────────────────────────────────
define('APP_CURRENCY',      'XOF');
define('APP_CURRENCY_SIGN', 'FCFA');
define('APP_LOCALE',        'fr_FR');
define('APP_TIMEZONE',      'Africa/Abidjan');

// ─── Tarifs livraison ─────────────────────────────────────────────────
define('SHIPPING_FREE_THRESHOLD_CENTS', 2500000);  // 25 000 FCFA   // 50,00 € → livraison offerte
define('SHIPPING_STANDARD_CENTS',       200000);   // 2 000 FCFA    // 4,90 €

// ─── TVA ──────────────────────────────────────────────────────────────
define('TAX_RATE', 0.20);   // 20 %

// ─── Upload produits ──────────────────────────────────────────────────
define('UPLOAD_DIR',     __DIR__ . '/../uploads/products/');
define('UPLOAD_URL',     APP_URL . '/uploads/products/');
define('MAX_FILE_SIZE',  5 * 1024 * 1024);   // 5 Mo

// ─── Pagination ───────────────────────────────────────────────────────
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE',   15);

// ─── Sécurité session ─────────────────────────────────────────────────
define('SESSION_LIFETIME', 3600 * 24 * 7);   // 7 jours

// ─── Environnement ────────────────────────────────────────────────────
define('APP_DEBUG', true);   // Passer à false en production

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
