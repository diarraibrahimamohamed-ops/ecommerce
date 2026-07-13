<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

session_start_secure();
$adminUser  = require_admin();
$pageTitle  = $pageTitle  ?? 'Administration';
$activeMenu = $activeMenu ?? '';

$lowStockCount = (int) db()->query(
    "SELECT COUNT(*) FROM stock WHERE quantity <= low_stock_threshold"
)->fetchColumn();

$pendingOrders = (int) db()->query(
    "SELECT COUNT(*) FROM orders WHERE status = 'pending'"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — ShopFlow Admin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>⚙️</text></svg>">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-layout">

<!-- ══ SIDEBAR ══════════════════════════════════════════ -->
<aside class="sidebar">

  <!-- Logo -->
  <div class="sidebar-logo">
    <div class="sidebar-logo-icon">S</div>
    <div>
      <div class="sidebar-logo-name">Shop<span>Flow</span></div>
      <span class="sidebar-logo-badge">Administration</span>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">

    <div class="nav-group-label">Principal</div>

    <a href="<?= APP_URL ?>/admin/"
       class="sidebar-link <?= $activeMenu==='dashboard'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
        <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
      </svg>
      Tableau de bord
    </a>

    <div class="nav-group-label">Catalogue</div>

    <a href="<?= APP_URL ?>/admin/products.php"
       class="sidebar-link <?= $activeMenu==='products'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/>
      </svg>
      Produits
    </a>

    <a href="<?= APP_URL ?>/admin/categories.php"
       class="sidebar-link <?= $activeMenu==='categories'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/>
        <line x1="8" y1="18" x2="21" y2="18"/>
        <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/>
        <line x1="3" y1="18" x2="3.01" y2="18"/>
      </svg>
      Catégories
    </a>

    <div class="nav-group-label">Commerce</div>

    <a href="<?= APP_URL ?>/admin/orders.php"
       class="sidebar-link <?= $activeMenu==='orders'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 11l3 3L22 4"/>
        <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
      </svg>
      Commandes
      <?php if ($pendingOrders > 0): ?>
        <span class="sidebar-badge"><?= $pendingOrders ?></span>
      <?php endif; ?>
    </a>

    <a href="<?= APP_URL ?>/admin/stock.php"
       class="sidebar-link <?= $activeMenu==='stock'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
      </svg>
      Stocks
      <?php if ($lowStockCount > 0): ?>
        <span class="sidebar-badge"><?= $lowStockCount ?></span>
      <?php endif; ?>
    </a>

    <a href="<?= APP_URL ?>/admin/customers.php"
       class="sidebar-link <?= $activeMenu==='customers'?'active':'' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
      </svg>
      Clients
    </a>

    <div class="nav-group-label">Système</div>

    <a href="<?= APP_URL ?>/" target="_blank" class="sidebar-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/>
        <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
      </svg>
      Voir le site
    </a>

    <a href="<?= APP_URL ?>/logout.php" class="sidebar-link"
       style="color:rgba(239,68,68,.7);margin-top:4px">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
        <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Déconnexion
    </a>
  </nav>

  <!-- User footer -->
  <div class="sidebar-footer">
    <div class="sidebar-avatar">
      <?= strtoupper(substr($adminUser['first_name'],0,1)) ?>
    </div>
    <div style="min-width:0">
      <div class="sidebar-user-name"><?= e($adminUser['first_name'].' '.$adminUser['last_name']) ?></div>
      <div class="sidebar-user-role"><?= ucfirst($adminUser['role']) ?></div>
    </div>
  </div>
</aside>

<!-- ══ MAIN AREA ════════════════════════════════════════ -->
<div class="admin-main">

  <!-- Topbar -->
  <header class="admin-topbar">
    <div class="topbar-left">
      <div class="topbar-breadcrumb">
        <a href="<?= APP_URL ?>/admin/">Admin</a>
        <?php if ($activeMenu && $activeMenu !== 'dashboard'): ?>
          <span class="topbar-sep">/</span>
          <span class="page-title"><?= e($pageTitle) ?></span>
        <?php else: ?>
          <span class="topbar-sep">/</span>
          <span class="page-title">Tableau de bord</span>
        <?php endif; ?>
      </div>
    </div>
    <div class="topbar-right">
      <?php if ($lowStockCount > 0): ?>
        <a href="stock.php?filter=low" class="topbar-btn" style="background:#fff8e6;color:#995800;border:1px solid #fde68a">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
            <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
          </svg>
          <?= $lowStockCount ?> stock<?= $lowStockCount>1?'s':'' ?> bas
        </a>
      <?php endif; ?>
      <?php if ($pendingOrders > 0): ?>
        <a href="orders.php?status=pending" class="topbar-btn topbar-btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13">
            <circle cx="12" cy="12" r="10"/>
            <polyline points="12 6 12 12 16 14"/>
          </svg>
          <?= $pendingOrders ?> en attente
        </a>
      <?php endif; ?>
      <a href="<?= APP_URL ?>/" target="_blank" class="topbar-btn topbar-btn-outline">
        Voir le site ↗
      </a>
    </div>
  </header>

  <!-- Content -->
  <div class="admin-content">
  <?php
  if (!empty($_SESSION['flash'])) {
      foreach ($_SESSION['flash'] as $f) {
          $type = in_array($f['type'],['success','error','warning','info']) ? $f['type'] : 'info';
          echo '<div class="alert alert-'.$type.'">'.htmlspecialchars($f['message'],ENT_QUOTES,'UTF-8').'</div>';
      }
      $_SESSION['flash'] = [];
  }
  ?>
