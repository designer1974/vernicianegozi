<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($do === 'add' && trim($_POST['author_name'] ?? '') && trim($_POST['text_review'] ?? '')) {
        $n = trim($_POST['author_name']);
        $ini = mb_strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', $n), 0, 2))));
        $db->prepare("INSERT INTO reviews (author_name,author_role,location,stars,text_review,avatar_initials,sort_order) VALUES (?,?,?,?,?,?,?)")
           ->execute([$n, trim($_POST['author_role']), trim($_POST['location']), max(1, min(5, (int)$_POST['stars'])), trim($_POST['text_review']), $ini, (int)$_POST['sort_order']]);
        back('Recensione aggiunta.');
    }
    if ($do === 'toggle') { $db->prepare("UPDATE reviews SET is_active=1-is_active WHERE id=?")->execute([$id]); back('Fatto.'); }
    if ($do === 'delete') { $db->prepare("DELETE FROM reviews WHERE id=?")->execute([$id]); back('Recensione eliminata.'); }
}
$rows = $db->query("SELECT * FROM reviews ORDER BY sort_order, id DESC")->fetchAll();
admin_head('Recensioni', 'recensioni');
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="add">
  <h2>Aggiungi una recensione di un cliente</h2>
  <p class="hint" style="margin-top:-6px">Inserisci solo recensioni vere, scritte dai tuoi clienti (per esempio copiate da Google o da un messaggio WhatsApp, con il loro permesso).</p>
  <div class="grid">
    <div class="f"><label>Nome cliente</label><input type="text" name="author_name" required></div>
    <div class="f"><label>Attività</label><input type="text" name="author_role" placeholder="Titolare bar"></div>
    <div class="f"><label>Zona</label><input type="text" name="location" placeholder="Ferrara"></div>
    <div class="f"><label>Stelle</label><select name="stars"><?php for ($i = 5; $i >= 1; $i--): ?><option><?= $i ?></option><?php endfor; ?></select></div>
    <div class="f"><label>Ordine</label><input type="number" name="sort_order" value="0"></div>
  </div>
  <div class="f"><label>Testo</label><textarea name="text_review" required></textarea></div>
  <button class="btn sun">Aggiungi</button>
</form>
<div class="card" style="padding:6px 14px"><table class="resp"><tbody>
<?php if (!$rows): ?><tr><td>Nessuna recensione ancora.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr class="<?= $r['is_active'] ? '' : 'off' ?>"><td><b><?= h($r['author_name']) ?></b> <?= str_repeat('★', (int)$r['stars']) ?><div class="q-meta"><?= h($r['author_role']) ?> · <?= h($r['location']) ?></div><div class="q-notes"><?= h($r['text_review']) ?></div></td>
<td style="width:200px"><form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
  <button class="btn sm ghost" name="do" value="toggle"><?= $r['is_active'] ? 'Nascondi' : 'Mostra' ?></button>
  <button class="btn sm danger" name="do" value="delete" onclick="return confirm('Eliminare questa recensione?')">Elimina</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php admin_foot();
