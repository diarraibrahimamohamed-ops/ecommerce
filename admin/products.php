<?php
$pageTitle  = 'Produits';
$activeMenu = 'products';
require_once __DIR__ . '/includes/admin_header.php';

$action = $_GET['action'] ?? 'list';
$editId = (int) ($_GET['id'] ?? 0);

// ── SUPPRESSION ──────────────────────────────────────────────────────
if ($action === 'delete' && $editId > 0) {
    if (!verify_csrf()) { flash('error', 'Token invalide.'); }
    else {
        db()->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $editId]);
        flash('success', 'Produit supprimé.');
    }
    redirect(APP_URL . '/admin/products.php');
}

// ── SAUVEGARDE (création / modification) ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['new', 'edit'])) {
    if (!verify_csrf()) {
        flash('error', 'Token de sécurité invalide.');
        redirect(APP_URL . '/admin/products.php?action=' . $action . ($editId ? '&id=' . $editId : ''));
    }

    $name        = trim($_POST['name']              ?? '');
    $slug        = slugify($name);
    $catId       = (int) ($_POST['category_id']     ?? 0) ?: null;
    $price       = (int) round(((float) ($_POST['price'] ?? 0)) * 100);
    $compPrice   = !empty($_POST['compare_price']) ? (int) round(((float) $_POST['compare_price']) * 100) : null;
    $sku         = trim($_POST['sku']               ?? '');
    $shortDesc   = trim($_POST['short_description'] ?? '');
    $desc        = trim($_POST['description']       ?? '');
    $isActive    = isset($_POST['is_active'])   ? 1 : 0;
    $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
    $imageUrl    = trim($_POST['image_url']     ?? '');
    $stockQty    = (int) ($_POST['stock_qty']   ?? 0);
    $stockThresh = (int) ($_POST['stock_threshold'] ?? 5);
    $tags        = trim($_POST['tags']          ?? '');

    $errors = [];
    if (!$name)  $errors[] = 'Le nom est requis.';
    if (!$sku)   $errors[] = 'Le SKU est requis.';
    if ($price < 1) $errors[] = 'Le prix doit être positif.';

    // Unicité du SKU
    $skuCheck = db()->prepare("SELECT id FROM products WHERE sku = :sku AND id != :id LIMIT 1");
    $skuCheck->execute([':sku' => $sku, ':id' => $editId]);
    if ($skuCheck->fetch()) $errors[] = 'Ce SKU est déjà utilisé.';

    if (!empty($errors)) {
        foreach ($errors as $e) flash('error', $e);
    } else {
        $pdo = db();

        // Slug unique
        $base = $slug;
        $i    = 1;
        while (true) {
            $sc = $pdo->prepare("SELECT id FROM products WHERE slug = :s AND id != :id LIMIT 1");
            $sc->execute([':s' => $slug, ':id' => $editId]);
            if (!$sc->fetch()) break;
            $slug = $base . '-' . $i++;
        }

        if ($action === 'new') {
            $pdo->prepare(
                "INSERT INTO products (category_id, name, slug, short_description, description, sku,
                    price_cents, compare_price_cents, is_active, is_featured, tags)
                 VALUES (:cat, :name, :slug, :sd, :desc, :sku, :price, :comp, :act, :feat, :tags)"
            )->execute([
                ':cat'   => $catId, ':name'  => $name,    ':slug' => $slug,
                ':sd'    => $shortDesc,       ':desc' => $desc,   ':sku'  => $sku,
                ':price' => $price,           ':comp' => $compPrice,
                ':act'   => $isActive,        ':feat' => $isFeatured, ':tags' => $tags,
            ]);
            $newId = (int) $pdo->lastInsertId();

            // Image principale
            if ($imageUrl) {
                $pdo->prepare(
                    "INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order)
                     VALUES (:pid, :url, :alt, 1, 0)"
                )->execute([':pid' => $newId, ':url' => $imageUrl, ':alt' => $name]);
            }
            // Stock initial
            $pdo->prepare(
                "INSERT INTO stock (product_id, quantity, low_stock_threshold) VALUES (:pid, :qty, :thr)"
            )->execute([':pid' => $newId, ':qty' => $stockQty, ':thr' => $stockThresh]);

            flash('success', "Produit « {$name} » créé avec succès.");
        } else {
            $pdo->prepare(
                "UPDATE products SET category_id=:cat, name=:name, slug=:slug, short_description=:sd,
                    description=:desc, sku=:sku, price_cents=:price, compare_price_cents=:comp,
                    is_active=:act, is_featured=:feat, tags=:tags
                 WHERE id=:id"
            )->execute([
                ':cat'   => $catId, ':name'  => $name,    ':slug'  => $slug,
                ':sd'    => $shortDesc,       ':desc'  => $desc,   ':sku'   => $sku,
                ':price' => $price,           ':comp'  => $compPrice,
                ':act'   => $isActive,        ':feat'  => $isFeatured, ':tags'  => $tags,
                ':id'    => $editId,
            ]);
            // Update image if provided
            if ($imageUrl) {
                $chk = $pdo->prepare("SELECT id FROM product_images WHERE product_id = :pid AND is_primary = 1 LIMIT 1");
                $chk->execute([':pid' => $editId]);
                if ($chk->fetch()) {
                    $pdo->prepare("UPDATE product_images SET image_url=:url WHERE product_id=:pid AND is_primary=1")
                        ->execute([':url' => $imageUrl, ':pid' => $editId]);
                } else {
                    $pdo->prepare("INSERT INTO product_images (product_id, image_url, alt_text, is_primary) VALUES (:pid,:url,:alt,1)")
                        ->execute([':pid' => $editId, ':url' => $imageUrl, ':alt' => $name]);
                }
            }
            // Update stock
            $pdo->prepare("UPDATE stock SET quantity=:qty, low_stock_threshold=:thr WHERE product_id=:pid")
                ->execute([':qty' => $stockQty, ':thr' => $stockThresh, ':pid' => $editId]);

            flash('success', "Produit « {$name} » mis à jour.");
        }
        redirect(APP_URL . '/admin/products.php');
    }
}

// ── LISTE ────────────────────────────────────────────────────────────
if ($action === 'list') {
    $search = trim($_GET['search'] ?? '');
    $catFilter = (int) ($_GET['cat'] ?? 0);
    $where  = ['1=1'];
    $params = [];
    if ($search) { $where[] = '(p.name LIKE :s OR p.sku LIKE :s)'; $params[':s'] = '%' . $search . '%'; }
    if ($catFilter) { $where[] = 'p.category_id = :cat'; $params[':cat'] = $catFilter; }
    $whereStr = implode(' AND ', $where);

    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $limit  = 15;
    $offset = ($page - 1) * $limit;

    $total = (int) db()->prepare("SELECT COUNT(*) FROM products p WHERE {$whereStr}")->execute($params) ? db()->prepare("SELECT COUNT(*) FROM products p WHERE {$whereStr}")->execute($params) : 0;
    $countStmt = db()->prepare("SELECT COUNT(*) FROM products p WHERE {$whereStr}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $totalPages = (int) ceil($total / $limit);

    $stmt = db()->prepare(
        "SELECT p.*, c.name AS cat_name, s.quantity,
                pi.image_url AS primary_image
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         LEFT JOIN stock s ON s.product_id = p.id
         LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
         WHERE {$whereStr}
         ORDER BY p.created_at DESC
         LIMIT :lim OFFSET :off"
    );
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products   = $stmt->fetchAll();
    $categories = get_categories();
?>

<!-- HEADER TOOLBAR -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem">
  <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap">
    <input type="hidden" name="action" value="list">
    <div class="search-bar">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="search" value="<?= e($search) ?>" placeholder="Nom, SKU…">
    </div>
    <select name="cat" class="form-control" style="width:180px">
      <option value="">Toutes catégories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $catFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">Filtrer</button>
    <?php if ($search || $catFilter): ?>
      <a href="products.php" class="btn btn-ghost">✕ Effacer</a>
    <?php endif; ?>
  </form>
  <a href="products.php?action=new" class="btn btn-primary">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Nouveau produit
  </a>
</div>

<!-- TABLE -->
<div class="admin-table-card">
  <div class="table-header">
    <div class="table-title">Produits (<?= $total ?>)</div>
  </div>
  <table class="admin-table">
    <thead>
      <tr>
        <th style="width:40%">Produit</th>
        <th>Catégorie</th>
        <th>Prix</th>
        <th>Stock</th>
        <th>Statut</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($products)): ?>
        <tr><td colspan="6" style="text-align:center;padding:2.5rem;color:var(--text-muted)">
          Aucun produit trouvé.
          <a href="products.php?action=new">Ajouter le premier</a>
        </td></tr>
      <?php else: ?>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <div class="product-row">
                <img class="thumb-img"
                     src="<?= e($p['primary_image'] ?: 'https://picsum.photos/seed/p' . $p['id'] . '/100/100') ?>"
                     alt="<?= e($p['name']) ?>">
                <div>
                  <div class="product-row-name"><?= e($p['name']) ?></div>
                  <div class="product-row-sku">SKU : <?= e($p['sku']) ?></div>
                </div>
              </div>
            </td>
            <td><?= e($p['cat_name'] ?? '—') ?></td>
            <td style="font-weight:600"><?= format_price((int)$p['price_cents']) ?></td>
            <td>
              <?php $qty = (int)$p['quantity']; ?>
              <?php if ($qty <= 0): ?>
                <span class="badge badge-danger">Épuisé</span>
              <?php elseif ($qty <= 5): ?>
                <span class="badge badge-warning"><?= $qty ?> restant<?= $qty > 1 ? 's' : '' ?></span>
              <?php else: ?>
                <span class="badge badge-success"><?= $qty ?> en stock</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($p['is_active']): ?>
                <span class="badge badge-success">Actif</span>
              <?php else: ?>
                <span class="badge badge-secondary">Inactif</span>
              <?php endif; ?>
              <?php if ($p['is_featured']): ?>
                <span class="badge badge-info" style="margin-left:.3rem">★ Top</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:.375rem">
                <a href="products.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline btn-xs">Modifier</a>
                <a href="<?= APP_URL ?>/product.php?slug=<?= e($p['slug']) ?>" target="_blank"
                   class="btn btn-outline btn-xs">Voir</a>
                <form method="POST" action="products.php?action=delete&id=<?= $p['id'] ?>" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <button type="submit" class="btn btn-danger btn-xs"
                          data-confirm="Supprimer « <?= e($p['name']) ?> » ? Cette action est irréversible.">
                    Suppr.
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <div style="padding:1rem 1.25rem;display:flex;justify-content:center">
      <div class="pagination">
        <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
          <a href="<?= url_with_params(['page' => $pg]) ?>"
             class="page-btn <?= $pg === $page ? 'active' : '' ?>"><?= $pg ?></a>
        <?php endfor; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php
}

// ── FORMULAIRE NEW / EDIT ────────────────────────────────────────────
if (in_array($action, ['new', 'edit'])) {
    $product    = ($action === 'edit' && $editId) ? get_product_by_id($editId) : null;
    $categories = get_categories();
    if ($action === 'edit' && !$product) { flash('error', 'Produit introuvable.'); redirect(APP_URL . '/admin/products.php'); }
    $stock = $product ? (int)($product['quantity'] ?? 0) : 0;
    $threshold = $product ? (int)($product['low_stock_threshold'] ?? 5) : 5;
?>
<div style="max-width:860px">
  <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem">
    <a href="products.php" class="btn btn-outline btn-sm">← Retour</a>
    <h2 style="margin:0;font-size:1.1rem"><?= $action === 'new' ? 'Nouveau produit' : 'Modifier : ' . e($product['name']) ?></h2>
  </div>

  <form method="POST" action="products.php?action=<?= $action ?><?= $editId ? '&id=' . $editId : '' ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <!-- Informations principales -->
    <div class="admin-form-card">
      <h3>Informations générales</h3>
      <div class="form-group">
        <label class="form-label">Nom du produit *</label>
        <input type="text" name="name" class="form-control" required
               value="<?= e($product['name'] ?? '') ?>" placeholder="iPhone 15 Pro Max…">
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">SKU (référence) *</label>
          <input type="text" name="sku" class="form-control" required
                 value="<?= e($product['sku'] ?? '') ?>" placeholder="SKU-PROD-001">
        </div>
        <div class="form-group">
          <label class="form-label">Catégorie</label>
          <select name="category_id" class="form-control">
            <option value="">— Sans catégorie —</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= $c['id'] ?>"
                      <?= ($product['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>>
                <?= e($c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Description courte</label>
        <textarea name="short_description" class="form-control" rows="2"
                  placeholder="Résumé en 1-2 lignes…"><?= e($product['short_description'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Description complète (HTML accepté)</label>
        <textarea name="description" class="form-control" rows="8"
                  placeholder="<p>Description détaillée…</p>"><?= e($product['description'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Tags (séparés par des virgules)</label>
        <input type="text" name="tags" class="form-control"
               value="<?= e($product['tags'] ?? '') ?>" placeholder="apple, smartphone, 5g…">
      </div>
    </div>

    <!-- Prix & stock -->
    <div class="admin-form-card">
      <h3>Prix & Stock</h3>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Prix de vente (€) *</label>
          <input type="number" name="price" class="form-control" required step="0.01" min="0"
                 value="<?= $product ? number_format($product['price_cents'] / 100, 2, '.', '') : '' ?>"
                 placeholder="99.99">
        </div>
        <div class="form-group">
          <label class="form-label">Prix barré (€) — optionnel</label>
          <input type="number" name="compare_price" class="form-control" step="0.01" min="0"
                 value="<?= ($product && $product['compare_price_cents']) ? number_format($product['compare_price_cents'] / 100, 2, '.', '') : '' ?>"
                 placeholder="129.99">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Quantité en stock</label>
          <input type="number" name="stock_qty" class="form-control" min="0" value="<?= $stock ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Seuil d'alerte stock bas</label>
          <input type="number" name="stock_threshold" class="form-control" min="0" value="<?= $threshold ?>">
        </div>
      </div>
    </div>

    <!-- Média -->
    <div class="admin-form-card">
      <h3>Image principale</h3>
      <?php if (!empty($product['primary_image'])): ?>
        <div style="margin-bottom:1rem">
          <img src="<?= e($product['primary_image']) ?>" alt="Image actuelle"
               style="width:120px;height:120px;object-fit:cover;border-radius:8px;border:1px solid var(--border)">
          <p style="font-size:.78rem;color:var(--text-muted);margin-top:.375rem">Image actuelle</p>
        </div>
      <?php endif; ?>
      <div class="form-group">
        <label class="form-label">URL de l'image</label>
        <input type="url" name="image_url" class="form-control"
               value="<?= e($product['primary_image'] ?? '') ?>"
               placeholder="https://example.com/image.jpg">
        <p style="font-size:.75rem;color:var(--text-muted);margin-top:.3rem">
          Utilisez une URL directe vers l'image (picsum.photos, CDN…)
        </p>
      </div>
    </div>

    <!-- Options -->
    <div class="admin-form-card">
      <h3>Options de publication</h3>
      <div style="display:flex;gap:2rem">
        <label style="display:flex;align-items:center;gap:.625rem;cursor:pointer;font-size:.9rem">
          <input type="checkbox" name="is_active" value="1" style="accent-color:var(--primary);width:16px;height:16px"
                 <?= ($product['is_active'] ?? 1) ? 'checked' : '' ?>>
          <strong>Produit actif</strong> (visible sur le site)
        </label>
        <label style="display:flex;align-items:center;gap:.625rem;cursor:pointer;font-size:.9rem">
          <input type="checkbox" name="is_featured" value="1" style="accent-color:var(--primary);width:16px;height:16px"
                 <?= ($product['is_featured'] ?? 0) ? 'checked' : '' ?>>
          <strong>★ Coup de cœur</strong> (affiché en page d'accueil)
        </label>
      </div>
    </div>

    <div style="display:flex;gap:.75rem;align-items:center">
      <button type="submit" class="btn btn-primary">
        <?= $action === 'new' ? '✓ Créer le produit' : '✓ Enregistrer les modifications' ?>
      </button>
      <a href="products.php" class="btn btn-outline">Annuler</a>
    </div>
  </form>
</div>
<?php } ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
