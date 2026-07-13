<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart.php';

session_start_secure();
$user       = current_user();
$categories = get_categories();
$cartCount  = Cart::count();
$pageTitle  = $pageTitle ?? APP_NAME;
$pageDesc   = $pageDescription ?? APP_TAGLINE;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= e($pageDesc) ?>">
  <title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛒</text></svg>">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

<!-- TOP BAR -->
<div class="topbar">
  <div class="container">
    <div class="topbar-inner">
      <div class="topbar-links">
        <span>🌍 Faites vous livrez dans le confort</span>
        <span class="topbar-sep">|</span>
        <a href="#">Aide</a>
      </div>
      <div class="topbar-links">
        <?php if ($user): ?>
          <span>👤 <?= e($user['first_name']) ?></span>
          <span class="topbar-sep">|</span>
          <?php if (has_role('admin')): ?>
            <a href="<?= APP_URL ?>/admin/" style="color:var(--gold)">⚙ Admin</a>
            <span class="topbar-sep">|</span>
          <?php endif; ?>
          <a href="<?= APP_URL ?>/logout.php">Déconnexion</a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/login.php">Connexion</a>
          <span class="topbar-sep">|</span>
          <a href="<?= APP_URL ?>/register.php">Inscription</a>
        <?php endif; ?>
        <span class="topbar-sep">|</span>
        <span>🏍 Livraison à domicile</span>
      </div>
    </div>
  </div>
</div>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="container">
    <div class="navbar-inner">
      <!-- Brand -->
      <a href="<?= APP_URL ?>/" class="navbar-brand">
        <div class="brand-icon">S</div>
        <span class="brand-name">Shop<span>Flow</span></span>
      </a>

      <!-- Search -->
      <div class="navbar-search">
        <form class="search-box" action="<?= APP_URL ?>/catalogue.php" method="GET" id="search-form">
          <input id="search-input" type="search" name="search"
                 placeholder="Recherchez produits, marques et plus encore…"
                 value="<?= e($_GET['search'] ?? '') ?>"
                 autocomplete="off">
          <button type="submit" class="search-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="20" height="20">
              <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
            </svg>
          </button>
        </form>
      </div>

      <!-- Actions -->
      <div class="navbar-actions">
        <?php if ($user): ?>
          <a href="<?= APP_URL ?>/account.php" class="nav-action">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
              <circle cx="12" cy="7" r="4"/>
            </svg>
            <span><?= e($user['first_name']) ?></span>
          </a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/login.php" class="nav-action">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
              <circle cx="12" cy="7" r="4"/>
            </svg>
            <span>Compte</span>
          </a>
        <?php endif; ?>

        <a href="<?= APP_URL ?>/orders.php" class="nav-action">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
          </svg>
          <span>Commandes</span>
        </a>

        <a href="<?= APP_URL ?>/cart.php" class="nav-action">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.56L23 6H6"/>
          </svg>
          <?php if ($cartCount > 0): ?>
            <span class="nav-badge"><?= $cartCount ?></span>
          <?php endif; ?>
          <span>Panier</span>
        </a>
      </div>
    </div>
  </div>
</nav>

<!-- CATEGORIES NAV -->
<div class="cat-nav">
  <div class="container">
    <div class="cat-nav-inner">
      <a href="<?= APP_URL ?>/catalogue.php" class="cat-nav-link hot">
        🔥 Meilleures ventes <span>TOP</span>
      </a>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= APP_URL ?>/catalogue.php?category=<?= e($cat['slug']) ?>"
           class="cat-nav-link <?= (($_GET['category'] ?? '') === $cat['slug']) ? 'hot' : '' ?>">
          <?= e($cat['name']) ?>
        </a>
      <?php endforeach; ?>
      <a href="<?= APP_URL ?>/catalogue.php?sort=price_asc" class="cat-nav-link">💸 Petits prix</a>
      <a href="<?= APP_URL ?>/catalogue.php?featured=1" class="cat-nav-link">⭐ Coups de cœur</a>
    </div>
  </div>
</div>

<main>
<?= display_flash() ?>
<div id="toast-container"></div>
