<?php
/** @var array $navCats défini dans includes/header.php */
$navCats = $navCats ?? [];
?>
</main>

<section class="social-cards" id="contact">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Retrouvez-nous</span>
      <h2>Venez nous voir, suivez-nous</h2>
    </div>

    <div class="contact-grid">

      <div class="frame map-frame reveal">
        <iframe title="Faten Valise sur Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
          src="https://www.google.com/maps?q=<?= urlencode(MAPS_QUERY) ?>&output=embed"></iframe>
      </div>

      <div class="frame info-card reveal">
        <span class="info-eyebrow">Faten Valise</span>
        <h3 class="info-title">El Madania, Alger</h3>

        <div class="info-row">
          <h4>Adresse</h4>
          <p><?= e(SITE_ADDRESS) ?></p>
        </div>
        <div class="info-row">
          <h4>Téléphone</h4>
          <a class="val" href="tel:+<?= SITE_PHONE_INTL ?>"><?= SITE_PHONE ?></a>
        </div>
        <div class="info-row">
          <h4>Instagram</h4>
          <a class="handle" href="<?= INSTAGRAM_URL ?>" target="_blank" rel="noopener"><?= icon('insta') ?><span>@faten_valise</span></a>
        </div>
        <div class="info-row">
          <h4>TikTok</h4>
          <a class="handle" href="<?= TIKTOK_URL ?>" target="_blank" rel="noopener"><?= icon('tiktok') ?><span>@faten_valise</span></a>
        </div>

        <div class="info-btns">
          <a class="sbtn wa" href="https://wa.me/<?= SITE_PHONE_INTL ?>" target="_blank" rel="noopener"><?= icon('whats') ?>Écrire sur WhatsApp</a>
          <a class="sbtn ig" href="<?= INSTAGRAM_URL ?>" target="_blank" rel="noopener"><?= icon('insta') ?>Suivre sur Instagram</a>
          <a class="sbtn tt" href="<?= TIKTOK_URL ?>" target="_blank" rel="noopener"><?= icon('tiktok') ?>Suivre sur TikTok</a>
        </div>
      </div>

    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a href="index.php" class="logo light">Faten <span>Valise</span></a>
      <p>Des valises, des mallettes et des sacs à dos, choisis avec soin pour accompagner chacun de vos départs.</p>
      <div class="foot-social">
        <a class="ig" href="<?= INSTAGRAM_URL ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icon('insta') ?></a>
        <a class="tt" href="<?= TIKTOK_URL ?>" target="_blank" rel="noopener" aria-label="TikTok"><?= icon('tiktok') ?></a>
        <a class="wa" href="https://wa.me/<?= SITE_PHONE_INTL ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= icon('whats') ?></a>
        <a class="call" href="tel:+<?= SITE_PHONE_INTL ?>" aria-label="Téléphone"><?= icon('phone') ?></a>
      </div>
    </div>
    <div>
      <h4>Boutique</h4>
      <a href="shop.php">Tous les produits</a>
      <?php foreach ($navCats as $c): ?><a href="shop.php?cat=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
    <div>
      <h4>Informations</h4>
      <a href="cart.php">Mon panier</a>
      <a href="checkout.php">Passer commande</a>
      <a href="index.php#contact">Nous trouver</a>
      <a href="admin/login.php">Espace admin</a>
    </div>
    <div>
      <h4>Contact</h4>
      <p class="f-line"><?= icon('pin') ?><?= e(SITE_ADDRESS) ?></p>
      <p class="f-line"><?= icon('phone') ?><?= SITE_PHONE ?></p>
      <p class="f-line"><?= icon('clock') ?><?= SITE_HOURS ?></p>
      <p class="f-line"><?= icon('truck') ?>Retrait en magasin · Livraison</p>
    </div>
  </div>
  <div class="footer-bottom">© <?= date('Y') ?> Faten Valise. Tous droits réservés.</div>
</footer>
<a class="wa-float" href="https://wa.me/<?= SITE_PHONE_INTL ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= icon('whats') ?></a>
<script src="assets/js/main.js"></script>

<!-- =========================================================
     Boules de couleur cliquables (cartes produit + love-card)
     ========================================================= -->
<script>
(function () {
  document.addEventListener('click', function (e) {
    var dot = e.target.closest('.card-color-dot');
    if (!dot) return;

    e.preventDefault();
    e.stopPropagation();

    var card = dot.closest('.card, .love-card');
    if (!card) return;

    var img = card.querySelector('.card-main-img, [data-product-img]');
    if (!img) return;

    var newSrc = dot.getAttribute('data-img');
    if (!newSrc) return;

    img.style.opacity = '0';
    window.setTimeout(function () {
      img.src = newSrc;
      img.style.opacity = '1';
    }, 140);

    card.querySelectorAll('.card-color-dot').forEach(function (d) {
      d.classList.remove('active');
    });
    dot.classList.add('active');
  }, false);
})();
</script>

<!-- =========================================================
     AVION HERO — trajet et échelle dédiés mobile (portrait)
     ========================================================= -->
<script>
(function () {
  var svg  = document.querySelector('.hx-path');
  var path = document.getElementById('hxFlight');
  var inner = document.querySelector('.hx-plane > g');
  if (!svg || !path) return;

  // Trajet desktop (paysage, original)
  var D_PATH = 'M-30 700 C 160 840, 420 860, 600 720 S 840 520, 930 330 S 1010 120, 1100 60';
  // Trajet mobile (portrait) : grand S qui traverse tout le hero
  var M_PATH = 'M-50 520 Q 200 400, 450 80';

  function fix() {
    if (window.innerWidth <= 1100) {
      svg.setAttribute('viewBox', '0 0 400 600');
      svg.setAttribute('preserveAspectRatio', 'xMidYMid slice');
      path.setAttribute('d', M_PATH);
      if (inner) inner.setAttribute('transform', 'scale(1.4)'); // avion 4x plus grand
    } else {
      svg.setAttribute('viewBox', '0 0 1440 820');
      svg.setAttribute('preserveAspectRatio', 'xMinYMid slice');
      path.setAttribute('d', D_PATH);
      if (inner) inner.setAttribute('transform', 'scale(.85)');
    }
  }
  fix();
  window.addEventListener('resize', fix);
})();
</script>
</body>
</html>