<?php
ob_start();   /* ← LA CORRECTION : garde la page « en attente » pour que les redirections (header Location) marchent après un enregistrement */
require_once __DIR__ . '/../../config.php';
require_admin();
$cur = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="fr"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin | <?= SITE_NAME ?></title>
<link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="admin.css">
</head><body class="admin">
<header class="adm-bar"><div class="container adm-nav">
  <a href="index.php" class="adm-logo" aria-label="Tableau de bord"><img src="../assets/img/logo.jpg" alt="<?= e(SITE_NAME) ?>"></a>
  <nav>
    <a href="index.php" class="<?= $cur === 'index.php' ? 'on' : '' ?>">Tableau de bord</a>
    <a href="orders.php" class="<?= in_array($cur, ['orders.php', 'order_view.php']) ? 'on' : '' ?>">Commandes</a>
    <a href="products.php" class="<?= in_array($cur, ['products.php', 'product_form.php']) ? 'on' : '' ?>">Articles</a>
    <a href="categories.php" class="<?= $cur === 'categories.php' ? 'on' : '' ?>">Catégories</a>
    <a href="../index.php" target="_blank">Voir le site</a>
    <a href="logout.php">Déconnexion</a>
  </nav>
</div></header>
<script>
/* Tableaux de l'admin : sur téléphone / tablette, chaque ligne devient une carte
   (on voit tout, sans glisser à droite ou à gauche). Ce script ajoute juste les titres de colonnes. */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('table.t').forEach(function (t) {
    var firstTh = t.querySelector('th'), hr = firstTh ? firstTh.parentNode : null, heads = [];
    if (hr) {
      hr.classList.add('hrow');
      heads = Array.prototype.map.call(hr.children, function (c) { return c.textContent.trim(); });
    }
    t.querySelectorAll('tr').forEach(function (tr) {
      if (tr === hr) return;
      var cells = Array.prototype.slice.call(tr.children);
      var spans = cells.some(function (c) { return c.colSpan > 1; });
      if (spans && cells.length > 1) { tr.classList.add('sumrow'); return; }   /* lignes Livraison / Total */
      if (spans) { cells[0].setAttribute('data-label', ''); return; }           /* « Aucune commande. » */
      var i = 0;
      cells.forEach(function (td) { td.setAttribute('data-label', heads[i] || ''); i += td.colSpan || 1; });
    });
  });
});
</script>
<div class="container adm-main">