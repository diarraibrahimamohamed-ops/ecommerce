<?php
/**
 * Configuration de la connexion MySQL via PDO
 * Modifiez les constantes ci-dessous selon votre environnement XAMPP
 */

define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'ecommerce_pro');
define('DB_USER',    'root');
define('DB_PASS',    '');           // XAMPP : mot de passe vide par défaut
define('DB_CHARSET', 'utf8mb4');

/**
 * Retourne l'instance PDO unique (singleton)
 * Lève une RuntimeException si la connexion échoue
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ]);
        } catch (PDOException $e) {
            // En production, ne jamais exposer les détails de connexion
            error_log('[DB] Erreur de connexion : ' . $e->getMessage());
            die('<div style="font-family:sans-serif;padding:2rem;background:#fee2e2;color:#991b1b;border-radius:8px;max-width:600px;margin:2rem auto">
                <h2>⚠ Erreur de connexion à la base de données</h2>
                <p>Vérifiez que XAMPP est démarré (Apache + MySQL) et que la base <strong>ecommerce_pro</strong> existe.</p>
                <p><a href="install.php">→ Cliquez ici pour installer la base de données</a></p>
            </div>');
        }
    }

    return $pdo;
}
