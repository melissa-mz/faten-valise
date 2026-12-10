<?php
require_once __DIR__ . '/../config.php';
$pageTitle = $pageTitle ?? SITE_NAME;
$isHome = $isHome ?? false;
$cur = basename($_SERVER['SCRIPT_NAME']);
$onShop = ($cur === 'shop.php');
$isNew  = $onShop && (($_GET['filter'] ?? '') === 'new');
$isPromo = $onShop && (($_GET['filter'] ?? '') === 'promo');
$isPack = $onShop && isset($_GET['pack']);
$isCat  = $onShop && isset($_GET['cat']);
try { $navCats = db()->query('SELECT * FROM categories ORDER BY id')->fetchAll(); } catch (Throwable $t) { $navCats = []; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= SITE_NAME ?></title>
<meta name="description" content="Faten Valise, magasin de valises, sacs à dos et sacs de voyage à El Madania, Alger. Retrait en magasin et livraison.">
<link rel="icon" type="image/x-icon" href="assets/img/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
<!-- ✅ MODE SOMBRE : anti-flash blanc -->
<script>try{if(localStorage.getItem('theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}</script>
<link rel="stylesheet" href="assets/css/style.css?v=6">
</head>
<body class="<?= $isHome ? 'home' : '' ?>">
<header class="site-header solid" id="header">
  <div class="container nav">
    <button class="icon-btn menu-btn" id="menuBtn" aria-label="Menu"><?= icon('menu') ?></button>
    <a href="index.php" class="logo" aria-label="Faten Valise, accueil"><img src="assets/img/logo.jpg" alt="Faten Valise"></a>
    <nav class="main-nav" id="mainNav">
      <button class="icon-btn close-btn" id="closeBtn" aria-label="Fermer"><?= icon('close') ?></button>
      <a href="index.php" class="<?= $cur === 'index.php' ? 'active' : '' ?>">Accueil</a>
      <a href="shop.php" class="<?= ($onShop && !$isNew && !$isPromo && !$isPack && !$isCat) ? 'active' : '' ?>">Collections</a>
      <a href="shop.php?filter=new" class="<?= $isNew ? 'active' : '' ?>">Nouveautés</a>
      <a href="shop.php?filter=promo" class="<?= $isPromo ? 'active' : '' ?>">Promotions</a>
      <div class="has-drop">
        <button type="button" class="drop-btn" aria-haspopup="true">Catégories
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div class="drop-menu">
          <?php foreach ($navCats as $c): ?>
            <a href="shop.php?cat=<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
          <a href="shop.php?pack=1" class="drop-pack">Packs</a>
        </div>
      </div>
      <a href="index.php#contact">Contact</a>
    </nav>
    <div class="nav-actions">
      <!-- ✅ MODE SOMBRE : bouton lune / soleil -->
      <button type="button" class="icon-btn theme-btn" id="themeBtn" aria-label="Changer de thème" title="Mode sombre / clair">
        <svg class="ico-moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
        <svg class="ico-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      
      <!-- ✅ NOUVELLE BULLE DE RECHERCHE -->
      <div class="search-wrapper">
        <button type="button" class="icon-btn" id="searchBtn" aria-label="Rechercher"><?= icon('search') ?></button>
        
        <form action="shop.php" method="get" class="search-popover" id="searchPopover">
          <input type="search" name="q" placeholder="Rechercher..." autocomplete="off" id="searchInput">
          <button type="button" class="search-close" id="searchCloseBtn" aria-label="Fermer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
          </button>
        </form>
      </div>

      <a href="cart.php" class="icon-btn cart-link" aria-label="Panier"><?= icon('bag') ?><span class="cart-badge" id="cartBadge"><?= cart_count() ?></span></a>
      <a href="admin/login.php" class="admin-link" aria-label="Connexion admin" title="Admin">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1" fill="currentColor" stroke="none"/></svg>
      </a>
    </div>
  </div>
</header>

<script>
/* menu « Catégories » */
document.querySelectorAll('.has-drop .drop-btn').forEach(function (b) {
  b.addEventListener('click', function (e) { e.stopPropagation(); b.parentElement.classList.toggle('open'); });
});
document.addEventListener('click', function () {
  document.querySelectorAll('.has-drop.open').forEach(function (d) { d.classList.remove('open'); });
});

/* ✅ MODE SOMBRE */
(function () {
  var btn = document.getElementById('themeBtn');
  if (!btn) return;
  function toggleTheme() {
    var root = document.documentElement;
    var isDark = root.getAttribute('data-theme') === 'dark';
    if (isDark) { root.removeAttribute('data-theme'); }
    else { root.setAttribute('data-theme', 'dark'); }
    try { localStorage.setItem('theme', isDark ? 'light' : 'dark'); } catch (e) {}
  }
  btn.addEventListener('click', toggleTheme);
})();

/* ✅ RECHERCHE : OUVERTURE / FERMETURE DE LA BULLE */
(function() {
  var searchBtn = document.getElementById('searchBtn');
  var searchPopover = document.getElementById('searchPopover');
  var searchCloseBtn = document.getElementById('searchCloseBtn');
  var searchInput = document.getElementById('searchInput');

  if (searchBtn && searchPopover) {
    // Ouvrir / Fermer avec la loupe
    searchBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      searchPopover.classList.toggle('open');
      if (searchPopover.classList.contains('open')) {
        setTimeout(function() { if(searchInput) searchInput.focus(); }, 150);
      }
    });

    // Fermer avec le bouton X
    if (searchCloseBtn) {
      searchCloseBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        searchPopover.classList.remove('open');
      });
    }

    // Fermer en cliquant n'importe où ailleurs
    document.addEventListener('click', function(e) {
      if (searchPopover.classList.contains('open') && 
          !searchPopover.contains(e.target) && 
          !searchBtn.contains(e.target)) {
        searchPopover.classList.remove('open');
      }
    });
  }
})();
</script>
<div class="nav-overlay" id="navOverlay"></div>
<div class="toast" id="toast"></div>
<main>