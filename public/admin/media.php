<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$IMG = ['jpg','jpeg','png','webp'];

function youtube_id(string $u): string {
    if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $u, $m)) return $m[1];
    return preg_match('~^[A-Za-z0-9_-]{11}$~', $u) ? $u : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($do === 'video') {
            $yt = youtube_id(trim($_POST['youtube'] ?? ''));
            $file = $yt ? null : store_upload('video', 'videos', ['mp4','webm','mov']);
            if (!$yt && !$file) back('Carica un file video oppure incolla un link YouTube.');
            $thumb = store_upload('thumb', 'thumbs', $IMG);
            $hero = isset($_POST['is_hero']) && !$yt ? 1 : 0;
            if ($hero) $db->exec("UPDATE videos SET is_hero=0");
            $db->prepare("INSERT INTO videos (title,description,type,source,thumbnail,is_hero,sort_order) VALUES (?,?,?,?,?,?,?)")
               ->execute([trim($_POST['title']), trim($_POST['description']), $yt ? 'youtube' : 'upload', $yt ?: $file, $thumb ? 'thumbs/'.$thumb : ($yt ? null : null), $hero, (int)$_POST['sort_order']]);
            back('Video aggiunto.');
        }
        if ($do === 'hero') { $db->exec("UPDATE videos SET is_hero=0"); $db->prepare("UPDATE videos SET is_hero=1 WHERE id=? AND type='upload'")->execute([$id]); back('Video in alto nella home impostato.'); }
        if ($do === 'vtoggle') { $db->prepare("UPDATE videos SET is_active=1-is_active WHERE id=?")->execute([$id]); back('Fatto.'); }
        if ($do === 'vdelete') {
            $r = $db->prepare("SELECT type,source,thumbnail FROM videos WHERE id=?"); $r->execute([$id]); $v = $r->fetch();
            if ($v && $v['type'] === 'upload') @unlink(UPLOADS_PATH.'/videos/'.basename($v['source']));
            if ($v && $v['thumbnail']) @unlink(UPLOADS_PATH.'/thumbs/'.basename($v['thumbnail']));
            $db->prepare("DELETE FROM videos WHERE id=?")->execute([$id]); back('Video eliminato.');
        }
        if ($do === 'slide') {
            $img = store_upload('image', 'slides', $IMG);
            if (!$img) back('Scegli una foto per lo slideshow.');
            $db->prepare("INSERT INTO slideshow_images (title,subtitle,image_path,cta_text,cta_url,sort_order) VALUES (?,?,?,?,?,?)")
               ->execute([trim($_POST['title']), trim($_POST['subtitle']), 'slides/'.$img, trim($_POST['cta_text']), trim($_POST['cta_url']), (int)$_POST['sort_order']]);
            back('Foto aggiunta allo slideshow.');
        }
        if ($do === 'stoggle') { $db->prepare("UPDATE slideshow_images SET is_active=1-is_active WHERE id=?")->execute([$id]); back('Fatto.'); }
        if ($do === 'sdelete') {
            $r = $db->prepare("SELECT image_path FROM slideshow_images WHERE id=?"); $r->execute([$id]);
            if ($p = $r->fetchColumn()) @unlink(UPLOADS_PATH.'/slides/'.basename($p));
            $db->prepare("DELETE FROM slideshow_images WHERE id=?")->execute([$id]); back('Foto eliminata.');
        }
    } catch (RuntimeException $e) { back($e->getMessage()); }
}
$videos = $db->query("SELECT * FROM videos ORDER BY sort_order, id DESC")->fetchAll();
$slides = $db->query("SELECT * FROM slideshow_images ORDER BY sort_order, id")->fetchAll();
admin_head('Video e slideshow', 'media');
?>
<p class="hint" style="margin-top:0">Le foto dello slideshow compaiono nello <b>slider dei lavori</b> subito sotto il titolo, ognuna con titolo, descrizione e pulsanti Prenota, Chiama e WhatsApp.</p>

<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="video">
  <h2>Aggiungi un video</h2><div class="grid">
  <div class="f"><label>File video (mp4, max 200 MB)</label><input type="file" name="video" accept="video/mp4,video/webm,video/quicktime"></div>
  <div class="f"><label>…oppure link YouTube</label><input type="url" name="youtube" placeholder="https://youtu.be/..."></div>
  <div class="f"><label>Copertina (facoltativa)</label><input type="file" name="thumb" accept="image/*"></div>
  <div class="f"><label>Titolo</label><input type="text" name="title" required></div>
  <div class="f"><label>Ordine</label><input type="number" name="sort_order" value="0"></div></div>
  <div class="f"><label>Descrizione</label><input type="text" name="description"></div>
  <div class="f"><label><input type="checkbox" name="is_hero"> Usa come video di sfondo in alto nella home (solo file caricati)</label></div>
  <button class="btn sun"><i data-lucide="upload"></i>Aggiungi video</button>
  <div class="hint">Un video grande può impiegare qualche minuto a caricarsi: non chiudere la pagina.</div>
</form>
<div class="thumbs"><?php foreach ($videos as $v): ?>
  <div class="thumb <?= $v['is_active'] ? '' : 'off' ?>">
    <?php if ($v['type'] === 'upload'): ?><video src="/uploads/videos/<?= h($v['source']) ?>" muted preload="metadata"></video>
    <?php else: ?><img src="<?= $v['thumbnail'] ? '/uploads/'.h($v['thumbnail']) : 'https://img.youtube.com/vi/'.h($v['source']).'/hqdefault.jpg' ?>" alt=""><?php endif; ?>
    <div class="b"><b><?= h($v['title']) ?></b> <?= $v['is_hero'] ? '<span class="st st-accepted">In alto nella home</span>' : '' ?>
    <div class="q-meta"><?= $v['type'] === 'upload' ? 'File caricato' : 'YouTube' ?></div>
    <form method="post" class="row" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $v['id'] ?>">
      <?php if ($v['type'] === 'upload' && !$v['is_hero']): ?><button class="btn sm ghost" name="do" value="hero">Metti in alto</button><?php endif; ?>
      <button class="btn sm ghost" name="do" value="vtoggle"><?= $v['is_active'] ? 'Nascondi' : 'Mostra' ?></button>
      <button class="btn sm danger" name="do" value="vdelete" onclick="return confirm('Eliminare questo video?')">Elimina</button></form></div></div>
<?php endforeach; ?></div><br>

<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="slide">
  <h2>Aggiungi una slide allo slider dei lavori</h2><div class="grid">
  <div class="f"><label>Foto (orizzontale, almeno 1600 px)</label><input type="file" name="image" accept="image/*" required></div>
  <div class="f"><label>Titolo</label><input type="text" name="title"></div>
  <div class="f"><label>Descrizione (il valore del lavoro)</label><input type="text" name="subtitle"></div>
  <div class="f"><label>Testo del pulsante</label><input type="text" name="cta_text" placeholder="Prenota sopralluogo"></div>
  <div class="f"><label>Link del pulsante</label><input type="text" name="cta_url" placeholder="#preventivo"></div>
  <div class="f"><label>Ordine</label><input type="number" name="sort_order" value="0"></div></div>
  <button class="btn sun"><i data-lucide="upload"></i>Aggiungi foto</button>
</form>
<div class="thumbs"><?php foreach ($slides as $s): ?>
  <div class="thumb <?= $s['is_active'] ? '' : 'off' ?>"><img src="<?= str_starts_with($s['image_path'], '/') ? h($s['image_path']) : '/uploads/'.h($s['image_path']) ?>" alt="">
    <div class="b"><b><?= h($s['title'] ?: 'Senza titolo') ?></b><div class="q-meta"><?= h($s['subtitle']) ?></div>
    <form method="post" class="row" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>">
      <button class="btn sm ghost" name="do" value="stoggle"><?= $s['is_active'] ? 'Nascondi' : 'Mostra' ?></button>
      <button class="btn sm danger" name="do" value="sdelete" onclick="return confirm('Eliminare questa foto?')">Elimina</button></form></div></div>
<?php endforeach; ?></div>
<?php admin_foot();
