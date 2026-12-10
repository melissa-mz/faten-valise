<?php include 'includes/head.php';
$pdo = db();
$orders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$new = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='nouvelle'")->fetchColumn();
$rev = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('annulée')")->fetchColumn();
$prods = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$low = $pdo->query('SELECT id, name, stock FROM products WHERE stock <= 3 ORDER BY stock')->fetchAll();
$last = $pdo->query('SELECT * FROM orders ORDER BY id DESC LIMIT 6')->fetchAll();
?>
<h1>Tableau de bord</h1>
<div class="stats">
  <div class="stat"><small>Commandes</small><b><?= $orders ?></b></div>
  <div class="stat"><small>Nouvelles</small><b><?= $new ?></b></div>
  <div class="stat"><small>Chiffre d'affaires</small><b><?= money($rev) ?></b></div>
  <div class="stat"><small>Articles</small><b><?= $prods ?></b></div>
</div>

<?php include 'includes/foot.php'; ?>
