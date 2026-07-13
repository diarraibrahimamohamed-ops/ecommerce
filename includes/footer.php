<?php /** Footer AliExpress-inspired */ ?>
</main>

<!-- TRUST BAR -->
<div class="trust-bar">
  <div class="container">
    <div class="trust-items">
      <div class="trust-item">
        <span class="trust-icon"></span>
        <div><strong>Livraison rapide</strong><span>Partout à Bamako</span></div>
      </div>
      <div class="trust-item">
        <span class="trust-icon">🔒</span>
        <div><strong>Paiement à la livraison</strong><span>En espèces au livreur</span></div>
      </div>
      <div class="trust-item">
        <span class="trust-icon"></span>
        <div><strong>Retours gratuits</strong><span>Sous 30 jours</span></div>
      </div>
      <div class="trust-item">
        <span class="trust-icon">🎧</span>
        <div><strong>Support 24/7</strong><span>Chat & téléphone</span></div>
      </div>
      <div class="trust-item">
        <span class="trust-icon">✅</span>
        <div><strong>Produits vérifiés</strong><span>Qualité garantie</span></div>
      </div>
    </div>
  </div>
</div>

<!-- FOOTER -->
<footer>
  <div class="container">
    <div class="footer-body">
      <div>
        <div class="footer-brand-name">Shop<span>Flow</span></div>
        <p>La plateforme e-commerce de référence au Mlai. Qualité premium, paiement à la livraison, livraison rapide.</p>
        <div class="footer-payment mt-3">
          <h5>Livraison & Paiement</h5>
          <div class="footer-payment-icons">
            <div class="pm-badge" style="background:rgba(16,185,129,.15);border-color:rgba(16,185,129,.3);color:#6ee7b7">
               Livraison coursier
            </div>
            <div class="pm-badge" style="background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.12);color:rgba(255,255,255,.7)">
               Espèces à la réception
            </div>
          </div>
        </div>
      </div>
      <div class="footer-col">
        <h4>Catalogue</h4>
        <?php foreach (get_categories() as $cat): ?>
          <a href="<?= APP_URL ?>/catalogue.php?category=<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
        <a href="<?= APP_URL ?>/catalogue.php">Tous les produits</a>
      </div>
      <div class="footer-col">
        <h4>Mon compte</h4>
        <a href="<?= APP_URL ?>/account.php">Mon profil</a>
        <a href="<?= APP_URL ?>/orders.php">Mes commandes</a>
        <a href="<?= APP_URL ?>/cart.php">Mon panier</a>
        <a href="<?= APP_URL ?>/login.php">Connexion</a>
        <a href="<?= APP_URL ?>/register.php">Créer un compte</a>
      </div>
      <div class="footer-col">
        <h4>Aide & Info</h4>
        <a href="#">Centre d'aide</a>
        <a href="#">Livraison & Retours</a>
        <a href="#">Comment payer ?</a>
        <a href="#">Confidentialité</a>
        <a href="#">CGV</a>
        <a href="#">Nous contacter</a>
      </div>
    </div>
  </div>
  <div style="border-top:1px solid rgba(255,255,255,.08)">
    <div class="container">
      <div class="footer-bottom">
        <span>© <?= date('Y') ?> ShopFlow. Tous droits réservés.</span>
        <span>🏍 Livraison à domicile &nbsp;•&nbsp;  Paiement à la réception &nbsp;•&nbsp;  Retours gratuits</span>
      </div>
    </div>
  </div>
</footer>

<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>
