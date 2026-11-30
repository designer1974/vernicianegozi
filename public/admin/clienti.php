<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$F = ['name'=>'Nome / Ragione sociale','vat'=>'Partita IVA','cf'=>'Codice fiscale','address'=>'Indirizzo','cap'=>'CAP','city'=>'Città','prov'=>'Prov.','phone'=>'Telefono','email'=>'Email','pec'=>'PEC','sdi'=>'Codice SDI','notes'=>'Note'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? '';
    if ($do === 'delete') { $db->prepare("DELETE FROM doc_clients WHERE id=?")->execute([$id]); back('Cliente eliminato.'); }
    $vals = array_map(fn($k) => mb_substr(trim($_POST[$k] ?? ''), 0, $k === 'notes' ? 2000 : 255), array_keys($F));
    if ($vals[0] === '') back('Il nome è obbligatorio.');
    if ($id) $db->prepare("UPDATE doc_clients SET ".implode(',', array_map(fn($k) => "$k=?", array_keys($F)))." WHERE id=?")->execute([...$vals, $id]);
    else $db->prepare("INSERT INTO doc_clients (".implode(',', array_keys($F)).") VALUES (".rtrim(str_repeat('?,', count($F)), ',').")")->execute($vals);
    back('Cliente salvato.');
}
$q = trim($_GET['q'] ?? '');
$st = $db->prepare("SELECT c.*, (SELECT COUNT(*) FROM documents d WHERE d.client_id=c.id) n FROM doc_clients c WHERE name LIKE ? OR phone LIKE ? OR vat LIKE ? ORDER BY name LIMIT 300");
$st->execute(["%$q%", "%$q%", "%$q%"]); $rows = $st->fetchAll();
$edit = null; if (isset($_GET['id'])) { $e = $db->prepare("SELECT * FROM doc_clients WHERE id=?"); $e->execute([(int)$_GET['id']]); $edit = $e->fetch() ?: null; }
admin_head('Clienti', 'clienti');
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <h2><?= $edit ? 'Modifica cliente' : 'Nuovo cliente' ?></h2>
  <div class="grid"><?php foreach ($F as $k => $l): if ($k === 'notes') continue; ?>
    <div class="f"><label><?= $l ?></label><input type="text" name="<?= $k ?>" value="<?= h($edit[$k] ?? '') ?>" <?= $k === 'name' ? 'required' : '' ?>></div>
  <?php endforeach; ?></div>
  <div class="f"><label>Note</label><textarea name="notes"><?= h($edit['notes'] ?? '') ?></textarea></div>
  <div class="row"><button class="btn sun">Salva cliente</button><?php if ($edit): ?><a class="btn ghost" href="/admin/clienti.php">Annulla</a><?php endif; ?></div>
</form>
<div class="card"><form class="row" method="get"><input type="text" name="q" value="<?= h($q) ?>" placeholder="Cerca nome, telefono, P.IVA" style="max-width:320px"><button class="btn ghost">Cerca</button></form></div>
<div class="card" style="padding:6px 14px"><table class="resp"><thead><tr><th>Cliente</th><th>Contatti</th><th>Documenti</th><th></th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="4">Nessun cliente ancora.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?><tr>
  <td><b><?= h($r['name']) ?></b><div class="q-meta"><?= h(trim($r['address'].' '.$r['city'])) ?><?= $r['vat'] ? ' · P.IVA '.h($r['vat']) : '' ?></div></td>
  <td class="q-meta"><?= h($r['phone']) ?><br><?= h($r['email']) ?></td>
  <td><?= (int)$r['n'] ?></td>
  <td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <a class="btn sm" href="/admin/documento.php?new=preventivo&client=<?= $r['id'] ?>">+ Preventivo</a>
    <a class="btn sm ghost" href="?id=<?= $r['id'] ?>">Modifica</a>
    <button class="btn sm danger" name="do" value="delete" onclick="return confirm('Eliminare il cliente? I documenti già fatti restano.')">Elimina</button></form></td>
</tr><?php endforeach; ?></tbody></table></div>
<?php admin_foot();
