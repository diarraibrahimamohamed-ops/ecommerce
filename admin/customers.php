<?php
$pageTitle  = 'Clients';
$activeMenu = 'customers';
require_once __DIR__ . '/includes/admin_header.php';

$viewId = (int) ($_GET['id'] ?? 0);

// ── DÉTAIL CLIENT ────────────────────────────────────────────────────
if ($viewId > 0) {
    $stmt = db()->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $viewId]);
    $customer = $stmt->fetch();
    if (!$customer) { flash('error', 'Client introuvable.'); redirect(APP_URL . '/admin/customers.php'); }

    $orders  = get_orders_by_user($viewId);
    $totalCA = array_sum(array_column(array_filter($orders, fn($o) => !in_array($o['status'], ['cancelled','refunded'])), 'total_cents'));

    $addrStmt = db()->prepare("SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC");
    $addrStmt->execute([':uid' => $viewId]);
    $addresses = $addrStmt->fetchAll();
?>

<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.5rem">
  <a href="customers.php" class="btn btn-outline btn-sm">← Retour</a>
  <h2 style="margin:0;font-size:1.1rem">
    <?= e($customer['first_name'] . ' ' . $customer['last_name']) ?>
  </h2>
  <span class="badge badge-<?= $customer['role'] === 'admin' ? 'danger' : 'primary' ?>">
    <?= ucfirst($customer['role']) ?>
  </span>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:1.5rem;align-items:start">
  <!-- Commandes -->
  <div>
    <div class="admin-table-card">
      <div class="table-header">
        <div class="table-title">Commandes (<?= count($orders) ?>)</div>
        <div style="font-weight:700;color:var(--primary)">CA total : <?= format_price($totalCA) ?></div>
      </div>
      <?php if (empty($orders)): ?>
        <p style="padding:2rem;text-align:center;color:var(--text-muted)">Aucune commande.</p>
      <?php else: ?>
        <table class="admin-table">
          <thead>
            <tr>
              <th>N° commande</th>
              <th>Date</th>
              <th>Articles</th>
              <th>Total</th>
              <th>Statut</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td style="font-weight:600"><?= e($o['order_number']) ?></td>
                <td style="font-size:.82rem;color:var(--text-muted)"><?= format_datetime($o['created_at']) ?></td>
                <td><?= (int)$o['item_count'] ?></td>
                <td style="font-weight:700"><?= format_price((int)$o['total_cents']) ?></td>
                <td><?= order_status_badge($o['status']) ?></td>
                <td><a href="orders.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-xs">Voir</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Fiche client -->
  <div style="display:flex;flex-direction:column;gap:1rem">
    <div class="admin-form-card" style="margin-bottom:0">
      <div style="text-align:center;padding:.75rem 0 1.25rem">
        <div style="width:56px;height:56px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:1.375rem;font-weight:700;margin:0 auto .75rem">
          <?= strtoupper(substr($customer['first_name'], 0, 1)) ?>
        </div>
        <div style="font-weight:700;font-size:1rem"><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></div>
        <div style="font-size:.8rem;color:var(--text-muted)"><?= e($customer['email']) ?></div>
      </div>
      <table style="width:100%;font-size:.85rem">
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Téléphone</td>
          <td style="text-align:right;font-weight:600"><?= e($customer['phone'] ?? '—') ?></td>
        </tr>
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Rôle</td>
          <td style="text-align:right"><span class="badge badge-primary"><?= ucfirst($customer['role']) ?></span></td>
        </tr>
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Statut</td>
          <td style="text-align:right">
            <?php if ($customer['is_active']): ?>
              <span class="badge badge-success">Actif</span>
            <?php else: ?>
              <span class="badge badge-danger">Inactif</span>
            <?php endif; ?>
          </td>
        </tr>
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Inscrit le</td>
          <td style="text-align:right;font-weight:600"><?= format_date($customer['created_at']) ?></td>
        </tr>
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">Commandes</td>
          <td style="text-align:right;font-weight:700"><?= count($orders) ?></td>
        </tr>
        <tr>
          <td style="color:var(--text-muted);padding:.3rem 0">CA total</td>
          <td style="text-align:right;font-weight:700;color:var(--primary)"><?= format_price($totalCA) ?></td>
        </tr>
      </table>
    </div>

    <?php if (!empty($addresses)): ?>
      <div class="admin-form-card" style="margin-bottom:0">
        <h3>Adresses</h3>
        <?php foreach ($addresses as $addr): ?>
          <div style="font-size:.82rem;line-height:1.7;color:var(--text-muted);padding:.625rem 0;border-bottom:1px solid var(--border)">
            <strong style="color:var(--text)"><?= e($addr['label']) ?></strong>
            <?php if ($addr['is_default']): ?><span class="badge badge-primary" style="margin-left:.375rem;font-size:.65rem">Défaut</span><?php endif; ?>
            <br><?= e($addr['first_name'] . ' ' . $addr['last_name']) ?>
            <br><?= e($addr['address1']) ?>
            <br><?= e($addr['zip'] . ' ' . $addr['city']) ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
    require_once __DIR__ . '/includes/admin_footer.php';
    exit;
}

// ── LISTE CLIENTS ────────────────────────────────────────────────────
$search  = trim($_GET['search'] ?? '');
$roleF   = trim($_GET['role']   ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));
$limit   = 20;
$offset  = ($page - 1) * $limit;

$where  = ['1=1'];
$params = [];
if ($search) {
    $where[]  = '(email LIKE :s OR first_name LIKE :s OR last_name LIKE :s)';
    $params[':s'] = '%' . $search . '%';
}
if ($roleF) {
    $where[]  = 'role = :role';
    $params[':role'] = $roleF;
}
$whereStr = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM users WHERE {$whereStr}");
$countStmt->execute($params);
$total      = (int) $countStmt->fetchColumn();
$totalPages = (int) ceil($total / $limit);

$stmt = db()->prepare(
    "SELECT u.*,
            (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS order_count,
            (SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE user_id = u.id AND status NOT IN ('cancelled','refunded')) AS total_spent
     FROM users u
     WHERE {$whereStr}
     ORDER BY u.created_at DESC
     LIMIT :lim OFFSET :off"
);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();
?>

<!-- TOOLBAR -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem">
  <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap">
    <div class="search-bar">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
      <input type="text" name="search" value="<?= e($search) ?>" placeholder="Email, nom, prénom…">
    </div>
    <select name="role" class="form-control" style="width:150px" onchange="this.form.submit()">
      <option value="">Tous les rôles</option>
      <option value="customer"      <?= $roleF === 'customer'      ? 'selected' : '' ?>>Client</option>
      <option value="stock_manager" <?= $roleF === 'stock_manager' ? 'selected' : '' ?>>Stock Manager</option>
      <option value="admin"         <?= $roleF === 'admin'         ? 'selected' : '' ?>>Admin</option>
    </select>
    <button type="submit" class="btn btn-outline">Filtrer</button>
    <?php if ($search || $roleF): ?>
      <a href="customers.php" class="btn btn-ghost">✕ Effacer</a>
    <?php endif; ?>
  </form>
  <div style="font-size:.85rem;color:var(--text-muted)"><?= $total ?> client<?= $total > 1 ? 's' : '' ?></div>
</div>

<div class="admin-table-card">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Client</th>
        <th>Rôle</th>
        <th>Commandes</th>
        <th>CA total</th>
        <th>Inscrit le</th>
        <th>Statut</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($customers)): ?>
        <tr><td colspan="7" style="text-align:center;padding:2.5rem;color:var(--text-muted)">
          Aucun client trouvé.
        </td></tr>
      <?php else: ?>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:.625rem">
                <div style="width:34px;height:34px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:.8rem;font-weight:700;flex-shrink:0">
                  <?= strtoupper(substr($c['first_name'], 0, 1)) ?>
                </div>
                <div>
                  <div style="font-weight:600;font-size:.85rem"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div>
                  <div style="font-size:.75rem;color:var(--text-muted)"><?= e($c['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <span class="badge badge-<?= $c['role'] === 'admin' ? 'danger' : ($c['role'] === 'stock_manager' ? 'warning' : 'secondary') ?>">
                <?= ucfirst($c['role']) ?>
              </span>
            </td>
            <td style="font-weight:600"><?= (int)$c['order_count'] ?></td>
            <td style="font-weight:700;color:var(--primary)"><?= format_price((int)$c['total_spent']) ?></td>
            <td style="font-size:.82rem;color:var(--text-muted)"><?= format_date($c['created_at']) ?></td>
            <td>
              <?php if ($c['is_active']): ?>
                <span class="badge badge-success">Actif</span>
              <?php else: ?>
                <span class="badge badge-danger">Inactif</span>
              <?php endif; ?>
            </td>
            <td>
              <a href="customers.php?id=<?= (int)$c['id'] ?>" class="btn btn-outline btn-xs">Voir</a>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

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
