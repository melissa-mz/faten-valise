<?php include 'includes/head.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $st = db()->prepare('SELECT image FROM products WHERE id = ?'); $st->execute([(int)$_POST['id']]);
    $imgs = (string)$st->fetchColumn();
    db()->prepare('DELETE FROM products WHERE id = ?')->execute([(int)$_POST['id']]);
    // l'article peut avoir PLUSIEURS photos (séparées par des virgules) : on les efface toutes du disque,
    // mais seulement celles envoyées depuis l'admin (nom p_...)
    foreach (array_filter(array_map('trim', explode(',', $imgs))) as $fn) {
        $fn = basename($fn);
        if (strpos($fn, 'p_') === 0) {
            foreach ([__DIR__ . '/../assets/img/products/', __DIR__ . '/../uploads/'] as $d) if (is_file($d . $fn)) @unlink($d . $fn);
        }
    }
    header('Location: products.php'); exit;
}
$rows = db()->query('SELECT p.*, c.name cat FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetchAll();
?>
<div class="top-row"><h1>Articles</h1><a class="btn btn-primary" href="product_form.php">+ Ajouter un article</a></div>
<div class="panel"><table class="t" id="prodTable">
<tr><th></th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Vedette</th><th></th></tr>
<?php foreach ($rows as $p): $i = img_url($p); ?>
<tr class="prow"><td><?php if ($i): ?><img class="thumb" src="../<?= e($i) ?>" alt=""><?php else: ?><div class="thumb"></div><?php endif; ?></td>
<td><b><?= e($p['name']) ?></b></td><td><?= e($p['cat'] ?? '—') ?></td><td><?= money($p['price']) ?></td><td><?= (int)$p['stock'] ?></td><td><?= $p['featured'] ? '★' : '' ?></td>
<td class="act"><a href="product_form.php?id=<?= $p['id'] ?>">Modifier</a>
<form method="post" onsubmit="return confirm('Supprimer cet article ?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="del">Supprimer</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7">Aucun article.</td></tr><?php endif; ?></table></div>

<!-- « Voir la suite » : on affiche les 5 derniers articles, puis 5 de plus à chaque clic -->
<div class="more-wrap" id="moreWrap" style="display:none">
  <button type="button" class="btn btn-outline" id="moreBtn">Voir la suite</button>
  <span class="count" id="moreCount"></span>
</div>
<script>
(function () {
  var STEP = 5;
  var rows = Array.prototype.slice.call(document.querySelectorAll('#prodTable tr.prow'));
  var wrap = document.getElementById('moreWrap'), btn = document.getElementById('moreBtn'), count = document.getElementById('moreCount');
  var shown = STEP;
  function apply() {
    rows.forEach(function (r, i) { r.classList.toggle('is-hidden', i >= shown); });
    var total = rows.length, visible = Math.min(shown, total);
    wrap.style.display = total > STEP ? 'flex' : 'none';
    count.textContent = visible + ' sur ' + total + ' articles';
    btn.style.display = shown >= total ? 'none' : '';
  }
  btn.addEventListener('click', function () { shown += STEP; apply(); });
  apply();
})();
</script>
<?php include 'includes/foot.php'; ?>