<?php include 'includes/head.php';
$id = (int)($_GET['id'] ?? 0);
$p = ['category_id' => '', 'name' => '', 'description' => '', 'price' => '', 'old_price' => 0, 'image' => '', 'stock' => 10, 'colors' => '', 'sizes' => '', 'material' => '', 'dimensions' => '', 'weight' => '', 'wheels' => '', 'lock_type' => '', 'featured' => 0];
if ($id) { $st = db()->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([$id]); $p = $st->fetch() ?: $p; }
$cats = db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = [];
    foreach (['name', 'description', 'colors', 'sizes', 'material', 'dimensions', 'weight', 'wheels', 'lock_type'] as $k) $f[$k] = trim($_POST[$k] ?? '');
    $f['category_id'] = (int)($_POST['category_id'] ?? 0) ?: null;
    $f['price'] = (float)($_POST['price'] ?? 0); $f['old_price'] = (float)($_POST['old_price'] ?? 0);
    $f['stock'] = max(0, (int)($_POST['stock'] ?? 0)); $f['featured'] = isset($_POST['featured']) ? 1 : 0;

    // 1. Récupérer les images actuelles
    $current_images = array_values(array_filter(array_map('trim', explode(',', (string)$p['image']))));

    // 2. Retirer celles supprimées avec la croix (X) — on ne retire que des photos qui existent vraiment sur cet article
    $removed = [];
    if (!empty($_POST['deleted_images'])) {
        $asked   = array_map('trim', explode(',', $_POST['deleted_images']));
        $removed = array_values(array_intersect($current_images, $asked));
        $current_images = array_values(array_diff($current_images, $removed));
    }

    // 3. Ajouter les nouvelles images uploadées
    if (!empty($_FILES['images']['name'][0])) {
        $dir = __DIR__ . '/../assets/img/products/';
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        foreach ($_FILES['images']['name'] as $key => $name) {
            if ($_FILES['images']['error'][$key] === 0) {
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $new_name = uniqid('p_') . '.' . $ext;
                    if (move_uploaded_file($_FILES['images']['tmp_name'][$key], $dir . $new_name)) {
                        $current_images[] = $new_name;
                    }
                }
            }
        }
    }

    // 4. Reconstruire la chaîne d'images
    $f['image'] = implode(',', array_filter($current_images));

    if (($f['name'] === '' || $f['price'] <= 0)) $err = 'Le nom et un prix valide sont obligatoires.';

    if (!$err) {
        $vals = [$f['category_id'], $f['name'], $f['description'], $f['price'], $f['old_price'], $f['image'], $f['stock'], $f['colors'], $f['sizes'], $f['material'], $f['dimensions'], $f['weight'], $f['wheels'], $f['lock_type'], $f['featured']];
        if ($id) { $vals[] = $id; db()->prepare('UPDATE products SET category_id=?,name=?,description=?,price=?,old_price=?,image=?,stock=?,colors=?,sizes=?,material=?,dimensions=?,weight=?,wheels=?,lock_type=?,featured=? WHERE id=?')->execute($vals); }
        else db()->prepare('INSERT INTO products (category_id,name,description,price,old_price,image,stock,colors,sizes,material,dimensions,weight,wheels,lock_type,featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($vals);

        // 5. Les photos retirées avec la croix sont aussi effacées du disque (ça libère de l'espace).
        //    Seulement celles envoyées depuis l'admin (nom p_...)
        foreach ($removed as $fn) {
            $fn = basename($fn);
            if (strpos($fn, 'p_') === 0) {
                foreach ([__DIR__ . '/../assets/img/products/', __DIR__ . '/../uploads/'] as $d) if (is_file($d . $fn)) @unlink($d . $fn);
            }
        }

        header('Location: products.php'); exit;
    }
    $p = array_merge($p, $f);
}
?>
<div class="top-row"><h1><?= $id ? 'Modifier l\'article' : 'Nouvel article' ?></h1><a href="products.php" class="btn btn-outline btn-sm">← Retour</a></div>
<form method="post" enctype="multipart/form-data" class="form-card">
  <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
  <div class="form-grid">
    <div class="field full"><label>Nom *</label><input name="name" required value="<?= e($p['name']) ?>"></div>
    <div class="field"><label>Catégorie</label><select name="category_id"><option value="">—</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $p['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Stock</label><input type="number" name="stock" min="0" value="<?= (int)$p['stock'] ?>"></div>
    <div class="field"><label>Prix (DA) *</label><input type="number" name="price" min="0" step="1" required value="<?= e($p['price']) ?>"></div>
    <div class="field"><label>Ancien prix (DA, optionnel)</label><input type="number" name="old_price" min="0" step="1" value="<?= e($p['old_price']) ?>"></div>
    <div class="field full"><label>Description</label><textarea name="description" rows="4"><?= e($p['description']) ?></textarea></div>

    <div class="field full"><label>Couleurs</label>
      <input name="colors" id="colorsInput" value="<?= e($p['colors']) ?>" placeholder="Bordeaux, Noir, Beige" autocomplete="off">
      <div class="swatch-row" id="colorBalls"></div>
      <div class="hint">Tape les couleurs, ou clique sur les boules pour les choisir.</div>
    </div>

    <div class="field"><label>Tailles</label>
      <div class="msel" id="sizesBox">
        <button type="button" class="msel-btn" id="sizesBtn"><span class="msel-tags" id="sizesTags"></span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg></button>
        <div class="msel-menu" id="sizesMenu"></div>
        <input type="hidden" name="sizes" id="sizesInput" value="<?= e($p['sizes']) ?>">
      </div>
    </div>

    <div class="field"><label>Matière</label><input name="material" data-list="material" value="<?= e($p['material']) ?>" autocomplete="off"></div>
    <div class="field"><label>Dimensions</label><input name="dimensions" value="<?= e($p['dimensions']) ?>" placeholder="55 x 38 x 22 cm"></div>
    <div class="field"><label>Poids</label><input name="weight" value="<?= e($p['weight']) ?>" placeholder="2,6 kg"></div>
    <div class="field"><label>Roulettes</label><input name="wheels" data-list="wheels" value="<?= e($p['wheels']) ?>" autocomplete="off"></div>
    <div class="field"><label>Fermeture</label><input name="lock_type" data-list="lock_type" value="<?= e($p['lock_type']) ?>" autocomplete="off"></div>

    <!-- NOUVEAU : GESTION DES IMAGES MULTIPLES -->
    <div class="field full">
      <label>Images (Sélectionne plusieurs photos possibles)</label>
      <input type="file" name="images[]" id="imagesInput" accept=".jpg,.jpeg,.png,.webp" multiple style="margin-bottom: 1rem;">

      <!-- Zone d'aperçu des images (existantes + nouvelles) -->
      <div id="imagePreview" style="display:flex; gap:10px; flex-wrap:wrap; margin-top:10px;">
        <?php if ($p['image']): foreach (explode(',', $p['image']) as $img): if(trim($img)): ?>
          <div class="img-preview-box" data-name="<?= e(trim($img)) ?>">
            <img src="../assets/img/products/<?= e(trim($img)) ?>" alt="photo">
            <button type="button" class="btn-del-img" onclick="removeExistingImage(this)">✕</button>
          </div>
        <?php endif; endforeach; endif; ?>
      </div>
      <!-- Champ caché pour stocker les images à supprimer -->
      <input type="hidden" name="deleted_images" id="deletedImages" value="">
    </div>

    <div class="field full"><label style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="featured" style="width:auto" <?= $p['featured'] ? 'checked' : '' ?>> Afficher dans « Nos coups de cœur »</label></div>
  </div>
  <button class="btn btn-primary">Enregistrer</button>
</form>

<style>
  .img-preview-box { position: relative; width: 80px; height: 80px; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }
  .img-preview-box img { width: 100%; height: 100%; object-fit: cover; }
  .btn-del-img { position: absolute; top: 2px; right: 2px; background: rgba(255,0,0,0.8); color: white; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
</style>

<script>
// --- GESTION DES IMAGES ---
// 1. Supprimer une image déjà enregistrée en base de données
function removeExistingImage(btn) {
  var box = btn.closest('.img-preview-box');
  var filename = box.getAttribute('data-name');
  var deletedInput = document.getElementById('deletedImages');

  // Ajouter le nom à la liste des images supprimées
  var currentDeleted = deletedInput.value ? deletedInput.value.split(',') : [];
  currentDeleted.push(filename);
  deletedInput.value = currentDeleted.join(',');

  // Cacher l'aperçu
  box.style.display = 'none';
}

// 2. Aperçu des nouvelles images sélectionnées et suppression avant envoi
var imagesInput = document.getElementById('imagesInput');
var imagePreview = document.getElementById('imagePreview');
var selectedFiles = []; // On garde les fichiers en mémoire

imagesInput.addEventListener('change', function(event) {
  var files = Array.from(event.target.files);
  files.forEach(function(file) {
    // Vérifier si déjà ajouté (pour éviter les doublons)
    if (!selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
      selectedFiles.push(file);
      createPreview(file);
    }
  });
  updateInputFiles();
});

function createPreview(file) {
  var reader = new FileReader();
  reader.onload = function(e) {
    var box = document.createElement('div');
    box.className = 'img-preview-box';
    box.innerHTML = `
      <img src="${e.target.result}" alt="preview">
      <button type="button" class="btn-del-img">✕</button>
    `;
    box.querySelector('.btn-del-img').onclick = function() {
      // Retirer de la mémoire et du DOM
      selectedFiles = selectedFiles.filter(f => f.name !== file.name || f.size !== file.size);
      imagePreview.removeChild(box);
      updateInputFiles();
    };
    imagePreview.appendChild(box);
  };
  reader.readAsDataURL(file);
}

// Mettre à jour l'input file avec les fichiers gardés
function updateInputFiles() {
  var dataTransfer = new DataTransfer();
  selectedFiles.forEach(function(file) {
    dataTransfer.items.add(file);
  });
  imagesInput.files = dataTransfer.files;
}


// --- LE RESTE DE TON SCRIPT POUR LES COULEURS ET TAILLES ---
(function () {
  var LISTS = { wheels: ['4 roues 360°', '4 roues doubles 360°', '4 roues pivotantes', '2 roues', 'Sans roulettes'], lock_type: ['Cadenas TSA', 'Serrure à clé', 'Zip verrouillable', 'Fermeture à glissière', 'Boucles à clip'], material: ['ABS', 'Polycarbonate', 'ABS + polycarbonate', 'Polypropylène', 'Polyester imperméable', 'Toile renforcée', 'Aluminium', 'Cuir'] };
  document.querySelectorAll('input[data-list]').forEach(function (inp) {
    var items = LISTS[inp.dataset.list] || []; var wrap = document.createElement('div'); wrap.className = 'sugg';
    inp.parentNode.insertBefore(wrap, inp); wrap.appendChild(inp); var ul = document.createElement('ul'); ul.className = 'sugg-list'; wrap.appendChild(ul);
    function render(all) { var q = all ? '' : inp.value.trim().toLowerCase(); ul.innerHTML = ''; items.forEach(function (t) { if (q && t.toLowerCase().indexOf(q) === -1) return; var li = document.createElement('li'); li.textContent = t; li.addEventListener('mousedown', function (e) { e.preventDefault(); inp.value = t; wrap.classList.remove('open'); }); ul.appendChild(li); }); wrap.classList.toggle('open', ul.children.length > 0); }
    inp.addEventListener('focus', function () { render(true); }); inp.addEventListener('click', function () { render(true); }); inp.addEventListener('input', function () { render(false); }); inp.addEventListener('blur', function () { wrap.classList.remove('open'); }); inp.addEventListener('keydown', function (e) { if (e.key === 'Escape') wrap.classList.remove('open'); });
  });
  var SIZES = ['Mini 16"', 'Cabine 20"', '24"', '28"', '32"', '20" + 24" + 28"', 'Standard', '30 L', '40 L', '50 L'];
  var sBox = document.getElementById('sizesBox'), sBtn = document.getElementById('sizesBtn'), sTags = document.getElementById('sizesTags'), sMenu = document.getElementById('sizesMenu'), sIn = document.getElementById('sizesInput');
  var chosen = sIn.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean); var options = SIZES.slice();
  chosen.forEach(function (v) { if (options.indexOf(v) === -1) options.push(v); });
  function drawSizes() { sIn.value = chosen.join(', '); sTags.innerHTML = ''; if (!chosen.length) { sTags.textContent = 'Choisir les tailles…'; sTags.classList.add('empty'); } else { sTags.classList.remove('empty'); chosen.forEach(function (v) { var t = document.createElement('span'); t.className = 'msel-tag'; t.textContent = v; sTags.appendChild(t); }); } sMenu.innerHTML = ''; options.forEach(function (v) { var row = document.createElement('div'); row.className = 'msel-opt' + (chosen.indexOf(v) > -1 ? ' on' : ''); row.innerHTML = '<span class="msel-box"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg></span>'; var lb = document.createElement('span'); lb.textContent = v; row.appendChild(lb); row.addEventListener('click', function () { var i = chosen.indexOf(v); if (i > -1) chosen.splice(i, 1); else chosen.push(v); drawSizes(); }); sMenu.appendChild(row); }); }
  sBtn.addEventListener('click', function (e) { e.stopPropagation(); sBox.classList.toggle('open'); }); document.addEventListener('click', function (e) { if (!sBox.contains(e.target)) sBox.classList.remove('open'); }); drawSizes();
  var PALETTE = [['Bordeaux', '#6D1F2F'], ['Noir', '#141414'], ['Beige', '#D9C3A0'], ['Gris', '#8A8D91'], ['Sauge', '#9CAF88'], ['Kaki', '#6B6B3A'], ['Marron', '#5A3E2E'], ['Bleu marine', '#1F2A44'], ['Bleu', '#3A6EA5'], ['Rose', '#E8B4BC'], ['Blanc', '#F7F7F5'], ['Crème', '#F1E8D5'], ['Argent', '#C4C4C4'], ['Or', '#C9A877'], ['Rouge', '#B3261E'], ['Vert', '#2F6B4F'], ['Violet', '#6B4E8A']];
  var cIn = document.getElementById('colorsInput'), cRow = document.getElementById('colorBalls');
  function norm(s) { return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); }
  function colorList() { return cIn.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean); }
  function isLight(hex) { var n = parseInt(hex.slice(1), 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255; return (0.299 * r + 0.587 * g + 0.114 * b) > 170; }
  var balls = PALETTE.map(function (c) {
    var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'cball'; btn.title = c[0];
    var dot = document.createElement('span'); dot.className = 'dot'; dot.style.background = c[1]; dot.style.color = isLight(c[1]) ? '#111' : '#fff';
    dot.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10"/></svg>';
    var nm = document.createElement('span'); nm.className = 'nm'; nm.textContent = c[0];
    btn.appendChild(dot); btn.appendChild(nm); cRow.appendChild(btn);
    btn.addEventListener('click', function () { var arr = colorList(), i = arr.findIndex(function (x) { return norm(x) === norm(c[0]); }); if (i > -1) arr.splice(i, 1); else arr.push(c[0]); cIn.value = arr.join(', '); refreshBalls(); });
    return { name: c[0], el: btn };
  });
  function refreshBalls() { var cur = colorList().map(norm); balls.forEach(function (b) { b.el.classList.toggle('on', cur.indexOf(norm(b.name)) > -1); }); }
  cIn.addEventListener('input', refreshBalls); refreshBalls();
})();
</script>
<?php include 'includes/foot.php'; ?>