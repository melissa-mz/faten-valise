<?php
$pageTitle = 'Mon panier';
require 'includes/header.php';
$lines = cart_lines();
$total = cart_total($lines);
?>
<section class="page-top"><div class="container"><h1>Mon panier</h1><p><?= cart_count() ?> article<?= cart_count() > 1 ? 's' : '' ?></p></div></section>
<div class="container" style="padding-top:2rem">
<?php if (!$lines): ?>
  <div class="empty" style="padding-bottom:6rem"><h2>Votre panier est vide</h2><p style="margin:1rem 0 2rem">Découvrez nos valises et sacs de voyage.</p><a href="shop.php" class="btn btn-primary">Voir la boutique</a></div>
<?php else: ?>
<div class="cart-layout">
  <div>
    <?php foreach ($lines as $l): $p = $l['product']; $img = img_url($p); ?>
    <div class="line">
      <a class="line-img" href="product.php?id=<?= (int)$p['id'] ?>"><?= $img ? '<img src="' . e($img) . '" alt="">' : '<div class="ph" style="height:100%">' . icon('bag') . '</div>' ?></a>
      <div><h3><?= e($p['name']) ?></h3>
        <small><?= e(trim($l['color'] . ($l['size'] ? ' · ' . $l['size'] : ''), ' ·')) ?></small>
        <small><?= money($p['price']) ?> l'unité</small></div>
      <div class="line-side">
        <b><?= money($l['subtotal']) ?></b>
        <form method="post" action="cart_action.php" class="qty">
          <input type="hidden" name="action" value="update"><input type="hidden" name="key" value="<?= e($l['key']) ?>">
          <button type="button" onclick="var i=this.form.qty;i.value=Math.max(1,i.value-1);this.form.submit()">−</button>
          <input type="number" name="qty" value="<?= $l['qty'] ?>" min="1" max="<?= max(1, (int)$p['stock']) ?>" onchange="this.form.submit()">
          <button type="button" onclick="var i=this.form.qty;i.value=Math.min(i.max,+i.value+1);this.form.submit()">+</button>
        </form>
        <form method="post" action="cart_action.php"><input type="hidden" name="action" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>"><button class="rm">Retirer</button></form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <aside class="summary">
    <h3>Récapitulatif</h3>
    <div class="sum-row"><span>Sous-total</span><span><?= money($total) ?></span></div>
    <div class="sum-row"><span>Livraison</span><span>Calculée à l'étape suivante</span></div>
    <div class="sum-row total"><span>Total</span><span><?= money($total) ?></span></div>
    <a href="checkout.php" class="btn btn-primary btn-block" style="margin-top:1.2rem">Passer la commande</a>
    <a href="shop.php" class="btn btn-outline btn-block" style="margin-top:.7rem">Continuer mes achats</a>
  </aside>
</div>
<?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
