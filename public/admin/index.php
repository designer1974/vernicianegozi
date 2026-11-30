<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$STATI = ['new'=>'Nuovo','contacted'=>'Contattato','quoted'=>'Preventivo inviato','accepted'=>'Accettato','rejected'=>'Rifiutato'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['do'] ?? '') === 'save' && isset($STATI[$_POST['status'] ?? ''])) {
        $db->prepare("UPDATE quotes SET status=?, admin_notes=? WHERE id=?")->execute([$_POST['status'], trim($_POST['admin_notes'] ?? ''), $id]);
        back('Preventivo #'.$id.' aggiornato.', $_SERVER['REQUEST_URI']);
    }
    if (($_POST['do'] ?? '') === 'delete') {
        $db->prepare("DELETE FROM quotes WHERE id=?")->execute([$id]);
        back('Preventivo #'.$id.' eliminato.', $_SERVER['REQUEST_URI']);
    }
}

$filter = $_GET['stato'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = []; $args = [];
if (isset($STATI[$filter])) { $where[] = 'status=?'; $args[] = $filter; }
if ($q !== '') { $where[] = '(name LIKE ? OR phone LIKE ? OR address LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$st = $db->prepare("SELECT * FROM quotes ".($where ? 'WHERE '.implode(' AND ', $where) : '')." ORDER BY id DESC LIMIT 200");
$st->execute($args);
$rows = $st->fetchAll();
$maxId = (int)$db->query("SELECT COALESCE(MAX(id),0) FROM quotes")->fetchColumn();
$counts = $db->query("SELECT status, COUNT(*) c FROM quotes GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

admin_head('Richieste dal sito', 'index');
?>
<div class="alarm" id="alarmBox">
  <i data-lucide="bell-ring"></i>
  <span id="alarmText">Allarme sonoro <b>spento</b>. Accendilo per sentire un suono forte quando arriva un preventivo (tieni questa pagina aperta).</span>
  <button class="btn sun sm" id="alarmBtn" type="button">Accendi allarme</button>
  <button class="btn ghost sm" id="testBtn" type="button">Prova suono</button>
</div>

<div class="card">
  <form class="row" method="get">
    <a class="btn sm <?= $filter === '' ? '' : 'ghost' ?>" href="/admin/">Tutti</a>
    <?php foreach ($STATI as $k => $l): ?>
      <a class="btn sm <?= $filter === $k ? '' : 'ghost' ?>" href="?stato=<?= $k ?>"><?= $l ?> (<?= (int)($counts[$k] ?? 0) ?>)</a>
    <?php endforeach; ?>
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cerca nome, telefono, indirizzo" style="max-width:260px;margin-left:auto">
  </form>
</div>

<?php if (!$rows): ?>
  <div class="card"><p style="margin:0">Nessun preventivo<?= $filter || $q ? ' con questi filtri' : ' per ora. Quando un cliente compila il modulo sul sito lo vedi qui, ricevi una email e, se lo hai impostato, un messaggio WhatsApp' ?>.</p></div>
<?php else: ?>
<div class="card" style="padding:6px 14px"><table class="resp">
<thead><tr><th>#</th><th>Cliente</th><th>Lavoro</th><th>Stato e note</th></tr></thead><tbody>
<?php foreach ($rows as $r): $wa = preg_replace('/\D/', '', $r['phone']); if (strlen($wa) === 10) $wa = '39'.$wa; ?>
<tr class="<?= $r['status'] === 'new' ? 'isnew' : '' ?>">
  <td><b>#<?= $r['id'] ?></b><div class="q-meta"><?= date('d/m/y H:i', strtotime($r['created_at'])) ?></div></td>
  <td><b><?= h($r['name']) ?></b>
    <div class="row" style="margin-top:6px">
      <a class="btn sm ghost" href="tel:<?= h($r['phone']) ?>"><i data-lucide="phone"></i><?= h($r['phone']) ?></a>
      <a class="btn sm ghost" target="_blank" href="https://wa.me/<?= $wa ?>?text=<?= rawurlencode('Buongiorno '.$r['name'].', la contattiamo da VerniciaNegozi.it per il preventivo richiesto.') ?>"><i data-lucide="message-circle"></i>WhatsApp</a>
      <?php if ($r['email']): ?><a class="btn sm ghost" href="mailto:<?= h($r['email']) ?>"><i data-lucide="mail"></i>Email</a><?php endif; ?>
    </div>
    <div class="q-meta" style="margin-top:6px"><?= h($r['address']) ?></div></td>
  <td><?= h($r['locale_type']) ?> · <?= h($r['sqm_range']) ?><div class="q-meta"><?= h($r['schedule_pref']) ?></div>
    <?php if ($r['notes']): ?><div class="q-notes"><?= h($r['notes']) ?></div><?php endif; ?></td>
  <td style="min-width:230px"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <select name="status"><?php foreach ($STATI as $k => $l): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
    <textarea name="admin_notes" placeholder="Note interne (il cliente non le vede)" style="min-height:60px;margin-top:6px"><?= h($r['admin_notes']) ?></textarea>
    <div class="row" style="margin-top:6px"><button class="btn sm" name="do" value="save">Salva</button>
    <button class="btn sm danger" name="do" value="delete" onclick="return confirm('Eliminare il preventivo #<?= $r['id'] ?>? Non si può annullare.')">Elimina</button>
    <a class="btn sm ghost" href="/admin/documento.php?new=preventivo&quote=<?= $r['id'] ?>">Fai preventivo</a>
    <a class="btn sm ghost" href="/admin/simulatore.php?quote=<?= $r['id'] ?>&name=<?= rawurlencode($r['name']) ?>&phone=<?= rawurlencode($r['phone']) ?>">Simulatore</a></div>
  </form></td>
</tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>

<script>
(() => {
  let lastId = <?= $maxId ?>, ctx = null, ringing = null;
  const on = () => localStorage.getItem('vnAlarm') === '1';
  const box = document.getElementById('alarmBox'), txt = document.getElementById('alarmText'), btn = document.getElementById('alarmBtn');
  function paint() {
    box.classList.toggle('on', on());
    txt.innerHTML = on() ? 'Allarme sonoro <b>acceso</b>. Tieni questa pagina aperta: controllo i nuovi preventivi ogni 15 secondi.'
                         : 'Allarme sonoro <b>spento</b>. Accendilo per sentire un suono forte quando arriva un preventivo (tieni questa pagina aperta).';
    btn.textContent = on() ? 'Spegni allarme' : 'Accendi allarme';
  }
  function audio() { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); if (ctx.state === 'suspended') ctx.resume(); return ctx; }
  function siren(seconds = 4) {
    const a = audio(), o = a.createOscillator(), g = a.createGain();
    o.type = 'square'; g.gain.value = 0.9; o.connect(g).connect(a.destination);
    const t = a.currentTime;
    for (let i = 0; i < seconds * 4; i++) o.frequency.setValueAtTime(i % 2 ? 660 : 1040, t + i * 0.25);
    o.start(t); o.stop(t + seconds);
  }
  function ring(q) {
    siren(); clearInterval(ringing);
    let n = 0; ringing = setInterval(() => { if (++n > 5) clearInterval(ringing); else siren(); }, 6000);
    if (navigator.vibrate) navigator.vibrate([400, 200, 400, 200, 800]);
    document.title = '🔔 NUOVO PREVENTIVO';
    if ('Notification' in window && Notification.permission === 'granted') {
      new Notification('Nuovo preventivo #' + q.id, { body: q.name + ' · ' + q.phone + (q.locale_type ? ' · ' + q.locale_type : ''), requireInteraction: true });
    }
  }
  btn.onclick = () => {
    localStorage.setItem('vnAlarm', on() ? '0' : '1');
    if (on()) { audio(); if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission(); }
    paint();
  };
  document.getElementById('testBtn').onclick = () => siren(2);
  document.addEventListener('click', () => { clearInterval(ringing); if (ctx) ctx.resume(); });
  async function poll() {
    try {
      const r = await fetch('/admin/poll.php?since=' + lastId, { credentials: 'same-origin' });
      if (!r.ok) return;
      const d = await r.json();
      const pill = document.getElementById('newCount'); if (pill) pill.textContent = d.new_count;
      if (d.latest && d.latest.length && d.max_id > lastId) {
        lastId = d.max_id;
        if (on()) ring(d.latest[0]);
        if (!document.getElementById('reloadNote')) {
          const n = document.createElement('div'); n.id = 'reloadNote'; n.className = 'flash';
          n.innerHTML = 'Sono arrivati nuovi preventivi. <a href="/admin/">Aggiorna la lista</a>';
          box.after(n);
        }
      }
    } catch (e) {}
  }
  paint(); setInterval(poll, 15000);
})();
</script>
<?php admin_foot();
