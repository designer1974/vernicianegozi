<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$type = in_array($_GET['tipo'] ?? '', ['preventivo','fattura'], true) ? $_GET['tipo'] : '';
$q = trim($_GET['q'] ?? '');
$where = ['1=1']; $args = [];
if ($type) { $where[] = 'd.type=?'; $args[] = $type; }
if ($q !== '') { $where[] = '(d.client_json LIKE ? OR d.subject LIKE ? OR d.number = ?)'; array_push($args, "%$q%", "%$q%", (int)$q); }
$st = $db->prepare("SELECT d.* FROM documents d WHERE ".implode(' AND ', $where)." ORDER BY d.created_at DESC LIMIT 300");
$st->execute($args); $rows = $st->fetchAll();
$sum = $db->query("SELECT type, status, COUNT(*) n, SUM(total) t FROM documents WHERE year=YEAR(CURDATE()) GROUP BY type, status")->fetchAll();
$tot = ['acc'=>0, 'fatt'=>0, 'pag'=>0];
foreach ($sum as $s) { if ($s['type']==='preventivo' && $s['status']==='accettato') $tot['acc'] += $s['t']; if ($s['type']==='fattura' && $s['status']!=='annullata' && $s['status']!=='bozza') $tot['fatt'] += $s['t']; if ($s['type']==='fattura' && $s['status']==='pagata') $tot['pag'] += $s['t']; }
admin_head('Preventivi e fatture', 'documenti');
?>
<div class="row" style="margin-bottom:16px">
  <a class="btn sun" href="/admin/documento.php?new=preventivo"><i data-lucide="file-plus"></i>Nuovo preventivo</a>
  <a class="btn" href="/admin/documento.php?new=fattura"><i data-lucide="receipt"></i>Nuova fattura</a>
  <a class="btn ghost" href="/admin/clienti.php">Clienti</a><a class="btn ghost" href="/admin/articoli.php">Articoli</a>
</div>
<div class="grid" style="margin-bottom:16px">
  <div class="card" style="margin:0"><div class="q-meta">Preventivi accettati <?= date('Y') ?></div><b style="font-size:22px"><?= eur($tot['acc']) ?></b></div>
  <div class="card" style="margin:0"><div class="q-meta">Fatturato <?= date('Y') ?></div><b style="font-size:22px"><?= eur($tot['fatt']) ?></b></div>
  <div class="card" style="margin:0"><div class="q-meta">Incassato <?= date('Y') ?></div><b style="font-size:22px"><?= eur($tot['pag']) ?></b></div>
</div>
<div class="card"><form class="row" method="get">
  <a class="btn sm <?= $type ? 'ghost' : '' ?>" href="?">Tutti</a><a class="btn sm <?= $type === 'preventivo' ? '' : 'ghost' ?>" href="?tipo=preventivo">Preventivi</a><a class="btn sm <?= $type === 'fattura' ? '' : 'ghost' ?>" href="?tipo=fattura">Fatture</a>
  <input type="hidden" name="tipo" value="<?= h($type) ?>"><input type="text" name="q" value="<?= h($q) ?>" placeholder="Cerca cliente, oggetto o numero" style="max-width:280px;margin-left:auto"></form></div>
<div class="card" style="padding:6px 14px"><table class="resp"><thead><tr><th>Documento</th><th>Cliente</th><th>Totale</th><th>Stato</th><th></th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="5">Nessun documento. Crea il primo preventivo con il pulsante in alto.</td></tr><?php endif; ?>
<?php foreach ($rows as $d): $cl = json_decode($d['client_json'] ?: '{}', true); ?>
<tr><td><b><?= h(doc_code($d)) ?></b><div class="q-meta"><?= date('d/m/Y', strtotime($d['doc_date'])) ?><?= $d['subject'] ? ' · '.h($d['subject']) : '' ?></div></td>
  <td><?= h($cl['name'] ?? '–') ?></td><td><b><?= eur($d['total']) ?></b></td>
  <td><span class="st st-<?= ['bozza'=>'contacted','inviato'=>'quoted','accettato'=>'accepted','rifiutato'=>'rejected','emessa'=>'quoted','pagata'=>'accepted','annullata'=>'rejected'][$d['status']] ?? 'contacted' ?>"><?= h(DOC_STATUS[$d['type']][$d['status']] ?? $d['status']) ?></span>
    <?= $d['client_sign'] ? '<div class="q-meta">✍ firmato dal cliente</div>' : '' ?></td>
  <td><div class="row"><a class="btn sm" href="/admin/documento.php?id=<?= $d['id'] ?>&vedi=1">Apri</a><a class="btn sm ghost" href="/admin/documento.php?id=<?= $d['id'] ?>">Modifica</a></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php admin_foot();
