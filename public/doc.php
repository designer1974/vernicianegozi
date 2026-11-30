<?php
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/doc_view.php';
header('X-Robots-Tag: noindex, nofollow');
$db = getDB();
$token = preg_replace('/[^a-f0-9]/', '', $_GET['t'] ?? $_POST['t'] ?? '');
$st = $db->prepare("SELECT * FROM documents WHERE token=? LIMIT 1"); $st->execute([$token]); $d = $st->fetch();
if (!$d) { http_response_code(404); exit('Documento non trovato.'); }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$d['client_sign']) {
    $name = mb_substr(trim($_POST['signer'] ?? ''), 0, 150);
    $sig = save_signature($_POST['signature'] ?? '', 'cliente');
    if (!$sig || $name === '' || empty($_POST['agree'])) $msg = 'Per firmare servono la firma nel riquadro, il nome e la spunta di accettazione.';
    else {
        $db->prepare("UPDATE documents SET client_sign=?, client_sign_name=?, client_signed_at=NOW(), status=IF(type='preventivo','accettato',status) WHERE id=? AND client_sign IS NULL")->execute([$sig, $name, $d['id']]);
        notifyAdmin('Documento firmato: '.doc_code($d), "IL CLIENTE HA FIRMATO ".($d['type'] === 'preventivo' ? 'IL PREVENTIVO' : 'LA FATTURA')." ".doc_code($d)."\nFirmato da: $name\nTotale: ".eur($d['total'])."\nVedi: ".SITE_URL."/admin/documento.php?id={$d['id']}&vedi=1");
        header('Location: /doc.php?t='.$token.'&ok=1'); exit;
    }
}
$s = $db->prepare("SELECT * FROM document_lines WHERE document_id=? ORDER BY sort, id"); $s->execute([$d['id']]); $lines = $s->fetchAll();
$calc = doc_compute($lines, (bool)$d['discount_on'], $d['discount_type'], (float)$d['discount_value']);
$cl = json_decode($d['client_json'] ?: '{}', true); $co = doc_company();
?><!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h(($d['type'] === 'fattura' ? 'Fattura ' : 'Preventivo ').doc_code($d)) ?> · <?= h($co['name']) ?></title><meta name="robots" content="noindex,nofollow">
<style>body{margin:0;background:#EEF1F4;padding:16px 10px 40px;font-family:system-ui,sans-serif}<?= doc_css() ?>
.box{max-width:820px;margin:16px auto;background:#fff;border-radius:10px;padding:18px;box-shadow:0 1px 4px rgba(0,0,0,.08)}
.box h2{margin:0 0 8px}.sig{border:2px dashed #C9D2DC;border-radius:10px;height:180px;width:100%;display:block;background:#fff}
input[type=text]{width:100%;padding:12px;border:1px solid #C9D2DC;border-radius:8px;font:inherit;margin:10px 0}
.b{display:inline-flex;justify-content:center;align-items:center;min-height:48px;padding:0 18px;border:0;border-radius:9px;font:inherit;font-weight:800;cursor:pointer;text-decoration:none}
.b1{background:#F5C518;color:#0D1B2A}.b2{background:#fff;border:1.5px solid #0D1B2A;color:#0D1B2A}
.ok{background:#E6F6EC;color:#135E36;border:1px solid #B6E3C7}.err{background:#FDECEC;color:#8E2222;border:1px solid #F0C4C4}
.ok,.err{max-width:820px;margin:0 auto 14px;border-radius:10px;padding:12px 14px;font-weight:600}
.bar{max-width:820px;margin:0 auto 14px;display:flex;gap:8px;flex-wrap:wrap}</style></head><body>
<?php if (isset($_GET['ok'])): ?><div class="ok noprint">✓ Grazie! Il documento è firmato. Puoi stamparlo o salvarlo in PDF.</div><?php endif; ?>
<?php if ($msg): ?><div class="err noprint"><?= h($msg) ?></div><?php endif; ?>
<div class="bar noprint"><button class="b b2" onclick="window.print()">Stampa / Salva PDF</button><a class="b b2" href="tel:<?= h(preg_replace('/[^+\d]/', '', $co['phone'])) ?>">Chiama</a></div>
<?php render_doc($d, $lines, $calc, $co, $cl); ?>
<?php if (!$d['client_sign']): ?>
<form method="post" class="box noprint" id="sf"><input type="hidden" name="t" value="<?= h($token) ?>"><input type="hidden" name="signature">
  <h2>Firma <?= $d['type'] === 'preventivo' ? 'per accettazione' : '' ?></h2>
  <p style="margin:0 0 10px;color:#4b5868">Firma con il dito nel riquadro qui sotto.</p>
  <canvas class="sig" id="pad"></canvas>
  <input type="text" name="signer" placeholder="Nome e cognome" value="<?= h($cl['name'] ?? '') ?>" required>
  <label style="display:flex;gap:8px;align-items:flex-start;margin-bottom:12px"><input type="checkbox" name="agree" value="1" required style="margin-top:4px">
    <span><?= $d['type'] === 'preventivo' ? 'Accetto il preventivo '.h(doc_code($d)).' per un totale di '.eur($calc['total']).' alle condizioni indicate.' : 'Confermo di aver ricevuto il documento '.h(doc_code($d)).'.' ?></span></label>
  <div style="display:flex;gap:8px"><button type="button" class="b b2" onclick="p.clear()">Cancella</button><button class="b b1" style="flex:1">Firma</button></div>
</form>
<script src="/js/sign-pad.js"></script>
<script>const p = new SignPad(pad); sf.onsubmit = () => { if (p.isEmpty()) { alert('Firma nel riquadro, per favore.'); return false; } sf.signature.value = p.toDataURL(); };</script>
<?php endif; ?>
</body></html>
