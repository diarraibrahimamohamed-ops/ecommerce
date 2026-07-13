<?php
// ── Logique PHP AVANT tout output HTML ───────────────────────────────
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/cart.php';

session_start_secure();
$user   = require_auth();   // Redirige si non connecté — AVANT le HTML
$orders = get_orders_by_user($user['id']);

$pageTitle = 'Mes commandes';
require_once 'includes/header.php';
?>

<div class="container" style="padding:16px 16px 40px">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Accueil</a><span class="breadcrumb-sep">›</span>
    <a href="<?= APP_URL ?>/account.php">Mon compte</a><span class="breadcrumb-sep">›</span>
    <span>Mes commandes</span>
  </nav>

  <div style="font-weight:800;font-size:1.125rem;margin-bottom:16px">
     Mes commandes
    <?php if (!empty($orders)): ?>
      <span style="background:var(--primary);color:white;font-size:.68rem;font-weight:800;padding:2px 8px;border-radius:20px;margin-left:6px">
        <?= count($orders) ?>
      </span>
    <?php endif; ?>
  </div>

  <?php if (empty($orders)): ?>
    <div class="empty-state" style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm)">
      <div class="empty-icon"></div>
      <h3>Aucune commande pour l'instant</h3>
      <p>Vos commandes passées apparaîtront ici.</p>
      <a href="catalogue.php" class="btn btn-primary" style="margin-top:20px">Commencer mes achats</a>
    </div>
  <?php else: ?>
    <div style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);overflow:hidden">
      <table class="table">
        <thead>
          <tr>
            <th>Commande</th>
            <th>Date</th>
            <th>Articles</th>
            <th>Paiement</th>
            <th>Total</th>
            <th>Statut</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td style="font-weight:700"><?= e($o['order_number']) ?></td>
              <td style="color:var(--text-muted);font-size:.82rem"><?= format_datetime($o['created_at']) ?></td>
              <td><?= (int)$o['item_count'] ?> art.</td>
              <td><?= payment_method_badge($o['payment_method'] ?? 'other') ?></td>
              <td style="font-weight:800;color:var(--primary)"><?= format_price((int)$o['total_cents']) ?></td>
              <td><?= order_status_badge($o['status']) ?></td>
              <td><a href="order-detail.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-sm">Détails</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
