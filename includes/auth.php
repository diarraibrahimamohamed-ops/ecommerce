<?php
/**
 * Gestion de l'authentification et des sessions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

/**
 * Initialise la session avec les options sécurisées
 */
function session_start_secure(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,   // true en HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Retourne l'utilisateur connecté ou null
 */
function current_user(): ?array
{
    session_start_secure();
    if (empty($_SESSION['user_id'])) return null;

    $stmt = db()->prepare(
        "SELECT id, email, first_name, last_name, role, phone, is_active
         FROM users WHERE id = :id AND is_active = 1 LIMIT 1"
    );
    $stmt->execute([':id' => $_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Retourne true si un utilisateur est connecté
 */
function is_logged_in(): bool
{
    session_start_secure();
    return !empty($_SESSION['user_id']);
}

/**
 * Retourne true si l'utilisateur connecté a le rôle donné ou un rôle supérieur
 */
function has_role(string $role): bool
{
    $user = current_user();
    if (!$user) return false;

    $hierarchy = ['customer' => 0, 'stock_manager' => 1, 'admin' => 2];
    $userLevel = $hierarchy[$user['role']] ?? -1;
    $reqLevel  = $hierarchy[$role]         ?? 99;

    return $userLevel >= $reqLevel;
}

/**
 * Redirige si l'utilisateur n'est pas connecté
 */
function require_auth(string $redirect = '/ecommerce/login.php'): array
{
    $user = current_user();
    if (!$user) {
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
        redirect(APP_URL . '/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    return $user;
}

/**
 * Redirige si l'utilisateur n'est pas admin
 */
function require_admin(): array
{
    $user = require_auth();
    if (!has_role('admin')) {
        redirect(APP_URL . '/?error=unauthorized');
    }
    return $user;
}

/**
 * Redirige si l'utilisateur n'est pas au moins stock_manager
 */
function require_staff(): array
{
    $user = require_auth();
    if (!has_role('stock_manager')) {
        redirect(APP_URL . '/?error=unauthorized');
    }
    return $user;
}

/**
 * Connecte un utilisateur avec email + mot de passe
 * Retourne l'utilisateur si succès, null sinon
 */
function login(string $email, string $password): ?array
{
    $stmt = db()->prepare(
        "SELECT * FROM users WHERE email = :email AND is_active = 1 LIMIT 1"
    );
    $stmt->execute([':email' => strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    // Régénère l'ID de session pour prévenir le fixation d'ID
    session_regenerate_id(true);

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['first_name'];

    return $user;
}

/**
 * Déconnecte l'utilisateur et détruit la session
 */
function logout(): void
{
    session_start_secure();
    $_SESSION = [];
    session_destroy();
}

/**
 * Inscrit un nouvel utilisateur
 * Retourne l'ID du nouvel utilisateur ou lance une Exception
 */
function register_user(array $data): int
{
    $email = strtolower(trim($data['email']));

    // Vérifier unicité email
    $check = db()->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        throw new RuntimeException("Cet email est déjà utilisé.");
    }

    $hash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = db()->prepare(
        "INSERT INTO users (email, password_hash, first_name, last_name, phone)
         VALUES (:email, :hash, :fn, :ln, :phone)"
    );
    $stmt->execute([
        ':email' => $email,
        ':hash'  => $hash,
        ':fn'    => trim($data['first_name']),
        ':ln'    => trim($data['last_name']),
        ':phone' => trim($data['phone'] ?? ''),
    ]);

    return (int) db()->lastInsertId();
}
