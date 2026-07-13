<?php
$pageTitle = 'Catalogue';
require_once 'includes/header.php';

// ── Filtres & tri ───────────────────────────────────────
$search    = trim($_GET['search']    ?? '');
$catSlug   = trim($_GET['category']  ?? '');
$sortBy    = trim($_GET['sort']      ?? '');
$minPrice  = (int) ($_GET['min_price'] ?? 0);
$maxPrice  = (int) ($_GET['max_price'] ?? 0);
$featured  = isset($_GET['featured']) ? (bool) $_GET['featured'] : false;
$page      = max(1, (int) ($_GET['page'] ?? 1));
$offset    = ($page - 1) * PRODUCTS_PER_PAGE;

$category = $catSlug ? get_category_by_slug($catSlug) : null;

$options = [
    'search'      => $search,
    'category_id' => $category['id'] ?? null,
    'sort'        => $sortBy,
    'min_price'   => $minPrice ?: null,
    'max_price'   => $maxPrice ?: null,
    'featured'    => $featured,
    'limit'       => PRODUCTS_PER_PAGE,
    'offset'      => $offset,
];

$products   = get_products($options);
$totalCount = count_products($options);
$totalPages = (int) ceil($totalCount / PRODUCTS_PER_PAGE);
$categories = get_categories();
?>
<style>
  .modern-filter-section {
    padding-bottom: 10px;
    margin-bottom: 10px;
    border-bottom: 1px solid var(--border, #f1f5f9);
  }
  .modern-filter-section:last-of-type {
    border-bottom: none;
    margin-bottom: 8px;
  }
  .modern-filter-title {
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--text, #1e293b);
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 8px;
  }
  .modern-filter-option {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    color: var(--text-sec, #475569);
    cursor: pointer;
    padding: 4px 6px;
    border-radius: 4px;
    transition: all 0.15s ease;
  }
  .modern-filter-option:hover {
    background: #f8fafc;
    color: var(--primary);
  }
  .modern-filter-option input[type="radio"],
  .modern-filter-option input[type="checkbox"] {
    accent-color: var(--primary);
    width: 14px;
    height: 14px;
    cursor: pointer;
    margin: 0;
  }
  .modern-select {
    width: 100%;
    padding: 7px 10px;
    font-size: 0.82rem;
    color: var(--text, #1e293b);
    background-color: #f8fafc;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 6px;
    outline: none;
    transition: all 0.15s ease;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 12px;
    padding-right: 32px;
    cursor: pointer;
  }
  .modern-select:focus {
    background-color: #ffffff;
    border-color: var(--primary);
  }
  .modern-price-row {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .modern-price-input {
    width: 100%;
    padding: 6px 10px;
    font-size: 0.82rem;
    color: var(--text, #1e293b);
    background-color: #f8fafc;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 6px;
    outline: none;
    transition: all 0.15s ease;
    box-sizing: border-box;
  }
  .modern-price-input:focus {
    background-color: #ffffff;
    border-color: var(--primary);
  }
  .modern-actions-row {
    display: flex;
    gap: 8px;
    margin-top: 4px;
  }
</style>

<div class="container section-sm">

  <!-- Breadcrumb -->
  <nav class="breadcrumb">
    <a href="<?= APP_URL ?>/">Accueil</a>
    <span class="breadcrumb-sep">/</span>
    <?php if ($category): ?>
      <a href="<?= APP_URL ?>/catalogue.php">Catalogue</a>
      <span class="breadcrumb-sep">/</span>
      <span><?= e($category['name']) ?></span>
    <?php else: ?>
      <span>Catalogue</span>
    <?php endif; ?>
  </nav>

  <div class="catalog-layout">

    <!-- ── SIDEBAR FILTRES ───────────────────────────── -->
    <aside class="filter-sidebar">
      <form id="filter-form" method="GET" action="catalogue.php">
        <?php if ($search): ?>
          <input type="hidden" name="search" value="<?= e($search) ?>">
        <?php endif; ?>

        <div class="card">
          <!-- Catégories -->
          <div class="modern-filter-section">
            <div class="modern-filter-title">Catégories</div>
            <label class="modern-filter-option">
              <input type="radio" name="category" value="" <?= !$catSlug ? 'checked' : '' ?> onchange="this.form.submit()">
              <span>Toutes les catégories</span>
            </label>
            <?php foreach ($categories as $cat): ?>
              <label class="modern-filter-option">
                <input type="radio" name="category" value="<?= e($cat['slug']) ?>"
                       <?= $catSlug === $cat['slug'] ? 'checked' : '' ?>
                       onchange="this.form.submit()">
                <span><?= e($cat['name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <!-- Tri -->
          <div class="modern-filter-section">
            <div class="modern-filter-title">Trier par</div>
            <select name="sort" class="modern-select" onchange="this.form.submit()">
              <option value=""         <?= !$sortBy      ? 'selected' : '' ?>>Nouveautés</option>
              <option value="price_asc"  <?= $sortBy==='price_asc'  ? 'selected' : '' ?>>Prix croissant</option>
              <option value="price_desc" <?= $sortBy==='price_desc' ? 'selected' : '' ?>>Prix décroissant</option>
              <option value="name"       <?= $sortBy==='name'       ? 'selected' : '' ?>>Nom A→Z</option>
            </select>
          </div>

          <!-- Fourchette de prix -->
          <div class="modern-filter-section">
            <div class="modern-filter-title">Fourchette de prix</div>
            <div class="modern-price-row">
              <input type="number" name="min_price" class="modern-price-input" placeholder="Min"
                     value="<?= $minPrice ?: '' ?>" min="0" step="5">
              <span style="color:var(--gray-400); font-weight:500;">—</span>
              <input type="number" name="max_price" class="modern-price-input" placeholder="Max"
                     value="<?= $maxPrice ?: '' ?>" min="0" step="5">
            </div>
          </div>

          <!-- Disponibilité -->
          <div class="modern-filter-section">
            <div class="modern-filter-title">Disponibilité</div>
            <label class="modern-filter-option">
              <input type="checkbox" name="featured" value="1" <?= $featured ? 'checked' : '' ?> onchange="this.form.submit()">
              <span>Coups de cœur seulement</span>
            </label>
          </div>

          <!-- Actions -->
          <div class="modern-actions-row">
            <button type="submit" class="btn btn-primary btn-sm" style="flex:1; font-weight:700;">Filtrer</button>
            <a href="catalogue.php<?= $search ? '?search='.urlencode($search) : '' ?>"
               class="btn btn-ghost btn-sm" style="font-weight:600;">Réinitialiser</a>
          </div>
        </div>
      </form>
    </aside>

    <!-- ── PRODUITS ──────────────────────────────────── -->
    <div>
      <!-- Header résultats -->
      <div class="flex-between" style="margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem">
        <div>
          <h1 style="font-size:1.375rem;margin:0">
            <?= $category ? e($category['name']) : ($search ? 'Recherche : "' . e($search) . '"' : 'Tous les produits') ?>
          </h1>
          <p class="text-muted text-sm" style="margin-top:.2rem">
            <?= $totalCount ?> produit<?= $totalCount > 1 ? 's' : '' ?> trouvé<?= $totalCount > 1 ? 's' : '' ?>
          </p>
        </div>
        <?php if ($search || $catSlug || $sortBy): ?>
          <a href="catalogue.php" class="btn btn-ghost btn-sm">✕ Effacer les filtres</a>
        <?php endif; ?>
      </div>

      <?php if (empty($products)): ?>
        <div class="empty-state">
          <div class="empty-icon">🔍</div>
          <h3>Aucun produit trouvé</h3>
          <p>Essayez de modifier vos filtres ou votre recherche.</p>
          <a href="catalogue.php" class="btn btn-primary" style="margin-top:1rem">Voir tous les produits</a>
        </div>
      <?php else: ?>
        <div class="products-grid">
          <?php foreach ($products as $product): ?>
            <?php include 'includes/product_card.php'; ?>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
          <div class="pagination">
            <?php
            $baseParams = array_filter([
              'search'    => $search,
              'category'  => $catSlug,
              'sort'      => $sortBy,
              'min_price' => $minPrice ?: null,
              'max_price' => $maxPrice ?: null,
              'featured'  => $featured ? 1 : null,
            ]);
            ?>
            <!-- Précédent -->
            <?php if ($page > 1): ?>
              <a href="<?= url_with_params(['page' => $page - 1], $baseParams) ?>" class="page-link">‹</a>
            <?php else: ?>
              <span class="page-link disabled">‹</span>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                <a href="<?= url_with_params(['page' => $p], $baseParams) ?>"
                   class="page-link <?= $p === $page ? 'active' : '' ?>">
                  <?= $p ?>
                </a>
              <?php elseif (abs($p - $page) === 3): ?>
                <span class="page-link" style="border:none;cursor:default">…</span>
              <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
              <a href="<?= url_with_params(['page' => $page + 1], $baseParams) ?>" class="page-link">›</a>
            <?php else: ?>
              <span class="page-link disabled">›</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

