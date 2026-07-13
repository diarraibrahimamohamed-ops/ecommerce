<?php
// ── Toute la logique PHP AVANT tout output HTML ───────────────────────
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/cart.php';

session_start_secure();

if (Cart::isEmpty()) {
    flash('warning', 'Votre panier est vide.');
    redirect(APP_URL . '/cart.php');
}
if (!is_logged_in()) {
    flash('info', 'Connectez-vous pour finaliser votre commande.');
    redirect(APP_URL . '/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
}

$user      = current_user();
$addrStmt  = db()->prepare("SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC");
$addrStmt->execute([':uid' => $user['id']]);
$addresses = $addrStmt->fetchAll();

$items    = Cart::getItems();
$subtotal = Cart::subtotal();
$shipping = Cart::shipping();
$total    = Cart::total();
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token de sécurité invalide. Rechargez la page.';
    } else {
        $fn      = trim($_POST['shipping_first_name'] ?? '');
        $ln      = trim($_POST['shipping_last_name']  ?? '');
        $addr1   = trim($_POST['shipping_address1']   ?? '');
        $city    = trim($_POST['shipping_city']       ?? '');
        $zip     = trim($_POST['shipping_zip']        ?? '');
        $country = trim($_POST['shipping_country']    ?? "Côte d'Ivoire");
        $phone   = trim($_POST['shipping_phone']      ?? '');
        $notes   = trim($_POST['notes']               ?? '');

        if (!$fn || !$ln) $errors[] = 'Prénom et nom requis.';
        if (!$addr1)      $errors[] = 'Adresse de livraison requise.';
        if (!$city)       $errors[] = 'Ville requise.';
        if (!$phone)      $errors[] = 'Numéro de téléphone requis pour la livraison.';

        if (empty($errors)) {
            $orderNumber = generate_order_number();
            $pdo = db();
            try {
                $pdo->beginTransaction();

                $pdo->prepare(
                    "INSERT INTO orders (user_id, order_number, status,
                                        subtotal_cents, shipping_cents, tax_cents, total_cents, currency,
                                        payment_method,
                                        shipping_first_name, shipping_last_name, shipping_address1,
                                        shipping_city, shipping_zip, shipping_country, shipping_phone, notes)
                     VALUES (:uid, :num, 'pending',
                             :sub, :ship, 0, :tot, 'XOF',
                             'cash_on_delivery',
                             :fn, :ln, :a1, :city, :zip, :country, :phone, :notes)"
                )->execute([
                    ':uid'     => $user['id'],
                    ':num'     => $orderNumber,
                    ':sub'     => $subtotal,
                    ':ship'    => $shipping,
                    ':tot'     => $total,
                    ':fn'      => $fn,  ':ln'    => $ln,
                    ':a1'      => $addr1, ':city' => $city,
                    ':zip'     => $zip, ':country' => $country,
                    ':phone'   => $phone,
                    ':notes'   => $notes,
                ]);
                $orderId = (int) $pdo->lastInsertId();

                foreach ($items as $item) {
                    $p = $item['product'];
                    $pdo->prepare(
                        "INSERT INTO order_items
                         (order_id, product_id, product_name, product_sku, product_image, quantity, unit_price_cents, total_price_cents)
                         VALUES (:oid, :pid, :name, :sku, :img, :qty, :up, :tp)"
                    )->execute([
                        ':oid'  => $orderId,  ':pid'  => $p['id'],
                        ':name' => $p['name'],':sku'  => $p['sku'],
                        ':img'  => $p['image'] ?? '',
                        ':qty'  => $item['quantity'],
                        ':up'  => $p['price_cents'],
                        ':tp'  => $item['subtotal'],
                    ]);
                    decrement_stock_optimistic($p['id'], $item['quantity'], $orderId);
                }

                $pdo->commit();
                Cart::clear();
                flash('success', "Commande {$orderNumber} enregistrée ! Notre équipe vous contactera pour la livraison.");
                redirect(APP_URL . '/order-success.php?id=' . $orderId);

            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Erreur lors de la création : ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Finaliser la commande';
require_once 'includes/header.php';
?>

<!-- Bloc de styles professionnels injecté localement pour rafraîchir l'UI -->
<style>
  .modern-checkout-card {
    background: #ffffff;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    border: 1px solid var(--border);
  }
  .modern-card-header {
    padding: 14px 20px;
    border-bottom: 1px solid var(--border);
    font-weight: 700;
    font-size: .875rem;
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f8fafc;
  }
  .modern-badge {
    width: 26px;
    height: 26px;
    background: var(--primary);
    color: white;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .75rem;
    font-weight: 800;
    flex-shrink: 0;
  }
  .modern-card-body {
    padding: 24px;
  }
  .modern-form-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
    margin-bottom: 18px;
  }
  .modern-form-grid-3 {
    display: grid;
    grid-template-columns: 1fr 1.25fr 1.25fr;
    gap: 18px;
    margin-bottom: 18px;
  }
  @media (max-width: 640px) {
    .modern-form-grid-2, .modern-form-grid-3 {
      grid-template-columns: 1fr;
      gap: 14px;
    }
  }
  .modern-field-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 18px;
  }
  .modern-field-group.no-margin {
    margin-bottom: 0;
  }
  .modern-label {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--text, #475569);
  }
  .modern-input, .modern-select, .modern-textarea {
    width: 100%;
    padding: 11px 14px;
    font-size: 0.9rem;
    color: var(--text, #1e293b);
    background-color: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 8px;
    transition: all 0.2s ease-in-out;
    box-sizing: border-box;
    outline: none;
  }
  .modern-input:focus, .modern-select:focus, .modern-textarea:focus {
    background-color: #ffffff;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
  }
  .modern-select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 14px center;
    background-size: 15px;
    padding-right: 40px;
    cursor: pointer;
  }
  .modern-hint {
    font-size: 0.76rem;
    color: var(--text-muted);
    margin: 4px 0 0 0;
    display: flex;
    align-items: center;
    gap: 4px;
  }
  .saved-addr-box {
    border: 2px solid var(--border);
    border-radius: var(--radius-md);
    padding: 14px;
    font-size: .82rem;
    transition: var(--transition);
    background: #ffffff;
  }
  .saved-addr-box:hover {
    border-color: var(--primary);
    background: #fafafa;
  }
</style>

<div class="container" style="padding:16px 16px 40px">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Accueil</a><span class="breadcrumb-sep">›</span>
    <a href="<?= APP_URL ?>/cart.php">Panier</a><span class="breadcrumb-sep">›</span>
    <span>Commander</span>
  </nav>

  <!-- Étapes de commande -->
  <div style="display:flex;align-items:center;margin-bottom:20px;background:white;border-radius:var(--radius-md);padding:14px 20px;box-shadow:var(--shadow-sm)">
    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;font-weight:700;color:var(--success)">
      <div style="width:26px;height:26px;border-radius:50%;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:800">✓</div>
      Panier
    </div>
    <div style="flex:1;height:2px;background:var(--primary);margin:0 14px"></div>
    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;font-weight:700;color:var(--primary)">
      <div style="width:26px;height:26px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:800">2</div>
      Livraison
    </div>
    <div style="flex:1;height:2px;background:var(--border);margin:0 14px"></div>
    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:var(--text-muted)">
      <div style="width:26px;height:26px;border-radius:50%;background:var(--border);color:var(--gray-500);display:flex;align-items:center;justify-content:center;font-size:.75rem">3</div>
      Confirmation
    </div>
  </div>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-error" style="margin-bottom:15px; padding:12px; background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; border-radius:var(--radius-md);"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="POST" action="checkout.php" data-validate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="checkout-layout">
      <!-- ── GAUCHE : Formulaire livraison ────────────────────────── -->
      <div>

        <!-- Adresses sauvegardées -->
        <?php if (!empty($addresses)): ?>
          <div style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);margin-bottom:16px;overflow:hidden;border:1px solid var(--border)">
            <div style="padding:14px 20px;border-bottom:1px solid var(--border);font-weight:700;font-size:.875rem;display:flex;align-items:center;gap:8px;background:#f8fafc">
              <span style="font-size:1rem;flex-shrink:0">📍</span>
              Adresses enregistrées
            </div>
            <div style="padding:18px 20px;display:flex;gap:12px;flex-wrap:wrap">
              <?php foreach ($addresses as $addr): ?>
                <label style="flex:1;min-width:200px;cursor:pointer">
                  <input type="radio" name="saved_address" value="<?= $addr['id'] ?>"
                         class="saved-addr-radio" style="display:none"
                         data-fn="<?= e($addr['first_name']) ?>" data-ln="<?= e($addr['last_name']) ?>"
                         data-a1="<?= e($addr['address1']) ?>" data-city="<?= e($addr['city']) ?>"
                         data-zip="<?= e($addr['zip'] ?? '') ?>" data-country="<?= e($addr['country']) ?>"
                         data-phone="<?= e($addr['phone'] ?? '') ?>"
                         <?= $addr['is_default'] ? 'checked' : '' ?>>
                  <div class="saved-addr-box" onclick="fillAddr(this.closest('label').querySelector('input'))">
                    <strong style="display:block;margin-bottom:4px;color:var(--text)"><?= e($addr['label']) ?></strong>
                    <span style="color:var(--text-sec);line-height:1.4;display:block;">
                      <?= e($addr['first_name'].' '.$addr['last_name']) ?><br>
                      <?= e($addr['address1']) ?>, <?= e($addr['city']) ?>
                    </span>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Adresse de livraison stylisée -->
        <div class="modern-checkout-card">
          <div class="modern-card-header">
            <span class="modern-badge">1</span>
            <span>Adresse de livraison</span>
          </div>
          
          <div class="modern-card-body">
            <!-- Prénom et Nom en Grille -->
            <div class="modern-form-grid-2">
              <div class="modern-field-group no-margin">
                <label class="modern-label">Prénom *</label>
                <input type="text" name="shipping_first_name" id="sh_fn" class="modern-input" required
                       placeholder="Ex: Jean"
                       value="<?= e($_POST['shipping_first_name'] ?? $user['first_name'] ?? '') ?>">
              </div>
              <div class="modern-field-group no-margin">
                <label class="modern-label">Nom *</label>
                <input type="text" name="shipping_last_name" id="sh_ln" class="modern-input" required
                       placeholder="Ex: Kouassi"
                       value="<?= e($_POST['shipping_last_name'] ?? $user['last_name'] ?? '') ?>">
              </div>
            </div>

            <!-- Adresse complète -->
            <div class="modern-field-group">
              <label class="modern-label">Adresse complète *</label>
              <input type="text" name="shipping_address1" id="sh_a1" class="modern-input" required
                     placeholder="Quartier, rue, point de repère…"
                     value="<?= e($_POST['shipping_address1'] ?? '') ?>">
            </div>

            <!-- Code postal, Ville, Pays en Grille -->
            <div class="modern-form-grid-3">
              <div class="modern-field-group no-margin">
                <label class="modern-label">Code postal</label>
                <input type="text" name="shipping_zip" id="sh_zip" class="modern-input" placeholder="Optionnel"
                       value="<?= e($_POST['shipping_zip'] ?? '') ?>">
              </div>
              <div class="modern-field-group no-margin">
                <label class="modern-label">Ville *</label>
                <input type="text" name="shipping_city" id="sh_city" class="modern-input" placeholder="Ex: Abidjan" required
                       value="<?= e($_POST['shipping_city'] ?? '') ?>">
              </div>
              <div class="modern-field-group no-margin">
                <label class="modern-label">Pays</label>
                <select name="shipping_country" id="sh_country" class="modern-select">
                  <?php
                  $selectedCountry = $_POST['shipping_country'] ?? "Côte d'Ivoire";
                  $pays = ["Côte d'Ivoire","Sénégal","Mali","Burkina Faso","Guinée","Togo","Bénin","Niger","Cameroun","Ghana","Autre"];
                  foreach ($pays as $p): ?>
                    <option value="<?= $p ?>" <?= ($p === $selectedCountry) ? 'selected' : '' ?>><?= $p ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Téléphone de contact -->
            <div class="modern-field-group">
              <label class="modern-label">Téléphone de contact *</label>
              <input type="tel" name="shipping_phone" id="sh_phone" class="modern-input" required
                     placeholder="Ex: +225 07 00 00 00 00"
                     value="<?= e($_POST['shipping_phone'] ?? $user['phone'] ?? '') ?>">
              <p class="modern-hint">
                <svg style="width:14px;height:14px;color:var(--primary);display:inline-block;vertical-align:middle" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Le coursier vous contactera sur ce numéro avant la livraison.
              </p>
            </div>

            <!-- Note pour le coursier -->
            <div class="modern-field-group" style="margin-bottom: 0;">
              <label class="modern-label">Note pour le coursier (optionnel)</label>
              <textarea name="notes" class="modern-textarea" rows="2"
                        placeholder="Point de repère, instructions d'accès, horaires préférés…"><?= e($_POST['notes'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Info livraison -->
        <div style="background:var(--success-bg, #e6f7ee);border:1px solid var(--success);border-radius:var(--radius-md);padding:16px 18px;margin-top:16px;display:flex;gap:12px;align-items:flex-start">
          <span style="font-size:1.5rem;flex-shrink:0">🚚</span>
          <div>
            <div style="font-weight:700;color:var(--success);font-size:.875rem;margin-bottom:4px">Livraison par coursier</div>
            <div style="font-size:.82rem;color:var(--text-sec);line-height:1.6">
              Votre commande sera livrée directement à votre adresse par un coursier.
              Le <strong>paiement se fait en espèces à la réception</strong> — préparez le montant exact.
            </div>
          </div>
        </div>
      </div>

      <!-- ── DROITE : Récapitulatif commande ───────────────────────── -->
      <div>
        <div class="order-summary">
          <div class="summary-head">
             Récapitulatif (<?= Cart::count() ?> article<?= Cart::count() > 1 ? 's' : '' ?>)
          </div>
          <div class="summary-body">

            <!-- Articles -->
            <?php foreach ($items as $item): $p = $item['product']; ?>
              <div style="display:flex;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);align-items:center">
                <img src="<?= e($p['image'] ?? 'https://picsum.photos/seed/'.$p['id'].'/60/60') ?>"
                     alt="<?= e($p['name']) ?>"
                     style="width:44px;height:44px;border-radius:var(--radius);object-fit:cover;flex-shrink:0;background:var(--gray-100)">
                <div style="flex:1;min-width:0">
                  <div style="font-size:.78rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    <?= e(truncate($p['name'], 30)) ?>
                  </div>
                  <div style="font-size:.72rem;color:var(--text-muted)">×<?= $item['quantity'] ?></div>
                </div>
                <div style="font-weight:700;font-size:.85rem;color:var(--primary);white-space:nowrap">
                  <?= format_price($item['subtotal']) ?>
                </div>
              </div>
            <?php endforeach; ?>

            <!-- Totaux -->
            <div class="summary-line" style="margin-top:8px">
              <span class="summary-label">Sous-total</span>
              <span class="summary-val"><?= format_price($subtotal) ?></span>
            </div>
            <div class="summary-line">
              <span class="summary-label">Livraison</span>
              <?php if ($shipping === 0): ?>
                <span class="summary-free">🎉 Gratuite</span>
              <?php else: ?>
                <span class="summary-val"><?= format_price($shipping) ?></span>
              <?php endif; ?>
            </div>
            <div class="summary-line total">
              <span style="font-weight:800">Total à payer</span>
              <span class="summary-total-price"><?= format_price($total) ?></span>
            </div>

            <!-- Paiement à la livraison -->
            <div style="background:#e6f7ee;border:1px solid var(--success);border-radius:var(--radius-md);padding:12px 14px;margin-top:12px;font-size:.82rem;color:#065f46;font-weight:600;display:flex;align-items:center;gap:8px">
              <span style="font-size:1.1rem">💵</span>
              Paiement en espèces à la livraison
            </div>

            <!-- Bouton confirmer -->
            <button type="submit" class="btn btn-primary btn-xl btn-full"
                    style="margin-top:16px;font-size:.95rem;font-weight:800;border-radius:var(--radius-md);cursor:pointer;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18" style="vertical-align: middle; margin-right: 5px;">
                <polyline points="20 6 9 17 4 12"/>
              </svg>
              Confirmer la commande
            </button>
            <p style="text-align:center;font-size:.75rem;color:var(--text-muted);margin-top:10px">
              Vous paierez <strong><?= format_price($total) ?></strong> en espèces au livreur
            </p>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<script>
function fillAddr(radio) {
  if(!radio) return;
  radio.checked = true;
  ['fn','ln','a1','city','zip','country','phone'].forEach(f => {
    const el = document.getElementById('sh_' + f);
    if (el) el.value = radio.dataset[f] || '';
  });
  document.querySelectorAll('.saved-addr-box').forEach(b => {
    b.style.borderColor = ''; b.style.background = '';
  });
  const label = radio.closest('label');
  if(label) {
    const box = label.querySelector('.saved-addr-box');
    if(box) {
      box.style.borderColor = 'var(--primary)';
      box.style.background  = 'var(--primary-bg, #f0f7ff)';
    }
  }
}

document.addEventListener("DOMContentLoaded", function() {
  const def = document.querySelector('.saved-addr-radio:checked');
  if (def) fillAddr(def);
});
</script>

<?php require_once 'includes/footer.php'; ?>


