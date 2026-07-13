<?php
$pageTitle  = 'Commandes';
$activeMenu = 'orders';
require_once __DIR__ . '/includes/admin_header.php';

$viewId = (int) ($_GET['id'] ?? 0);

// ── MISE À JOUR STATUT ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!verify_csrf()) {
        flash('error', 'Token invalide.');
    } else {
        $oid    = (int) ($_POST['order_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $allowed = ['pending','paid','processing','fulfilled','delivered','cancelled','refunded'];
        if ($oid && in_array($status, $allowed)) {
            db()->prepare("UPDATE orders SET status = :s WHERE id = :id")
               ->execute([':s' => $status, ':id' => $oid]);
            flash('success', 'Statut mis à jour.');
        }
    }
    redirect(APP_URL . '/admin/orders.php' . ($viewId ? '?id=' . $viewId : ''));
}

// ── DÉTAIL COMMANDE ──────────────────────────────────────────────────
if ($viewId > 0) {
    $order = get_order_by_id($viewId);
    if (!$order) { flash('error', 'Commande introuvable.'); redirect(APP_URL . '/admin/orders.php'); }
?>

<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem">
  <a href="orders.php" class="btn btn-outline btn-sm">← Retour</a>
  <h2 style="margin:0;font-size:1.1rem">Commande <?= e($order['order_number']) ?></h2>
  <?= order_status_badge($order['status']) ?>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:1.5rem;align-items:start">
  <div>
    <!-- Articles -->
    <div class="admin-form-card" style="margin-bottom:0">
      <h3>Articles commandés</h3>
      <table class="admin-table" style="margin-top:-.5rem">
        <thead>
          <tr>
            <th>Produit</th>
            <th>SKU</th>
            <th>Qté</th>
            <th>Prix unit.</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($order['items'] as $item): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:.625rem">
                  <img src="<?= e($item['product_image'] ?: 'https://picsum.photos/seed/oi' . $item['id'] . '/80/80') ?>"
                       style="width:40px;height:40px;border-radius:6px;object-fit:cover;background:#f1f5f9">
                  <span style="font-weight:600;font-size:.85rem"><?= e($item['product_name']) ?></span>
                </div>
              </td>
              <td style="font-size:.8rem;color:var(--text-muted)"><?= e($item['product_sku']) ?></td>
              <td><?= (int)$item['quantity'] ?></td>
              <td><?= format_price((int)$item['unit_price_cents']) ?></td>
              <td style="font-weight:700"><?= format_price((int)$item['total_price_cents']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="4" style="text-align:right;font-weight:600;padding-top:1rem">Sous-total</td>
            <td style="font-weight:600;padding-top:1rem"><?= format_price((int)$order['subtotal_cents']) ?></td>
          </tr>
          <tr>
            <td colspan="4" style="text-align:right">Livraison</td>
            <td><?= $order['shipping_cents'] ? format_price((int)$order['shipping_cents']) : 'Gratuite' ?></td>
          </tr>
          <tr>
            <td colspan="4" style="text-align:right;font-weight:800;font-size:1rem;border-top:2px solid var(--border);padding-top:.75rem">Total TTC</td>
            <td style="font-weight:800;font-size:1rem;color:var(--primary);border-top:2px solid var(--border);padding-top:.75rem"><?= format_price((int)$order['total_cents']) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Panel latéral -->
  <div style="display:flex;flex-direction:column;gap:1rem">
    <!-- Changer statut -->
    <div class="admin-form-card" style="margin-bottom:0">
      <h3 style="margin-bottom:1rem">Statut de la commande</h3>
      <form method="POST">
        <input type="hidden" name="csrf_token"   value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="update_status" value="1">
        <input type="hidden" name="order_id"      value="<?= (int)$order['id'] ?>">
        <select name="status" class="form-control" style="margin-bottom:.75rem">
          <?php foreach (['pending','paid','processing','fulfilled','delivered','cancelled','refunded'] as $s): ?>
            <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>>
              <?= ucfirst($s) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary" style="width:100%">Mettre à jour</button>
      </form>
    </div>

    <!-- Client -->
    <div class="admin-form-card" style="margin-bottom:0">
      <h3>Client</h3>
      <p style="font-size:.875rem;color:var(--text-muted)">
        <strong style="color:var(--text)"><?= e($order['first_name'] . ' ' . $order['last_name']) ?></strong><br>
        <?= e($order['email']) ?>
      </p>
      <a href="customers.php?id=<?= (int)$order['user_id'] ?>" class="btn btn-outline btn-sm" style="margin-top:.5rem">
        Voir le profil client
      </a>
    </div>

    <!-- Livraison -->
    <div class="admin-form-card" style="margin-bottom:0">
      <h3>Adresse de livraison</h3>
      <address style="font-style:normal;font-size:.85rem;line-height:1.7;color:var(--text-muted)">
        <strong style="color:var(--text)"><?= e($order['shipping_first_name'] . ' ' . $order['shipping_last_name']) ?></strong><br>
        <?= e($order['shipping_address1']) ?><br>
        <?= e($order['shipping_zip']) ?> <?= e($order['shipping_city']) ?><br>
        <?= e($order['shipping_country']) ?>
        <?php if ($order['shipping_phone']): ?><br><?= e($order['shipping_phone']) ?><?php endif; ?>
      </address>
    </div>

    <!-- Info commande -->
    <div class="admin-form-card" style="margin-bottom:0">
      <h3>Informations</h3>
      <table style="width:100%;font-size:.85rem">
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Date</td>
          <td style="font-weight:600;text-align:right"><?= format_datetime($order['created_at']) ?></td>
        </tr>
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Paiement</td>
          <td style="font-weight:600;text-align:right"><span style="font-size:.78rem;color:var(--text-muted);font-weight:600">💵 Espèces à la livraison</span></td>
        </tr>
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Référence</td>
          <td style="font-weight:600;text-align:right"><?= e($order['order_number']) ?></td>
        </tr>
      </table>
    </div>

    <?php if ($order['notes']): ?>
      <div class="admin-form-card" style="margin-bottom:0">
        <h3>Note client</h3>
        <p style="font-size:.875rem;color:var(--text-muted)"><?= e($order['notes']) ?></p>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
    require_once __DIR__ . '/includes/admin_footer.php';
    exit;
}

// ── LISTE DES COMMANDES ──────────────────────────────────────────────
$search    = trim($_GET['search'] ?? '');
$statusF   = trim($_GET['status'] ?? '');
$page      = max(1, (int) ($_GET['page'] ?? 1));
$limit     = 20;
$offset    = ($page - 1) * $limit;

$where  = ['1=1'];
$params = [];
if ($search) {
    $where[]  = '(o.order_number LIKE :s OR u.email LIKE :s OR u.first_name LIKE :s OR u.last_name LIKE :s)';
    $params[':s'] = '%' . $search . '%';
}
if ($statusF) {
    $where[]  = 'o.status = :st';
    $params[':st'] = $statusF;
}
$whereStr = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id WHERE {$whereStr}");
$countStmt->execute($params);
$total      = (int) $countStmt->fetchColumn();
$totalPages = (int) ceil($total / $limit);

$stmt = db()->prepare(
    "SELECT o.*, u.email, u.first_name, u.last_name,
            COUNT(oi.id) AS item_count
     FROM orders o
     JOIN users u ON u.id = o.user_id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE {$whereStr}
     GROUP BY o.id
     ORDER BY o.created_at DESC
     LIMIT :lim OFFSET :off"
);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

$statuses = ['pending','paid','processing','fulfilled','delivered','cancelled','refunded'];
?>

<!-- TOOLBAR -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem">
  <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap">
    <div class="search-bar">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="search" value="<?= e($search) ?>" placeholder="N° commande, email, nom…">
    </div>
    <select name="status" class="form-control" style="width:160px" onchange="this.form.submit()">
      <option value="">Tous les statuts</option>
      <?php foreach ($statuses as $s): ?>
        <option value="<?= $s ?>" <?= $statusF === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">Filtrer</button>
    <?php if ($search || $statusF): ?>
      <a href="orders.php" class="btn btn-ghost">✕ Effacer</a>
    <?php endif; ?>
  </form>
  <div style="font-size:.85rem;color:var(--text-muted)"><?= $total ?> commande<?= $total > 1 ? 's' : '' ?></div>
</div>

<!-- TABLE -->
<div class="admin-table-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th>N° commande</th>
        <th>Client</th>
        <th>Date</th>
        <th>Articles</th>
        <th>Total</th>
        <th>Statut</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($orders)): ?>
        <tr><td colspan="7" style="text-align:center;padding:2.5rem;color:var(--text-muted)">
          Aucune commande trouvée.
        </td></tr>
      <?php else: ?>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td style="font-weight:600"><?= e($o['order_number']) ?></td>
            <td>
              <div style="font-weight:600;font-size:.85rem"><?= e($o['first_name'] . ' ' . $o['last_name']) ?></div>
              <div style="font-size:.75rem;color:var(--text-muted)"><?= e($o['email']) ?></div>
            </td>
            <td style="font-size:.83rem;color:var(--text-muted)"><?= format_datetime($o['created_at']) ?></td>
            <td><?= (int)$o['item_count'] ?> art.</td>
            <td style="font-weight:700"><?= format_price((int)$o['total_cents']) ?></td>
            <td><?= order_status_badge($o['status']) ?></td>
            <td>
              <a href="orders.php?id=<?= (int)$o['id'] ?>" class="btn btn-outline btn-xs">Détails</a>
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

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
