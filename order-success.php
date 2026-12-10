<?php
$pageTitle = 'Commande confirmée';
require 'includes/header.php';
$id = (int)($_SESSION['last_order'] ?? 0);
?>
<div class="container"><div class="success">
  <div class="tick"><?= icon('shield') ?></div>
  <h1>Merci pour votre commande !</h1>
  <?php if ($id): ?><p>Commande n° <b>#<?= $id ?></b></p><?php endif; ?>
  <p>Nous vous contacterons très bientôt par téléphone pour confirmer la livraison ou le retrait en magasin.</p>
  <div style="margin-top:2rem;display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
    <a href="shop.php" class="btn btn-primary">Continuer mes achats</a>
    <a href="https://wa.me/<?= SITE_PHONE_INTL ?>" class="btn btn-outline" target="_blank" rel="noopener">Nous écrire sur WhatsApp</a>
  </div>
</div></div>
<?php require 'includes/footer.php'; ?>
