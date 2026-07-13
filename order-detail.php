<?php
// ── Logique PHP AVANT tout output HTML ───────────────────────────────
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/cart.php';

session_start_secure();
$user  = require_auth();    // AVANT le HTML
$id    = (int)($_GET['id'] ?? 0);
$order = $id ? get_order_by_id($id, $user['id']) : null;

if (!$order) {
    flash('error', 'Commande introuvable.');
    redirect(APP_URL . '/orders.php');  // AVANT le HTML
}

$pageTitle = 'Commande '.$order['order_number'];
require_once 'includes/header.php';
?>

<div class="container" style="padding:16px 16px 40px;max-width:860px">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Accueil</a><span class="breadcrumb-sep">›</span>
    <a href="orders.php">Commandes</a><span class="breadcrumb-sep">›</span>
    <span><?= e($order['order_number']) ?></span>
  </nav>

  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px">
    <div>
      <h1 style="font-size:1.25rem;font-weight:800;margin:0"><?= e($order['order_number']) ?></h1>
      <p style="color:var(--text-muted);font-size:.8rem;margin-top:3px">Passée le <?= format_datetime($order['created_at']) ?></p>
    </div>
    <?= order_status_badge($order['status']) ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 300px;gap:14px;align-items:start">
    <!-- Articles -->
    <div style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);overflow:hidden">
      <div style="padding:14px 18px;border-bottom:1px solid var(--border);font-weight:700;font-size:.875rem">
        Articles commandés
      </div>
      <?php foreach ($order['items'] as $item): ?>
        <div style="display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid var(--border)">
          <img src="<?= e($item['product_image']?: 'https://picsum.photos/seed/oi'.$item['id'].'/80/80') ?>"
               style="width:60px;height:60px;border-radius:var(--radius);object-fit:cover;background:var(--gray-100);flex-shrink:0">
          <div style="flex:1">
            <div style="font-weight:600;font-size:.875rem"><?= e($item['product_name']) ?></div>
            <div style="font-size:.75rem;color:var(--text-muted)">Réf. <?= e($item['product_sku']) ?> — Qté : <?= (int)$item['quantity'] ?></div>
          </div>
          <div style="font-weight:800;color:var(--primary)"><?= format_price((int)$item['total_price_cents']) ?></div>
        </div>
      <?php endforeach; ?>
      <!-- Totaux -->
      <div style="padding:14px 18px">
        <div style="display:flex;justify-content:space-between;font-size:.85rem;padding:4px 0;color:var(--text-muted)">
          <span>Sous-total</span><span><?= format_price((int)$order['subtotal_cents']) ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:.85rem;padding:4px 0;color:var(--text-muted)">
          <span>Livraison</span>
          <span><?= $order['shipping_cents'] ? format_price((int)$order['shipping_cents']) : '🎉 Gratuite' ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;font-weight:800;font-size:1rem;border-top:2px solid var(--border);margin-top:8px;padding-top:10px">
          <span>Total TTC</span>
          <span style="color:var(--primary)"><?= format_price((int)$order['total_cents']) ?></span>
        </div>
      </div>
    </div>

    <!-- Détails -->
    <div style="display:flex;flex-direction:column;gap:10px">
      <!-- Paiement -->
      <div style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);padding:16px">
        <div style="font-weight:700;font-size:.82rem;margin-bottom:10px">💳 Paiement</div>
        <span class="badge badge-success" style="font-size:.78rem">💵 Paiement à la livraison</span>
        <?php if (!empty($order['payment_reference'])): ?>
          <div style="font-size:.75rem;color:var(--text-muted);margin-top:6px">
            Réf : <?= e($order['payment_reference']) ?>
          </div>
        <?php endif; ?>
      </div>
      <!-- Livraison -->
      <div style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);padding:16px">
        <div style="font-weight:700;font-size:.82rem;margin-bottom:10px"> Livraison</div>
        <address style="font-style:normal;font-size:.82rem;color:var(--text-sec);line-height:1.7">
          <strong style="color:var(--text)"><?= e($order['shipping_first_name'].' '.$order['shipping_last_name']) ?></strong><br>
          <?= e($order['shipping_address1']) ?><br>
          <?= e($order['shipping_city'].', '.$order['shipping_country']) ?>
          <?php if ($order['shipping_phone']): ?><br><?= e($order['shipping_phone']) ?><?php endif; ?>
        </address>
      </div>
      <!-- Info -->
      <div style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);padding:16px">
        <div style="font-weight:700;font-size:.82rem;margin-bottom:10px"> Informations</div>
        <table style="width:100%;font-size:.8rem">
          <tr><td style="color:var(--text-muted);padding:3px 0">N° commande</td><td style="text-align:right;font-weight:700"><?= e($order['order_number']) ?></td></tr>
          <tr><td style="color:var(--text-muted);padding:3px 0">Date</td><td style="text-align:right"><?= format_date($order['created_at']) ?></td></tr>
          <tr><td style="color:var(--text-muted);padding:3px 0">Statut</td><td style="text-align:right"><?= order_status_badge($order['status']) ?></td></tr>
        </table>
      </div>
    </div>
  </div>

  <a href="orders.php" class="btn btn-ghost" style="margin-top:16px">← Retour aux commandes</a>
</div>

<?php require_once 'includes/footer.php'; ?>
