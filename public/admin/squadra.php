<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$IMG = ['jpg','jpeg','png','webp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    try {
        if ($do === 'add' || $do === 'save') {
            $f = [trim($_POST['full_name'] ?? ''), trim($_POST['role'] ?? ''), trim($_POST['phone'] ?? ''), trim($_POST['email'] ?? ''),
                  strtoupper(preg_replace('/\s+/', '', $_POST['vat_number'] ?? '')), trim($_POST['zone_coverage'] ?? ''),
                  isset($_POST['verified']) ? 1 : 0, isset($_POST['show_public']) ? 1 : 0, (int)($_POST['sort_order'] ?? 0), trim($_POST['notes'] ?? '')];
            if ($f[0] === '') back('Scrivi almeno nome e cognome.');
            if ($f[6] && $f[4] === '') back('Per segnarlo come verificato serve la partita IVA.');
            if ($do === 'add') {
                $db->prepare("INSERT INTO workers (full_name,role,phone,email,vat_number,zone_coverage,verified,show_public,sort_order,notes) VALUES (?,?,?,?,?,?,?,?,?,?)")->execute($f);
                $id = (int)$db->lastInsertId();
            } else {
                $db->prepare("UPDATE workers SET full_name=?,role=?,phone=?,email=?,vat_number=?,zone_coverage=?,verified=?,show_public=?,sort_order=?,notes=? WHERE id=?")->execute([...$f, $id]);
            }
            if ($p = store_upload('photo', 'team', $IMG)) $db->prepare("UPDATE workers SET photo=? WHERE id=?")->execute([$p, $id]);
            if ($d = store_upload('id_doc', '@private/docs', ['jpg','jpeg','png','webp','pdf'])) $db->prepare("UPDATE workers SET id_doc_path=? WHERE id=?")->execute([$d, $id]);
            if ($s = store_upload('selfie', '@private/docs', $IMG)) $db->prepare("UPDATE workers SET selfie_path=? WHERE id=?")->execute([$s, $id]);
            back($do === 'add' ? 'Imbianchino aggiunto alla squadra.' : 'Dati salvati.');
        }
        if ($do === 'toggle') { $db->prepare("UPDATE workers SET is_active=1-is_active WHERE id=?")->execute([$id]); back('Fatto.'); }
        if ($do === 'delete') {
            $r = $db->prepare("SELECT photo,id_doc_path,selfie_path FROM workers WHERE id=?"); $r->execute([$id]); $w = $r->fetch();
            if ($w) { if ($w['photo']) @unlink(UPLOADS_PATH.'/team/'.basename($w['photo']));
                      foreach (['id_doc_path','selfie_path'] as $k) if ($w[$k]) @unlink(PRIVATE_PATH.'/docs/'.basename($w[$k])); }
            $db->prepare("DELETE FROM workers WHERE id=?")->execute([$id]); back('Imbianchino e documenti eliminati.');
        }
    } catch (RuntimeException $e) { back($e->getMessage()); }
}
$rows = $db->query("SELECT * FROM workers ORDER BY is_active DESC, sort_order, id")->fetchAll();
admin_head('Squadra', 'squadra');

function worker_form(array $w = []): void { $new = !$w; ?>
  <div class="grid">
    <div class="f"><label>Nome e cognome</label><input type="text" name="full_name" value="<?= h($w['full_name'] ?? '') ?>" required></div>
    <div class="f"><label>Ruolo</label><input type="text" name="role" value="<?= h($w['role'] ?? '') ?>" placeholder="Caposquadra, Imbianchino, Stuccatore"></div>
    <div class="f"><label>Telefono</label><input type="text" name="phone" value="<?= h($w['phone'] ?? '') ?>"></div>
    <div class="f"><label>Email</label><input type="email" name="email" value="<?= h($w['email'] ?? '') ?>"></div>
    <div class="f"><label>Partita IVA</label><input type="text" name="vat_number" value="<?= h($w['vat_number'] ?? '') ?>"></div>
    <div class="f"><label>Zone in cui lavora</label><input type="text" name="zone_coverage" value="<?= h($w['zone_coverage'] ?? '') ?>" placeholder="Ferrara, Cento"></div>
    <div class="f"><label>Ordine sul sito</label><input type="number" name="sort_order" value="<?= h($w['sort_order'] ?? '0') ?>"></div>
  </div>
  <div class="grid">
    <div class="f"><label>Foto per il sito <?= !empty($w['photo']) ? '(c\'è già, carica per cambiarla)' : '' ?></label><input type="file" name="photo" accept="image/*"></div>
    <div class="f"><label>Documento d'identità (riservato) <?= !empty($w['id_doc_path']) ? '✓' : '' ?></label><input type="file" name="id_doc" accept="image/*,application/pdf"></div>
    <div class="f"><label>Selfie per il riconoscimento (riservato) <?= !empty($w['selfie_path']) ? '✓' : '' ?></label><input type="file" name="selfie" accept="image/*"></div>
  </div>
  <div class="f"><label>Note interne</label><input type="text" name="notes" value="<?= h($w['notes'] ?? '') ?>"></div>
  <div class="row" style="margin-bottom:12px">
    <label style="font-weight:500"><input type="checkbox" name="verified" <?= !empty($w['verified']) ? 'checked' : '' ?>> Identità verificata (documento + volto controllati)</label>
    <label style="font-weight:500"><input type="checkbox" name="show_public" <?= $new || !empty($w['show_public']) ? 'checked' : '' ?>> Mostra sul sito</label>
  </div>
<?php }
?>
<p class="hint" style="margin-top:0">Sul sito compaiono solo foto, nome, iniziale del cognome, ruolo e i bollini "Identità verificata" e "Partita IVA". Documento, selfie, telefono, email e numero di partita IVA restano riservati e li vedi solo tu.</p>
<form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="add">
  <h2>Aggiungi un imbianchino</h2><?php worker_form(); ?><button class="btn sun"><i data-lucide="user-plus"></i>Aggiungi alla squadra</button>
</form>
<?php foreach ($rows as $w): ?>
<details class="card <?= $w['is_active'] ? '' : 'off' ?>">
  <summary style="cursor:pointer;display:flex;align-items:center;gap:12px;list-style:none">
    <?php if ($w['photo']): ?><img src="/uploads/team/<?= h($w['photo']) ?>" alt="" style="width:46px;height:46px;border-radius:50%;object-fit:cover"><?php endif; ?>
    <b><?= h($w['full_name']) ?></b> <span class="q-meta"><?= h($w['role']) ?></span>
    <?= $w['verified'] ? '<span class="st st-accepted">Verificato</span>' : '<span class="st st-contacted">Da verificare</span>' ?>
    <?= $w['show_public'] ? '' : '<span class="st st-rejected">Non sul sito</span>' ?>
    <?php foreach (['id_doc_path'=>'Documento','selfie_path'=>'Selfie'] as $k => $l): if ($w[$k]): ?>
      <a class="btn sm ghost" href="/admin/doc.php?id=<?= $w['id'] ?>&f=<?= $k === 'id_doc_path' ? 'doc' : 'selfie' ?>" target="_blank" onclick="event.stopPropagation()"><?= $l ?></a>
    <?php endif; endforeach; ?>
  </summary>
  <form method="post" enctype="multipart/form-data" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $w['id'] ?>">
    <?php worker_form($w); ?>
    <div class="row"><button class="btn" name="do" value="save">Salva</button>
    <button class="btn ghost" name="do" value="toggle"><?= $w['is_active'] ? 'Disattiva' : 'Riattiva' ?></button>
    <button class="btn danger" name="do" value="delete" onclick="return confirm('Eliminare <?= h($w['full_name']) ?> e i suoi documenti? Non si può annullare.')">Elimina</button></div>
  </form>
</details>
<?php endforeach; admin_foot();
