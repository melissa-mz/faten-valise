<?php
$pageTitle = 'Boutique';
require 'includes/header.php';

$cat = (int)($_GET['cat'] ?? 0);
$q = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'new';
$filter = $_GET['filter'] ?? ''; // <-- NOUVEAU : on récupère le filtre

$cats = db()->query('SELECT * FROM categories ORDER BY id')->fetchAll();

$sql = 'SELECT * FROM products WHERE 1'; $args = [];

// Filtre par catégorie
if ($cat) { $sql .= ' AND category_id = ?'; $args[] = $cat; }

// Filtre par recherche
if ($q !== '') { $sql .= ' AND (name LIKE ? OR description LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }

// NOUVEAU : Filtre Nouveautés (sans les promos)
if ($filter === 'new') { 
    $sql .= ' AND (old_price <= price OR old_price IS NULL OR old_price = 0)'; 
} 
// NOUVEAU : Filtre Promotions (uniquement les soldes)
elseif ($filter === 'promo') { 
    $sql .= ' AND old_price > price'; 
}

$order = ['new' => 'id DESC', 'asc' => 'price ASC', 'desc' => 'price DESC'][$sort] ?? 'id DESC';
$st = db()->prepare("$sql ORDER BY $order"); $st->execute($args);
$products = $st->fetchAll();
?>

<section class="page-top">
  <div class="container">
    <h1>
      <?php 
        if ($filter === 'new') echo 'Nos Nouveautés';
        elseif ($filter === 'promo') echo 'Nos Promotions';
        elseif ($q !== '') echo 'Résultats pour « ' . e($q) . ' »';
        else echo 'Notre boutique';
      ?>
    </h1>
    
    <!-- Les boutons de filtres rapides -->
    <div class="filters center-f" style="margin-top: 2rem;">
      <a href="shop.php" class="chip <?= empty($filter) && empty($cat) && $q === '' ? 'active' : '' ?>">Tous</a>
      <a href="shop.php?filter=new" class="chip <?= $filter === 'new' ? 'active' : '' ?>">Nouveautés</a>
      <a href="shop.php?filter=promo" class="chip <?= $filter === 'promo' ? 'active' : '' ?>">Promotions</a>
    </div>
  </div>
</section>

<section class="container" style="padding-bottom:5rem">
  <?php if (!$products): ?>
    <div class="empty"><h2>Aucun article trouvé</h2><p>Essayez une autre catégorie ou un autre filtre.</p></div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($products as $p): ?>
        <div><?= product_card($p) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>