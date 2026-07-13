<?php
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

session_start_secure();

// Redirection immédiate si déjà connecté
if (is_logged_in()) {
    redirect(APP_URL . '/');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Token de sécurité invalide. Veuillez réessayer.';
    } else {
        // Nettoyage et normalisation des entrées
        $fn  = trim($_POST['first_name'] ?? '');
        $ln  = trim($_POST['last_name']  ?? '');
        $em  = trim($_POST['email']      ?? '');
        $pw  = $_POST['password']        ?? '';
        $pw2 = $_POST['password_confirm'] ?? '';
        $phone = trim($_POST['phone']    ?? '');

        // Validations des champs obligatoires
        if ($fn === '') $errors[] = 'Le prénom est requis.';
        if ($ln === '') $errors[] = 'Le nom est requis.';
        
        // Validation et normalisation de l'email
        if (!filter_var($em, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'L\'adresse email saisie est invalide.';
        } else {
            $em = strtolower($em); // Évite les doublons de casse en BDD
        }

        // Validation de la complexité du mot de passe
        if (strlen($pw) < 8) {
            $errors[] = 'Le mot de passe doit faire au moins 8 caractères.';
        }
        if ($pw !== $pw2) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        // Si aucune erreur, tentative d'inscription
        if (empty($errors)) {
            try {
                $uid = register_user([
                    'first_name' => $fn,
                    'last_name'  => $ln,
                    'email'      => $em,
                    'password'   => $pw, // À hacher dans register_user() via password_hash
                    'phone'      => $phone,
                ]);

                // Redirection impérative et obligatoire vers login.php après inscription réussie
                if ($uid) {
                    flash('success', 'Compte créé avec succès ! Veuillez vous connecter.');
                    redirect(APP_URL . '/login.php');
                } else {
                    $errors[] = 'Une erreur est survenue lors de la création de votre compte.';
                }

            } catch (RuntimeException $e) {
                // Captive les erreurs de contraintes d'intégrité (ex: email dupliqué)
                $errors[] = $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Créer un compte — <?= e(APP_NAME) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <style>
    /* Configuration globale calquée sur ShopFlow Login */
    :root {
      --primary: #ff6600;          /* Ton orange par défaut */
      --primary-dark: #d45500;     /* Effet au survol */
      --gold: #ffc220;             /* L'or ambré du logo */
      --bg: #f8fafc;               /* Fond de page moderne (slate-50) */
      --text-main: #0f172a;        /* Texte principal (slate-900) */
      --text-muted: #64748b;       /* Texte secondaire (slate-500) */
      --border-color: #e2e8f0;    /* Bordures des inputs (slate-200) */
      --error-bg: #fef2f2;        /* Alerte erreur fond */
      --error-text: #991b1b;      /* Alerte erreur texte */
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', sans-serif;
      background-color: var(--bg);
      color: var(--text-main);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 24px;
    }

    /* Grand conteneur de la carte d'authentification */
    .auth-card {
      display: grid;
      grid-template-columns: 1fr 1.2fr;
      max-width: 1020px;
      width: 100%;
      background: white;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.08);
    }

    /* Côté visuel (Gauche) */
    .visual-panel {
      background: linear-gradient(135deg, #1a0500 0%, #5c1000 50%, var(--primary) 100%);
      padding: 56px 48px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }

    /* Cercles de lumière d'ambiance */
    .circle-top {
      position: absolute;
      top: -40px;
      right: -40px;
      width: 200px;
      height: 200px;
      background: rgba(255, 194, 32, 0.1);
      border-radius: 50%;
    }

    .circle-bottom {
      position: absolute;
      bottom: -60px;
      left: -30px;
      width: 160px;
      height: 160px;
      background: rgba(255, 102, 0, 0.1);
      border-radius: 50%;
    }

    .visual-inner {
      position: relative;
      z-index: 2;
    }

    .visual-emoji {
      font-size: 2.5rem;
      margin-bottom: 20px;
    }

    .visual-title {
      color: white;
      font-size: 1.85rem;
      font-weight: 800;
      margin-bottom: 14px;
      line-height: 1.25;
    }

    .brand-highlight {
      color: var(--gold);
    }

    .visual-desc {
      color: rgba(255, 255, 255, 0.75);
      font-size: 0.95rem;
      line-height: 1.6;
      margin-bottom: 32px;
    }

    .features-list {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .feature-item {
      display: flex;
      gap: 12px;
      align-items: center;
      color: rgba(255, 255, 255, 0.85);
      font-size: 0.9rem;
    }

    .feature-check {
      color: var(--gold);
      font-weight: 800;
      font-size: 1.1rem;
    }

    /* Côté formulaire (Droite) */
    .form-panel {
      padding: 56px 48px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      background-color: white;
    }

    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: var(--primary);
      font-weight: 600;
      margin-bottom: 24px;
      text-decoration: none;
      font-size: 0.9rem;
      align-self: flex-start;
    }

    .back-link:hover {
      color: var(--primary-dark);
      text-decoration: underline;
    }

    .form-title {
      font-size: 1.65rem;
      font-weight: 800;
      color: var(--text-main);
      margin-bottom: 6px;
      letter-spacing: -0.5px;
    }

    .form-subtitle {
      color: var(--text-muted);
      font-size: 0.9rem;
      margin-bottom: 28px;
    }

    /* Zone des messages d'erreurs */
    .errors-container {
      margin-bottom: 24px;
    }

    .alert-error {
      background-color: var(--error-bg);
      color: var(--error-text);
      border: 1px solid #fca5a5;
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 0.85rem;
      font-weight: 500;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    /* Organisation des formulaires */
    .form-group {
      margin-bottom: 18px;
    }

    /* Alignement de 2 champs sur une ligne */
    .form-row-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    .form-label {
      display: block;
      font-size: 0.85rem;
      font-weight: 600;
      color: #334155;
      margin-bottom: 8px;
    }

    .form-control {
      width: 100%;
      padding: 12px 16px;
      font-size: 0.95rem;
      border: 1px solid var(--border-color);
      border-radius: 10px;
      color: var(--text-main);
      background-color: #ffffff;
      outline: none;
      transition: all 0.2s ease;
    }

    .form-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(255, 102, 0, 0.12);
    }

    .form-control::placeholder {
      color: #94a3b8;
    }

    .form-hint {
      font-size: 0.78rem;
      color: var(--text-muted);
      margin-top: 4px;
    }

    /* Bouton principal */
    .btn-submit {
      width: 100%;
      background-color: var(--primary);
      color: white;
      border: none;
      padding: 14px;
      font-size: 0.95rem;
      font-weight: 700;
      border-radius: 10px;
      cursor: pointer;
      margin-top: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.2s ease;
    }

    .btn-submit:hover {
      background-color: var(--primary-dark);
      transform: translateY(-1px);
    }

    .btn-submit:active {
      transform: translateY(0);
    }

    /* Liens en bas de page */
    .form-footer {
      text-align: center;
      margin-top: 24px;
      font-size: 0.9rem;
      color: var(--text-muted);
    }

    .inline-link {
      font-weight: 700;
      color: var(--primary);
      text-decoration: none;
    }

    .inline-link:hover {
      text-decoration: underline;
      color: var(--primary-dark);
    }

    /* Responsive : Transformation pour tablettes et smartphones */
    @media (max-width: 880px) {
      body {
        padding: 20px 16px;
      }
      .auth-card {
        grid-template-columns: 1fr;
        max-width: 520px;
      }
      .visual-panel {
        display: none; /* Masque le visuel sur petit écran pour laisser place au formulaire */
      }
      .form-panel {
        padding: 40px 24px;
      }
    }

    @media (max-width: 480px) {
      .form-row-2 {
        grid-template-columns: 1fr; /* Les champs côte à côte s'empilent sur les petits écrans */
        gap: 0;
      }
    }
  </style>
</head>
<body>

<div class="auth-card">
  
  <!-- Côté visuel -->
  <div class="visual-panel">
    <div class="circle-top"></div>
    <div class="circle-bottom"></div>
    
    <div class="visual-inner">
      <div class="visual-emoji">✨</div>
      <h2 class="visual-title">
        Rejoignez <span class="brand-highlight"><?= e(APP_NAME) ?></span>
      </h2>
      <p class="visual-desc">
        Créez votre compte et bénéficiez de tous les avantages : suivi de commandes, historique, livraison rapide.
      </p>
      
      <div class="features-list">
        <div class="feature-item">
          <span class="feature-check">✓</span> Suivi de vos commandes en temps réel
        </div>
        <div class="feature-item">
          <span class="feature-check">✓</span> Historique d'achats complet
        </div>
        <div class="feature-item">
          <span class="feature-check">✓</span> Offres exclusives membres
        </div>
      </div>
    </div>
  </div>

  <!-- Côté formulaire -->
  <div class="form-panel">
    <a href="<?= e(APP_URL) ?>/" class="back-link">
      ← Retour au site
    </a>

    <h1 class="form-title">Créer un compte</h1>
    <p class="form-subtitle">Rejoignez des milliers de clients satisfaits.</p>

    <?php if (!empty($errors)): ?>
      <div class="errors-container">
          <?php foreach ($errors as $err): ?>
            <div class="alert-error">
              <span>⚠️</span> <?= e($err) ?>
            </div>
          <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="register.php" data-validate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="form-row-2">
        <div class="form-group">
          <label class="form-label">Prénom *</label>
          <input type="text" name="first_name" class="form-control" required
                 value="<?= e($_POST['first_name'] ?? '') ?>" placeholder="Marie">
        </div>
        <div class="form-group">
          <label class="form-label">Nom *</label>
          <input type="text" name="last_name" class="form-control" required
                 value="<?= e($_POST['last_name'] ?? '') ?>" placeholder="Dupont">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" required autofocus
               value="<?= e($_POST['email'] ?? '') ?>" placeholder="vous@example.com">
      </div>

      <div class="form-group">
        <label class="form-label">Téléphone</label>
        <input type="tel" name="phone" class="form-control"
               value="<?= e($_POST['phone'] ?? '') ?>" placeholder="+33 6 00 00 00 00">
      </div>

      <div class="form-row-2">
        <div class="form-group">
          <label class="form-label">Mot de passe *</label>
          <input type="password" name="password" class="form-control" required
                 placeholder="8 car. min." minlength="8">
          <p class="form-hint">Au moins 8 caractères</p>
        </div>
        <div class="form-group">
          <label class="form-label">Confirmer *</label>
          <input type="password" name="password_confirm" class="form-control" required
                 placeholder="Répéter le mot de passe">
        </div>
      </div>

      <button type="submit" class="btn-submit">
        Créer mon compte →
      </button>
    </form>

    <p class="form-footer">
      Déjà inscrit ?
      <a href="login.php" class="inline-link">Se connecter</a>
    </p>
  </div>

</div>

<script src="<?= e(APP_URL) ?>/assets/js/app.js"></script>
</body>
</html>


