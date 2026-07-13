<?php
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

session_start_secure();
if (is_logged_in()) redirect(APP_URL.'/');

$error = '';
$next  = trim($_GET['next'] ?? '');

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf()) { $error = 'Token invalide.'; }
    else {
        $user = login(trim($_POST['email']??''), $_POST['password']??'');
        if ($user) {
            redirect(($next && str_starts_with($next, APP_URL)) ? $next : APP_URL.'/');
        } else {
            $error = 'Email ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — <?= APP_NAME ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <style>
    /* Configuration de la palette de couleurs de ShopFlow */
    :root {
      --primary: #ff6600;          /* Ton orange par défaut */
      --primary-dark: #d45500;     /* Pour l'effet au survol des boutons */
      --gold: #ffc220;             /* L'or ambré du logo */
      --bg: #f8fafc;               /* Fond de page moderne (slate-50) */
      --text-main: #0f172a;        /* Texte principal ultra-lisible (slate-900) */
      --text-muted: #64748b;       /* Texte secondaire (slate-500) */
      --border-color: #e2e8f0;    /* Bordures des inputs (slate-200) */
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
      flex-direction: column;
    }

    a {
      transition: color 0.2s ease;
    }

    /* Header Global */
    .navbar {
      background-color: #111827; /* Fond sombre premium pour détacher l'en-tête */
      height: 56px;
      display: flex;
      align-items: center;
      border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 24px;
      width: 100%;
    }

    .nav-brand {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
    }

    .logo-badge {
      background-color: white;
      color: #111827;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 900;
      font-size: 1rem;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .brand-text {
      color: white;
      font-size: 1.2rem;
      font-weight: 800;
      letter-spacing: -0.5px;
    }

    .brand-highlight {
      color: var(--gold);
    }

    /* Zone principale de l'écran de connexion */
    .main-layout {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 24px;
    }

    .auth-card {
      display: grid;
      grid-template-columns: 1.1fr 1fr;
      max-width: 960px;
      width: 100%;
      background: white;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.08);
    }

    /* Panneau Visuel (Gauche) */
    .visual-panel {
      background: linear-gradient(135deg, #1a0500 0%, #5c1000 50%, var(--primary) 100%);
      padding: 56px 48px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      position: relative;
      overflow: hidden;
    }

    /* Cercles de lumière décoratifs */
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

    .visual-desc {
      color: rgba(255, 255, 255, 0.75);
      font-size: 0.95rem;
      line-height: 1.6;
      margin-bottom: 32px;
    }

    .features-container {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .feature-card {
      display: flex;
      align-items: center;
      gap: 14px;
      background: rgba(255, 255, 255, 0.07);
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 12px;
      padding: 14px 18px;
    }

    .feature-icon-wrapper {
      font-size: 1.4rem;
      display: flex;
      align-items: center;
    }

    .feature-heading {
      color: white;
      font-weight: 700;
      font-size: 0.9rem;
      margin-bottom: 2px;
    }

    .feature-sub {
      color: rgba(255, 255, 255, 0.55);
      font-size: 0.78rem;
    }

    /* Panneau Formulaire (Droite) */
    .form-panel {
      padding: 56px 48px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      background-color: white;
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

    /* Traitement de l'erreur PHP */
    .alert-error {
      background-color: #fef2f2;
      color: #991b1b;
      border: 1px solid #fca5a5;
      padding: 12px 16px;
      border-radius: 10px;
      font-size: 0.88rem;
      font-weight: 500;
      margin-bottom: 20px;
    }

    /* Groupes & éléments de formulaires */
    .form-group {
      margin-bottom: 20px;
    }

    .form-label {
      display: block;
      font-size: 0.85rem;
      font-weight: 600;
      color: #334155;
      margin-bottom: 8px;
    }

    .label-split {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .inline-link {
      font-weight: 500;
      color: var(--primary);
      text-decoration: none;
    }

    .inline-link:hover {
      text-decoration: underline;
      color: var(--primary-dark);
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

    /* Style du bouton de connexion */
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
      margin-top: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      transition: all 0.2s ease;
    }

    .btn-submit:hover {
      background-color: var(--primary-dark);
      transform: translateY(-1px);
    }

    .btn-submit:active {
      transform: translateY(0);
    }

    /* Pied de page du formulaire */
    .form-footer {
      text-align: center;
      margin-top: 24px;
      font-size: 0.9rem;
      color: var(--text-muted);
    }

    .back-link-wrapper {
      text-align: center;
      margin-top: 16px;
    }

    .back-link {
      font-size: 0.82rem;
      color: var(--text-muted);
      text-decoration: none;
    }

    .back-link:hover {
      color: var(--text-main);
    }

    /* Responsive : Pivot complet pour les écrans mobiles */
    @media (max-width: 840px) {
      .auth-card {
        grid-template-columns: 1fr;
        max-width: 460px;
      }
      .visual-panel {
        padding: 40px 32px;
      }
      .form-panel {
        padding: 40px 32px;
      }
    }
  </style>
</head>
<body>

<!-- Header minimal -->
<nav class="navbar">
  <div class="container">
    <a href="<?= APP_URL ?>/" class="nav-brand">
      <div class="logo-badge">S</div>
      <span class="brand-text">Shop<span class="brand-highlight">Flow</span></span>
    </a>
  </div>
</nav>

<div class="main-layout">
  <div class="auth-card">

    <!-- Côté visuel -->
    <div class="visual-panel">
      <div class="circle-top"></div>
      <div class="circle-bottom"></div>
      
      <div class="visual-inner">
        <div class="visual-emoji">🛒</div>
        <h2 class="visual-title">
          Bienvenue sur<br><span class="brand-highlight">ShopFlow</span>
        </h2>
        <p class="visual-desc">
          Commandez en ligne, recevez chez vous et payez en espèces à la livraison. Simple et sans risque.
        </p>
        
        <div class="features-container">
          <div class="feature-card">
            <div class="feature-icon-wrapper">📍</div>
            <div>
              <div class="feature-heading">Livraison à domicile</div>
              <div class="feature-sub">Partout en Afrique de l'Ouest</div>
            </div>
          </div>
          <div class="feature-card">
            <div class="feature-icon-wrapper">💵</div>
            <div>
              <div class="feature-heading">Paiement à la réception</div>
              <div class="feature-sub">En espèces, au moment de la livraison</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Côté formulaire -->
    <div class="form-panel">
      <h1 class="form-title">Connexion</h1>
      <p class="form-subtitle">Accédez à votre espace personnel</p>

      <?php if ($error): ?>
        <div class="alert-error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php<?= $next ? '?next='.urlencode($next) : '' ?>" data-validate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        
        <div class="form-group">
          <label class="form-label">Adresse email</label>
          <input type="email" name="email" class="form-control" required autofocus
                 placeholder="vous@example.com" value="<?= e($_POST['email']??'') ?>">
        </div>
        
        <div class="form-group">
          <label class="form-label label-split">
            <span>Mot de passe</span>
            <a href="#" class="inline-link" style="font-weight: 400;">Oublié ?</a>
          </label>
          <input type="password" name="password" class="form-control" required placeholder="••••••••">
        </div>
        
        <button type="submit" class="btn-submit">
          Se connecter →
        </button>
      </form>

      <p class="form-footer">
        Pas encore de compte ?
        <a href="register.php" class="inline-link" style="font-weight: 700;">Créer un compte</a>
      </p>
      <div class="back-link-wrapper">
        <a href="<?= APP_URL ?>/" class="back-link">← Retour à l'accueil</a>
      </div>
    </div>

  </div>
</div>

<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
