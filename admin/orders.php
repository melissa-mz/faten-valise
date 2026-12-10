<?php
include 'includes/head.php';
$sts = ['nouvelle', 'confirmée', 'expédiée', 'livrée', 'annulée'];

$sql = 'SELECT o.*,
  (SELECT p.image
     FROM order_items oi
     LEFT JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = o.id
      AND p.image IS NOT NULL AND p.image != ""
    LIMIT 1) AS first_image
  FROM orders o ORDER BY o.id DESC';

$st = db()->prepare($sql);
$st->execute();
$rows = $st->fetchAll();
$count = count($rows);
?>
<div class="top-row" style="margin-bottom:1.5rem">
  <h1 style="margin:0">Commandes</h1>
  <span class="orders-count" id="ordersCount"><?= $count ?> commande<?= $count > 1 ? 's' : '' ?></span>
</div>

<!-- BARRE D'OUTILS : Recherche + Filtre Statut + Reset -->
<div class="orders-toolbar">
  <input type="text" id="searchInput" class="orders-search" placeholder="Rechercher (n°, nom, téléphone)">
  <select id="statusSelect" class="orders-select">
    <option value="">Tous les statuts</option>
    <?php foreach ($sts as $s): ?>
      <option value="<?= e($s) ?>"><?= ucfirst($s) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="button" id="resetBtn" class="orders-reset">Réinitialiser</button>
</div>

<div class="panel"><table class="t t-orders" id="ordersTable">
<tr class="hrow"><th>Photo</th><th>N°</th><th>Date</th><th>Client</th><th>Téléphone</th><th>Wilaya</th><th>Total</th><th>Statut</th><th></th></tr>
<?php foreach ($rows as $o):
    $img = img_url(['image' => $o['first_image'] ?? '']);
    if ($img) $img = '../' . $img;
?><tr data-order-id="<?= (int)$o['id'] ?>" data-is-new="<?= $o['status'] === 'nouvelle' ? '1' : '0' ?>">
  <td class="c-photo">
    <?php if ($img): ?>
      <img class="o-thumb" src="<?= e($img) ?>" alt="">
    <?php else: ?>
      <div class="o-thumb empty">—</div>
    <?php endif; ?>
  </td>
  <td class="c-num">#<?= (int)$o['id'] ?></td>
  <td class="c-date"><?= date('d/m/Y', strtotime($o['created_at'])) ?></td>
  <td class="c-client" data-label="Client"><?= e($o['customer_name']) ?></td>
  <td class="c-phone" data-label="Téléphone"><a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a></td>
  <td class="c-wilaya" data-label="Wilaya"><?= e($o['wilaya']) ?></td>
  <td class="c-total" data-label="Total"><?= money($o['total']) ?></td>
  <td class="c-status"><span class="st <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
  <td class="act"><a href="order_view.php?id=<?= (int)$o['id'] ?>">Détails</a></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr class="empty-row"><td colspan="9">Aucune commande.</td></tr><?php endif; ?>
<tr id="noResultsRow" class="hidden-row"><td colspan="9" style="text-align:center;padding:2rem;color:var(--muted)">Aucune commande ne correspond à votre recherche.</td></tr>
</table></div>

<script>
// ─── 1. Marquer les commandes comme vues ───
(function(){
  try {
    var seen = JSON.parse(localStorage.getItem('seen_orders') || '[]');
    document.querySelectorAll('tr[data-order-id]').forEach(function(row){
      var id = parseInt(row.dataset.orderId, 10);
      var isNew = row.dataset.isNew === '1';
      if (isNew && seen.indexOf(id) === -1) {
        row.classList.add('row-new');
      }
    });
  } catch (err) { console.warn('localStorage:', err); }
})();

// ─── 2. Recherche et filtre instantanés (Corrigé pour mobile) ───
(function(){
  var searchInput = document.getElementById('searchInput');
  var statusSelect = document.getElementById('statusSelect');
  var resetBtn = document.getElementById('resetBtn');
  var table = document.getElementById('ordersTable');
  var noResultsRow = document.getElementById('noResultsRow');
  var countBadge = document.getElementById('ordersCount');

  function filterTable() {
    var q = (searchInput.value || '').toLowerCase().trim();
    var stat = (statusSelect.value || '').toLowerCase().trim();
    var visible = 0;

    var rows = table.querySelectorAll('tr[data-order-id]');
    rows.forEach(function(row){
      var num = row.querySelector('.c-num').textContent.toLowerCase();
      var client = row.querySelector('.c-client').textContent.toLowerCase();
      var phone = row.querySelector('.c-phone').textContent.toLowerCase();
      var statusEl = row.querySelector('.c-status .st');
      var status = statusEl ? statusEl.textContent.toLowerCase().trim() : '';

      var matchSearch = !q || num.includes(q) || client.includes(q) || phone.includes(q);
      var matchStatus = !stat || status === stat;

      if (matchSearch && matchStatus) {
        row.classList.remove('is-filtered-out'); // <-- Utilise une classe
        visible++;
      } else {
        row.classList.add('is-filtered-out');    // <-- Utilise une classe
      }
    });

    countBadge.textContent = visible + ' commande' + (visible > 1 ? 's' : '');

    if (visible === 0 && rows.length > 0) {
      noResultsRow.classList.remove('hidden-row');
    } else {
      noResultsRow.classList.add('hidden-row');
    }
  }

  searchInput.addEventListener('input', filterTable);
  statusSelect.addEventListener('change', filterTable);
  resetBtn.addEventListener('click', function(){
    searchInput.value = '';
    statusSelect.value = '';
    filterTable();
  });
})();
</script>

<?php include 'includes/foot.php'; ?>