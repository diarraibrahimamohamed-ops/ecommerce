<?php
// ── LOGIQUE PHP AVANT TOUT OUTPUT HTML ───────────────────────────────
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/cart.php';

session_start_secure();

// Auth : redirige immédiatement si l'utilisateur n'est pas connecté
$user = require_auth();

// Récupération des données nécessaires à la page
$orders = get_orders_by_user($user['id']);

$addrStmt = db()->prepare("SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC");
$addrStmt->execute([':uid' => $user['id']]);
$addresses = $addrStmt->fetchAll();

// Traitement de la mise à jour du profil
$profileError   = '';
$profileSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!verify_csrf()) {
        $profileError = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        $fn    = trim($_POST['first_name'] ?? '');
        $ln    = trim($_POST['last_name']  ?? '');
        $phone = trim($_POST['phone']      ?? '');
        
        if ($fn !== '' && $ln !== '') {
            db()->prepare("UPDATE users SET first_name = :fn, last_name = :ln, phone = :ph WHERE id = :id")
               ->execute([':fn' => $fn, ':ln' => $ln, ':ph' => $phone, ':id' => $user['id']]);
               
            $profileSuccess = 'Profil mis à jour avec succès.';
            $user = current_user(); // Actualise les données de l'utilisateur en session
        } else {
            $profileError = 'Le prénom et le nom sont requis.';
        }
    }
}

// ── CONFIGURATION & HEADER ───────────────────────────────────────────
$pageTitle = 'Mon compte';
require_once 'includes/header.php';
?>

<style>
  /* ── DESIGN SYSTÈME & UTILITIES ── */
  :root {
    --avatar-bg: rgba(255, 255, 255, 0.15);
    --avatar-border: rgba(255, 255, 255, 0.25);
    --sidebar-gradient: linear-gradient(135deg, #1a0500 0%, #5c1000 50%, var(--primary) 100%);
  }

  /* CORRECTIF MAJEUR : Respiration globale de la page (Décolle du nav et du footer) */
  .account-page-container {
    padding-top: 32px !important;
    padding-bottom: 48px !important;
  }

  /* Neutralisation des marges par défaut des titres pour éviter les décalages */
  .profile-name, .profile-email, .card-header-line, .card-header-flex h2, .address-title, .account-empty-state h3, .account-empty-state p {
    margin-top: 0 !important;
    margin-bottom: 0 !important;
  }

  /* Structure globale en deux colonnes */
  .account-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 24px;
    align-items: start;
  }

  /* ── SIDEBAR DE NAVIGATION ── */
  .account-sidebar {
    background: white;
    border-radius: var(--radius-md, 12px);
    box-shadow: var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.05));
    overflow: hidden;
    border: 1px solid var(--border, #e2e8f0);
  }

  /* En-tête de la sidebar (Carte Profil) */
  .sidebar-profile-card {
    background: var(--sidebar-gradient);
    padding: 32px 20px;
    text-align: center;
  }

  .profile-avatar {
    width: 64px;
    height: 64px;
    background: var(--avatar-bg);
    backdrop-filter: blur(4px);
    border: 2px solid var(--avatar-border);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    font-weight: 800;
    margin: 0 auto 12px;
  }

  .profile-name {
    color: white;
    font-weight: 700;
    font-size: 0.95rem;
    margin-bottom: 2px !important;
  }

  .profile-email {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.8rem;
    margin-bottom: 8px !important;
    word-break: break-all;
  }

  .profile-role-badge {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 20px;
    display: inline-flex;
    text-transform: capitalize;
  }

  /* Liens de la sidebar */
  .account-nav {
    padding: 12px 0;
  }

  .account-nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--text-sec, #475569);
    text-decoration: none;
    transition: all 0.2s ease;
  }

  .account-nav-item:hover {
    background-color: var(--gray-50, #f8fafc);
    color: var(--primary);
  }

  .account-nav-item.active {
    color: var(--primary);
    background-color: var(--primary-bg, #fff5ed);
    border-left: 4px solid var(--primary);
    padding-left: 16px;
  }

  .account-nav-item.nav-danger {
    color: var(--danger, #ef4444);
  }

  .account-nav-item.nav-danger:hover {
    background-color: #fef2f2;
    color: #dc2626;
  }

  .nav-divider {
    border-top: 1px solid var(--border, #e2e8f0);
    margin: 8px 0;
  }

  /* ── COMPOSANTS CARDS ── */
  .account-card {
    background: white;
    border-radius: var(--radius-md, 12px);
    box-shadow: var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.05));
    border: 1px solid var(--border, #e2e8f0);
    padding: 24px;
    margin-bottom: 24px;
  }

  .account-card:last-child {
    margin-bottom: 0;
  }

  /* En-têtes des blocs de contenu */
  .card-header-line {
    font-weight: 700;
    font-size: 1rem;
    color: var(--text-main, #0f172a);
    margin-bottom: 20px !important;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--border, #e2e8f0);
  }

  .card-header-flex {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid var(--border, #e2e8f0);
  }

  /* ── FOCUS DESIGN : PREMIUM FORM & INPUTS ── */
  .premium-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
  }

  .premium-form .form-group {
    display: flex;
    flex-direction: column;
  }

  .premium-form .form-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
  }

  .premium-form .form-label {
    font-size: 0.85rem;
    font-weight: 600;
    color: #334155; 
    margin-bottom: 6px;
  }

  .premium-form .form-control {
    width: 100%;
    padding: 12px 16px;
    font-size: 0.95rem;
    font-family: inherit;
    color: #0f172a;
    background-color: #ffffff;
    border: 1px solid #cbd5e1; 
    border-radius: 10px;
    outline: none;
    transition: all 0.2s ease-in-out;
  }

  .premium-form .form-control:hover:not(:disabled) {
    border-color: #94a3b8;
  }

  .premium-form .form-control:focus:not(:disabled) {
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(255, 102, 0, 0.12); 
    background-color: #ffffff;
  }

  .premium-form .form-control.input-disabled {
    background-color: #f1f5f9 !important; 
    color: #64748b !important; 
    border-color: #e2e8f0 !important;
    cursor: not-allowed;
    font-weight: 500;
  }

  .btn-save {
    padding: 12px 24px;
    font-size: 0.95rem;
    font-weight: 700;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s ease;
  }

  /* Ajustements spécifiques pour le tableau */
  .account-card-table {
    padding: 0;
    overflow: hidden;
  }

  .table-bold-col {
    font-weight: 700;
    color: var(--text-main, #0f172a);
  }

  .table-price-col {
    font-weight: 700;
    color: var(--primary);
  }

  .table-muted-col {
    color: var(--text-muted, #64748b);
  }

  /* ── CARNET D'ADRESSES GRAPHISME ── */
  .addresses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 16px;
  }

  .address-box {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 16px;
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: #fafafa;
    transition: border-color 0.2s;
  }

  .address-box:hover {
    border-color: #cbd5e1;
  }

  .address-box.is-default {
    border-color: rgba(255, 102, 0, 0.3);
    background: #fffcf9;
  }

  .address-title {
    font-weight: 700;
    font-size: 0.9rem;
    color: #0f172a;
    margin-bottom: 8px !important;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .address-badge {
    background: var(--primary-bg, #fff5ed);
    color: var(--primary);
    font-size: 0.7rem;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 4px;
  }

  .address-details {
    font-size: 0.85rem;
    color: #475569;
    line-height: 1.5;
    margin-bottom: 12px;
  }

  .address-actions {
    display: flex;
    gap: 12px;
    border-top: 1px solid #e2e8f0;
    padding-top: 12px;
    font-size: 0.8rem;
  }

  .address-actions a {
    text-decoration: none;
    font-weight: 600;
    color: #64748b;
  }

  .address-actions a:hover {
    color: var(--primary);
  }

  /* État vide */
  .account-empty-state {
    padding: 48px 24px;
    text-align: center;
  }

  .account-empty-state h3 {
    margin-bottom: 6px !important;
    font-size: 1.1rem;
    font-weight: 700;
  }

  .account-empty-state p {
    color: var(--text-muted, #64748b);
    font-size: 0.9rem;
    margin-bottom: 20px !important;
  }

  /* ── ADAPTATIVITÉ CRAN MODERNE (RESPONSIVE) ── */
  @media (max-width: 992px) {
    .account-layout {
      grid-template-columns: 1fr;
      gap: 20px;
    }
  }

  @media (max-width: 576px) {
    .premium-form .form-row-2 {
      grid-template-columns: 1fr;
      gap: 20px;
    }
  }
</style>

<!-- Ajout de la classe account-page-container pour gérer le décalage haut/bas -->
<div class="container account-page-container">
  <div class="account-layout">

    <!-- Colonne Gauche : Navigation latérale -->
    <div class="account-sidebar">
      <div class="sidebar-profile-card">
        <div class="profile-avatar">
          <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
        </div>
        <div class="profile-name"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></div>
        <div class="profile-email"><?= e($user['email']) ?></div>
        <span class="profile-role-badge">
          <?= ucfirst($user['role']) ?>
        </span>
      </div>

      <nav class="account-nav">
        <a href="account.php" class="account-nav-item active">
          Mon profil
        </a>
        <a href="orders.php" class="account-nav-item">
          Mes commandes
        </a>
        
        <?php if (has_role('admin')): ?>
          <a href="admin/" class="account-nav-item nav-danger">
            Administration
          </a>
        <?php endif; ?>

        <div class="nav-divider"></div>

        <a href="logout.php" class="account-nav-item nav-danger">
          Déconnexion
        </a>
      </nav>
    </div>

    <!-- Colonne Droite : Zones de formulaires et tableaux -->
    <div>
      
      <!-- BLOC 1 : FORMULAIRE INFORMATIONS PERSONNELLES -->
      <div class="account-card">
        <div class="card-header-line">
          Informations personnelles
        </div>
        
        <?php if ($profileError): ?>
          <div class="alert alert-error"><?= e($profileError) ?></div>
        <?php endif; ?>
        
        <?php if ($profileSuccess): ?>
          <div class="alert alert-success"><?= e($profileSuccess) ?></div>
        <?php endif; ?>

        <form method="POST" class="premium-form">
          <input type="hidden" name="action" value="update_profile">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          
          <div class="form-row-2">
            <div class="form-group">
              <label class="form-label">Prénom</label>
              <input type="text" name="first_name" class="form-control" value="<?= e($user['first_name']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Nom</label>
              <input type="text" name="last_name" class="form-control" value="<?= e($user['last_name']) ?>" required>
            </div>
          </div>
          
          <div class="form-group">
            <label class="form-label">Email (non modifiable)</label>
            <input type="email" class="form-control input-disabled" value="<?= e($user['email']) ?>" disabled>
          </div>
          
          <div class="form-group">
            <label class="form-label">Téléphone</label>
            <input type="tel" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" placeholder="+225 07 00 00 00 00">
          </div>
          
          <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-save">Enregistrer les modifications</button>
          </div>
        </form>
      </div>

      <!-- BLOC 2 : TABLEAU DES COMMANDES RÉCENTES -->
      <div class="account-card account-card-table">
        <div class="card-header-flex">
          <h2>Commandes récentes</h2>
          <a href="orders.php" class="btn btn-ghost btn-sm">Voir tout →</a>
        </div>

        <?php if (empty($orders)): ?>
          <div class="account-empty-state">
            <div class="empty-icon"></div>
            <h3>Aucune commande</h3>
            <p>Vos futures commandes apparaîtront dans cette zone.</p>
            <a href="catalogue.php" class="btn btn-primary">Faire mes achats</a>
          </div>
        <?php else: ?>
          <table class="table">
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
              <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                <tr>
                  <td class="table-bold-col"><?= e($order['order_number']) ?></td>
                  <td class="table-muted-col"><?= format_date($order['created_at']) ?></td>
                  <td><?= (int)$order['item_count'] ?> art.</td>
                  <td class="table-price-col"><?= format_price((int)$order['total_cents']) ?></td>
                  <td><?= order_status_badge($order['status']) ?></td>
                  <td>
                    <a href="order-detail.php?id=<?= $order['id'] ?>" class="btn btn-outline btn-sm">Voir</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

    

        <?php if (empty($addresses)): ?>
         
        <?php else: ?>
          <div class="addresses-grid">
            <?php foreach ($addresses as $address): ?>
              <div class="address-box <?= $address['is_default'] ? 'is-default' : '' ?>">
                <div>
                  <div class="address-title">
                    <?= e($address['title'] ?? 'Adresse') ?>
                    <?php if ($address['is_default']): ?>
                      <span class="address-badge">Par défaut</span>
                    <?php endif; ?>
                  </div>
                  <div class="address-details">
                    <?= e($address['street']) ?><br>
                    <?php if (!empty($address['details'])): ?>
                      <?= e($address['details']) ?><br>
                    <?php endif; ?>
                    <?= e($address['city']) ?><br>
                    <?= e($address['country'] ?? 'Côte d’Ivoire') ?>
                  </div>
                </div>
                <div class="address-actions">
                  <a href="address-edit.php?id=<?= $address['id'] ?>">Modifier</a>
                  <?php if (!$address['is_default']): ?>
                    <a href="address-delete.php?id=<?= $address['id'] ?>" style="color: var(--danger, #ef4444);">Supprimer</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      
    </div>

  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
