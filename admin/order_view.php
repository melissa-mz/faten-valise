<?php include 'includes/head.php';
$id = (int)($_GET['id'] ?? 0);
$sts = ['nouvelle', 'confirmée', 'expédiée', 'livrée', 'annulée'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (in_array($_POST['status'] ?? '', $sts, true)) db()->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$_POST['status'], $id]);
    header('Location: order_view.php?id=' . $id); exit;
}
$st = db()->prepare('SELECT * FROM orders WHERE id = ?'); $st->execute([$id]); $o = $st->fetch();
if (!$o) { header('Location: orders.php'); exit; }
$it = db()->prepare('SELECT oi.*, p.image AS product_image FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ?');
$it->execute([$id]); $items = $it->fetchAll();
?>
<div class="top-row">
  <h1>Commande #<?= $o['id'] ?></h1>
  <a href="orders.php" class="btn btn-outline btn-sm">← Retour aux commandes</a>
</div>

<!-- GRILLE : Client (Gauche) / Détails (Droite) -->
<div class="order-view-grid">

  <!-- CARTE 1 : CLIENT -->
  <div class="order-card">
    <div class="order-card-header">
      <svg class="order-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
      </svg>
      <h2>Informations Client</h2>
    </div>
    
    <div class="order-info-row">
      <span class="order-info-label">Nom complet</span>
      <span class="order-info-val"><?= e($o['customer_name']) ?></span>
    </div>
    
    <div class="order-info-row">
      <span class="order-info-label">Téléphone</span>
      <span class="order-info-val"><a href="tel:<?= e($o['phone']) ?>" class="order-link"><?= e($o['phone']) ?></a></span>
    </div>
    
    <div class="order-info-row">
      <span class="order-info-label">Adresse</span>
      <span class="order-info-val"><?= e($o['address']) ?></span>
    </div>
    
    <div class="order-info-row">
      <span class="order-info-label">Wilaya</span>
      <span class="order-info-val"><?= e($o['wilaya']) ?></span>
    </div>

    <?php if ($o['note']): ?>
    <div class="order-note">
      <b>Note du client :</b><br>
      <?= nl2br(e($o['note'])) ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- CARTE 2 : DÉTAILS (BON DE COMMANDE) -->
  <div class="order-card">
    <div class="order-card-header">
      <svg class="order-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
      </svg>
      <h2>Détails de la commande</h2>
    </div>

    <div class="order-info-row">
      <span class="order-info-label">Date de commande</span>
      <span class="order-info-val"><?= date('d/m/Y à H:i', strtotime($o['created_at'])) ?></span>
    </div>
    
    <div class="order-info-row">
      <span class="order-info-label">Frais de livraison</span>
      <span class="order-info-val"><?= money($o['shipping']) ?></span>
    </div>

    <div class="order-info-row" style="border-bottom:0; padding-bottom:0; margin-top: 0.5rem;">
      <span class="order-info-label" style="font-size:1.1rem; font-weight:700; color:var(--ink)">TOTAL À PAYER</span>
      <span class="order-info-val order-total"><?= money($o['total']) ?></span>
    </div>

    <div class="order-status-box">
      <h3>Mettre à jour le statut</h3>
      <form method="post" class="order-status-form">
        <select name="status" class="order-status-select">
          <?php foreach ($sts as $s): ?>
            <option <?= $o['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Valider</button>
      </form>
    </div>
  </div>

</div>

<!-- CARTE 3 : ARTICLES -->
<div class="order-card" style="margin-top:1.5rem">
  <div class="order-card-header">
    <svg class="order-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>
    </svg>
    <h2>Articles commandés</h2>
  </div>
  
  <div style="overflow-x:auto">
    <table class="t order-items-table">
      <thead>
        <tr>
          <th>Photo</th>
          <th>Article</th>
          <th>Option</th>
          <th style="text-align:right">Prix</th>
          <th style="text-align:center">Qté</th>
          <th style="text-align:right">Sous-total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $i):
            $img = img_url(['image' => $i['product_image'] ?? '']);
            if ($img) $img = '../' . $img; 
        ?>
        <tr>
          <td>
            <?php if ($img): ?>
              <img src="<?= e($img) ?>" alt="<?= e($i['product_name']) ?>" 
                   onclick="openLightbox(this.src)" 
                   title="Cliquer pour agrandir"
                   class="order-item-thumb">
            <?php else: ?>
              <div class="order-item-thumb empty-thumb">—</div>
            <?php endif; ?>
          </td>
          <td class="order-item-name"><?= e($i['product_name']) ?></td>
          
          <!-- ✅ NOUVELLE AFFICHAGE DÉTAILLÉ (Couleur / Taille) -->
          <td class="order-item-opt">
            <?php if (!empty($i['color'])): $hex = color_hex($i['color']); ?>
              <div style="display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                <span style="font-size:0.75rem; color:var(--muted); text-transform:uppercase; letter-spacing:0.05em;">Couleur :</span>
                <span class="color-dot-small" style="background: <?= $hex ?>;"></span>
                <b style="color:var(--ink); font-weight:600; font-size:0.95rem;"><?= e($i['color']) ?></b>
              </div>
            <?php endif; ?>
            
            <?php if (!empty($i['size'])): ?>
              <div style="display:flex; align-items:center; gap:6px;">
                <span style="font-size:0.75rem; color:var(--muted); text-transform:uppercase; letter-spacing:0.05em;">Taille :</span>
                <b style="color:var(--ink); font-weight:600; font-size:0.95rem;"><?= e($i['size']) ?></b>
              </div>
            <?php endif; ?>
          </td>

          <td style="text-align:right" class="order-item-price"><?= money($i['price']) ?></td>
          <td style="text-align:center" class="order-item-qty">x<?= (int)$i['qty'] ?></td>
          <td style="text-align:right" class="order-item-sub"><?= money($i['price'] * $i['qty']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- LIGHTBOX -->
<div id="imageLightbox" onclick="this.style.display='none'" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:9999; justify-content:center; align-items:center; cursor:zoom-out; backdrop-filter: blur(5px);">
  <img id="lightboxImg" src="" style="max-width:90%; max-height:90vh; object-fit:contain; border-radius:8px; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
</div>

<script>
  function openLightbox(src) {
    document.getElementById('lightboxImg').src = src;
    document.getElementById('imageLightbox').style.display = 'flex';
  }

  (function(){
    try {
      var id = <?= (int)$o['id'] ?>;
      var seen = JSON.parse(localStorage.getItem('seen_orders') || '[]');
      if (seen.indexOf(id) === -1) {
        seen.push(id);
        localStorage.setItem('seen_orders', JSON.stringify(seen));
      }
    } catch (err) { console.warn('localStorage:', err); }
  })();
</script>

<?php include 'includes/foot.php'; ?>