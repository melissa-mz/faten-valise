<?php
require_once 'config.php';
$st = db()->prepare('SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?');
$st->execute([(int)($_GET['id'] ?? 0)]);
$p = $st->fetch();
if (!$p) { header('Location: shop.php'); exit; }
$pageTitle = $p['name'];
require 'includes/header.php';

$colors = array_filter(array_map('trim', explode(',', $p['colors'])));
$sizes  = array_filter(array_map('trim', explode(',', $p['sizes'])));

// GESTION DES IMAGES MULTIPLES
$images_list = $p['image'] ? array_filter(explode(',', $p['image'])) : [];
$images_urls = [];
foreach ($images_list as $img_name) {
    $u = product_image_url($img_name);
    if ($u) $images_urls[] = $u;
}
$main_img = count($images_urls) > 0 ? $images_urls[0] : '';

// Mapping couleur[i] → image[i] (pour changer d'image au clic sur une boule)
$color_img_map = [];
foreach ($colors as $i => $c) {
    if (isset($images_urls[$i])) $color_img_map[$c] = $images_urls[$i];
}

$specs = ['Matière' => $p['material'], 'Dimensions' => $p['dimensions'], 'Poids' => $p['weight'], 'Roulettes' => $p['wheels'], 'Fermeture' => $p['lock_type']];

// La palette et les helpers color_hex / color_is_light sont dans config.php
$palette = COLOR_PALETTE;
?>
<div class="container product">
  <div class="p-img-gallery">
    <!-- Image Principale -->
    <div class="p-main-img" onclick="openLightbox(0)">
      <?php if ($main_img): ?>
        <img src="<?= e($main_img) ?>" alt="<?= e($p['name']) ?>" id="mainProductImg">
      <?php else: ?>
        <div class="ph" style="height:100%"><?= icon('bag') ?></div>
      <?php endif; ?>
    </div>

    <!-- Vignettes (si plus d'une image) -->
    <?php if (count($images_urls) > 1): ?>
      <div class="p-thumbnails">
        <?php foreach ($images_urls as $index => $url): ?>
          <img src="<?= e($url) ?>"
               class="p-thumb <?= $index === 0 ? 'active' : '' ?>"
               data-url="<?= e($url) ?>"
               data-index="<?= (int)$index ?>"
               onclick="changeMainImage(this, <?= (int)$index ?>)"
               alt="Vignette">
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="p-info">
    <div class="crumbs"><a href="index.php">Accueil</a> / <a href="shop.php">Boutique</a><?php if ($p['cat_name']): ?> / <a href="shop.php?cat=<?= (int)$p['category_id'] ?>"><?= e($p['cat_name']) ?></a><?php endif; ?></div>
    <h1><?= e($p['name']) ?></h1>
    <div class="p-price"><?= money($p['price']) ?><?php if ($p['old_price'] > $p['price']): ?><s><?= money($p['old_price']) ?></s><?php endif; ?></div>
    <p class="p-desc"><?= nl2br(e($p['description'])) ?></p>

    <form id="addForm" action="cart_action.php" method="post">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <?php if ($colors): ?>
      <div class="opt"><label>Couleur</label>
        <div class="swatches color-balls">
          <?php foreach ($colors as $i => $c):
              $hex = color_hex($c);
              $light = color_is_light($hex);
              $img_for_color = $color_img_map[$c] ?? '';
          ?>
            <button type="button" class="sw cball <?= $i === 0 ? 'active' : '' ?>"
                    data-v="<?= e($c) ?>"
                    data-img="<?= e($img_for_color) ?>">
              <span class="dot" style="background: <?= $hex ?>; color: <?= $light ? '#111' : '#fff' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>
              </span>
              <span class="nm"><?= e($c) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="color" value="<?= e(reset($colors)) ?>">
      </div>
      <?php endif; ?>
      <?php if ($sizes): ?>
      <div class="opt"><label>Taille</label>
        <div class="sizes"><?php foreach ($sizes as $i => $s): ?><button type="button" class="sw <?= $i === 0 ? 'active' : '' ?>" data-v="<?= e($s) ?>"><?= e($s) ?></button><?php endforeach; ?></div>
        <input type="hidden" name="size" value="<?= e(reset($sizes)) ?>">
      </div>
      <?php endif; ?>
      <div class="opt"><label>Quantité</label>
        <div class="qty"><button type="button" data-qty="-1">−</button><input type="number" name="qty" id="qtyInput" value="1" min="1" max="<?= max(1, (int)$p['stock']) ?>"><button type="button" data-qty="1">+</button></div>
        <div style="margin-top:.6rem"><?= $p['stock'] > 0 ? '<span class="stock-ok">En stock</span>' : '<span class="stock-no">Épuisé</span>' ?></div>
      </div>
      <?php if ($p['stock'] > 0): ?>
      <div class="buy-row">
        <button class="btn btn-primary" type="submit"><?= icon('bag') ?> Ajouter au panier</button>
        <button class="btn btn-outline" type="button" id="buyNow">Commander maintenant</button>
      </div>
      <?php endif; ?>
    </form>

    <div class="specs">
      <?php foreach ($specs as $k => $v) if ($v !== ''): ?><div><span><?= $k ?></span><b><?= e($v) ?></b></div><?php endif; ?>
      <div><span>Retrait</span><b>En magasin à El Madania</b></div>
    </div>
  </div>
</div>

<!-- LIGHTBOX (PLEIN ÉCRAN) -->
<div id="lightbox" class="lightbox">
  <span class="lb-close" onclick="closeLightbox()">✕</span>
  <button class="lb-prev" onclick="navLightbox(-1)">&#10094;</button>
  <img id="lightboxImg" src="" alt="Plein écran">
  <button class="lb-next" onclick="navLightbox(1)">&#10095;</button>
</div>

<script>
  var allImages = <?= json_encode(array_values($images_urls)) ?>;
  var currentIndex = 0;

  // Met à jour l'image principale + l'état actif des vignettes
  function setMainImageByIndex(index) {
    if (index < 0 || index >= allImages.length) return;
    currentIndex = index;
    var mainImg = document.getElementById('mainProductImg');
    if (mainImg) {
      mainImg.style.opacity = '0';
      setTimeout(function () {
        mainImg.src = allImages[index];
        mainImg.style.opacity = '1';
      }, 120);
    }
    document.querySelectorAll('.p-thumb').forEach(function (t) {
      t.classList.toggle('active', parseInt(t.getAttribute('data-index'), 10) === index);
    });
  }

  function changeMainImage(thumb, index) {
    setMainImageByIndex(index);
  }

  function openLightbox(index) {
    if (allImages.length === 0) return;
    currentIndex = index;
    document.getElementById('lightboxImg').src = allImages[currentIndex];
    document.getElementById('lightbox').style.display = 'flex';
  }
  function closeLightbox() { document.getElementById('lightbox').style.display = 'none'; }
  function navLightbox(dir) {
    currentIndex += dir;
    if (currentIndex >= allImages.length) currentIndex = 0;
    if (currentIndex < 0) currentIndex = allImages.length - 1;
    document.getElementById('lightboxImg').src = allImages[currentIndex];
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeLightbox(); });

  // ── Clic sur une boule de couleur → change l'image principale ──
  document.querySelectorAll('.swatches.color-balls .cball').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var url = btn.getAttribute('data-img');
      if (!url) return;
      var idx = allImages.indexOf(url);
      if (idx !== -1) {
        setMainImageByIndex(idx);
      } else {
        // si l'image n'est pas dans allImages (cas improbable), on force le src
        var mainImg = document.getElementById('mainProductImg');
        if (mainImg) {
          mainImg.style.opacity = '0';
          setTimeout(function () {
            mainImg.src = url;
            mainImg.style.opacity = '1';
          }, 120);
        }
      }
    });
  });
</script>

<?php require 'includes/footer.php'; ?>