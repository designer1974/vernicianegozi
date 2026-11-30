<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0); $do = $_POST['do'] ?? '';
    if ($do === 'delete') { $db->prepare("DELETE FROM doc_items WHERE id=?")->execute([$id]); back('Articolo eliminato.'); }
    if ($do === 'toggle') { $db->prepare("UPDATE doc_items SET active=1-active WHERE id=?")->execute([$id]); back('Fatto.'); }
    $v = [mb_substr(trim($_POST['code'] ?? ''), 0, 40), mb_substr(trim($_POST['name'] ?? ''), 0, 200), trim($_POST['description'] ?? ''),
          mb_substr(trim($_POST['unit'] ?? ''), 0, 20), round((float)str_replace(',', '.', $_POST['price'] ?? 0), 2), (float)($_POST['vat_rate'] ?? 22)];
    if ($v[1] === '') back('Il nome è obbligatorio.');
    if ($id) $db->prepare("UPDATE doc_items SET code=?,name=?,description=?,unit=?,price=?,vat_rate=? WHERE id=?")->execute([...$v, $id]);
    else $db->prepare("INSERT INTO doc_items (code,name,description,unit,price,vat_rate) VALUES (?,?,?,?,?,?)")->execute($v);
    back('Articolo salvato.');
}
$rows = $db->query("SELECT * FROM doc_items ORDER BY active DESC, name")->fetchAll();
$edit = null; if (isset($_GET['id'])) { $e = $db->prepare("SELECT * FROM doc_items WHERE id=?"); $e->execute([(int)$_GET['id']]); $edit = $e->fetch() ?: null; }
admin_head('Articoli e lavorazioni', 'articoli');
?>
<p class="hint" style="margin-top:0">Il listino delle tue lavorazioni: quando fai un preventivo le aggiungi con un clic, con prezzo e IVA già pronti (poi puoi cambiarli nel documento).</p>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <h2><?= $edit ? 'Modifica articolo' : 'Nuovo articolo' ?></h2>
  <div class="grid">
    <div class="f"><label>Codice</label><input type="text" name="code" value="<?= h($edit['code'] ?? '') ?>"></div>
    <div class="f"><label>Nome</label><input type="text" name="name" value="<?= h($edit['name'] ?? '') ?>" required></div>
    <div class="f"><label>Unità</label><select name="unit"><?php foreach (['mq','ml','ore','pz','corpo','giorno'] as $u): ?><option <?= ($edit['unit'] ?? 'mq') === $u ? 'selected' : '' ?>><?= $u ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Prezzo (€, IVA esclusa)</label><input type="text" name="price" inputmode="decimal" value="<?= h(isset($edit['price']) ? number_format((float)$edit['price'], 2, ',', '') : '') ?>"></div>
    <div class="f"><label>IVA</label><select name="vat_rate"><?php foreach (VAT_RATES as $r => $l): ?><option value="<?= $r ?>" <?= (string)(float)($edit['vat_rate'] ?? 22) === $r ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="f"><label>Descrizione</label><textarea name="description"><?= h($edit['description'] ?? '') ?></textarea></div>
  <div class="row"><button class="btn sun">Salva articolo</button><?php if ($edit): ?><a class="btn ghost" href="/admin/articoli.php">Annulla</a><?php endif; ?></div>
</form>
<div class="card" style="padding:6px 14px"><table class="resp"><thead><tr><th>Articolo</th><th>Prezzo</th><th>IVA</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr class="<?= $r['active'] ? '' : 'off' ?>">
  <td><b><?= h($r['name']) ?></b> <span class="q-meta"><?= h($r['code']) ?></span><div class="q-meta"><?= h($r['description']) ?></div></td>
  <td><?= eur($r['price']) ?> / <?= h($r['unit']) ?><?= (float)$r['price'] == 0 ? '<div class="q-meta">da impostare</div>' : '' ?></td>
  <td><?= (float)$r['vat_rate'] ?>%</td>
  <td><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <a class="btn sm ghost" href="?id=<?= $r['id'] ?>">Modifica</a>
    <button class="btn sm ghost" name="do" value="toggle"><?= $r['active'] ? 'Disattiva' : 'Attiva' ?></button>
    <button class="btn sm danger" name="do" value="delete" onclick="return confirm('Eliminare questo articolo?')">Elimina</button></form></td>
</tr><?php endforeach; ?></tbody></table></div>
<?php admin_foot();
