<?php
require_once __DIR__.'/../includes/functions.php';
header('X-Robots-Tag: noindex, nofollow');
$db = getDB();
$token = preg_replace('/[^a-f0-9]/', '', $_GET['t'] ?? $_POST['t'] ?? '');
$st = $db->prepare("SELECT * FROM sim_projects WHERE token=? LIMIT 1"); $st->execute([$token]); $p = $st->fetch();
if (!$p) { http_response_code(404); exit('Proposta non trovata o scaduta.'); }
$settings = getSettings();
$v = $db->prepare("SELECT * FROM sim_variants WHERE project_id=? AND shared=1 ORDER BY step=0, series, step, id DESC"); $v->execute([$p['id']]);
$all = $v->fetchAll();
$series = []; $singles = [];
foreach ($all as $x) { if ((int)$x['step'] > 0) $series[$x['series']][(int)$x['step']] = $x; else $singles[] = $x; }
$thanks = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vid = (int)($_POST['v'] ?? 0);
    $ok = $db->prepare("SELECT label FROM sim_variants WHERE id=? AND project_id=? AND shared=1"); $ok->execute([$vid, $p['id']]);
    if ($label = $ok->fetchColumn()) {
        $db->prepare("UPDATE sim_projects SET chosen_variant=?, chosen_at=NOW() WHERE id=?")->execute([$vid, $p['id']]);
        notifyAdmin('Scelta del cliente: '.($p['client_name'] ?: 'progetto #'.$p['id']),
            "IL CLIENTE HA SCELTO!\nCliente: {$p['client_name']} {$p['client_phone']}\nProposta: $label\nVedi: ".SITE_URL."/admin/simulatore.php?p={$p['id']}");
        $p['chosen_variant'] = $vid; $thanks = true;
    }
}
$phone = preg_replace('/[^+\d]/', '', $settings['site_phone'] ?? '');
$wa = preg_replace('/\D/', '', $settings['site_whatsapp'] ?? '');
$before = '/uploads/sim/'.$p['before_img'];
?><!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>La tua proposta · VerniciaNegozi</title><meta name="robots" content="noindex,nofollow">
<style>
:root{--ink:#0D1B2A;--sun:#F5C518;--paper:#F4F6F8;--line:#DDE3EA}
*{box-sizing:border-box}body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--paper);color:var(--ink)}
header{background:var(--ink);color:#fff;padding:16px 18px;font-weight:800;font-size:19px}header span{color:var(--sun)}
main{max-width:980px;margin:0 auto;padding:18px 14px 90px}
h1{font-size:24px;margin:6px 0 4px}.sub{color:#56657a;margin:0 0 18px}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:18px}
.card h2{margin:2px 0 10px;font-size:18px}
.ba{position:relative;overflow:hidden;border-radius:10px;background:#111;aspect-ratio:4/3;touch-action:pan-y}
.ba img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain}
.ba .after{clip-path:inset(0 0 0 var(--x,50%))}
.ba .line{position:absolute;top:0;bottom:0;left:var(--x,50%);width:3px;background:var(--sun);pointer-events:none}
.ba .knob{position:absolute;top:50%;left:var(--x,50%);transform:translate(-50%,-50%);background:var(--sun);border-radius:99px;padding:7px 11px;font-weight:800;font-size:13px;pointer-events:none}
.ba input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:ew-resize;margin:0}
.tag{position:absolute;top:8px;background:rgba(0,0,0,.6);color:#fff;font-size:12px;font-weight:700;padding:3px 8px;border-radius:5px}
.tabs{display:flex;gap:6px;overflow-x:auto;padding-bottom:6px;margin-bottom:10px}
.tabs button{flex:0 0 auto;border:1px solid var(--line);background:#fff;border-radius:99px;padding:8px 13px;font:inherit;font-weight:600;cursor:pointer}
.tabs button.on{background:var(--ink);color:#fff;border-color:var(--ink)}
.stimg{width:100%;border-radius:10px;background:#111;display:block}
.choose{display:flex;width:100%;justify-content:center;margin-top:12px;min-height:50px;border:0;border-radius:10px;background:var(--sun);color:var(--ink);font:inherit;font-weight:800;cursor:pointer}
.chosen{background:#1E9E5A;color:#fff}
.note{font-size:13px;color:#6a7a8c;margin-top:8px}
.thanks{background:#E6F6EC;border:1px solid #B6E3C7;color:#135E36;border-radius:12px;padding:14px;margin-bottom:18px;font-weight:600}
.bar{position:fixed;left:0;right:0;bottom:0;display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:10px;background:#fff;border-top:1px solid var(--line)}
.bar a{display:flex;align-items:center;justify-content:center;min-height:48px;border-radius:10px;font-weight:800;text-decoration:none}
.bar .c{border:1.5px solid var(--ink);color:var(--ink)}.bar .w{background:#25D366;color:#fff}
</style></head><body>
<header>Vernicia<span>Negozi</span>.it</header>
<main>
  <h1>Ecco come diventeranno le tue pareti<?= $p['client_name'] ? ', '.h($p['client_name']) : '' ?></h1>
  <p class="sub">Le immagini sono create partendo dalla foto delle tue pareti. Scegli la proposta che ti piace di più: ti richiamiamo noi.</p>
  <?php if ($thanks): ?><div class="thanks">✓ Grazie! Abbiamo ricevuto la tua scelta. Ti contattiamo a breve per fissare il lavoro.</div><?php endif; ?>

  <?php foreach ($series as $sid => $steps): ksort($steps); $last = end($steps); ?>
  <div class="card">
    <h2>Il lavoro passo passo</h2>
    <div class="tabs">
      <button class="on" data-src="<?= h($before) ?>">Oggi</button>
      <?php foreach (SIM_STEPS as $n => $name): if (isset($steps[$n])): ?><button data-src="/uploads/sim/<?= h($steps[$n]['image']) ?>"><?= $n ?>. <?= h($name) ?></button><?php endif; endforeach; ?>
    </div>
    <img class="stimg" src="<?= h($before) ?>" alt="Le tue pareti">
    <form method="post"><input type="hidden" name="t" value="<?= h($token) ?>"><input type="hidden" name="v" value="<?= $last['id'] ?>">
      <button class="choose <?= (int)$p['chosen_variant'] === (int)$last['id'] ? 'chosen' : '' ?>"><?= (int)$p['chosen_variant'] === (int)$last['id'] ? '✓ Hai scelto questa' : 'Scelgo questa' ?></button></form>
  </div>
  <?php endforeach; ?>

  <?php foreach ($singles as $i => $x): ?>
  <div class="card">
    <h2>Proposta <?= $i + 1 ?><?= $x['label'] ? ' · '.h($x['label']) : '' ?></h2>
    <div class="ba"><img src="<?= h($before) ?>" alt="Oggi"><img class="after" src="/uploads/sim/<?= h($x['image']) ?>" alt="Dopo i lavori"><span class="tag" style="left:8px">OGGI</span><span class="tag" style="right:8px">DOPO</span><div class="line"></div><div class="knob">◀ ▶</div><input type="range" min="0" max="100" value="50" aria-label="Confronta oggi e dopo"></div>
    <form method="post"><input type="hidden" name="t" value="<?= h($token) ?>"><input type="hidden" name="v" value="<?= $x['id'] ?>">
      <button class="choose <?= (int)$p['chosen_variant'] === (int)$x['id'] ? 'chosen' : '' ?>"><?= (int)$p['chosen_variant'] === (int)$x['id'] ? '✓ Hai scelto questa' : 'Scelgo questa' ?></button></form>
  </div>
  <?php endforeach; ?>

  <?php if (!$series && !$singles): ?><div class="card">Le proposte sono in preparazione. Riceverai un messaggio appena sono pronte.</div><?php endif; ?>
  <p class="note">Anteprima indicativa creata con l'intelligenza artificiale: colori e finiture reali possono variare leggermente con la luce del locale.</p>
</main>
<div class="bar"><a class="c" href="tel:<?= h($phone) ?>">📞 Chiama</a><a class="w" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('Buongiorno, ho visto le proposte per le mie pareti.') ?>" target="_blank" rel="noopener">WhatsApp</a></div>
<script>
document.querySelectorAll('.ba input').forEach(i => i.oninput = () => i.parentElement.style.setProperty('--x', i.value + '%'));
document.querySelectorAll('.tabs').forEach(t => t.addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  t.querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b));
  t.parentElement.querySelector('.stimg').src = b.dataset.src;
}));
</script>
</body></html>
