<?php
require_once __DIR__.'/../../includes/functions.php';
startAdminSession();
header('X-Frame-Options: SAMEORIGIN');
header('X-Robots-Tag: noindex');

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.csrf().'">'; }
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf(), $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? ''))) {
        http_response_code(400); die('Sessione scaduta: ricarica la pagina.');
    }
}
function flash(?string $msg = null): ?string {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}
function back(string $msg = '', string $to = ''): void {
    if ($msg) flash($msg);
    header('Location: '.($to ?: strtok($_SERVER['REQUEST_URI'], '?'))); exit;
}

define('PRIVATE_PATH', dirname(__DIR__, 2).'/private');

/** Salva un file caricato in public/uploads/$sub e restituisce il nome del file */
function store_upload(string $field, string $sub, array $ext): ?string {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException($_FILES[$field]['error'] === UPLOAD_ERR_INI_SIZE ? 'File troppo grande' : 'Caricamento non riuscito');
    }
    $e = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($e, $ext, true)) throw new RuntimeException('Formato non ammesso: usa '.implode(', ', $ext));
    $dir = str_starts_with($sub, '@private') ? PRIVATE_PATH.substr($sub, 8) : UPLOADS_PATH.($sub ? '/'.$sub : '');
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) throw new RuntimeException('Cartella uploads non scrivibile');
    $name = date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.'.$e;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], "$dir/$name")) throw new RuntimeException('Salvataggio non riuscito');
    return $name;
}

function admin_head(string $title, string $active): void {
    requireAdmin();
    $nav = ['index'=>['Richieste dal sito','inbox'], 'documenti'=>['Preventivi e fatture','file-text'], 'clienti'=>['Clienti','contact'], 'articoli'=>['Articoli / listino','list'], 'simulatore'=>['Simulatore lavori','wand-sparkles'], 'squadra'=>['Squadra','users'], 'testi'=>['Testi del sito','type'],
            'galleria'=>['Prima / dopo','images'], 'media'=>['Video e slideshow','clapperboard'],
            'servizi'=>['Servizi','brush'], 'recensioni'=>['Recensioni','star'], 'impostazioni'=>['Impostazioni','settings']];
    $new = (int)getDB()->query("SELECT COUNT(*) FROM quotes WHERE status='new'")->fetchColumn();
    ?><!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> · Admin VerniciaNegozi</title><meta name="robots" content="noindex">
<link rel="stylesheet" href="/admin/admin.css?v=2"><script src="https://unpkg.com/lucide@latest"></script></head>
<body><aside class="side" id="side"><a class="brand" href="/admin/">Vernicia<span>Negozi</span></a><nav>
<?php foreach ($nav as $k => [$label, $icon]): ?>
<a href="/admin/<?= $k === 'index' ? '' : $k.'.php' ?>" class="<?= $k === $active ? 'on' : '' ?>"><i data-lucide="<?= $icon ?>"></i><?= $label ?><?php if ($k === 'index' && $new): ?><b class="pill" id="newCount"><?= $new ?></b><?php endif; ?></a>
<?php endforeach; ?></nav>
<div class="side-foot"><a href="/?edit=1"><i data-lucide="pencil"></i>Modifica sul sito</a><a href="/" target="_blank"><i data-lucide="external-link"></i>Vedi il sito</a><a href="/admin/logout.php"><i data-lucide="log-out"></i>Esci</a></div></aside>
<main><header class="top"><button class="burger" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu"><i data-lucide="menu"></i></button><h1><?= h($title) ?></h1></header>
<?php if ($m = flash()): ?><div class="flash"><?= h($m) ?></div><?php endif;
}
function admin_foot(): void { ?></main><script>lucide.createIcons();</script></body></html><?php }
