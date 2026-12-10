<?php include 'includes/head.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    if ($a === 'add' && trim($_POST['name'] ?? '') !== '') db()->prepare('INSERT INTO categories (name) VALUES (?)')->execute([trim($_POST['name'])]);
    if ($a === 'rename' && trim($_POST['name'] ?? '') !== '') db()->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([trim($_POST['name']), (int)$_POST['id']]);
    if ($a === 'delete') db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$_POST['id']]);
    header('Location: categories.php'); exit;
}
$cats = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) n FROM categories c ORDER BY c.id')->fetchAll();
?>
<h1>Catégories</h1>
<div class="panel"><form method="post" style="display:flex;gap:.8rem;flex-wrap:wrap"><input type="hidden" name="action" value="add"><div class="field" style="margin:0;flex:1;min-width:220px"><input name="name" placeholder="Nouvelle catégorie" required></div><button class="btn btn-primary">Ajouter</button></form></div>
<div class="panel"><table class="t">
<?php foreach ($cats as $c): ?><tr>
<td><form method="post" style="display:flex;gap:.5rem"><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= $c['id'] ?>"><input name="name" value="<?= e($c['name']) ?>" style="padding:.5rem .8rem;border:1.5px solid var(--line);border-radius:10px;font:inherit"><button class="btn btn-outline btn-sm">Renommer</button></form></td>
<td><?= (int)$c['n'] ?> article(s)</td>
<td class="act"><form method="post" onsubmit="return confirm('Supprimer cette catégorie ? Les articles resteront sans catégorie.')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="del">Supprimer</button></form></td></tr><?php endforeach; ?></table></div>
<?php include 'includes/foot.php'; ?>
