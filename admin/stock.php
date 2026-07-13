<?php
$pageTitle  = 'Gestion des stocks';
$activeMenu = 'stock';
require_once __DIR__ . '/includes/admin_header.php';

// ── AJUSTEMENT STOCK ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    if (!verify_csrf()) {
        flash('error', 'Token invalide.');
    } else {
        $pid    = (int) ($_POST['product_id'] ?? 0);
        $qty    = (int) ($_POST['quantity']   ?? 0);
        $type   = trim($_POST['type']         ?? 'adjustment');
        $note   = trim($_POST['note']         ?? '');
        $allowed = ['purchase','adjustment','return'];

        if ($pid && in_array($type, $allowed)) {
            $pdo = db();
            try {
                $pdo->beginTransaction();

                // Verrou optimiste pour l'ajustement
                $stock = $pdo->prepare("SELECT quantity, version FROM stock WHERE product_id = :pid FOR UPDATE");
                $stock->execute([':pid' => $pid]);
                $row = $stock->fetch();

                if ($row) {
                    $newQty  = max(0, $row['quantity'] + $qty);
                    $updated = $pdo->prepare(
                        "UPDATE stock SET quantity = :q, version = version + 1
                         WHERE product_id = :pid AND version = :ver"
                    );
                    $updated->execute([':q' => $newQty, ':pid' => $pid, ':ver' => $row['version']]);

                    if ($updated->rowCount() === 1) {
                        $pdo->prepare(
                            "INSERT INTO stock_movements (product_id, quantity_change, type, note, created_by)
                             VALUES (:pid, :qty, :type, :note, :uid)"
                        )->execute([
                            ':pid'  => $pid,
                            ':qty'  => $qty,
                            ':type' => $type,
                            ':note' => $note ?: 'Ajustement manuel',
                            ':uid'  => $adminUser['id'],
                        ]);
                        $pdo->commit();
                        flash('success', 'Stock mis à jour avec succès.');
                    } else {
                        $pdo->rollBack();
                        flash('error', 'Conflit de concurrence. Veuillez réessayer.');
                    }
                }
            } catch (Throwable $e) {
                $pdo->rollBack();
                flash('error', 'Erreur : ' . $e->getMessage());
            }
        }
    }
    redirect(APP_URL . '/admin/stock.php');
}

// ── LECTURE STOCKS ───────────────────────────────────────────────────
$filter = trim($_GET['filter'] ?? '');   // 'low' | 'out' | ''
$search = trim($_GET['search'] ?? '');

$where  = ['1=1'];
$params = [];
if ($search) {

    $where[] = '(
        p.name LIKE :search_name
        OR p.sku LIKE :search_sku
    )';

    $searchTerm = '%' . $search . '%';

    $params[':search_name'] = $searchTerm;
    $params[':search_sku']  = $searchTerm;
}

if ($filter === 'low') {
    $where[] = 's.quantity <= s.low_stock_threshold AND s.quantity > 0';
} elseif ($filter === 'out') {
    $where[] = 's.quantity = 0';
}
$whereStr = implode(' AND ', $where);

$stmt = db()->prepare(
    "SELECT p.id, p.name, p.sku, p.is_active,
            s.quantity, s.reserved_quantity, s.low_stock_threshold, s.version, s.updated_at,
            c.name AS cat_name, pi.image_url AS img
     FROM products p
     LEFT JOIN stock s ON s.product_id = p.id
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
     WHERE {$whereStr}
     ORDER BY s.quantity ASC, p.name ASC"
);
foreach ($params as $k => $v) {

    if (is_int($v)) {
        $stmt->bindValue($k, $v, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
}
$stmt->execute();
$stocks = $stmt->fetchAll();

// Mouvements récents
$movements = db()->query(
    "SELECT sm.*, p.name AS product_name, p.sku, u.first_name, u.last_name
     FROM stock_movements sm
     JOIN products p ON p.id = sm.product_id
     LEFT JOIN users u ON u.id = sm.created_by
     ORDER BY sm.created_at DESC
     LIMIT 15"
)->fetchAll();

$lowCount  = count(array_filter($stocks, fn($s) => (int)$s['quantity'] > 0 && (int)$s['quantity'] <= (int)$s['low_stock_threshold']));
$outCount  = count(array_filter($stocks, fn($s) => (int)$s['quantity'] === 0));
?>

<!-- FILTER TABS -->
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;align-items:center;justify-content:space-between">
  <div style="display:flex;gap:.5rem;flex-wrap:wrap">
    <a href="stock.php" class="btn <?= !$filter ? 'btn-primary' : 'btn-outline' ?> btn-sm">
      Tous (<?= count($stocks) ?>)
    </a>
    <a href="stock.php?filter=low" class="btn <?= $filter==='low' ? 'btn-warning' : 'btn-outline' ?> btn-sm">
      ⚠ Stock bas (<?= $lowCount ?>)
    </a>
    <a href="stock.php?filter=out" class="btn <?= $filter==='out' ? 'btn-danger' : 'btn-outline' ?> btn-sm">
      ✕ Épuisés (<?= $outCount ?>)
    </a>
  </div>
  <form method="GET" style="display:flex;gap:.5rem">
    <input type="hidden" name="filter" value="<?= e($filter) ?>">
    <div class="search-bar" style="min-width:200px">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="search" value="<?= e($search) ?>" placeholder="Produit, SKU…">
    </div>
    <button type="submit" class="btn btn-outline btn-sm">OK</button>
  </form>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start">
  <!-- TABLE STOCKS -->
  <div class="admin-table-card">
    <div class="table-header">
      <div class="table-title">Niveaux de stock</div>
    </div>
    <table class="admin-table">
      <thead>
        <tr>
          <th style="width:38%">Produit</th>
          <th>Stock</th>
          <th>Seuil</th>
          <th>Niveau</th>
          <th>Mis à jour</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($stocks)): ?>
          <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-muted)">
            Aucun produit trouvé.
          </td></tr>
        <?php else: ?>
          <?php foreach ($stocks as $s): ?>
            <?php
            $qty   = (int) $s['quantity'];
            $thr   = (int) $s['low_stock_threshold'];
            $pct   = $thr > 0 ? min(100, round(($qty / max($thr * 3, 1)) * 100)) : ($qty > 0 ? 100 : 0);
            $color = $qty === 0 ? 'critical' : ($qty <= $thr ? 'low' : '');
            ?>
            <tr>
              <td>
                <div class="product-row">
                  <img class="thumb-img"
                       src="<?= e($s['img'] ?: 'https://picsum.photos/seed/st' . $s['id'] . '/80/80') ?>"
                       alt="<?= e($s['name']) ?>">
                  <div>
                    <div class="product-row-name"><?= e(truncate($s['name'], 35)) ?></div>
                    <div class="product-row-sku"><?= e($s['sku']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <?php if ($qty === 0): ?>
                  <span style="font-weight:700;color:var(--danger)">Épuisé</span>
                <?php else: ?>
                  <span style="font-weight:700;color:<?= $qty <= $thr ? 'var(--warning)' : 'var(--success)' ?>">
                    <?= $qty ?>
                  </span>
                <?php endif; ?>
              </td>
              <td style="color:var(--text-muted)"><?= $thr ?></td>
              <td style="width:100px">
                <div class="stock-bar">
                  <div class="stock-bar-fill">
                    <div class="stock-bar-value <?= $color ?>" style="width:<?= $pct ?>%"></div>
                  </div>
                </div>
              </td>
              <td style="font-size:.78rem;color:var(--text-muted);white-space:nowrap">
                <?= $s['updated_at'] ? format_date($s['updated_at'], 'd/m H:i') : '—' ?>
              </td>
              <td>
                <button class="btn btn-outline btn-xs"
                        onclick="openAdjust(<?= $s['id'] ?>, '<?= e(addslashes($s['name'])) ?>', <?= $qty ?>)">
                  Ajuster
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- MOUVEMENTS RÉCENTS -->
  <div class="admin-table-card">
    <div class="table-header">
      <div class="table-title">Mouvements récents</div>
    </div>
    <div style="max-height:520px;overflow-y:auto">
      <?php if (empty($movements)): ?>
        <p style="padding:1.5rem;text-align:center;color:var(--text-muted)">Aucun mouvement.</p>
      <?php else: ?>
        <?php foreach ($movements as $mv): ?>
          <div style="padding:.875rem 1.125rem;border-bottom:1px solid var(--border);display:flex;align-items:flex-start;gap:.875rem">
            <div style="width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.8rem;font-weight:700;
                        background:<?= $mv['quantity_change'] > 0 ? '#d1fae5' : '#fee2e2' ?>;
                        color:<?= $mv['quantity_change'] > 0 ? '#065f46' : '#991b1b' ?>">
              <?= $mv['quantity_change'] > 0 ? '+' . $mv['quantity_change'] : $mv['quantity_change'] ?>
            </div>
            <div style="flex:1;min-width:0">
              <div style="font-weight:600;font-size:.82rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                <?= e($mv['product_name']) ?>
              </div>
              <div style="font-size:.75rem;color:var(--text-muted)">
                <?= ucfirst($mv['type']) ?>
                <?= $mv['first_name'] ? '· ' . e($mv['first_name']) : '' ?>
              </div>
              <div style="font-size:.72rem;color:var(--text-muted)"><?= format_datetime($mv['created_at']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- MODAL AJUSTEMENT STOCK -->
<div id="adjust-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center;backdrop-filter:blur(4px)">
  <div style="background:white;border-radius:14px;padding:1.75rem;width:420px;max-width:95vw;box-shadow:0 20px 40px rgba(0,0,0,.15)">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
      <h3 style="margin:0;font-size:1rem">Ajuster le stock</h3>
      <button onclick="closeAdjust()" style="background:none;border:none;font-size:1.25rem;cursor:pointer;color:var(--text-muted)">✕</button>
    </div>
    <p id="adjust-product-name" style="font-weight:600;margin-bottom:1.25rem;color:var(--primary)"></p>

    <form method="POST">
      <input type="hidden" name="csrf_token"   value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="adjust_stock" value="1">
      <input type="hidden" name="product_id"   id="adjust-product-id">

      <div class="form-group">
        <label class="form-label">Stock actuel</label>
        <input type="text" id="adjust-current-qty" class="form-control" disabled
               style="background:var(--main-bg)">
      </div>
      <div class="form-group">
        <label class="form-label">Variation de quantité *</label>
        <input type="number" name="quantity" id="adjust-qty" class="form-control" required
               placeholder="+10 pour ajouter, -5 pour retirer">
        <p style="font-size:.75rem;color:var(--text-muted);margin-top:.3rem">
          Entrez un nombre positif pour ajouter, négatif pour retirer.
        </p>
      </div>
      <div class="form-group">
        <label class="form-label">Type de mouvement</label>
        <select name="type" class="form-control">
          <option value="purchase">Réapprovisionnement</option>
          <option value="adjustment">Ajustement inventaire</option>
          <option value="return">Retour client</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Note (optionnel)</label>
        <input type="text" name="note" class="form-control" placeholder="Raison de l'ajustement…">
      </div>

      <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:1.25rem">
        <button type="button" onclick="closeAdjust()" class="btn btn-outline">Annuler</button>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAdjust(id, name, qty) {
  document.getElementById('adjust-product-id').value   = id;
  document.getElementById('adjust-product-name').textContent = name;
  document.getElementById('adjust-current-qty').value  = qty + ' unités';
  document.getElementById('adjust-qty').value          = '';
  document.getElementById('adjust-modal').style.display = 'flex';
}
function closeAdjust() {
  document.getElementById('adjust-modal').style.display = 'none';
}
document.getElementById('adjust-modal').addEventListener('click', e => {
  if (e.target === e.currentTarget) closeAdjust();
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
