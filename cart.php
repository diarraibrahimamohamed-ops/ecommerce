<?php
$pageTitle = 'Mon panier';
require_once 'includes/header.php';
require_once 'includes/cart.php';

$items    = Cart::getItems();
$subtotal = Cart::subtotal();
$shipping = Cart::shipping();
$tax      = Cart::tax();
$total    = Cart::total();
?>

<div class="container" style="padding:16px 16px 40px">
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Accueil</a>
    <span class="breadcrumb-sep">›</span>
    <span>Panier</span>
  </nav>

  <!-- Steps -->
  <div style="display:flex;align-items:center;margin-bottom:20px;background:white;border-radius:var(--radius-md);padding:14px 20px;box-shadow:var(--shadow-sm);gap:0">
    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;font-weight:700;color:var(--primary)">
      <div style="width:26px;height:26px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:800">1</div>
      Mon panier
    </div>
    <div style="flex:1;height:2px;background:var(--border);margin:0 14px"></div>
    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:var(--text-muted)">
      <div style="width:26px;height:26px;border-radius:50%;background:var(--border);color:var(--text-muted);display:flex;align-items:center;justify-content:center;font-size:.75rem">2</div>
      Commander
    </div>
    <div style="flex:1;height:2px;background:var(--border);margin:0 14px"></div>
    <div style="display:flex;align-items:center;gap:8px;font-size:.82rem;color:var(--text-muted)">
      <div style="width:26px;height:26px;border-radius:50%;background:var(--border);color:var(--text-muted);display:flex;align-items:center;justify-content:center;font-size:.75rem">3</div>
      Confirmation
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div class="empty-state" style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm)">
      <div class="empty-icon">🛒</div>
      <h3>Votre panier est vide</h3>
      <p>Ajoutez des produits pour commencer vos achats !</p>
      <a href="catalogue.php" class="btn btn-primary btn-lg" style="margin-top:20px">
        Découvrir nos produits
      </a>
    </div>
  <?php else: ?>
    <div class="cart-layout">

      <!-- ARTICLES -->
      <div>
        <div class="cart-table-card">
          <!-- Header -->
          <div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
            <div style="font-weight:700;font-size:.9rem">
              🛒 Mon panier
              <span style="background:var(--primary);color:white;font-size:.65rem;font-weight:800;padding:2px 8px;border-radius:20px;margin-left:6px">
                <?= Cart::count() ?> article<?= Cart::count()>1?'s':'' ?>
              </span>
            </div>
            <a href="catalogue.php" style="font-size:.8rem;color:var(--primary);font-weight:600">← Continuer mes achats</a>
          </div>

          <div class="cart-table-head">
            <div></div>
            <div>Produit</div>
            <div>Prix unit.</div>
            <div>Quantité</div>
            <div>Total</div>
            <div></div>
          </div>

          <?php foreach ($items as $item): $p=$item['product']; ?>
            <div class="cart-row" id="cart-row-<?= $p['id'] ?>">
              <!-- Image -->
              <a href="product.php?slug=<?= e($p['slug']) ?>">
                <img class="cart-img"
                     src="<?= e($p['image'] ?? 'https://picsum.photos/seed/p'.$p['id'].'/140/140') ?>"
                     alt="<?= e($p['name']) ?>">
              </a>
              <!-- Nom -->
              <div>
                <a href="product.php?slug=<?= e($p['slug']) ?>" class="cart-product-name">
                  <?= e($p['name']) ?>
                </a>
                <div class="cart-product-sku">Réf. <?= e($p['sku']) ?></div>
                <div style="margin-top:6px">
                  <?php if ($item['quantity'] <= ($p['stock_qty'] ?? 99)): ?>
                    <span style="color:var(--success);font-size:.75rem;font-weight:600">✓ En stock</span>
                  <?php endif; ?>
                </div>
              </div>
              <!-- Prix unit -->
              <div class="cart-price"><?= format_price($p['price_cents']) ?></div>
              <!-- Qty -->
              <div>
                <div class="qty-control">
                  <button class="qty-btn" data-action="dec" type="button">−</button>
                  <input class="qty-input cart-qty-input" type="number"
                         value="<?= $item['quantity'] ?>" min="0"
                         max="<?= (int)($p['stock_qty']??99) ?>"
                         data-product-id="<?= (int)$p['id'] ?>">
                  <button class="qty-btn" data-action="inc" type="button">+</button>
                </div>
              </div>
              <!-- Sous-total -->
              <div class="cart-subtotal item-subtotal"><?= format_price($item['subtotal']) ?></div>
              <!-- Supprimer -->
              <div>
                <button class="cart-remove" data-remove-cart="<?= (int)$p['id'] ?>" title="Retirer">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
                  </svg>
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Info livraison -->
        <div style="background:#e6f7ee;border:1px solid var(--success);border-radius:var(--radius-md);padding:12px 18px;margin-top:12px;display:flex;align-items:center;gap:10px;font-size:.82rem;color:#065f46;font-weight:600">
          <span style="font-size:1.2rem"></span>
          Livraison par coursier — Paiement en espèces à la réception
        </div>
      </div>

      <!-- RÉCAP -->
      <div class="order-summary">
        <div class="summary-head">
          🧾 Récapitulatif
        </div>
        <div class="summary-body">
          <div class="summary-line">
            <span class="summary-label">Sous-total (<?= Cart::count() ?> art.)</span>
            <span class="summary-val" id="cart-subtotal"><?= format_price($subtotal) ?></span>
          </div>
          <div class="summary-line">
            <span class="summary-label">Livraison</span>
            <?php if ($shipping===0): ?>
              <span class="summary-free" id="cart-shipping">🎉 Gratuite</span>
            <?php else: ?>
              <span class="summary-val" id="cart-shipping"><?= format_price($shipping) ?></span>
            <?php endif; ?>
          </div>
          <div class="summary-line">
            <span style="font-size:.75rem;color:var(--text-muted)">TVA (20%)</span>
            <span style="font-size:.75rem;color:var(--text-muted)"><?= format_price($tax) ?></span>
          </div>
          <div class="summary-line total">
            <span>Total TTC</span>
            <span class="summary-total-price" id="cart-total"><?= format_price($total) ?></span>
          </div>

          <?php if ($shipping > 0): ?>
            <div class="shipping-progress">
              🚚 Plus que <strong><?= format_price(SHIPPING_FREE_THRESHOLD_CENTS - $subtotal) ?></strong> pour la livraison gratuite !
            </div>
          <?php else: ?>
            <div class="shipping-progress">🎉 Vous bénéficiez de la livraison gratuite !</div>
          <?php endif; ?>

          <a href="checkout.php" class="btn btn-primary btn-full btn-lg"
             style="margin-top:16px;font-weight:800;font-size:.9rem;border-radius:var(--radius-md)">
            Commander maintenant →
          </a>

          <div style="background:#e6f7ee;border:1px solid var(--success);border-radius:var(--radius-md);padding:10px 12px;margin-top:12px;font-size:.78rem;color:#065f46;font-weight:600;text-align:center">
             Paiement en espèces à la livraison
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
