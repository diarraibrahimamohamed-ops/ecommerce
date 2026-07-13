<?php
$pageTitle  = 'Tableau de bord';
$activeMenu = 'dashboard';
require_once __DIR__ . '/includes/admin_header.php';

$stats = get_admin_stats();

// Revenus par jour (7 derniers jours)
$revenueByDay = db()->query(
  "SELECT DATE(created_at) as day, SUM(total_cents) as rev
   FROM orders WHERE status NOT IN ('cancelled','refunded')
   AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
   GROUP BY DATE(created_at) ORDER BY day ASC"
)->fetchAll();

// Commandes par statut
$statusStats = db()->query(
  "SELECT status, COUNT(*) as cnt FROM orders GROUP BY status"
)->fetchAll();
$statusMap = array_column($statusStats, 'cnt', 'status');
?>

<!-- STATS GRID -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon stat-icon-red">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>
      </svg>
    </div>
    <div>
      <div class="stat-label">Chiffre d'affaires</div>
      <div class="stat-value"><?= format_price((int)$stats['revenue']) ?></div>
      <div class="stat-trend trend-up">↑ Ce mois : <?= format_price((int)$stats['monthRevenue']) ?></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon stat-icon-green">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/>
      </svg>
    </div>
    <div>
      <div class="stat-label">Commandes totales</div>
      <div class="stat-value"><?= number_format((int)$stats['orders']) ?></div>
      <div class="stat-trend trend-neutral">
        En attente : <?= $statusMap['pending'] ?? 0 ?>
      </div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon stat-icon-blue">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
      </svg>
    </div>
    <div>
      <div class="stat-label">Clients inscrits</div>
      <div class="stat-value"><?= number_format((int)$stats['customers']) ?></div>
      <div class="stat-trend trend-up">↑ Croissance continue</div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon stat-icon-orange">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
      </svg>
    </div>
    <div>
      <div class="stat-label">Produits actifs</div>
      <div class="stat-value"><?= (int)$stats['products'] ?></div>
      <?php if ($stats['lowStock'] > 0): ?>
        <div class="stat-trend trend-down">⚠ <?= $stats['lowStock'] ?> stocks bas</div>
      <?php else: ?>
        <div class="stat-trend trend-up">✓ Tous les stocks OK</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ROW: Graph + Paiements + Statuts -->
<div style="display:grid;grid-template-columns:1fr 300px;gap:14px;margin-bottom:16px">
  <!-- Mini graphique revenus -->
  <div class="admin-form-card" style="margin-bottom:0">
    <h3>📈 Revenus — 7 derniers jours</h3>
    <?php
    $maxRev = max(1, max(array_column($revenueByDay, 'rev') ?: [1]));
    ?>
    <div class="chart-placeholder" style="padding:0 16px 0;align-items:flex-end;gap:8px">
      <?php if (empty($revenueByDay)): ?>
        <div style="width:100%;text-align:center;color:var(--text-muted);font-size:.82rem;padding:40px 0">
          Aucune donnée disponible
        </div>
      <?php else: ?>
        <?php foreach ($revenueByDay as $day): ?>
          <?php $pct = round(($day['rev'] / $maxRev) * 100); ?>
          <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px">
            <div style="font-size:.65rem;color:var(--text-muted);font-weight:600;white-space:nowrap">
              <?= format_price((int)$day['rev']) ?>
            </div>
            <div class="chart-bar" style="height:<?= max(8,$pct) ?>%;width:100%"></div>
            <div style="font-size:.65rem;color:var(--text-muted)">
              <?= date('d/m', strtotime($day['day'])) ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Livraisons en cours -->
  <div class="admin-form-card" style="margin-bottom:0">
    <h3>🏍 Livraisons en cours</h3>
    <?php
    $deliveries = db()->query(
        "SELECT status, COUNT(*) as cnt FROM orders GROUP BY status ORDER BY FIELD(status,'pending','paid','processing','fulfilled','delivered','cancelled')"
    )->fetchAll();
    $statusColors = ['pending'=>'#ff9500','paid'=>'#10b981','processing'=>'#0070c9','fulfilled'=>'#7c3aed','delivered'=>'#10b981','cancelled'=>'#ef4444'];
    $statusLabels = ['pending'=>'⏳ En attente','paid'=>'✅ Confirmée','processing'=>'⚙ En préparation','fulfilled'=>'🏍 En livraison','delivered'=>'🏠 Livrée','cancelled'=>'❌ Annulée'];
    foreach ($deliveries as $d):
      $color = $statusColors[$d['status']] ?? '#9ca3af';
      $label = $statusLabels[$d['status']] ?? $d['status'];
    ?>
      <div style="display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid var(--border)">
        <div style="width:8px;height:8px;border-radius:50%;background:<?= $color ?>;flex-shrink:0"></div>
        <div style="flex:1;font-size:.82rem;font-weight:600"><?= $label ?></div>
        <div style="font-weight:800;font-size:.9rem;color:var(--text)"><?= (int)$d['cnt'] ?></div>
      </div>
    <?php endforeach; ?>
    <div style="margin-top:12px;background:var(--main-bg);border-radius:var(--radius-sm);padding:10px;font-size:.75rem;color:var(--text-muted)">
      💵 Paiement en espèces collecté par le coursier à la livraison
    </div>
  </div>
</div>

<!-- COMMANDES RÉCENTES -->
<div class="admin-table-card">
  <div class="table-toolbar">
    <div class="table-title">
      Commandes récentes
      <span class="table-title-count"><?= count($stats['recentOrders']) ?></span>
    </div>
    <a href="orders.php" class="btn btn-outline btn-sm">Voir toutes →</a>
  </div>
  <table class="admin-table">
    <thead>
      <tr>
        <th>N° Commande</th>
        <th>Client</th>
        <th>Date</th>
        <th>Total</th>
        <th>Statut</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($stats['recentOrders'])): ?>
        <tr><td colspan="7" style="text-align:center;padding:2.5rem;color:var(--text-muted)">Aucune commande.</td></tr>
      <?php else: ?>
        <?php foreach ($stats['recentOrders'] as $o): ?>

          <tr>
            <td><strong style="font-size:.82rem"><?= e($o['order_number']) ?></strong></td>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div style="width:28px;height:28px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:.7rem;font-weight:700;flex-shrink:0">
                  <?= strtoupper(substr($o['first_name'],0,1)) ?>
                </div>
                <div>
                  <div style="font-weight:600;font-size:.82rem"><?= e($o['first_name'].' '.$o['last_name']) ?></div>
                  <div style="font-size:.72rem;color:var(--text-muted)"><?= e($o['email']) ?></div>
                </div>
              </div>
            </td>

            <td style="font-size:.78rem;color:var(--text-muted)"><?= format_datetime($o['created_at']) ?></td>
            <td><strong style="color:var(--primary)"><?= format_price((int)$o['total_cents']) ?></strong></td>
            <td><?= order_status_badge($o['status']) ?></td>
            <td><a href="orders.php?id=<?= $o['id'] ?>" class="btn btn-outline btn-xs">Voir</a></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- QUICK ACTIONS -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px">
  <?php
  $actions = [
    ['products.php?action=new', '➕', 'Nouveau produit',    'Ajouter au catalogue',        '#fff0ee'],
    ['stock.php',               '📦', 'Gérer les stocks',   $stats['lowStock'].' alerte(s)','#e6f7ee'],
    ['orders.php',              '🧾', 'Commandes',          (int)$stats['orders'].' total', '#e8f4fd'],
    ['customers.php',           '👥', 'Clients',            (int)$stats['customers'].' inscrits','#fffbe6'],
  ];
  foreach ($actions as [$url, $icon, $title, $sub, $bg]):
  ?>
    <a href="<?= $url ?>" style="display:flex;align-items:center;gap:12px;padding:16px;background:white;border:1px solid var(--border);border-radius:var(--radius);text-decoration:none;color:var(--text);transition:all .18s;box-shadow:var(--shadow)"
       onmouseenter="this.style.borderColor='var(--primary)';this.style.transform='translateY(-1px)';this.style.boxShadow='var(--shadow-md)'"
       onmouseleave="this.style.borderColor='';this.style.transform='';this.style.boxShadow='var(--shadow)'">
      <div style="width:42px;height:42px;background:<?= $bg ?>;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1.25rem;flex-shrink:0">
        <?= $icon ?>
      </div>
      <div>
        <div style="font-weight:700;font-size:.85rem"><?= $title ?></div>
        <div style="font-size:.75rem;color:var(--text-muted)"><?= $sub ?></div>
      </div>
    </a>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
