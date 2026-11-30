<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$TIPI = ['negozio'=>'Negozio','bar'=>'Bar / ristorante','ufficio'=>'Ufficio','capannone'=>'Capannone','hotel'=>'Hotel','salone'=>'Salone','altro'=>'Altro'];
$IMG = ['jpg','jpeg','png','webp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($do === 'add') {
            $b = store_upload('before', 'gallery', $IMG); $a = store_upload('after', 'gallery', $IMG);
            if (!$b || !$a) back('Carica sia la foto PRIMA sia la foto DOPO.');
            $db->prepare("INSERT INTO gallery_items (title,location,type,image_before,image_after,description,sort_order,is_demo) VALUES (?,?,?,?,?,?,?,?)")
               ->execute([trim($_POST['title']), trim($_POST['location']), isset($TIPI[$_POST['type']]) ? $_POST['type'] : 'altro', $b, $a, trim($_POST['description']), (int)$_POST['sort_order'], isset($_POST['is_demo']) ? 1 : 0]);
            back('Lavoro aggiunto alla galleria.');
        }
        if ($do === 'toggle') { $db->prepare("UPDATE gallery_items SET is_active=1-is_active WHERE id=?")->execute([$id]); back('Fatto.'); }
        if ($do === 'delete') {
            $r = $db->prepare("SELECT image_before,image_after FROM gallery_items WHERE id=?"); $r->execute([$id]);
            foreach ((array)$r->fetch() as $f) if ($f) @unlink(UPLOADS_PATH.'/gallery/'.basename($f));
            $db->prepare("DELETE FROM gallery_items WHERE id=?")->execute([$id]); back('Lavoro eliminato.');
        }
    } catch (RuntimeException $e) { back($e->getMessage()); }
}
$items = $db->query("SELECT * FROM gallery_items ORDER BY sort_order, id DESC")->fetchAll();
admin_head('Galleria prima / dopo', 'galleria');
?>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="add">
  <h2>Aggiungi un lavoro</h2><div class="grid">
  <div class="f"><label>Foto PRIMA</label><input type="file" name="before" accept="image/*" required></div>
  <div class="f"><label>Foto DOPO</label><input type="file" name="after" accept="image/*" required></div>
  <div class="f"><label>Titolo</label><input type="text" name="title" placeholder="Boutique in centro" required></div>
  <div class="f"><label>Zona</label><input type="text" name="location" placeholder="Ferrara centro"></div>
  <div class="f"><label>Tipo di locale</label><select name="type"><?php foreach ($TIPI as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="f"><label>Ordine (0 = primo)</label><input type="number" name="sort_order" value="0"></div></div>
  <div class="f"><label>Descrizione</label><input type="text" name="description" placeholder="Pareti e soffitto in un giorno, negozio aperto il lunedì"></div>
  <div class="f"><label style="font-weight:500"><input type="checkbox" name="is_demo"> Immagine creata con l'intelligenza artificiale (sul sito compare "Immagine dimostrativa")</label></div>
  <button class="btn sun"><i data-lucide="upload"></i>Aggiungi</button>
</form>
<?php if (!$items): ?><div class="card">Nessun lavoro ancora. Aggiungi il primo con le foto prima e dopo.</div><?php endif; ?>
<div class="thumbs"><?php foreach ($items as $it): ?>
  <div class="thumb <?= $it['is_active'] ? '' : 'off' ?>"><div class="pics">
    <img src="/uploads/gallery/<?= h($it['image_before']) ?>" alt="Prima"><img src="/uploads/gallery/<?= h($it['image_after']) ?>" alt="Dopo"></div>
    <div class="b"><b><?= h($it['title']) ?></b><div class="q-meta"><?= h($it['location']) ?> · <?= h($TIPI[$it['type']] ?? '') ?><?= !empty($it['is_demo']) ? ' · Dimostrativa' : '' ?></div>
    <form method="post" class="row" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $it['id'] ?>">
      <button class="btn sm ghost" name="do" value="toggle"><?= $it['is_active'] ? 'Nascondi' : 'Mostra' ?></button>
      <button class="btn sm danger" name="do" value="delete" onclick="return confirm('Eliminare questo lavoro e le sue foto?')">Elimina</button></form></div></div>
<?php endforeach; ?></div>
<?php admin_foot();
