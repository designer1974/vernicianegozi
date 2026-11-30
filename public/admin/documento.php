<?php
require_once __DIR__.'/_inc.php';
require_once __DIR__.'/../../includes/doc_view.php';
requireAdmin();
$db = getDB();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$d = null;
if ($id) { $st = $db->prepare("SELECT * FROM documents WHERE id=?"); $st->execute([$id]); $d = $st->fetch() ?: null; if (!$d) back('Documento non trovato.', '/admin/documenti.php'); }

function load_lines(PDO $db, int $id): array { $s = $db->prepare("SELECT * FROM document_lines WHERE document_id=? ORDER BY sort, id"); $s->execute([$id]); return $s->fetchAll(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        $type = in_array($_POST['type'] ?? '', ['preventivo','fattura'], true) ? $_POST['type'] : 'preventivo';
        // cliente: esistente o nuovo
        $clientId = (int)($_POST['client_id'] ?? 0);
        $cf = ['name','vat','cf','address','cap','city','prov','phone','email','pec','sdi'];
        $cdata = []; foreach ($cf as $k) $cdata[$k] = mb_substr(trim($_POST['c_'.$k] ?? ''), 0, 255);
        if ($cdata['name'] === '') back('Scrivi il nome del cliente.', $_SERVER['REQUEST_URI']);
        if ($clientId) $db->prepare("UPDATE doc_clients SET ".implode(',', array_map(fn($k) => "$k=?", $cf))." WHERE id=?")->execute([...array_values($cdata), $clientId]);
        else { $db->prepare("INSERT INTO doc_clients (".implode(',', $cf).") VALUES (".rtrim(str_repeat('?,', count($cf)), ',').")")->execute(array_values($cdata)); $clientId = (int)$db->lastInsertId(); }
        // righe
        $lines = [];
        foreach ((array)json_decode($_POST['lines_json'] ?? '[]', true) as $i => $l) {
            $desc = trim((string)($l['description'] ?? '')); if ($desc === '' && (float)($l['price'] ?? 0) == 0) continue;
            $lines[] = ['sort'=>$i, 'item_id'=>((int)($l['item_id'] ?? 0)) ?: null, 'description'=>mb_substr($desc, 0, 3000), 'unit'=>mb_substr((string)($l['unit'] ?? ''), 0, 20),
                        'qty'=>round((float)($l['qty'] ?? 1), 2), 'price'=>round((float)($l['price'] ?? 0), 2), 'discount_pct'=>max(0, min(100, (float)($l['discount_pct'] ?? 0))), 'vat_rate'=>(float)($l['vat_rate'] ?? 22)];
        }
        $discOn = isset($_POST['discount_on']) ? 1 : 0; $discType = ($_POST['discount_type'] ?? 'pct') === 'eur' ? 'eur' : 'pct';
        $discVal = round((float)str_replace(',', '.', $_POST['discount_value'] ?? 0), 2);
        $calc = doc_compute($lines, (bool)$discOn, $discType, $discVal);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['doc_date'] ?? '') ? $_POST['doc_date'] : date('Y-m-d');
        $valid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['valid_until'] ?? '') ? $_POST['valid_until'] : null;
        $status = array_key_exists($_POST['status'] ?? '', DOC_STATUS[$type]) ? $_POST['status'] : 'bozza';
        $f = [$type, $date, $valid, $clientId, json_encode($cdata, JSON_UNESCAPED_UNICODE), $status, $discOn, $discType, $discVal,
              mb_substr(trim($_POST['subject'] ?? ''), 0, 255), trim($_POST['notes'] ?? ''), mb_substr(trim($_POST['payment_terms'] ?? ''), 0, 255),
              $calc['subtotal'], $calc['discount'], $calc['taxable'], $calc['vat_total'], $calc['total']];
        $db->beginTransaction();
        if ($d) {
            $db->prepare("UPDATE documents SET type=?,doc_date=?,valid_until=?,client_id=?,client_json=?,status=?,discount_on=?,discount_type=?,discount_value=?,subject=?,notes=?,payment_terms=?,subtotal=?,discount_amount=?,taxable=?,vat_total=?,total=? WHERE id=?")->execute([...$f, $id]);
        } else {
            $year = (int)substr($date, 0, 4);
            $db->prepare("INSERT INTO documents (type,doc_date,valid_until,client_id,client_json,status,discount_on,discount_type,discount_value,subject,notes,payment_terms,subtotal,discount_amount,taxable,vat_total,total,number,year,token,quote_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
               ->execute([...$f, doc_next_number($db, $type, $year), $year, bin2hex(random_bytes(12)), ((int)($_POST['quote_id'] ?? 0)) ?: null]);
            $id = (int)$db->lastInsertId();
        }
        $db->prepare("DELETE FROM document_lines WHERE document_id=?")->execute([$id]);
        $ins = $db->prepare("INSERT INTO document_lines (document_id,sort,item_id,description,unit,qty,price,discount_pct,vat_rate) VALUES (?,?,?,?,?,?,?,?,?)");
        foreach ($lines as $l) $ins->execute([$id, $l['sort'], $l['item_id'], $l['description'], $l['unit'], $l['qty'], $l['price'], $l['discount_pct'], $l['vat_rate']]);
        $db->commit();
        back('Documento salvato.', "/admin/documento.php?id=$id&vedi=1");
    }
    if (!$d) back('Documento non trovato.', '/admin/documenti.php');
    if ($do === 'sign_company') {
        $sig = ($_POST['use_saved'] ?? '') && getSetting('company_sign_saved', '') ? getSetting('company_sign_saved') : save_signature($_POST['signature'] ?? '', 'azienda');
        if (!$sig) back('Firma vuota o non valida.', $_SERVER['REQUEST_URI']);
        if (isset($_POST['save_default'])) setSetting('company_sign_saved', $sig);
        $db->prepare("UPDATE documents SET company_sign=?, company_signed_at=NOW() WHERE id=?")->execute([$sig, $id]);
        back('Firma dell\'azienda aggiunta.', $_SERVER['REQUEST_URI']);
    }
    if ($do === 'sign_client') {
        $sig = save_signature($_POST['signature'] ?? '', 'cliente');
        $name = mb_substr(trim($_POST['signer'] ?? ''), 0, 150);
        if (!$sig || $name === '') back('Serve la firma e il nome di chi firma.', $_SERVER['REQUEST_URI']);
        $db->prepare("UPDATE documents SET client_sign=?, client_sign_name=?, client_signed_at=NOW(), status=IF(type='preventivo','accettato',status) WHERE id=?")->execute([$sig, $name, $id]);
        back('Firma del cliente aggiunta.', $_SERVER['REQUEST_URI']);
    }
    if ($do === 'clear_signs') { $db->prepare("UPDATE documents SET client_sign=NULL, client_sign_name=NULL, client_signed_at=NULL, company_sign=NULL, company_signed_at=NULL WHERE id=?")->execute([$id]); back('Firme tolte.', $_SERVER['REQUEST_URI']); }
    if ($do === 'status' && array_key_exists($_POST['status'] ?? '', DOC_STATUS[$d['type']])) { $db->prepare("UPDATE documents SET status=? WHERE id=?")->execute([$_POST['status'], $id]); back('Stato aggiornato.', $_SERVER['REQUEST_URI']); }
    if ($do === 'to_invoice' || $do === 'duplicate') {
        $type = $do === 'to_invoice' ? 'fattura' : $d['type']; $year = (int)date('Y');
        $db->beginTransaction();
        $db->prepare("INSERT INTO documents (type,number,year,doc_date,client_id,client_json,status,discount_on,discount_type,discount_value,subject,notes,payment_terms,subtotal,discount_amount,taxable,vat_total,total,token,quote_id,from_doc) VALUES (?,?,?,CURDATE(),?,?,'bozza',?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
           ->execute([$type, doc_next_number($db, $type, $year), $year, $d['client_id'], $d['client_json'], $d['discount_on'], $d['discount_type'], $d['discount_value'], $d['subject'], $d['notes'], $d['payment_terms'], $d['subtotal'], $d['discount_amount'], $d['taxable'], $d['vat_total'], $d['total'], bin2hex(random_bytes(12)), $d['quote_id'], $id]);
        $new = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO document_lines (document_id,sort,item_id,description,unit,qty,price,discount_pct,vat_rate) SELECT ?,sort,item_id,description,unit,qty,price,discount_pct,vat_rate FROM document_lines WHERE document_id=?")->execute([$new, $id]);
        $db->commit();
        back($do === 'to_invoice' ? 'Fattura creata dal preventivo.' : 'Copia creata.', "/admin/documento.php?id=$new");
    }
    if ($do === 'delete') {
        $db->prepare("DELETE FROM document_lines WHERE document_id=?")->execute([$id]);
        $db->prepare("DELETE FROM documents WHERE id=?")->execute([$id]);
        back('Documento eliminato.', '/admin/documenti.php');
    }
}

$co = doc_company();
// ---------- VISTA / STAMPA ----------
if ($d && isset($_GET['vedi'])) {
    $lines = load_lines($db, $id); $calc = doc_compute($lines, (bool)$d['discount_on'], $d['discount_type'], (float)$d['discount_value']);
    $cl = json_decode($d['client_json'] ?: '{}', true);
    $link = SITE_URL.'/doc.php?t='.$d['token'];
    $wa = preg_replace('/\D/', '', $cl['phone'] ?? ''); if (strlen($wa) === 10) $wa = '39'.$wa;
    $waText = rawurlencode('Buongiorno '.($cl['name'] ?? '').', ecco '.($d['type'] === 'fattura' ? 'la fattura' : 'il preventivo').' '.doc_code($d).' di '.eur($calc['total']).'. Può vederlo e firmarlo qui: '.$link);
    admin_head(doc_code($d), 'documenti'); ?>
<style><?= doc_css() ?>.sig{border:2px dashed var(--line);border-radius:10px;height:170px;width:100%;background:#fff;display:block}</style>
<div class="card noprint"><div class="row">
  <a class="btn" href="/admin/documento.php?id=<?= $id ?>"><i data-lucide="pencil"></i>Modifica</a>
  <button class="btn sun" onclick="window.print()"><i data-lucide="printer"></i>Stampa / Salva PDF</button>
  <a class="btn ghost" href="https://wa.me/<?= $wa ?>?text=<?= $waText ?>" target="_blank"><i data-lucide="message-circle"></i>Manda su WhatsApp</a>
  <?php if (!empty($cl['email'])): ?><a class="btn ghost" href="mailto:<?= h($cl['email']) ?>?subject=<?= rawurlencode(($d['type'] === 'fattura' ? 'Fattura ' : 'Preventivo ').doc_code($d)) ?>&body=<?= rawurlencode("Buongiorno,\npuò vedere e firmare il documento qui: $link\n\nCordiali saluti\n".$co['name']) ?>"><i data-lucide="mail"></i>Email</a><?php endif; ?>
  <button class="btn ghost" onclick="navigator.clipboard.writeText('<?= h($link) ?>');this.textContent='Link copiato'">Copia link</button>
  <form method="post" class="row" style="margin-left:auto"><?= csrf_field() ?><input type="hidden" name="do" value="status">
    <select name="status" onchange="this.form.submit()" style="width:auto"><?php foreach (DOC_STATUS[$d['type']] as $k => $l): ?><option value="<?= $k ?>" <?= $d['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form>
</div>
<?php if ($d['type'] === 'fattura'): ?><p class="hint" style="margin:10px 0 0">⚠️ Questa è una <b>copia di cortesia</b>. In Italia la fattura valida ai fini fiscali è quella elettronica inviata al Sistema di Interscambio (SdI), tramite il tuo commercialista, il portale gratuito "Fatture e Corrispettivi" dell'Agenzia delle Entrate o un programma di fatturazione elettronica.</p><?php endif; ?>
</div>
<?php render_doc($d, $lines, $calc, $co, $cl); ?>
<div class="grid noprint" style="margin-top:18px">
  <form method="post" class="card" id="fCo"><?= csrf_field() ?><input type="hidden" name="do" value="sign_company"><input type="hidden" name="signature">
    <h2>Firma dell'azienda</h2><canvas class="sig" id="padCo"></canvas>
    <div class="row" style="margin-top:8px"><button type="button" class="btn sm ghost" onclick="pCo.clear()">Cancella</button>
      <label style="font-weight:400"><input type="checkbox" name="save_default"> Salva come firma predefinita</label></div>
    <div class="row" style="margin-top:8px"><button class="btn sm sun">Firma</button>
      <?php if (getSetting('company_sign_saved', '')): ?><button class="btn sm" name="use_saved" value="1">Usa firma salvata</button><?php endif; ?></div>
  </form>
  <form method="post" class="card" id="fCl"><?= csrf_field() ?><input type="hidden" name="do" value="sign_client"><input type="hidden" name="signature">
    <h2>Firma del cliente (qui sul tablet)</h2><canvas class="sig" id="padCl"></canvas>
    <div class="f" style="margin-top:8px"><input type="text" name="signer" placeholder="Nome e cognome di chi firma" value="<?= h($cl['name'] ?? '') ?>"></div>
    <div class="row"><button type="button" class="btn sm ghost" onclick="pCl.clear()">Cancella</button><button class="btn sm sun">Firma <?= $d['type'] === 'preventivo' ? 'e accetta' : '' ?></button></div>
    <p class="hint">Oppure mandagli il link: può firmare dal suo telefono.</p>
  </form>
</div>
<div class="card noprint"><form method="post" class="row"><?= csrf_field() ?>
  <?php if ($d['type'] === 'preventivo'): ?><button class="btn" name="do" value="to_invoice"><i data-lucide="receipt"></i>Crea fattura da questo preventivo</button><?php endif; ?>
  <button class="btn ghost" name="do" value="duplicate">Duplica</button>
  <?php if ($d['client_sign'] || $d['company_sign']): ?><button class="btn ghost" name="do" value="clear_signs" onclick="return confirm('Togliere le firme?')">Togli firme</button><?php endif; ?>
  <button class="btn danger" name="do" value="delete" onclick="return confirm('Eliminare definitivamente questo documento?')">Elimina</button>
</form></div>
<script src="/js/sign-pad.js"></script>
<script>
const pCo = new SignPad(padCo), pCl = new SignPad(padCl);
fCo.onsubmit = e => { if (e.submitter && e.submitter.name === 'use_saved') return true; if (pCo.isEmpty()) { alert('Firma nel riquadro.'); return false; } fCo.signature.value = pCo.toDataURL(); };
fCl.onsubmit = () => { if (pCl.isEmpty()) { alert('Il cliente deve firmare nel riquadro.'); return false; } fCl.signature.value = pCl.toDataURL(); };
</script>
<?php admin_foot(); exit; }

// ---------- MODIFICA / NUOVO ----------
$type = $d['type'] ?? (in_array($_GET['new'] ?? '', ['preventivo','fattura'], true) ? $_GET['new'] : 'preventivo');
$lines = $d ? load_lines($db, $id) : [];
$cl = $d ? json_decode($d['client_json'] ?: '{}', true) : [];
$clientId = (int)($d['client_id'] ?? ($_GET['client'] ?? 0));
if (!$d && $clientId) { $c = $db->prepare("SELECT * FROM doc_clients WHERE id=?"); $c->execute([$clientId]); $cl = $c->fetch() ?: []; }
$quoteId = (int)($d['quote_id'] ?? ($_GET['quote'] ?? 0));
if (!$d && $quoteId && !$cl) { $qq = $db->prepare("SELECT * FROM quotes WHERE id=?"); $qq->execute([$quoteId]); if ($qr = $qq->fetch()) $cl = ['name'=>$qr['name'], 'phone'=>$qr['phone'], 'email'=>$qr['email'], 'address'=>$qr['address']]; }
$items = $db->query("SELECT id,code,name,description,unit,price,vat_rate,category FROM doc_items WHERE active=1 ORDER BY COALESCE(category,'zz'), name")->fetchAll();
$packages = []; try { $packages = $db->query("SELECT * FROM doc_packages ORDER BY sort_order, name")->fetchAll(); } catch (Throwable $e) {}
$clients = $db->query("SELECT * FROM doc_clients ORDER BY name LIMIT 500")->fetchAll();
$defVat = (float)getSetting('default_vat', '22');
$jsLines = $lines ? array_map(fn($l) => ['item_id'=>$l['item_id'], 'description'=>$l['description'], 'unit'=>$l['unit'], 'qty'=>(float)$l['qty'], 'price'=>(float)$l['price'], 'discount_pct'=>(float)$l['discount_pct'], 'vat_rate'=>(float)$l['vat_rate']], $lines)
                  : [['item_id'=>null, 'description'=>'', 'unit'=>'mq', 'qty'=>1, 'price'=>0, 'discount_pct'=>0, 'vat_rate'=>$defVat]];
admin_head($d ? 'Modifica '.doc_code($d) : 'Nuovo '.($type === 'fattura' ? 'documento fattura' : 'preventivo'), 'documenti');
?>
<style>
.ln{display:grid;grid-template-columns:minmax(0,3fr) 80px 70px 100px 72px 90px 100px 34px;gap:6px;align-items:start;padding:8px 0;border-bottom:1px solid var(--line)}
.ln textarea{min-height:40px;height:40px}.ln .amt{padding-top:9px;text-align:right;font-weight:700}
.ln-h{font-size:12px;color:var(--mute);font-weight:600;border-bottom:2px solid var(--line)}
.tot-box{margin-left:auto;max-width:360px}.tot-box div{display:flex;justify-content:space-between;padding:4px 0}.tot-box .big{font-size:22px;font-weight:800;border-top:2px solid var(--ink);margin-top:6px;padding-top:8px}
@media(max-width:820px){.ln{grid-template-columns:1fr 1fr 1fr;}.ln textarea{grid-column:1/-1;height:60px}.ln-h{display:none}.ln .amt{grid-column:1/3;text-align:left}}
</style>
<form method="post" id="docForm"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="quote_id" value="<?= $quoteId ?>"><input type="hidden" name="lines_json" id="linesJson">
<div class="card"><div class="grid">
  <div class="f"><label>Tipo</label><select name="type" id="dType"><option value="preventivo" <?= $type === 'preventivo' ? 'selected' : '' ?>>Preventivo</option><option value="fattura" <?= $type === 'fattura' ? 'selected' : '' ?>>Fattura (copia di cortesia)</option></select></div>
  <div class="f"><label>Data</label><input type="date" name="doc_date" value="<?= h($d['doc_date'] ?? date('Y-m-d')) ?>" required></div>
  <div class="f" id="validBox"><label>Valido fino al</label><input type="date" name="valid_until" value="<?= h($d['valid_until'] ?? date('Y-m-d', strtotime('+30 days'))) ?>"></div>
  <div class="f"><label>Stato</label><select name="status" id="dStatus"></select></div>
</div>
<div class="f"><label>Oggetto</label><input type="text" name="subject" value="<?= h($d['subject'] ?? '') ?>" placeholder="es. Rasatura e tinteggiatura negozio via Roma 10"></div></div>

<div class="card"><h2>Cliente</h2>
  <div class="f"><label>Scegli un cliente salvato o compila sotto per uno nuovo</label>
    <select name="client_id" id="clientSel"><option value="0">— Nuovo cliente —</option><?php foreach ($clients as $c): ?><option value="<?= $c['id'] ?>" <?= $clientId === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?><?= $c['city'] ? ' · '.h($c['city']) : '' ?></option><?php endforeach; ?></select></div>
  <div class="grid">
  <?php foreach (['name'=>'Nome / Ragione sociale','phone'=>'Telefono','email'=>'Email','address'=>'Indirizzo','cap'=>'CAP','city'=>'Città','prov'=>'Prov.','vat'=>'Partita IVA','cf'=>'Codice fiscale','pec'=>'PEC','sdi'=>'Codice SDI'] as $k => $l): ?>
    <div class="f"><label><?= $l ?></label><input type="text" name="c_<?= $k ?>" id="c_<?= $k ?>" value="<?= h($cl[$k] ?? '') ?>" <?= $k === 'name' ? 'required' : '' ?>></div>
  <?php endforeach; ?></div>
</div>

<div class="card"><h2>Lavorazioni</h2>
  <div class="row" style="margin-bottom:10px">
    <select id="pkgPick" style="max-width:320px"><option value="">📦 Aggiungi un progetto completo…</option><?php foreach ($packages as $pk): ?><option value="<?= h($pk['codes']) ?>"><?= h($pk['name']) ?></option><?php endforeach; ?></select>
    <select id="itemPick" style="max-width:380px"><option value="">+ Aggiungi una lavorazione…</option><?php $cg = null; foreach ($items as $it): if ($it['category'] !== $cg) { if ($cg !== null) echo '</optgroup>'; $cg = $it['category']; echo '<optgroup label="'.h($cg ?: 'Altro').'">'; } ?><option value="<?= $it['id'] ?>"><?= h($it['name']) ?><?= (float)$it['price'] ? ' — '.eur($it['price']).'/'.h($it['unit']) : '' ?></option><?php endforeach; if ($cg !== null) echo '</optgroup>'; ?></select>
    <button type="button" class="btn sm ghost" id="addFree">+ Riga libera</button>
    <a class="btn sm ghost" href="/admin/articoli.php" target="_blank">Gestisci listino</a>
  </div>
  <div class="ln ln-h"><div>Descrizione</div><div>Q.tà</div><div>Unità</div><div>Prezzo €</div><div>Sconto %</div><div>IVA</div><div style="text-align:right">Importo</div><div></div></div>
  <div id="lines"></div>
  <div class="row" style="margin-top:16px;align-items:flex-start">
    <div class="card" style="margin:0;flex:1;min-width:240px">
      <label style="font-size:15px"><input type="checkbox" name="discount_on" id="discOn" <?= !empty($d['discount_on']) ? 'checked' : '' ?>> Applica sconto sul totale</label>
      <div class="row" id="discBox" style="margin-top:8px">
        <input type="text" name="discount_value" id="discVal" inputmode="decimal" value="<?= h(isset($d['discount_value']) ? (float)$d['discount_value'] : '10') ?>" style="max-width:110px">
        <select name="discount_type" id="discType" style="max-width:110px"><option value="pct" <?= ($d['discount_type'] ?? 'pct') === 'pct' ? 'selected' : '' ?>>%</option><option value="eur" <?= ($d['discount_type'] ?? '') === 'eur' ? 'selected' : '' ?>>€</option></select>
      </div>
    </div>
    <div class="tot-box" id="totals"></div>
  </div>
</div>

<div class="card"><div class="grid">
  <div class="f"><label>Condizioni di pagamento</label><input type="text" name="payment_terms" value="<?= h($d['payment_terms'] ?? getSetting('doc_payment_terms', 'Saldo a fine lavori')) ?>"></div></div>
  <div class="f"><label>Note per il cliente</label><textarea name="notes"><?= h($d['notes'] ?? getSetting('doc_notes_default', '')) ?></textarea></div>
</div>
<div class="row"><button class="btn sun"><i data-lucide="save"></i>Salva e vedi documento</button><a class="btn ghost" href="/admin/documenti.php">Annulla</a></div>
</form>
<script>
const ITEMS = <?= json_encode(array_column($items, null, 'id'), JSON_UNESCAPED_UNICODE) ?>;
const CLIENTS = <?= json_encode(array_column($clients, null, 'id'), JSON_UNESCAPED_UNICODE) ?>;
const STATUS = <?= json_encode(DOC_STATUS, JSON_UNESCAPED_UNICODE) ?>, CUR = <?= json_encode($d['status'] ?? 'bozza') ?>;
const VATS = <?= json_encode(array_keys(VAT_RATES)) ?>, DEFVAT = <?= json_encode($defVat) ?>;
let L = <?= json_encode($jsLines, JSON_UNESCAPED_UNICODE) ?>;
const fmt = n => '€ ' + (Math.round(n * 100) / 100).toLocaleString('it-IT', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const num = v => parseFloat(String(v).replace(',', '.')) || 0;
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
function fillStatus() { const t = dType.value; dStatus.innerHTML = Object.entries(STATUS[t]).map(([k, v]) => `<option value="${k}" ${k === CUR ? 'selected' : ''}>${v}</option>`).join(''); validBox.style.display = t === 'preventivo' ? '' : 'none'; }
dType.onchange = fillStatus; fillStatus();
clientSel.onchange = () => { const c = CLIENTS[clientSel.value]; ['name','phone','email','address','cap','city','prov','vat','cf','pec','sdi'].forEach(k => document.getElementById('c_' + k).value = c ? (c[k] || '') : ''); };
function render() {
  lines.innerHTML = L.map((l, i) => `<div class="ln" data-i="${i}">
    <textarea data-k="description" placeholder="Descrizione del lavoro">${esc(l.description)}</textarea>
    <input data-k="qty" inputmode="decimal" value="${l.qty}"><input data-k="unit" value="${esc(l.unit)}">
    <input data-k="price" inputmode="decimal" value="${l.price}"><input data-k="discount_pct" inputmode="decimal" value="${l.discount_pct}">
    <select data-k="vat_rate">${VATS.map(v => `<option value="${v}" ${num(v) === num(l.vat_rate) ? 'selected' : ''}>${v}%</option>`).join('')}</select>
    <div class="amt"></div><button type="button" class="btn sm danger" data-del title="Togli riga">×</button></div>`).join('');
  calc();
}
function calc() {
  let sub = 0; const by = {};
  L.forEach((l, i) => { const net = Math.round(num(l.qty) * num(l.price) * (1 - Math.min(100, num(l.discount_pct)) / 100) * 100) / 100; sub += net; by[num(l.vat_rate)] = (by[num(l.vat_rate)] || 0) + net;
    const el = lines.querySelector(`[data-i="${i}"] .amt`); if (el) el.textContent = fmt(net); });
  let disc = 0; const dv = num(discVal.value);
  if (discOn.checked && dv > 0 && sub > 0) disc = discType.value === 'pct' ? Math.round(sub * Math.min(100, dv)) / 100 : Math.min(sub, dv);
  const f = sub > 0 ? (sub - disc) / sub : 0; let tax = 0, vat = 0, rows = '';
  Object.keys(by).sort((a, b) => b - a).forEach(r => { const b = Math.round(by[r] * f * 100) / 100, v = Math.round(b * r) / 100; tax += b; vat += v; rows += `<div><span>IVA ${r}% su ${fmt(b)}</span><span>${fmt(v)}</span></div>`; });
  discBox.style.display = discOn.checked ? 'flex' : 'none';
  totals.innerHTML = `<div><span>Imponibile</span><span>${fmt(sub)}</span></div>` + (disc ? `<div><span>Sconto</span><span>– ${fmt(disc)}</span></div><div><span>Imponibile scontato</span><span>${fmt(tax)}</span></div>` : '') + rows + `<div class="big"><span>Totale</span><span>${fmt(tax + vat)}</span></div>`;
}
lines.addEventListener('input', e => { const r = e.target.closest('.ln'), k = e.target.dataset.k; if (!r || !k) return; L[r.dataset.i][k] = e.target.value; calc(); });
lines.addEventListener('change', e => { const r = e.target.closest('.ln'), k = e.target.dataset.k; if (r && k) { L[r.dataset.i][k] = e.target.value; calc(); } });
lines.addEventListener('click', e => { if (!e.target.closest('[data-del]')) return; L.splice(e.target.closest('.ln').dataset.i, 1); if (!L.length) L.push({item_id:null, description:'', unit:'mq', qty:1, price:0, discount_pct:0, vat_rate:DEFVAT}); render(); });
itemPick.onchange = () => { const it = ITEMS[itemPick.value]; if (!it) return;
  const empty = L.length === 1 && !L[0].description && !num(L[0].price);
  const row = {item_id: it.id, description: it.name + (it.description ? '\n' + it.description : ''), unit: it.unit, qty: 1, price: num(it.price), discount_pct: 0, vat_rate: num(it.vat_rate)};
  if (empty) L[0] = row; else L.push(row); itemPick.value = ''; render(); };
const BYCODE = {}; Object.values(ITEMS).forEach(it => BYCODE[it.code] = it);
pkgPick.onchange = () => { if (!pkgPick.value) return;
  if (L.length === 1 && !L[0].description && !num(L[0].price)) L = [];
  pkgPick.value.split(',').forEach(c => { const it = BYCODE[c]; if (it) L.push({item_id: it.id, description: it.name + (it.description ? '\n' + it.description : ''), unit: it.unit, qty: 1, price: num(it.price), discount_pct: 0, vat_rate: num(it.vat_rate)}); });
  pkgPick.value = ''; render(); };
addFree.onclick = () => { L.push({item_id:null, description:'', unit:'mq', qty:1, price:0, discount_pct:0, vat_rate:DEFVAT}); render(); };
[discOn, discVal, discType].forEach(el => el.addEventListener('input', calc)); discOn.onchange = calc;
docForm.onsubmit = () => { linesJson.value = JSON.stringify(L.map(l => ({...l, qty: num(l.qty), price: num(l.price), discount_pct: num(l.discount_pct), vat_rate: num(l.vat_rate)}))); };
render();
</script>
<?php admin_foot();
