<?php
require_once __DIR__.'/_inc.php';
$db = getDB();
$setup = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0;
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
    if ($_SESSION['tries'] > 8) { $err = 'Troppi tentativi. Chiudi il browser e riprova tra qualche minuto.'; }
    elseif ($setup) {
        $code = require __DIR__.'/../../config/setup.php';
        $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $pw = $_POST['password'] ?? '';
        if (!hash_equals($code, strtoupper(trim($_POST['code'] ?? '')))) $err = 'Codice di attivazione sbagliato.';
        elseif (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Scrivi nome ed email validi.';
        elseif (strlen($pw) < 8) $err = 'La password deve avere almeno 8 caratteri.';
        else {
            $db->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,'superadmin')")
               ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['admin_user_id'] = (int)$db->lastInsertId(); $_SESSION['admin_name'] = $name; $_SESSION['tries'] = 0;
            header('Location: /admin/'); exit;
        }
    } else {
        $st = $db->prepare("SELECT * FROM users WHERE email=? LIMIT 1"); $st->execute([trim($_POST['email'] ?? '')]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_user_id'] = (int)$u['id']; $_SESSION['admin_name'] = $u['name']; $_SESSION['tries'] = 0;
            header('Location: /admin/'); exit;
        }
        $err = 'Email o password sbagliate.';
    }
}
?><!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Accesso admin · VerniciaNegozi</title><meta name="robots" content="noindex"><link rel="stylesheet" href="/admin/admin.css?v=2"></head>
<body><div class="login"><div class="card"><div class="brand">Vernicia<span>Negozi</span></div>
<?php if ($err): ?><div class="err"><?= h($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<?php if ($setup): ?>
  <p style="margin-top:0">Crea il tuo account amministratore. Serve una volta sola.</p>
  <div class="f"><label>Codice di attivazione</label><input type="text" name="code" required autocomplete="off"></div>
  <div class="f"><label>Il tuo nome</label><input type="text" name="name" required value="<?= h($_POST['name'] ?? '') ?>"></div>
<?php endif; ?>
  <div class="f"><label>Email</label><input type="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>"></div>
  <div class="f"><label>Password<?= $setup ? ' (almeno 8 caratteri)' : '' ?></label><input type="password" name="password" required autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>"></div>
  <button class="btn sun" style="width:100%;justify-content:center"><?= $setup ? 'Crea account e entra' : 'Entra' ?></button>
</form></div></div></body></html>
