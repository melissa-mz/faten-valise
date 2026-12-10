<?php
$pageTitle = 'Valises de voyage de luxe à Alger';
$isHome = true;
require 'includes/header.php';

// 1. Nouveautés : Uniquement en stock
$featured = db()->query('SELECT * FROM products WHERE (old_price <= price OR old_price IS NULL OR old_price = 0) AND stock > 0 ORDER BY featured DESC, id DESC LIMIT 12')->fetchAll();
$cats = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) n FROM categories c ORDER BY c.sort_order, c.id')->fetchAll();

// 2. Coups de cœur : Uniquement en stock
$best = db()->query(
    'SELECT p.*, COALESCE(SUM(oi.qty), 0) AS sold
       FROM products p
  LEFT JOIN order_items oi ON oi.product_id = p.id
      WHERE p.stock > 0
   GROUP BY p.id
   ORDER BY p.featured DESC, sold DESC, p.id DESC
      LIMIT 3'
)->fetchAll();

// 3. Promotions : Uniquement en stock
$promos = db()->query('SELECT * FROM products WHERE old_price > price AND stock > 0 ORDER BY id DESC LIMIT 8')->fetchAll();
?>
<section class="hero">
  <svg class="hx-path" viewBox="0 0 1440 820" preserveAspectRatio="xMinYMid slice" aria-hidden="true">
    <path id="hxFlight" class="hx-line" d="M-30 700 C 160 840, 420 860, 600 720 S 840 520, 930 330 S 1010 120, 1100 60"/>
    <g class="hx-plane">
      <g transform="scale(.85)">
        <path d="M21 0 C21 -2.4 16 -3 10 -3 H-16 Q-20 -3 -20 0 Q-20 3 -16 3 H10 C16 3 21 2.4 21 0Z"/>
        <path d="M4 -2.5 L-8 -19 H-12.5 L-7 -2.5Z"/>
        <path d="M4 2.5 L-8 19 H-12.5 L-7 2.5Z"/>
        <path d="M-13 -2 L-18.5 -8.5 H-21.5 L-18.5 -2Z"/>
        <path d="M-13 2 L-18.5 8.5 H-21.5 L-18.5 2Z"/>
      </g>
      <animateMotion dur="16s" repeatCount="indefinite" rotate="auto"><mpath href="#hxFlight"/></animateMotion>
      <animate attributeName="opacity" values="0;1;1;0" keyTimes="0;.08;.92;1" dur="16s" repeatCount="indefinite"/>
    </g>
  </svg>

  <div class="hero-text">
    <span class="hx-eyebrow">Boutique de valises <em>El Madania · Alger</em></span>
    <h1 id="heroTitle">FATEN VALISE</h1>
    <p class="hero-sub">Voyagez avec style, partez avec élégance.</p>
    <div class="hero-btns">
      <a href="shop.php" class="btn-discover"><span>Découvrir</span>
        <span class="arr"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M8 7h9v9"/></svg></span>
      </a>
    </div>

    <div class="hx-facts">
      <div class="hx-fact"><i><?= icon('star') ?></i><div><b>4,5 / 5</b><small>Avis Google</small></div></div>
      <div class="hx-fact"><i><?= icon('pin') ?></i><div><b>El Madania</b><small>Retrait en magasin</small></div></div>
      <div class="hx-fact"><i><?= icon('truck') ?></i><div><b>Toute l'Algérie</b><small>Livraison</small></div></div>
    </div>
  </div>

  <div class="hero-art">
    <img src="assets/img/hero.jpg" alt="Valise Faten Valise" fetchpriority="high">
    <div class="hero-badge" aria-hidden="true">
      <svg class="ring" viewBox="0 0 120 120">
        <defs><path id="hbCircle" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0"/></defs>
        <text><textPath href="#hbCircle" textLength="272" lengthAdjust="spacing">VOYAGEZ AVEC STYLE • PARTEZ AVEC ÉLÉGANCE • </textPath></text>
      </svg>
      <span class="core">
        <svg viewBox="0 0 24 24"><rect x="5" y="8" width="14" height="11" rx="2"/><path d="M9 8V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/><path d="M9 12v3M15 12v3"/></svg>
      </span>
    </div>
  </div>

  <a class="hx-scroll" href="#cats" aria-label="Défiler vers les collections"><span>Défiler</span><i></i></a>
</section>

<!-- ========== SECTION COLLECTIONS (CERCLES) ========== -->
<section class="section" id="cats">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Collections</span>
      <h2>Choisissez votre compagnon de voyage</h2>
    </div>
    
    <div class="cat-grid">
      <?php foreach ($cats as $c): $ci = cat_image($c); ?>
        <a class="cat-tile reveal" href="shop.php?cat=<?= (int)$c['id'] ?>">
          
          <div class="cat-circle">
            <?php if ($ci): ?>
              <img src="<?= e($ci) ?>" alt="<?= e($c['name']) ?>" loading="lazy">
            <?php else: ?>
              <div class="cat-placeholder"><?= icon('bag') ?></div>
            <?php endif; ?>
          </div>

          <div class="cat-info">
            <h3><?= e($c['name']) ?></h3>
            <span class="cat-btn">
              <span>Découvrir</span>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M8 7h9v9"/></svg>
            </span>
          </div>
          
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($best): ?>
<!-- ========== BEST SELLERS : NOS COUPS DE CŒUR ========== -->
<section class="best" id="coups-de-coeur">
  <div class="best-frame">

    <div class="best-head reveal">
      <span class="eyebrow">Best sellers</span>
      <h2>Nos coups de cœur</h2>
    </div>

    <div class="best-track" id="bestTrack">
      <?php foreach ($best as $p): $fi = img_url($p); $hasPromo = $p['old_price'] > $p['price']; ?>
        <a class="best-card" href="product.php?id=<?= (int)$p['id'] ?>">

          <div class="best-img">
            <?php if ($fi): ?>
              <img src="<?= e($fi) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            <?php else: ?>
              <div class="ph demo"><?= demo_art($p) ?></div>
            <?php endif; ?>

          <button type="button" class="best-heart" aria-label="Ajouter aux favoris"
  onclick="event.preventDefault();event.stopPropagation();this.classList.toggle('liked');">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
  </svg>
</button>
            <?php if ($fi): ?>
              <?= product_color_dots($p) ?>
            <?php endif; ?>
          </div>

          <div class="best-body">
            <span class="best-name"><?= e($p['name']) ?></span>
            <div class="best-price">
              <span class="now"><?= money($p['price']) ?></span>
              <?php if ($hasPromo): ?>
                <span class="was"><?= money($p['old_price']) ?></span>
                <span class="off">-<?= round((1 - $p['price'] / $p['old_price']) * 100) ?>%</span>
              <?php endif; ?>
            </div>
          </div>

        </a>
      <?php endforeach; ?>
    </div>

    <div class="best-bar"><span id="bestBarFill"></span></div>

  </div>
</section>
<?php endif; ?>

<section class="section" id="produits">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">La sélection</span>
      <h2>Nos Nouveautés</h2>
      <p class="eyebrow" style="margin-top: 1rem; margin-bottom: 0;">Découvrez les dernières pièces de notre collection</p>
    </div>

    <div class="grid" id="homeGrid">
      <?php foreach ($featured as $p): ?>
        <div class="prod reveal" data-cat="<?= (int)$p['category_id'] ?>"><?= product_card($p) ?></div>
      <?php endforeach; ?>
    </div>

    <div class="car-nav" id="homeNav">
      <button type="button" class="car-btn" id="homePrev" aria-label="Précédent">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
      </button>
      <button type="button" class="car-btn" id="homeNext" aria-label="Suivant">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
      </button>
    </div>

    <div class="center"><a href="shop.php" class="btn btn-outline">Voir toute la boutique</a></div>
  </div>
</section>

<section class="section" id="promotions">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Offres du moment</span>
      <h2>Nos Promotions</h2>
      <p class="eyebrow" style="margin-top: 1rem; margin-bottom: 0;">Profitez de nos meilleures réductions</p>
    </div>

    <?php if ($promos): ?>
      <div class="grid" id="promoGrid">
        <?php foreach ($promos as $p): ?>
          <div class="prod reveal"><?= product_card($p) ?></div>
        <?php endforeach; ?>
      </div>

      <div class="car-nav" id="promoNav">
        <button type="button" class="car-btn" id="promoPrev" aria-label="Précédent">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg>
        </button>
        <button type="button" class="car-btn" id="promoNext" aria-label="Suivant">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg>
        </button>
      </div>

      <div class="center"><a href="shop.php?filter=promo" class="btn btn-outline">Voir toutes les promotions</a></div>
    <?php else: ?>
      <div class="empty">Aucune promotion pour le moment.</div>
    <?php endif; ?>
  </div>
</section>

<section class="craft" id="savoir-faire">
  <div class="container">
    <div class="section-head reveal"><span class="eyebrow">L'excellence du voyage</span><h2>Pensées pour durer</h2></div>
    <div class="craft-grid">
      <div class="craft-item reveal"><span class="craft-num">01</span><h3>Coques résistantes</h3>
        <p>Des valises rigides choisies pour encaisser les chocs et garder leur allure, voyage après voyage.</p></div>
      <div class="craft-item reveal"><span class="craft-num">02</span><h3>Mobilité fluide</h3>
        <p>Roulettes multidirectionnelles et poignée télescopique pour avancer sans effort, de l'aéroport à l'hôtel.</p></div>
      <div class="craft-item reveal"><span class="craft-num">03</span><h3>Sécurité</h3>
        <p>Fermetures renforcées et verrouillage sécurisé pour partir l'esprit tranquille.</p></div>
      <div class="craft-item reveal"><span class="craft-num">04</span><h3>Conseil en boutique</h3>
        <p>À El Madania, nous vous aidons à choisir la taille et le modèle adaptés à votre voyage.</p></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Témoignages</span>
      <h2>Ils nous font confiance</h2>
      <p class="rating-line"><b>4,5</b> sur 5 · 23 avis Google</p>
    </div>
    <div class="testi-grid">
      <?php foreach (testimonials() as $t): ?>
        <figure class="testi reveal">
          <div class="stars"><?php for ($i = 1; $i <= 5; $i++) echo '<span class="' . ($i <= $t['stars'] ? 'on' : '') . '">' . icon('star') . '</span>'; ?></div>
          <blockquote><?= e($t['text']) ?></blockquote>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';

  // ✅ GESTION DES COULEURS DANS "NOS COUPS DE CŒUR"
  function initBestColorDots() {
    var dots = document.querySelectorAll('.best-img .card-color-dot');
    dots.forEach(function(dot) {
      dot.addEventListener('click', function(e) {
        e.preventDefault();     // Empêche le lien <a> parent de s'activer
        e.stopPropagation();    // Empêche la propagation du clic
        var img = this.closest('.best-img').querySelector('img');
        if (img && this.dataset.img) {
          img.src = this.dataset.img;
        }
        var siblings = this.parentElement.querySelectorAll('.card-color-dot');
        siblings.forEach(function(s) { s.classList.remove('active'); });
        this.classList.add('active');
      });
    });
  }

  function initCarousel(gridId, prevId, nextId) {
    var grid = document.getElementById(gridId);
    var prev = document.getElementById(prevId);
    var next = document.getElementById(nextId);

    if (!grid || !prev || !next) return;
    if (grid.dataset.carouselReady === '1') return;
    grid.dataset.carouselReady = '1';

    function getCards() { return Array.prototype.slice.call(grid.querySelectorAll(':scope > .prod')); }
    function getMaxScroll() { return Math.max(0, grid.scrollWidth - grid.clientWidth); }

    function getStep() {
      var cards = getCards();
      if (cards.length > 3) {
        var firstRect = cards[0].getBoundingClientRect();
        var fourthRect = cards[3].getBoundingClientRect();
        var distance = fourthRect.left - firstRect.left;
        if (distance > 0) return distance;
      }
      return grid.clientWidth;
    }

    function updateButtons() {
      var max = getMaxScroll();
      var position = Math.max(0, grid.scrollLeft);
      prev.disabled = position <= 2;
      next.disabled = position >= max - 2;
    }

    function move(direction) {
      var max = getMaxScroll();
      if (max <= 2) { updateButtons(); return; }
      var step = getStep();
      var target = Math.max(0, Math.min(grid.scrollLeft + (direction * step), max));
      if (Math.abs(target - grid.scrollLeft) <= 2) { updateButtons(); return; }
      if (typeof grid.scrollTo === 'function') {
        grid.scrollTo({ left: target, behavior: 'smooth' });
      } else {
        grid.scrollLeft = target;
      }
      updateButtons();
    }

    prev.addEventListener('click', function (event) { event.preventDefault(); move(-1); });
    next.addEventListener('click', function (event) { event.preventDefault(); move(1); });
    grid.addEventListener('scroll', updateButtons, { passive: true });
    window.addEventListener('resize', function () { window.setTimeout(updateButtons, 100); });
    window.setTimeout(updateButtons, 100);
    window.setTimeout(updateButtons, 500);
  }

  function initBestBar() {
    var track = document.getElementById('bestTrack');
    var fill = document.getElementById('bestBarFill');
    if (!track || !fill) return;

    function update() {
      var max = track.scrollWidth - track.clientWidth;
      if (max <= 0) {
        fill.style.width = '100%';
        fill.style.transform = 'none';
        return;
      }
      fill.style.width = '38%';
      var w = fill.parentElement.offsetWidth;
      var fw = fill.offsetWidth;
      var maxT = Math.max(0, w - fw);
      var p = Math.min(1, Math.max(0, track.scrollLeft / max));
      fill.style.transform = 'translateX(' + (p * maxT) + 'px)';
    }

    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', function () { window.setTimeout(update, 60); });
    window.setTimeout(update, 100);
    window.setTimeout(update, 400);
  }

  function start() {
    initCarousel('homeGrid', 'homePrev', 'homeNext');
    initCarousel('promoGrid', 'promoPrev', 'promoNext');
    initBestBar();
    initBestColorDots(); // ✅ L'ajout se trouve ici
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
</script>
<?php require 'includes/footer.php'; ?>