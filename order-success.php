<?php
// ── Logique PHP AVANT tout output HTML ───────────────────────────────
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/cart.php';

session_start_secure();
$user  = require_auth();     // AVANT le HTML
$id    = (int)($_GET['id'] ?? 0);
$order = $id ? get_order_by_id($id, $user['id']) : null;

if (!$order) {
    redirect(APP_URL . '/');  // AVANT le HTML — aucun problème
}

$pageTitle = 'Commande confirmée !';
require_once 'includes/header.php';
?>

<div class="container" style="padding:24px 16px 48px;max-width:680px">
  <!-- Succès -->
  <div style="background:white;border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);overflow:hidden;text-align:center">
    <div style="background:linear-gradient(135deg,var(--success) 0%,#008c44 100%);padding:40px 24px">
      <div style="font-size:3.5rem;margin-bottom:12px">✅</div>
      <h1 style="color:white;font-size:1.625rem;font-weight:800;margin-bottom:6px">Commande confirmée !</h1>
      <p style="color:rgba(255,255,255,.85);font-size:.95rem">
        Merci <strong><?= e($user['first_name']) ?></strong> ! Votre commande a bien été enregistrée.
      </p>
    </div>

    <div style="padding:28px 32px">
      <!-- Numéro commande -->
      <div style="background:var(--gray-50);border-radius:var(--radius-md);padding:16px;margin-bottom:20px">
        <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:4px">Numéro de commande</div>
        <div style="font-size:1.25rem;font-weight:900;color:var(--primary);"><?= e($order['order_number']) ?></div>
        <div style="margin-top:8px"><?= order_status_badge($order['status']) ?></div>
      </div>

      <!-- Mode de paiement -->
      <div style="display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:20px;padding:14px;background:var(--gray-50);border-radius:var(--radius-md)">
        <span style="font-size:.82rem;color:var(--text-muted)">Paiement :</span>
        <span class="badge badge-success" style="font-size:.78rem">💵 Paiement à la livraison</span>
      </div>

      <!-- Articles -->
      <div style="text-align:left;margin-bottom:20px">
        <?php foreach ($order['items'] as $item): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border)">
            <img src="<?= e($item['product_image'] ?: 'https://picsum.photos/seed/oi'.$item['id'].'/80/80') ?>"
                 style="width:50px;height:50px;border-radius:var(--radius);object-fit:cover;background:var(--gray-100)">
            <div style="flex:1">
              <div style="font-weight:600;font-size:.85rem"><?= e($item['product_name']) ?></div>
              <div style="font-size:.75rem;color:var(--text-muted)">Qté : <?= (int)$item['quantity'] ?></div>
            </div>
            <div style="font-weight:800;color:var(--primary)"><?= format_price((int)$item['total_price_cents']) ?></div>
          </div>
        <?php endforeach; ?>

        <!-- Total -->
        <div style="display:flex;justify-content:space-between;padding-top:12px;font-weight:800;font-size:1.1rem">
          <span>Total payé</span>
          <span style="color:var(--primary)"><?= format_price((int)$order['total_cents']) ?></span>
        </div>
      </div>

      <!-- Livraison -->
      <div style="background:var(--gray-50);border-radius:var(--radius-md);padding:14px;text-align:left;margin-bottom:20px;font-size:.82rem">
        <div style="font-weight:700;margin-bottom:6px"> Adresse de livraison</div>
        <div style="color:var(--text-sec)">
          <?= e($order['shipping_first_name'].' '.$order['shipping_last_name']) ?><br>
          <?= e($order['shipping_address1']) ?><br>
          <?= e($order['shipping_city'].', '.$order['shipping_country']) ?>
        </div>
      </div>

      <!-- Actions -->
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a href="orders.php" class="btn btn-primary btn-lg">Voir mes commandes</a>
        <a href="catalogue.php" class="btn btn-outline btn-lg">Continuer mes achats</a>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
