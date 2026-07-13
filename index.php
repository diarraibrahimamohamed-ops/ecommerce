<?php
$pageTitle = 'Accueil — Meilleurs prix, livraison rapide';
require_once 'includes/header.php';
$featuredProducts = get_products(['featured' => true, 'limit' => 10]);
$newProducts      = get_products(['limit' => 10]);
$allCategories    = get_categories();

// Timer flash sale (compte à rebours JS)
$endTime = mktime(23, 59, 59, date('n'), date('j'));
?>

<div style="background:var(--gray-100);padding:12px 0">
  <div class="container">
    <div class="hero-banner" style="border-radius:12px;overflow:hidden">
      <div class="container">
        <div class="hero-content">
          <div class="hero-tag">⚡ FLASH SALE — Offres limitées</div>
          <h1>Les meilleures offres,<br><em>livrées chez vous</em><br>paiement à la réception</h1>
          <p>Des milliers de produits au meilleur prix. Commandez en ligne, recevez chez vous et payez en espèces à la livraison.</p>
          <div class="hero-cta">
            <a href="catalogue.php" class="btn btn-gold btn-lg">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 001.95-1.56L23 6H6"/>
              </svg>
              Acheter maintenant
            </a>
            <a href="catalogue.php?featured=1" class="btn btn-white btn-lg">Coups de cœur</a>
          </div>
          <div class="flash-sale">
            <span>⚡ Vente flash se termine dans</span>
            <div class="timer">
              <div class="timer-block" id="t-h">--</div>
              <span class="timer-sep">:</span>
              <div class="timer-block" id="t-m">--</div>
              <span class="timer-sep">:</span>
              <div class="timer-block" id="t-s">--</div>
            </div>
          </div>
        </div>
      </div>
      <div style="position:absolute;right:5%;top:50%;transform:translateY(-50%);display:flex;flex-direction:column;gap:10px;z-index:2">
        <div style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:12px;padding:14px 20px;color:white;font-size:.8rem;font-weight:600">
           Livraison rapide <span style="display:block;font-size:1.1rem;font-weight:800;color:var(--gold)">Partout en ville</span>
        </div>
        <div style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);border-radius:12px;padding:14px 20px;color:white;font-size:.8rem;font-weight:600">
           Paiement à la livraison <span style="display:block;font-size:1rem;font-weight:700;color:rgba(255,255,255,.85)">En espèces au livreur</span>
        </div>
        <div style="background:rgba(255,194,32,.15);border:1px solid rgba(255,194,32,.3);border-radius:12px;padding:14px 20px;color:white;font-size:.8rem">
           Livraison <span style="color:var(--gold);font-weight:800">offerte dès 25 000 FCFA</span>
        </div>
      </div>
    </div>
  </div>
</div>

<section class="section" style="padding:20px 0">
  <div class="container">
    <div class="section-head">
      <div class="section-title">
        <div class="title-bar"></div>
        <h2>Parcourir les catégories</h2>
      </div>
    </div>
    <div class="cat-icons">
      <?php foreach ($allCategories as $cat): ?>
        <a href="catalogue.php?category=<?= e($cat['slug']) ?>" class="cat-icon-item">
          <img class="cat-icon-img"
               src="<?= !empty($cat['image_url']) ? e($cat['image_url']) : 'http://localhost/ecommerce/assets/img/default-cat.jpg' ?>"
               alt="<?= e($cat['name']) ?>"
               style="width:80px;height:80px;border-radius:50%;object-fit:cover">
          <span class="cat-icon-name"><?= e($cat['name']) ?></span>
        </a>
      <?php endforeach; ?>
      <a href="catalogue.php" class="cat-icon-item">
        <div class="cat-icon-img" style="background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1.5rem;width:80px;height:80px;border-radius:50%;color:white">➕</div>
        <span class="cat-icon-name">Tout voir</span>
      </a>
    </div>
  </div>
</section>

<section style="padding:0 0 20px">
  <div class="container">
    <div class="deals-strip">
      <div class="deals-header">
        <h3>
          ⚡ Ventes Flash
          <span style="background:rgba(255,255,255,.2);color:white;font-size:.72rem;padding:3px 10px;border-radius:20px;font-weight:600">LIMITÉ</span>
        </h3>
        <div class="timer" style="margin-left:auto">
          <div class="timer-block" id="t2-h">--</div>
          <span class="timer-sep" style="color:white">:</span>
          <div class="timer-block" id="t2-m">--</div>
          <span class="timer-sep" style="color:white">:</span>
          <div class="timer-block" id="t2-s">--</div>
        </div>
        <a href="catalogue.php?featured=1" style="color:rgba(255,255,255,.8);font-size:.8rem;margin-left:16px;white-space:nowrap">Voir tout →</a>
      </div>
      <div class="deals-products">
        <?php foreach (array_slice($featuredProducts, 0, 6) as $p):
          $hasDiscount = !empty($p['compare_price_cents']) && $p['compare_price_cents'] > $p['price_cents'];
          $pct = $hasDiscount ? discount_percent($p['compare_price_cents'], $p['price_cents']) : 0;
        ?>
          <a href="product.php?slug=<?= e($p['slug']) ?>" class="deal-card">
            <img src="<?= e($p['primary_image'] ?: 'http://localhost/ecommerce/assets/img/default-product.jpg') ?>"
                 alt="<?= e($p['name']) ?>" loading="lazy">
            <?php if ($hasDiscount): ?>
              <div class="deal-off">-<?= $pct ?>%</div>
            <?php endif; ?>
            <div class="deal-price"><?= format_price($p['price_cents']) ?></div>
            <?php if ($hasDiscount): ?>
              <div class="deal-original"><?= format_price($p['compare_price_cents']) ?></div>
            <?php endif; ?>
            <div class="deal-name"><?= e(truncate($p['name'], 28)) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section style="padding:0 0 24px">
  <div class="container">
    <div class="section-head">
      <div class="section-title">
        <div class="title-bar"></div>
        <h2>Coups de cœur</h2>
      </div>
      <a href="catalogue.php?featured=1" class="section-more">
        Voir tout <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M9 18l6-6-6-6"/></svg>
      </a>
    </div>
    <div class="products-grid" style="background:white;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);overflow:hidden">
      <?php foreach ($featuredProducts as $product): ?>
        <?php include 'includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section style="padding:0 0 32px">
  <div class="container">
    <div style="display:grid;grid-template-columns:200px 1fr;gap:0;background:white;border-radius:var(--radius-md);overflow:hidden;box-shadow:var(--shadow-sm)">
      <div style="background:var(--gray-50);border-right:1px solid var(--border);padding:16px 0">
        <div style="padding:12px 16px;font-size:.82rem;font-weight:800;color:var(--gray-900);border-bottom:1px solid var(--border);margin-bottom:8px">
          Catégories
        </div>
        <?php foreach ($allCategories as $cat): ?>
          <a href="catalogue.php?category=<?= e($cat['slug']) ?>"
             style="display:flex;align-items:center;gap:8px;padding:10px 16px;font-size:.82rem;color:var(--gray-700);border-bottom:1px solid var(--border);transition:var(--transition)"
             onmouseenter="this.style.color='var(--primary)';this.style.background='var(--primary-bg)'"
             onmouseleave="this.style.color='';this.style.background=''">
            <img src="<?= !empty($cat['image_url']) ? e($cat['image_url']) : 'http://localhost/ecommerce/assets/img/default-cat.jpg' ?>"
                 style="width:28px;height:28px;border-radius:4px;object-fit:cover" alt="<?= e($cat['name']) ?>">
            <?= e($cat['name']) ?>
          </a>
        <?php endforeach; ?>
        <a href="catalogue.php"
           style="display:flex;align-items:center;gap:8px;padding:10px 16px;font-size:.82rem;color:var(--primary);font-weight:600"
           onmouseenter="this.style.background='var(--primary-bg)'"
           onmouseleave="this.style.background=''">
          Voir tout →
        </a>
      </div>
      <div>
        <div style="padding:12px 16px;font-size:.82rem;font-weight:800;color:var(--gray-900);border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
          <span> Nouvelles arrivées</span>
          <a href="catalogue.php" style="font-size:.78rem;color:var(--primary);font-weight:600">Tout voir →</a>
        </div>
        <div class="products-grid products-grid-6" style="overflow:hidden">
          <?php foreach (array_slice($newProducts, 0, 6) as $product): ?>
            <?php include 'includes/product_card.php'; ?>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
// Countdown timer
function startTimer(endTs) {
  function tick() {
    const now  = Math.floor(Date.now() / 1000);
    const diff = Math.max(0, endTs - now);
    const h = String(Math.floor(diff / 3600)).padStart(2, '0');
    const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
    const s = String(diff % 60).padStart(2, '0');
    ['h','m','s'].forEach(u => {
      document.querySelectorAll('[id^="t-' + u + '"], [id^="t2-' + u + '"]').forEach(el => {
        if (u === 'h') el.textContent = h;
        if (u === 'm') el.textContent = m;
        if (u === 's') el.textContent = s;
      });
    });
  }
  tick();
  setInterval(tick, 1000);
}
startTimer(<?= $endTime ?>);
</script>

<?php require_once 'includes/footer.php'; ?>
