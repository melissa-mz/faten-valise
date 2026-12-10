<?php
require_once 'config.php';

$lines = cart_lines();
if (!$lines) { header('Location: cart.php'); exit; }
$sub = cart_total($lines);
$err = '';

$v = [
    'name'     => '',
    'phone'    => '',
    'wilaya'   => 'Alger',
    'address'  => '',
    'note'     => '',
    'delivery' => 'home', // 'home' ou 'desk'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');

    // Sécurité : mode livraison valide
    if (!in_array($v['delivery'], ['home', 'desk'], true)) $v['delivery'] = 'home';

    // Validation
    if ($v['name'] === '') {
        $err = 'Merci de renseigner votre nom.';
    } elseif (!preg_match('/^(\+?213|0)[5-7][0-9]{8}$/', preg_replace('/[\s.\-]/', '', $v['phone']))) {
        $err = 'Numéro de téléphone invalide (ex : 0560 92 06 33).';
    } elseif (!in_array($v['wilaya'], wilayas(), true)) {
        $err = 'Veuillez choisir votre wilaya.';
    } elseif ($v['delivery'] === 'home' && $v['address'] === '') {
        $err = 'Merci de renseigner votre adresse de livraison.';
    } else {
        if ($v['delivery'] === 'desk' && $v['address'] === '') {
            $v['address'] = 'Retrait au bureau - ' . $v['wilaya'];
        }

        // Calcul du prix de livraison
        $ship = get_shipping_price($v['wilaya'], $v['delivery']);

        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO orders (customer_name, phone, wilaya, address, note, shipping, total) VALUES (?,?,?,?,?,?,?)')
                ->execute([$v['name'], $v['phone'], $v['wilaya'], $v['address'], $v['note'], $ship, $sub + $ship]);
            $oid = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, color, size, price, qty) VALUES (?,?,?,?,?,?,?)');
            $dec = $pdo->prepare('UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?');
            foreach ($lines as $l) {
                $ins->execute([$oid, $l['product']['id'], $l['product']['name'], $l['color'], $l['size'], $l['product']['price'], $l['qty']]);
                $dec->execute([$l['qty'], $l['product']['id']]);
            }
            $pdo->commit();

            // ==========================================
            // ✨ ENVOI DE L'EMAIL À L'ADMIN ✨
            // ==========================================
            require_once 'mailer.php';

            $mail_items = [];
            foreach ($lines as $l) {
                $mail_items[] = [
                    'name'  => $l['product']['name'] . ' (' . trim($l['color'] . ' ' . $l['size']) . ')',
                    'qty'   => $l['qty'],
                    'price' => $l['product']['price']
                ];
            }

            $deliveryLabel = ($v['delivery'] === 'desk') ? 'Stop-desk (Bureau)' : 'Livraison à domicile';

            $order_data = [
                'order_id'         => $oid,
                'customer_name'    => $v['name'],
                'customer_email'   => '',
                'customer_phone'   => $v['phone'],
                'shipping_address' => $v['address'] . ', ' . $v['wilaya']
                                      . ' — Mode: ' . $deliveryLabel
                                      . ($v['note'] !== '' ? ' (Note: ' . $v['note'] . ')' : ''),
                'items'            => $mail_items,
                'total'            => $sub + $ship,
            ];

            send_order_notification($order_data);
            // ==========================================

            $_SESSION['cart'] = [];
            $_SESSION['last_order'] = $oid;
            header('Location: order-success.php'); exit;
        } catch (Throwable $t) {
            $pdo->rollBack();
            $err = 'Une erreur est survenue, veuillez réessayer.';
        }
    }
}

$pageTitle = 'Commande';
require 'includes/header.php';
$wilayas = wilayas();
$shipping_rates_json = json_encode(SHIPPING_RATES);
?>

<style>
/* =========================================================
   CHOIX DU MODE DE LIVRAISON
   ========================================================= */
.delivery-choice {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.8rem;
  margin-top: 0.3rem;
}
.delivery-opt {
  position: relative;
  cursor: pointer;
  display: block;
}
.delivery-opt input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}
.delivery-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.35rem;
  padding: 1rem 0.7rem;
  border: 2px solid var(--line);
  background: #fff;
  text-align: center;
  transition: all 0.25s;
}
.delivery-box svg {
  width: 26px;
  height: 26px;
  color: var(--muted);
  transition: color 0.25s;
}
.delivery-box b {
  font: 600 0.85rem var(--sans);
  color: var(--ink);
  letter-spacing: 0.02em;
}
.delivery-box small {
  font-size: 0.72rem;
  color: var(--muted);
  line-height: 1.3;
}
.delivery-opt:hover .delivery-box {
  border-color: #6D1F2F;
}
.delivery-opt input:checked + .delivery-box {
  border-color: #6D1F2F;
  background: #fdf5f7;
}
.delivery-opt input:checked + .delivery-box svg {
  color: #6D1F2F;
}
[data-theme="dark"] .delivery-box {
  background: var(--bg-alt);
}
[data-theme="dark"] .delivery-opt input:checked + .delivery-box {
  background: rgba(109, 31, 47, 0.22);
  border-color: #6D1F2F;
}
[data-theme="dark"] .delivery-opt input:checked + .delivery-box svg {
  color: #fff;
}
</style>

<section class="page-top"><div class="container"><h1>Finaliser la commande</h1><p>Paiement à la livraison ou au retrait en magasin</p></div></section>
<div class="container" style="padding-top:2rem">
<form method="post" class="checkout-layout">
  <div class="form-card">
    <h3>Vos informations</h3>
    <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
    <div class="row2">
      <div class="field"><label>Nom complet *</label><input name="name" required value="<?= e($v['name']) ?>"></div>
      <div class="field"><label>Téléphone *</label><input name="phone" type="tel" required placeholder="05 60 00 00 00" value="<?= e($v['phone']) ?>"></div>
    </div>

    <div class="field"><label>Wilaya *</label>
      <select name="wilaya" id="wilaya"><?php foreach ($wilayas as $w): ?><option <?= $v['wilaya'] === $w ? 'selected' : '' ?>><?= e($w) ?></option><?php endforeach; ?></select>
    </div>

    <!-- ✅ MODE DE LIVRAISON -->
    <div class="field">
      <label>Mode de livraison *</label>
      <div class="delivery-choice">
        <label class="delivery-opt">
          <input type="radio" name="delivery" value="home" <?= $v['delivery'] === 'home' ? 'checked' : '' ?>>
          <span class="delivery-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
            <b>À domicile</b>
            <small>Livraison chez vous</small>
          </span>
        </label>
        <label class="delivery-opt">
          <input type="radio" name="delivery" value="desk" <?= $v['delivery'] === 'desk' ? 'checked' : '' ?>>
          <span class="delivery-box">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16l-1 4H5z"/><path d="M5 11v9h14v-9"/><path d="M9 20v-5h6v5"/></svg>
            <b>Au bureau</b>
            <small>Retrait au point relais</small>
          </span>
        </label>
      </div>
    </div>

    <!-- ✅ ADRESSE : visible uniquement si "À domicile" -->
    <div class="field" id="addressField" <?= $v['delivery'] === 'desk' ? 'style="display:none"' : '' ?>>
      <label>Adresse de livraison *</label>
      <input name="address" id="addressInput" <?= $v['delivery'] === 'desk' ? '' : 'required' ?> value="<?= e($v['address']) ?>" placeholder="Commune, rue, repère">
    </div>

    <div class="field"><label>Note (facultatif)</label><textarea name="note" rows="3" placeholder="Couleur souhaitée, horaire de livraison…"><?= e($v['note']) ?></textarea></div>
  </div>

  <aside class="summary">
    <h3>Votre commande</h3>
    <?php foreach ($lines as $l): ?>
      <div class="sum-row">
        <span>
          <?= e($l['product']['name']) ?> × <?= $l['qty'] ?><br>
          <small style="color:var(--muted); display:inline-flex; align-items:center; gap:4px; margin-top:4px;">
            <?php if (!empty($l['color'])): $hex = color_hex($l['color']); ?>
              <span class="color-dot-small" style="background: <?= $hex ?>;"></span>
              <b style="color:var(--ink); font-weight:600;"><?= e($l['color']) ?></b>
            <?php endif; ?>
            <?php if (!empty($l['size'])): ?>
              <span style="margin-left:2px;">- <?= e($l['size']) ?></span>
            <?php endif; ?>
          </small>
        </span>
        <span><?= money($l['subtotal']) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="sum-row" style="border-top:1px solid #dcc8cf;margin-top:.6rem"><span>Sous-total</span><span><?= money($sub) ?></span></div>
    <div class="sum-row"><span>Livraison</span><span id="shipVal"><?= money(get_shipping_price($v['wilaya'], $v['delivery'])) ?></span></div>
    <div class="sum-row total"><span>Total</span><span id="totalVal"><?= money($sub + get_shipping_price($v['wilaya'], $v['delivery'])) ?></span></div>
    <button class="btn btn-primary btn-block" style="margin-top:1.2rem">Confirmer la commande</button>
    <p style="font-size:.82rem;color:var(--muted);margin-top:.9rem;text-align:center">Nous vous appellerons pour confirmer la livraison.</p>
  </aside>
</form>
</div>

<script>
(function(){
  var sub = <?= (int)$sub ?>;
  var rates = <?= $shipping_rates_json ?>;

  var w             = document.getElementById('wilaya');
  var addressField  = document.getElementById('addressField');
  var addressInput  = document.getElementById('addressInput');
  var radios        = document.querySelectorAll('input[name="delivery"]');

  function f(n){ return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g,' ') + ' DA'; }

  function getDelivery(){
    var r = document.querySelector('input[name="delivery"]:checked');
    return r ? r.value : 'home';
  }

  function updateShipping(){
    var method = getDelivery();
    var wValue = w.value;
    
    // Récupération du prix selon la wilaya et le mode
    var s = 0;
    if (rates[wValue] && rates[wValue][method] !== undefined) {
        s = rates[wValue][method];
    } else {
        s = (method === 'desk') ? 1500 : 1800; // Fallback
    }

    document.getElementById('shipVal').textContent  = f(s);
    document.getElementById('totalVal').textContent = f(sub + s);
  }

  function updateAddressVisibility(){
    var method = getDelivery();
    if (method === 'desk') {
      addressField.style.display = 'none';
      addressInput.required = false;
      addressInput.value = '';
    } else {
      addressField.style.display = '';
      addressInput.required = true;
    }
  }

  radios.forEach(function(r){
    r.addEventListener('change', function(){
      updateAddressVisibility();
      updateShipping();
    });
  });

  // Quand on change de wilaya, on met à jour le prix
  w.addEventListener('change', updateShipping);

  // Initialisation au chargement de la page
  updateAddressVisibility();
  updateShipping();
})();
</script>

<?php require 'includes/footer.php'; ?>