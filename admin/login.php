<?php
require_once '../config.php';
if (is_admin()) { header('Location: index.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare('SELECT * FROM admins WHERE username = ?');
    $st->execute([trim($_POST['username'] ?? '')]);
    $a = $st->fetch();
    if ($a && password_verify($_POST['password'] ?? '', $a['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $a['id'];
        header('Location: index.php'); exit;
    }
    $err = 'Email ou mot de passe incorrect.';
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion admin | <?= SITE_NAME ?></title>
<link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="admin.css"></head>
<body><div class="login-wrap"><form class="login-box" method="post">
  <img class="login-logo" src="../assets/img/logo.jpg" alt="<?= e(SITE_NAME) ?>">
  <h1 class="login-title">Espace administration</h1>
  <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
  <div class="field"><label>Email</label><input type="email" name="username" autocomplete="username" required autofocus></div>
  <div class="field"><label>Mot de passe</label><input type="password" name="password" autocomplete="current-password" required></div>
  <button class="btn btn-primary btn-block">Se connecter</button>
  <p style="margin:1.2rem 0 0;text-align:center"><a href="../index.php" style="color:var(--wine)">← Retour au site</a></p>
</form></div></body></html>