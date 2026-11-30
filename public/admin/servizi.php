<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $vals = [trim($_POST['icon'] ?? ''), trim($_POST['title'] ?? ''), trim($_POST['description'] ?? ''), trim($_POST['badge'] ?? ''),
             ($_POST['price_from'] ?? '') === '' ? null : (float)str_replace(',', '.', $_POST['price_from']), (int)($_POST['sort_order'] ?? 0)];
    if ($do === 'add' && $vals[1]) { $db->prepare("INSERT INTO services (icon,title,description,badge,price_from,sort_order) VALUES (?,?,?,?,?,?)")->execute($vals); back('Servizio aggiunto.'); }
    if ($do === 'save' && $vals[1]) { $db->prepare("UPDATE services SET icon=?,title=?,description=?,badge=?,price_from=?,sort_order=? WHERE id=?")->execute([...$vals, $id]); back('Servizio salvato.'); }
    if ($do === 'toggle') { $db->prepare("UPDATE services SET is_active=1-is_active WHERE id=?")->execute([$id]); back('Fatto.'); }
    if ($do === 'delete') { $db->prepare("DELETE FROM services WHERE id=?")->execute([$id]); back('Servizio eliminato.'); }
}
$rows = $db->query("SELECT * FROM services ORDER BY sort_order, id")->fetchAll();
admin_head('Servizi', 'servizi');
function service_fields(array $r = []): void { ?>
  <div class="grid">
    <div class="f"><label>Icona (emoji)</label><input type="text" name="icon" value="<?= h($r['icon'] ?? '') ?>" placeholder="🏪"></div>
    <div class="f"><label>Titolo</label><input type="text" name="title" value="<?= h($r['title'] ?? '') ?>" required></div>
    <div class="f"><label>Etichetta</label><input type="text" name="badge" value="<?= h($r['badge'] ?? '') ?>" placeholder="Più richiesto"></div>
    <div class="f"><label>Prezzo da (€)</label><input type="text" name="price_from" value="<?= h($r['price_from'] ?? '') ?>"></div>
    <div class="f"><label>Ordine</label><input type="number" name="sort_order" value="<?= h($r['sort_order'] ?? '0') ?>"></div>
  </div>
  <div class="f"><label>Descrizione</label><textarea name="description"><?= h($r['description'] ?? '') ?></textarea></div>
<?php }
?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="add"><h2>Nuovo servizio</h2><?php service_fields(); ?><button class="btn sun">Aggiungi servizio</button></form>
<?php foreach ($rows as $r): ?>
<form method="post" class="card <?= $r['is_active'] ? '' : 'off' ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
  <?php service_fields($r); ?>
  <div class="row"><button class="btn" name="do" value="save">Salva</button>
  <button class="btn ghost" name="do" value="toggle"><?= $r['is_active'] ? 'Nascondi' : 'Mostra' ?></button>
  <button class="btn danger" name="do" value="delete" onclick="return confirm('Eliminare questo servizio?')">Elimina</button></div>
</form>
<?php endforeach; admin_foot();
