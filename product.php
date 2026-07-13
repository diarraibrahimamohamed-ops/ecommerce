<?php
// ── Logique PHP AVANT tout output HTML ───────────────────────────────
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/cart.php';

session_start_secure();

$slug    = trim($_GET['slug'] ?? '');
$product = $slug ? get_product_by_slug($slug) : null;

if (!$product) {
    $pageTitle = 'Produit introuvable';
    require_once 'includes/header.php';
    echo '<div class="container" style="padding:48px 16px;text-align:center">
            <div style="font-size:3rem;margin-bottom:12px">🔍</div>
            <h2>Produit introuvable</h2>
            <p style="color:var(--text-muted);margin:10px 0 20px">Ce produit n\'existe pas ou n\'est plus disponible.</p>
            <a href="catalogue.php" class="btn btn-primary">Retour au catalogue</a>
          </div>';
    require_once 'includes/footer.php';
    exit;
}

$pageTitle       = $product['name'];
$pageDescription = $product['short_description'] ?? '';

$inStock     = (int)$product['quantity'] > 0;
$lowStock    = $inStock && (int)$product['quantity'] <= (int)$product['low_stock_threshold'];
$hasDiscount = !empty($product['compare_price_cents']) && $product['compare_price_cents'] > $product['price_cents'];
$pct         = $hasDiscount ? discount_percent($product['compare_price_cents'], $product['price_cents']) : 0;

// Produits similaires
$related = [];
if ($product['category_id']) {
    $rel = get_products(['category_id' => $product['category_id'], 'limit' => 5]);
    $related = array_filter($rel, fn($p) => $p['id'] !== $product['id']);
}

// Avis simulés cohérents
$rating  = round(3.8 + ($product['id'] % 12) * 0.1, 1);
$reviews = 42 + ($product['id'] * 17) % 980;
$sold    = 120 + ($product['id'] * 43) % 5000;

require_once 'includes/header.php';
?>

<div class="container" style="padding:16px 16px 40px">

  <!-- Breadcrumb -->
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Accueil</a>
    <span class="breadcrumb-sep">›</span>
    <a href="<?= APP_URL ?>/catalogue.php">Catalogue</a>
    <?php if ($product['category_name']): ?>
      <span class="breadcrumb-sep">›</span>
      <a href="<?= APP_URL ?>/catalogue.php?category=<?= e($product['category_slug'] ?? '') ?>">
        <?= e($product['category_name']) ?>
      </a>
    <?php endif; ?>
    <span class="breadcrumb-sep">›</span>
    <span><?= e(truncate($product['name'], 40)) ?></span>
  </nav>

  <!-- Product layout -->
  <div style="display:grid;grid-template-columns:480px 1fr;gap:24px;align-items:start;background:white;border-radius:var(--radius-lg);box-shadow:var(--shadow-sm);padding:24px">

    <!-- Galerie -->
    <div>
      <div class="gallery-main">
        <img id="main-img"
             src="<?= e($product['primary_image'] ?: 'https://picsum.photos/seed/prod'.$product['id'].'/600/600') ?>"
             alt="<?= e($product['name']) ?>"
             style="width:100%;height:100%;object-fit:cover">
      </div>
      <?php if (count($product['images']) > 1): ?>
        <div class="gallery-thumbs">
          <?php foreach ($product['images'] as $i => $img): ?>
            <div class="gallery-thumb <?= $i===0?'active':'' ?>" data-src="<?= e($img['image_url']) ?>">
              <img src="<?= e($img['image_url']) ?>" alt="">
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Infos produit -->
    <div>
      <!-- Catégorie + badges -->
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap">
        <?php if ($product['category_name']): ?>
          <a href="catalogue.php?category=<?= e($product['category_slug']??'') ?>"
             style="font-size:.75rem;font-weight:700;color:var(--primary);text-transform:uppercase;letter-spacing:.04em">
            <?= e($product['category_name']) ?>
          </a>
        <?php endif; ?>
        <?php if ($product['is_featured']): ?>
          <span class="badge badge-gold">★ TOP VENTE</span>
        <?php endif; ?>
        <?php if ($hasDiscount): ?>
          <span class="badge badge-red">-<?= $pct ?>%</span>
        <?php endif; ?>
      </div>

      <!-- Titre -->
      <h1 style="font-size:1.375rem;font-weight:800;line-height:1.3;color:var(--text);margin-bottom:12px">
        <?= e($product['name']) ?>
      </h1>

      <!-- Étoiles -->
      <div class="detail-rating">
        <span style="color:var(--gold);font-size:.9rem;letter-spacing:-.5px">
          <?= str_repeat('★', (int)$rating) ?><?= $rating - (int)$rating >= 0.5 ? '½' : '' ?>
        </span>
        <span style="font-size:.82rem;color:var(--text-muted)"><?= $rating ?>/5 (<?= $reviews ?> avis)</span>
        <span style="font-size:.82rem;color:var(--text-muted)">·</span>
        <span style="font-size:.82rem;color:var(--text-muted)"><?= number_format($sold) ?> vendus</span>
      </div>

      <!-- Prix -->
      <div class="detail-price-box" style="margin-top:14px">
        <div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap">
          <span class="detail-price"><?= format_price($product['price_cents']) ?></span>
          <?php if ($hasDiscount): ?>
            <span class="detail-price-original"><?= format_price($product['compare_price_cents']) ?></span>
            <span class="detail-discount">-<?= $pct ?>%</span>
          <?php endif; ?>
        </div>
        <?php if ($hasDiscount): ?>
          <div style="font-size:.8rem;color:var(--success);margin-top:4px;font-weight:600">
            Vous économisez <?= format_price($product['compare_price_cents'] - $product['price_cents']) ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- SKU -->
      <div style="font-size:.75rem;color:var(--text-muted);margin-bottom:14px">
        Réf. : <strong><?= e($product['sku']) ?></strong>
      </div>

      <!-- Description courte -->
      <?php if (!empty($product['short_description'])): ?>
        <p style="font-size:.875rem;color:var(--text-sec);line-height:1.7;margin-bottom:16px">
          <?= e($product['short_description']) ?>
        </p>
      <?php endif; ?>

      <!-- Stock -->
      <div style="display:flex;align-items:center;gap:6px;font-size:.82rem;font-weight:600;margin-bottom:18px">
        <?php if (!$inStock): ?>
          <span style="color:var(--text-muted)">⚫</span>
          <span style="color:var(--text-muted)">Rupture de stock</span>
        <?php elseif ($lowStock): ?>
          <span style="color:var(--warning)">🟡</span>
          <span style="color:var(--warning)">Stock limité — Plus que <?= (int)$product['quantity'] ?> disponibles !</span>
        <?php else: ?>
          <span style="color:var(--success)">🟢</span>
          <span style="color:var(--success)">En stock — Expédition sous 24h</span>
        <?php endif; ?>
      </div>

      <!-- Quantité + Ajouter au panier -->
      <?php if ($inStock): ?>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px">
          <span style="font-size:.82rem;font-weight:600;color:var(--text-sec)">Quantité :</span>
          <div class="qty-control">
            <button class="qty-btn" data-action="dec" type="button">−</button>
            <input class="qty-input" id="qty-input" type="number" value="1" min="1"
                   max="<?= (int)$product['quantity'] ?>" style="width:52px">
            <button class="qty-btn" data-action="inc" type="button">+</button>
          </div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button class="btn btn-primary btn-lg" data-add-cart="<?= (int)$product['id'] ?>" style="flex:1;min-width:180px;font-weight:800">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
              <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
              <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.56L23 6H6"/>
            </svg>
            Ajouter au panier
          </button>
          <a href="cart.php" class="btn btn-outline btn-lg">Voir le panier</a>
        </div>
      <?php else: ?>
        <button class="btn btn-ghost btn-lg" disabled style="width:100%;cursor:not-allowed">
          Produit indisponible
        </button>
      <?php endif; ?>

      <!-- Garanties livraison -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:18px">
        <div style="display:flex;align-items:center;gap:6px;font-size:.78rem;color:var(--text-sec)">
          🚚 <span>Livraison Afrique de l'Ouest</span>
        </div>
        <div style="display:flex;align-items:center;gap:6px;font-size:.78rem;color:var(--text-sec)">
          ↩️ <span>Retours gratuits 30 jours</span>
        </div>
        <div style="display:flex;align-items:center;gap:6px;font-size:.78rem;color:var(--text-sec)">
          🔒 <span>Paiement sécurisé</span>
        </div>
        <div style="display:flex;align-items:center;gap:6px;font-size:.78rem;color:var(--text-sec)">
          🎧 <span>Support 7j/7</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Description complète -->
  <?php if (!empty($product['description'])): ?>
    <div style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);margin-top:14px;overflow:hidden">
      <div style="padding:14px 20px;border-bottom:1px solid var(--border);font-weight:700;font-size:.9rem">
        📋 Description du produit
      </div>
      <div style="padding:20px;font-size:.875rem;line-height:1.8;color:var(--text-sec)">
        <?= $product['description'] ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Produits similaires -->
  <?php if (!empty($related)): ?>
    <div style="margin-top:24px">
      <div class="section-head">
        <div class="section-title">
          <div class="title-bar"></div>
          <h2>Produits similaires</h2>
        </div>
        <a href="catalogue.php?category=<?= e($product['category_slug']??'') ?>" class="section-more">
          Voir tout →
        </a>
      </div>
      <div class="products-grid" style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);overflow:hidden">
        <?php foreach ($related as $product): ?>
          <?php include 'includes/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
