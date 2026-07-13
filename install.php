<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Installation — ShopFlow</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', sans-serif;
      background: linear-gradient(135deg, #1e3a5f 0%, #2d5492 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem;
    }
    .card {
      background: white;
      border-radius: 16px;
      padding: 2.5rem;
      max-width: 700px;
      width: 100%;
      box-shadow: 0 25px 50px rgba(0,0,0,.25);
    }
    .logo {
      display: flex;
      align-items: center;
      gap: .75rem;
      margin-bottom: 2rem;
    }
    .logo-icon {
      width: 44px; height: 44px;
      background: #1e3a5f;
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      color: white; font-size: 1.25rem; font-weight: 800;
    }
    .logo-name { font-size: 1.5rem; font-weight: 700; color: #1e3a5f; font-family: Georgia, serif; }
    h1 { font-size: 1.5rem; margin-bottom: .5rem; color: #1f2937; }
    p  { color: #6b7280; margin-bottom: 1.25rem; line-height: 1.6; }
    .step {
      display: flex; align-items: flex-start; gap: 1rem;
      padding: 1rem; border-radius: 8px; margin-bottom: .75rem;
      border: 1px solid #e5e7eb;
    }
    .step-num {
      width: 28px; height: 28px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-weight: 700; font-size: .8rem; flex-shrink: 0;
    }
    .step-ok   { background: #d1fae5; color: #065f46; border-color: #a7f3d0; }
    .step-err  { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
    .step-info { background: #dbeafe; color: #1e40af; border-color: #bfdbfe; }
    .step-title { font-weight: 600; margin-bottom: .2rem; }
    .step-msg   { font-size: .875rem; color: #4b5563; }
    pre {
      background: #f3f4f6; border-radius: 8px; padding: 1rem;
      font-size: .8rem; overflow-x: auto; margin: 1rem 0;
      border: 1px solid #e5e7eb;
    }
    .btn {
      display: inline-flex; align-items: center; gap: .5rem;
      padding: .75rem 1.75rem; border-radius: 8px;
      font-weight: 600; font-size: .9rem; cursor: pointer;
      border: none; text-decoration: none;
      transition: all .15s; margin-top: 1rem;
    }
    .btn-primary { background: #1e3a5f; color: white; }
    .btn-primary:hover { background: #142a46; }
    .btn-success { background: #10b981; color: white; }
    .btn-outline { background: transparent; color: #1e3a5f; border: 2px solid #1e3a5f; margin-left: .5rem; }
    .alert { padding: 1rem; border-radius: 8px; margin-bottom: 1.25rem; font-size: .9rem; }
    .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    code { background: #f3f4f6; padding: .1rem .4rem; border-radius: 4px; font-size: .85em; }
  </style>
</head>
<body>
<?php

// ── CONFIG ───────────────────────────────────────────────────────────
$DB_HOST    = 'localhost';
$DB_PORT    = '3306';
$DB_USER    = 'root';
$DB_PASS    = '';        // XAMPP par défaut : vide
$DB_NAME    = 'ecommerce_pro';
$SQL_FILE   = __DIR__ . '/database.sql';

$steps  = [];
$errors = [];
$done   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {

    // 1. Connexion MySQL sans BDD
    try {
        $pdo = new PDO(
            "mysql:host={$DB_HOST};port={$DB_PORT};charset=utf8mb4",
            $DB_USER, $DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $steps[] = ['ok', 'Connexion MySQL', "Connecté à MySQL sur {$DB_HOST}:{$DB_PORT}"];
    } catch (PDOException $e) {
        $steps[] = ['err', 'Connexion MySQL', 'Échec : ' . $e->getMessage()];
        $errors[] = $e->getMessage();
        goto render;
    }

    // 2. Lire le fichier SQL
    if (!file_exists($SQL_FILE)) {
        $steps[] = ['err', 'Fichier SQL', "database.sql introuvable dans : " . dirname($SQL_FILE)];
        $errors[] = 'Fichier SQL manquant.';
        goto render;
    }
    $sql = file_get_contents($SQL_FILE);
    $steps[] = ['ok', 'Fichier SQL', 'database.sql lu (' . number_format(strlen($sql)) . ' octets)'];

    // 3. Exécuter le SQL (multi-statements)
    try {
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        $count = 0;
        foreach ($statements as $stmt) {
            if ($stmt) { $pdo->exec($stmt); $count++; }
        }
        $steps[] = ['ok', 'Base de données', "Base <code>ecommerce_pro</code> créée, {$count} instructions exécutées."];
        $done = true;
    } catch (PDOException $e) {
        $steps[] = ['err', 'Exécution SQL', 'Erreur : ' . $e->getMessage()];
        $errors[] = $e->getMessage();
    }
}

render:
?>

<div class="card">
  <div class="logo">
    <div class="logo-icon">S</div>
    <span class="logo-name">ShopFlow</span>
  </div>

  <h1>🚀 Installation de la base de données</h1>
  <p>Cet outil va créer la base de données <strong>ecommerce_pro</strong> et y insérer les données de démonstration. Assurez-vous que XAMPP (Apache + MySQL) est démarré.</p>

  <?php if ($done): ?>
    <div class="alert alert-success">
      ✅ <strong>Installation réussie !</strong> La base de données a été créée et peuplée.
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      ❌ <strong>Des erreurs sont survenues.</strong> Vérifiez vos paramètres ci-dessous.
    </div>
  <?php endif; ?>

  <?php if (!empty($steps)): ?>
    <?php foreach ($steps as [$type, $title, $msg]): ?>
      <div class="step step-<?= $type === 'ok' ? 'ok' : 'err' ?>">
        <div class="step-num"><?= $type === 'ok' ? '✓' : '✗' ?></div>
        <div>
          <div class="step-title"><?= $title ?></div>
          <div class="step-msg"><?= $msg ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if (!$done): ?>
    <!-- Configuration -->
    <div style="background:#f9fafb;border-radius:10px;padding:1.25rem;margin-bottom:1.5rem;border:1px solid #e5e7eb">
      <div style="font-weight:600;margin-bottom:.875rem;color:#374151">⚙️ Configuration détectée</div>
      <table style="width:100%;font-size:.875rem">
        <tr>
          <td style="color:#6b7280;padding:.25rem 0">Hôte MySQL</td>
          <td style="font-weight:600"><code><?= htmlspecialchars($DB_HOST . ':' . $DB_PORT) ?></code></td>
        </tr>
        <tr>
          <td style="color:#6b7280;padding:.25rem 0">Utilisateur</td>
          <td style="font-weight:600"><code><?= htmlspecialchars($DB_USER) ?></code></td>
        </tr>
        <tr>
          <td style="color:#6b7280;padding:.25rem 0">Mot de passe</td>
          <td style="font-weight:600"><code><?= $DB_PASS ? '(défini)' : '(vide — défaut XAMPP)' ?></code></td>
        </tr>
        <tr>
          <td style="color:#6b7280;padding:.25rem 0">Base de données</td>
          <td style="font-weight:600"><code><?= htmlspecialchars($DB_NAME) ?></code></td>
        </tr>
        <tr>
          <td style="color:#6b7280;padding:.25rem 0">Fichier SQL</td>
          <td style="font-weight:600"><code>database.sql</code> <?= file_exists($SQL_FILE) ? '✅' : '❌ non trouvé' ?></td>
        </tr>
      </table>
      <p style="margin-top:.875rem;font-size:.8rem;color:#9ca3af">
        Pour modifier ces paramètres, éditez le fichier <code>install.php</code> et <code>config/database.php</code>.
      </p>
    </div>

    <div style="background:#fef9c3;border:1px solid #fde68a;border-radius:8px;padding:1rem;margin-bottom:1.5rem;font-size:.875rem;color:#78350f">
      ⚠️ <strong>Attention :</strong> Si la base <code>ecommerce_pro</code> existe déjà, elle sera <strong>supprimée et recréée</strong>. Toutes les données existantes seront perdues.
    </div>

    <form method="POST">
      <button type="submit" name="install" value="1" class="btn btn-primary" style="font-size:1rem">
        🗄️ Lancer l'installation
      </button>
    </form>

  <?php else: ?>
    <!-- Succès -->
    <div style="background:#f0fdf4;border:1px solid #a7f3d0;border-radius:10px;padding:1.25rem;margin-bottom:1.5rem">
      <div style="font-weight:600;color:#065f46;margin-bottom:.875rem">🎉 Comptes de démonstration créés</div>
      <table style="font-size:.875rem;width:100%">
        <tr>
          <td style="padding:.3rem 0;color:#374151"><strong>Admin</strong></td>
          <td><code>admin@shopflow.fr</code></td>
          <td><code>Admin123!</code></td>
        </tr>
        <tr>
          <td style="padding:.3rem 0;color:#374151"><strong>Stock Manager</strong></td>
          <td><code>stock@shopflow.fr</code></td>
          <td><code>Admin123!</code></td>
        </tr>
        <tr>
          <td style="padding:.3rem 0;color:#374151"><strong>Client 1</strong></td>
          <td><code>client@test.fr</code></td>
          <td><code>Client123!</code></td>
        </tr>
        <tr>
          <td style="padding:.3rem 0;color:#374151"><strong>Client 2</strong></td>
          <td><code>jean.durand@mail.fr</code></td>
          <td><code>Client123!</code></td>
        </tr>
      </table>
    </div>

    <div style="display:flex;gap:1rem;flex-wrap:wrap">
      <a href="index.php" class="btn btn-success">🏠 Voir le site</a>
      <a href="admin/" class="btn btn-primary">⚙️ Administration</a>
      <a href="login.php" class="btn btn-outline">🔑 Connexion</a>
    </div>

    <p style="margin-top:1.5rem;font-size:.8rem;color:#9ca3af">
      💡 <strong>Conseil :</strong> Supprimez ce fichier <code>install.php</code> après l'installation en production.
    </p>
  <?php endif; ?>
</div>

</body>
</html>
