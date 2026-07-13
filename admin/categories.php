<?php
$pageTitle  = 'Catégories';
$activeMenu = 'categories';
require_once __DIR__ . '/includes/admin_header.php';

$action = $_GET['action'] ?? 'list';
$editId = (int) ($_GET['id'] ?? 0);

// ── SUPPRESSION ──────────────────────────────────────────────────────
if ($action === 'delete' && $editId > 0) {
    if (!verify_csrf()) { flash('error', 'Token invalide.'); }
    else {
        // Vérifier s'il y a des produits liés
        $hasProducts = db()->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
        $hasProducts->execute([':id' => $editId]);
        if ((int)$hasProducts->fetchColumn() > 0) {
            flash('error', 'Impossible de supprimer : des produits sont liés à cette catégorie.');
        } else {
            db()->prepare("DELETE FROM categories WHERE id = :id")->execute([':id' => $editId]);
            flash('success', 'Catégorie supprimée.');
        }
    }
    redirect(APP_URL . '/admin/categories.php');
}

// ── SAUVEGARDE ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['new', 'edit'])) {
    if (!verify_csrf()) { flash('error', 'Token invalide.'); redirect(APP_URL . '/admin/categories.php'); }

    $name      = trim($_POST['name']        ?? '');
    $slug      = slugify($name);
    $desc      = trim($_POST['description'] ?? '');
    $imageUrl  = trim($_POST['image_url']   ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    if (!$name) { flash('error', 'Le nom est requis.'); redirect(APP_URL . '/admin/categories.php?action=' . $action . '&id=' . $editId); }

    // Unicité slug
    $base = $slug; $i = 1;
    while (true) {
        $chk = db()->prepare("SELECT id FROM categories WHERE slug = :s AND id != :id LIMIT 1");
        $chk->execute([':s' => $slug, ':id' => $editId]);
        if (!$chk->fetch()) break;
        $slug = $base . '-' . $i++;
    }

    if ($action === 'new') {
        db()->prepare(
            "INSERT INTO categories (name, slug, description, image_url, sort_order, is_active)
             VALUES (:name, :slug, :desc, :img, :sort, :act)"
        )->execute([':name'=>$name,':slug'=>$slug,':desc'=>$desc,':img'=>$imageUrl,':sort'=>$sortOrder,':act'=>$isActive]);
        flash('success', "Catégorie « {$name} » créée.");
    } else {
        db()->prepare(
            "UPDATE categories SET name=:name, slug=:slug, description=:desc, image_url=:img, sort_order=:sort, is_active=:act WHERE id=:id"
        )->execute([':name'=>$name,':slug'=>$slug,':desc'=>$desc,':img'=>$imageUrl,':sort'=>$sortOrder,':act'=>$isActive,':id'=>$editId]);
        flash('success', "Catégorie « {$name} » mise à jour.");
    }
    redirect(APP_URL . '/admin/categories.php');
}

// ── LISTE ────────────────────────────────────────────────────────────
if ($action === 'list') {
    $cats = db()->query(
        "SELECT c.*, COUNT(p.id) AS product_count
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.id
         GROUP BY c.id
         ORDER BY c.sort_order, c.name"
    )->fetchAll();
?>

<div style="display:flex;justify-content:flex-end;margin-bottom:1.25rem">
  <a href="categories.php?action=new" class="btn btn-primary">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15">
      <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
    Nouvelle catégorie
  </a>
</div>

<div class="admin-table-card">
  <div class="table-header">
    <div class="table-title">Catégories (<?= count($cats) ?>)</div>
  </div>
  <table class="admin-table">
    <thead>
      <tr>
        <th>Image</th>
        <th>Nom</th>
        <th>Slug</th>
        <th>Produits</th>
        <th>Ordre</th>
        <th>Statut</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($cats)): ?>
        <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-muted)">
          Aucune catégorie. <a href="categories.php?action=new">Ajouter la première</a>
        </td></tr>
      <?php else: ?>
        <?php foreach ($cats as $cat): ?>
          <tr>
            <td>
              <?php if ($cat['image_url']): ?>
                <img src="<?= e($cat['image_url']) ?>" alt="<?= e($cat['name']) ?>"
                     style="width:52px;height:36px;object-fit:cover;border-radius:6px;background:#f1f5f9">
              <?php else: ?>
                <div style="width:52px;height:36px;background:#f1f5f9;border-radius:6px;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:.7rem">
                  Aucune
                </div>
              <?php endif; ?>
            </td>
            <td style="font-weight:600"><?= e($cat['name']) ?></td>
            <td style="font-size:.8rem;color:var(--text-muted)"><?= e($cat['slug']) ?></td>
            <td>
              <span class="badge badge-secondary"><?= (int)$cat['product_count'] ?> produit<?= $cat['product_count'] > 1 ? 's' : '' ?></span>
            </td>
            <td><?= (int)$cat['sort_order'] ?></td>
            <td>
              <?php if ($cat['is_active']): ?>
                <span class="badge badge-success">Active</span>
              <?php else: ?>
                <span class="badge badge-secondary">Inactive</span>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:.375rem">
                <a href="categories.php?action=edit&id=<?= $cat['id'] ?>" class="btn btn-outline btn-xs">Modifier</a>
                <?php if ($cat['product_count'] == 0): ?>
                  <form method="POST" action="categories.php?action=delete&id=<?= $cat['id'] ?>" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button type="submit" class="btn btn-danger btn-xs"
                            data-confirm="Supprimer la catégorie « <?= e($cat['name']) ?> » ?">Suppr.</button>
                  </form>
                <?php else: ?>
                  <span class="btn btn-ghost btn-xs" style="opacity:.4;cursor:not-allowed" title="Impossible : produits liés">Suppr.</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php
}

// ── FORMULAIRE NEW / EDIT ────────────────────────────────────────────
if (in_array($action, ['new', 'edit'])) {
    $cat = null;
    if ($action === 'edit' && $editId) {
        $stmt = db()->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $editId]);
        $cat = $stmt->fetch();
        if (!$cat) { flash('error', 'Catégorie introuvable.'); redirect(APP_URL . '/admin/categories.php'); }
    }
?>
<div style="max-width:600px">
  <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem">
    <a href="categories.php" class="btn btn-outline btn-sm">← Retour</a>
    <h2 style="margin:0;font-size:1.1rem">
      <?= $action === 'new' ? 'Nouvelle catégorie' : 'Modifier : ' . e($cat['name']) ?>
    </h2>
  </div>

  <form method="POST" action="categories.php?action=<?= $action ?><?= $editId ? '&id='.$editId : '' ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="admin-form-card">
      <h3>Informations</h3>
      <div class="form-group">
        <label class="form-label">Nom *</label>
        <input type="text" name="name" class="form-control" required
               value="<?= e($cat['name'] ?? '') ?>" placeholder="Électronique">
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="3"
                  placeholder="Description courte de la catégorie…"><?= e($cat['description'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">URL de l'image de couverture</label>
        <?php if (!empty($cat['image_url'])): ?>
          <img src="<?= e($cat['image_url']) ?>" alt="Image actuelle"
               style="width:100%;height:120px;object-fit:cover;border-radius:8px;margin-bottom:.75rem;border:1px solid var(--border)">
        <?php endif; ?>
        <input type="url" name="image_url" class="form-control"
               value="<?= e($cat['image_url'] ?? '') ?>"
               placeholder="https://example.com/image.jpg">
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Ordre d'affichage</label>
          <input type="number" name="sort_order" class="form-control" min="0"
                 value="<?= (int)($cat['sort_order'] ?? 0) ?>">
          <p style="font-size:.75rem;color:var(--text-muted);margin-top:.3rem">0 = premier</p>
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:.5rem">
          <label style="display:flex;align-items:center;gap:.625rem;cursor:pointer;font-size:.9rem">
            <input type="checkbox" name="is_active" value="1"
                   style="accent-color:var(--primary);width:16px;height:16px"
                   <?= ($cat['is_active'] ?? 1) ? 'checked' : '' ?>>
            <strong>Catégorie active</strong>
          </label>
        </div>
      </div>
    </div>

    <div style="display:flex;gap:.75rem">
      <button type="submit" class="btn btn-primary">
        <?= $action === 'new' ? '✓ Créer' : '✓ Enregistrer' ?>
      </button>
      <a href="categories.php" class="btn btn-outline">Annuler</a>
    </div>
  </form>
</div>
<?php } ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
