<?php
/**
 * Carte produit style AliExpress
 * @var array $product
 */
$imgSrc = $product['primary_image'] ?: 'https://picsum.photos/seed/prod-'.$product['id'].'/300/300';
$qty    = (int)($product['quantity'] ?? 0);
$low    = (int)($product['low_stock_threshold'] ?? 5);
$hasDiscount = !empty($product['compare_price_cents']) && $product['compare_price_cents'] > $product['price_cents'];
$pct    = $hasDiscount ? discount_percent($product['compare_price_cents'], $product['price_cents']) : 0;
// Avis simulés cohérents avec l'ID produit
$rating = round(3.8 + ($product['id'] % 12) * 0.1, 1);
$reviews = 42 + ($product['id'] * 17) % 980;
$sold    = 120 + ($product['id'] * 43) % 5000;
?>
<div class="product-card">
  <div class="product-card-img">
    <a href="<?= APP_URL ?>/product.php?slug=<?= e($product['slug']) ?>">
      <img src="<?= e($imgSrc) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
    </a>

    <!-- Badges -->
    <div class="product-card-badges">
      <?php if ($hasDiscount && $pct >= 5): ?>
        <span class="badge badge-red">-<?= $pct ?>%</span>
      <?php endif; ?>
      <?php if ($product['is_featured']): ?>
        <span class="badge badge-gold">TOP</span>
      <?php endif; ?>
      <?php if ($qty === 0): ?>
        <span class="badge badge-gray">Épuisé</span>
      <?php elseif ($qty <= $low): ?>
        <span class="badge badge-orange">Stock limité</span>
      <?php endif; ?>
    </div>

    <!-- Action buttons (visible on hover) -->
    <div class="product-card-actions">
      <button class="action-btn" title="Ajouter au panier" data-add-cart="<?= (int)$product['id'] ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
          <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.56L23 6H6"/>
        </svg>
      </button>
      <a href="<?= APP_URL ?>/product.php?slug=<?= e($product['slug']) ?>" class="action-btn" title="Voir le produit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
          <circle cx="12" cy="12" r="3"/>
        </svg>
      </a>
    </div>
  </div>

  <div class="product-card-body">
    <div class="product-card-name">
      <a href="<?= APP_URL ?>/product.php?slug=<?= e($product['slug']) ?>" style="color:inherit">
        <?= e($product['name']) ?>
      </a>
    </div>
    <div class="product-card-price">
      <div class="price-row">
        <span class="price-main"><?= format_price($product['price_cents']) ?></span>
        <?php if ($hasDiscount): ?>
          <span class="price-original"><?= format_price($product['compare_price_cents']) ?></span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="product-card-footer">
    <div class="rating">
      <span class="stars">★★★★<?= $rating >= 4.5 ? '★' : '☆' ?></span>
      <span style="color:var(--text-muted)">(<?= $reviews ?>)</span>
    </div>
    <div class="sold-count"><?= number_format($sold) ?> vendus</div>
  </div>

  <?php if ($qty > 0): ?>
    <button class="btn-add-card" data-add-cart="<?= (int)$product['id'] ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
        <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.56L23 6H6"/>
      </svg>
      Ajouter au panier
    </button>
  <?php endif; ?>
</div>
