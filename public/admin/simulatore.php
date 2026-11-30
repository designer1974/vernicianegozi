<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$pid = (int)($_GET['p'] ?? 0);
$project = null; $variants = [];
if ($pid) {
    $st = $db->prepare("SELECT * FROM sim_projects WHERE id=?"); $st->execute([$pid]); $project = $st->fetch();
    if ($project) { $v = $db->prepare("SELECT * FROM sim_variants WHERE project_id=? ORDER BY id DESC"); $v->execute([$pid]); $variants = $v->fetchAll(); }
    $series = [];
    foreach ($variants as $k => $vv) if ((int)$vv['step'] > 0) { $series[$vv['series']][(int)$vv['step']] = $vv; unset($variants[$k]); }
}
$hasKey = getSetting('gemini_api_key', '') !== '';
$PALETTE = [
  ['Bianco puro','#F7F7F2'],['Bianco caldo','#F3EEE3'],['Panna','#EFE6D2'],['Sabbia','#E3D3B4'],
  ['Tortora','#CDC3B5'],['Greige','#BFB6A8'],['Grigio perla','#D9D9D6'],['Grigio cemento','#A7A9A6'],
  ['Antracite','#4A4E52'],['Salvia','#A9B8A0'],['Verde bosco','#3F5A47'],['Azzurro polvere','#B9CBD6'],
  ['Blu notte','#23344F'],['Terracotta','#C46A4A'],['Ocra','#D4A24C'],['Rosa cipria','#E7C9C1'],
];
admin_head($project ? 'Simulatore · '.($project['client_name'] ?: 'Progetto #'.$pid) : 'Simulatore lavori', 'simulatore');
?>
<style>
.ba{position:relative;overflow:hidden;border-radius:10px;background:#111;aspect-ratio:4/3;touch-action:pan-y}
.ba img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain}
.ba .after{clip-path:inset(0 0 0 var(--x,50%))}
.ba .line{position:absolute;top:0;bottom:0;left:var(--x,50%);width:3px;background:#F5C518;transform:translateX(-1px);pointer-events:none}
.ba .knob{position:absolute;top:50%;left:var(--x,50%);transform:translate(-50%,-50%);background:#F5C518;color:#0D1B2A;border-radius:99px;padding:6px 10px;font-weight:800;font-size:13px;pointer-events:none}
.ba input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:ew-resize;margin:0}
.ba .tag{position:absolute;top:8px;background:rgba(0,0,0,.6);color:#fff;font-size:12px;font-weight:700;padding:3px 8px;border-radius:5px}
.sw{display:grid;grid-template-columns:repeat(auto-fill,minmax(64px,1fr));gap:8px}
.sw button{border:2px solid var(--line);border-radius:10px;padding:0;background:#fff;cursor:pointer;overflow:hidden;text-align:left}
.sw button span{display:block;height:38px}
.sw button small{display:block;font-size:11px;padding:3px 5px;line-height:1.2}
.sw button.on{border-color:#0D1B2A;box-shadow:0 0 0 2px #F5C518}
.sim-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px}
.pill-opt{display:flex;flex-wrap:wrap;gap:8px}.pill-opt label{border:1px solid var(--line);border-radius:99px;padding:7px 12px;cursor:pointer;font-weight:500;background:#fff}
.pill-opt input{margin-right:6px}
.busy{display:none;align-items:center;gap:10px;margin-top:10px;color:var(--ink2)}.busy.on{display:flex}
.spin{width:20px;height:20px;border:3px solid #ddd;border-top-color:#0D1B2A;border-radius:50%;animation:sp 1s linear infinite}@keyframes sp{to{transform:rotate(360deg)}}
@media(max-width:820px){.sim-grid{grid-template-columns:1fr}}
</style>

<?php if (!$hasKey): ?>
<div class="err">Per creare le anteprime serve la chiave di Google. Inseriscila in <a href="/admin/impostazioni.php#ai">Impostazioni → Intelligenza artificiale</a>. Puoi già creare il progetto e caricare la foto.</div>
<?php endif; ?>

<?php if (!$project): ?>
<div class="card"><h2>Nuovo progetto</h2>
  <p class="hint" style="margin-top:-6px">Scatta o carica la foto della parete del cliente. Poi scegli i lavori e il colore: l'anteprima mostra il risultato su quella stessa foto.</p>
  <div class="grid">
    <div class="f"><label>Nome cliente</label><input type="text" id="cName" value="<?= h($_GET['name'] ?? '') ?>"></div>
    <div class="f"><label>Telefono / WhatsApp</label><input type="text" id="cPhone" value="<?= h($_GET['phone'] ?? '') ?>"></div>
    <div class="f"><label>Preventivo n° (facoltativo)</label><input type="number" id="cQuote" value="<?= (int)($_GET['quote'] ?? 0) ?: '' ?>"></div>
  </div>
  <div class="f"><label>Foto della parete</label><input type="file" id="cPhoto" accept="image/*" capture="environment"></div>
  <img id="cPrev" alt="" style="display:none;max-width:100%;max-height:340px;border-radius:10px;margin-bottom:12px">
  <button class="btn sun" id="cGo"><i data-lucide="camera"></i>Crea progetto</button>
  <div class="busy" id="cBusy"><div class="spin"></div>Carico la foto…</div>
</div>
<?php $list = $db->query("SELECT p.*, (SELECT COUNT(*) FROM sim_variants v WHERE v.project_id=p.id) n FROM sim_projects p ORDER BY id DESC LIMIT 60")->fetchAll(); ?>
<?php if ($list): ?>
<div class="thumbs"><?php foreach ($list as $p): ?>
  <a class="thumb" href="?p=<?= $p['id'] ?>" style="text-decoration:none"><img src="/uploads/sim/<?= h($p['before_img']) ?>" alt="">
    <div class="b"><b><?= h($p['client_name'] ?: 'Progetto #'.$p['id']) ?></b><div class="q-meta"><?= date('d/m/y', strtotime($p['created_at'])) ?> · <?= (int)$p['n'] ?> anteprime<?= $p['chosen_variant'] ? ' · <span class="st st-accepted">Scelta fatta</span>' : '' ?></div></div></a>
<?php endforeach; ?></div>
<?php endif; ?>

<?php else:
  $link = SITE_URL.'/proposta.php?t='.$project['token'];
  $wa = preg_replace('/\D/', '', (string)$project['client_phone']); if (strlen($wa) === 10) $wa = '39'.$wa;
  $waText = rawurlencode('Buongiorno'.($project['client_name'] ? ' '.$project['client_name'] : '').', ecco le anteprime del lavoro sulle sue pareti. Scelga quella che preferisce: '.$link); ?>
<div class="card">
  <div class="row" style="justify-content:space-between">
    <div><b><?= h($project['client_name'] ?: 'Progetto #'.$pid) ?></b> <span class="q-meta"><?= h($project['client_phone']) ?><?= $project['quote_id'] ? ' · preventivo #'.(int)$project['quote_id'] : '' ?></span>
      <?php if ($project['chosen_variant']): ?><span class="st st-accepted">Il cliente ha scelto un'anteprima</span><?php endif; ?></div>
    <div class="row">
      <a class="btn sm" href="<?= h($link) ?>" target="_blank"><i data-lucide="eye"></i>Pagina del cliente</a>
      <a class="btn sm sun" href="https://wa.me/<?= $wa ?>?text=<?= $waText ?>" target="_blank"><i data-lucide="message-circle"></i>Manda su WhatsApp</a>
      <button class="btn sm ghost" onclick="navigator.clipboard.writeText('<?= h($link) ?>');this.textContent='Link copiato'">Copia link</button>
      <a class="btn sm ghost" href="/admin/simulatore.php">Tutti i progetti</a>
    </div>
  </div>
</div>

<div class="sim-grid">
  <div class="card"><h2>Foto PRIMA</h2><img src="/uploads/sim/<?= h($project['before_img']) ?>" alt="Foto prima" style="width:100%;border-radius:10px"></div>
  <div class="card"><h2>Cosa vuoi mostrare</h2>
    <div class="f"><label>Dove</label><div class="pill-opt">
      <label><input type="radio" name="place" value="negozio" checked>Negozio / locale</label>
      <label><input type="radio" name="place" value="casa">Casa</label>
      <label><input type="radio" name="place" value="facciata">Facciata esterna</label></div></div>
    <div class="f"><label>Lavori</label><div class="pill-opt">
      <label><input type="checkbox" id="oCracks" checked>Ripara crepe e buchi</label>
      <label><input type="checkbox" id="oSkim" checked>Rasatura liscia</label></div></div>
    <div class="f"><label>Colore delle pareti</label>
      <div class="sw" id="swMain"><?php foreach ($PALETTE as $i => [$n, $c]): ?><button type="button" data-c="<?= $c ?>" data-n="<?= h($n) ?>" class="<?= $i === 1 ? 'on' : '' ?>"><span style="background:<?= $c ?>"></span><small><?= h($n) ?></small></button><?php endforeach; ?></div>
      <div class="row" style="margin-top:8px"><span class="hint">Altro colore:</span><input type="color" id="cCustom" value="#F3EEE3"></div></div>
    <div class="f"><label>Finitura</label><select id="oFinish">
      <option value="opaco">Pittura liscia opaca</option><option value="satinato">Liscia satinata</option>
      <option value="spatolato">Spatolato veneziano</option><option value="cemento">Effetto cemento</option><option value="resina">Microcemento / resina</option></select></div>
    <div class="f"><label><input type="checkbox" id="oAccent"> Parete di fondo di un altro colore</label>
      <div class="sw" id="swAccent" style="display:none;margin-top:8px"><?php foreach ($PALETTE as $i => [$n, $c]): ?><button type="button" data-c="<?= $c ?>" data-n="<?= h($n) ?>" class="<?= $n === 'Salvia' ? 'on' : '' ?>"><span style="background:<?= $c ?>"></span><small><?= h($n) ?></small></button><?php endforeach; ?></div></div>
    <div class="f"><label>Richiesta del cliente (facoltativa)</label><input type="text" id="oNotes" placeholder="es. soffitto bianco, battiscopa grigio"></div>
    <div class="row">
      <button class="btn sun" id="genSteps" <?= $hasKey ? '' : 'disabled' ?>><i data-lucide="list-ordered"></i>Crea percorso passo passo (4 foto)</button>
      <button class="btn" id="gen" <?= $hasKey ? '' : 'disabled' ?>><i data-lucide="sparkles"></i>Solo risultato finale</button>
    </div>
    <p class="hint">Passo passo: 1 Pulizia → 2 Rasatura → 3 Prima mano → 4 Risultato finale. Ci vogliono circa 1-2 minuti, non chiudere la pagina.</p>
    <div class="busy" id="gBusy"><div class="spin"></div><span id="gMsg">Sto creando l'anteprima, ci vogliono 10-40 secondi…</span></div>
  </div>
</div>

<?php foreach ($series as $sid => $steps): ksort($steps); ?>
<div class="card stepper" data-series="<?= h($sid) ?>">
  <h2>Percorso passo passo</h2>
  <div class="row st-tabs" style="margin-bottom:10px">
    <button class="btn sm" data-src="/uploads/sim/<?= h($project['before_img']) ?>">Foto attuale</button>
    <?php foreach (SIM_STEPS as $n => $name): if (isset($steps[$n])): ?><button class="btn sm ghost" data-src="/uploads/sim/<?= h($steps[$n]['image']) ?>"><?= $n ?>. <?= h($name) ?></button><?php endif; endforeach; ?>
  </div>
  <video class="st-video" controls playsinline style="display:none;width:100%;border-radius:10px;background:#000;margin-bottom:10px"></video>
  <div class="row st-vactions" style="display:none;margin-bottom:10px"><a class="btn sm" data-dl>Scarica video</a><button class="btn sm ghost" data-share>Condividi (WhatsApp…)</button></div>
  <img class="st-img" src="/uploads/sim/<?= h($project['before_img']) ?>" alt="" style="width:100%;border-radius:10px;background:#111">
  <div class="row" style="margin-top:10px">
    <?php foreach ($steps as $vv): ?><button class="btn sm danger" data-act="delete_variant" data-id="<?= $vv['id'] ?>" style="display:none"></button><?php endforeach; ?>
    <button class="btn sm sun" data-video>🎬 Crea video</button>
    <button class="btn sm danger" data-del-series="<?= h(implode(',', array_column($steps, 'id'))) ?>">Elimina percorso</button>
  </div>
</div>
<?php endforeach; ?>
<h2 style="margin:8px 0 12px;font-size:18px">Anteprime singole (<span id="vCount"><?= count($variants) ?></span>)</h2>
<div class="thumbs" id="variants">
<?php foreach ($variants as $v): ?>
  <div class="thumb <?= $v['shared'] ? '' : 'off' ?>" data-id="<?= $v['id'] ?>">
    <div class="ba"><img src="/uploads/sim/<?= h($project['before_img']) ?>" alt="Prima"><img class="after" src="/uploads/sim/<?= h($v['image']) ?>" alt="Dopo"><span class="tag" style="left:8px">PRIMA</span><span class="tag" style="right:8px">DOPO</span><div class="line"></div><div class="knob">◀ ▶</div><input type="range" min="0" max="100" value="50" aria-label="Confronta prima e dopo"></div>
    <div class="b"><b><?= h($v['label']) ?></b> <?= (int)$project['chosen_variant'] === (int)$v['id'] ? '<span class="st st-accepted">Scelta dal cliente</span>' : '' ?>
      <div class="row" style="margin-top:8px"><a class="btn sm ghost" href="/uploads/sim/<?= h($v['image']) ?>" download>Scarica</a>
      <button class="btn sm ghost" data-act="toggle_variant"><?= $v['shared'] ? 'Nascondi al cliente' : 'Mostra al cliente' ?></button>
      <button class="btn sm danger" data-act="delete_variant">Elimina</button></div></div>
  </div>
<?php endforeach; ?>
</div>
<br><button class="btn danger sm" id="delProj">Elimina progetto e foto</button>
<?php endif; ?>

<script src="/admin/sim-video.js?v=1"></script>
<script>
const CSRF = <?= json_encode(csrf()) ?>, PID = <?= (int)$pid ?>;
async function api(body) {
  const r = await fetch('/admin/sim_api.php', {method:'POST', headers:{'Content-Type':'application/json','X-CSRF':CSRF}, body:JSON.stringify(body)});
  let d; try { d = await r.json(); } catch (e) { d = {error:'Risposta non valida dal server (errore '+r.status+')'}; }
  if (!r.ok || d.error) throw new Error(d.error || 'Errore');
  return d;
}
function bindBA(root) {
  root.querySelectorAll('.ba input').forEach(i => i.oninput = () => i.parentElement.style.setProperty('--x', i.value + '%'));
}
bindBA(document);
function resize(file, max = 1600) {
  return new Promise((ok, ko) => {
    const img = new Image(); img.onload = () => {
      const s = Math.min(1, max / Math.max(img.width, img.height));
      const c = document.createElement('canvas'); c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); ok(c.toDataURL('image/jpeg', 0.88));
    }; img.onerror = () => ko(new Error('Foto non leggibile')); img.src = URL.createObjectURL(file);
  });
}
const photo = document.getElementById('cPhoto');
if (photo) {
  let data = null;
  photo.onchange = async () => { if (!photo.files[0]) return; data = await resize(photo.files[0]); const p = document.getElementById('cPrev'); p.src = data; p.style.display = 'block'; };
  document.getElementById('cGo').onclick = async () => {
    if (!data) return alert('Scatta o scegli prima la foto della parete.');
    const b = document.getElementById('cBusy'); b.classList.add('on');
    try { const d = await api({do:'create', photo:data, name:cName.value, phone:cPhone.value, quote:cQuote.value}); location.href = '?p=' + d.id; }
    catch (e) { alert(e.message); } finally { b.classList.remove('on'); }
  };
}
function pick(box) { box.addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; box.querySelectorAll('button').forEach(x => x.classList.remove('on')); b.classList.add('on'); }); }
const swMain = document.getElementById('swMain'), swAccent = document.getElementById('swAccent');
if (swMain) {
  pick(swMain); pick(swAccent);
  let custom = null;
  cCustom.oninput = () => { custom = cCustom.value; swMain.querySelectorAll('button').forEach(x => x.classList.remove('on')); };
  swMain.addEventListener('click', () => custom = null);
  oAccent.onchange = () => swAccent.style.display = oAccent.checked ? 'grid' : 'none';
  document.getElementById('gen').onclick = async () => {
    const m = swMain.querySelector('.on'), a = swAccent.querySelector('.on');
    const color = custom || (m ? m.dataset.c : '#F3EEE3'), colorName = custom ? '' : (m ? m.dataset.n : '');
    const fin = oFinish.options[oFinish.selectedIndex].text;
    const body = {do:'generate', project:PID, place:document.querySelector('input[name=place]:checked').value,
      cracks:oCracks.checked, skim:oSkim.checked, color, color_name:colorName, finish:oFinish.value, notes:oNotes.value,
      accent: oAccent.checked && a ? a.dataset.c : '', accent_name: oAccent.checked && a ? a.dataset.n : ''};
    body.label = [colorName || color, fin, oAccent.checked && a ? 'parete ' + a.dataset.n : ''].filter(Boolean).join(' · ');
    const g = document.getElementById('gBusy'), btn = document.getElementById('gen'); g.classList.add('on'); btn.disabled = true;
    try {
      const d = await api(body);
      const before = document.querySelector('.sim-grid img').src;
      const el = document.createElement('div'); el.className = 'thumb'; el.dataset.id = d.id;
      el.innerHTML = `<div class="ba"><img src="${before}" alt="Prima"><img class="after" src="${d.url}" alt="Dopo"><span class="tag" style="left:8px">PRIMA</span><span class="tag" style="right:8px">DOPO</span><div class="line"></div><div class="knob">◀ ▶</div><input type="range" min="0" max="100" value="50" aria-label="Confronta prima e dopo"></div>
        <div class="b"><b></b><div class="row" style="margin-top:8px"><a class="btn sm ghost" href="${d.url}" download>Scarica</a><button class="btn sm ghost" data-act="toggle_variant">Nascondi al cliente</button><button class="btn sm danger" data-act="delete_variant">Elimina</button></div></div>`;
      el.querySelector('b').textContent = d.label;
      variants.prepend(el); bindBA(el); vCount.textContent = variants.children.length;
      el.scrollIntoView({behavior:'smooth', block:'center'});
    } catch (e) { alert(e.message); } finally { g.classList.remove('on'); btn.disabled = false; }
  };
  variants.addEventListener('click', async e => {
    const b = e.target.closest('[data-act]'); if (!b) return;
    const card = b.closest('.thumb');
    if (b.dataset.act === 'delete_variant' && !confirm('Eliminare questa anteprima?')) return;
    try { await api({do:b.dataset.act, project:PID, variant:card.dataset.id});
      if (b.dataset.act === 'delete_variant') { card.remove(); vCount.textContent = variants.children.length; }
      else { card.classList.toggle('off'); b.textContent = card.classList.contains('off') ? 'Mostra al cliente' : 'Nascondi al cliente'; }
    } catch (err) { alert(err.message); }
  });
  document.querySelectorAll('.stepper').forEach(st => st.querySelector('.st-tabs').addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    st.querySelector('.st-img').src = b.dataset.src;
    st.querySelectorAll('.st-tabs button').forEach(x => x.classList.toggle('ghost', x !== b));
  }));
  document.querySelectorAll('[data-video]').forEach(b => b.onclick = async () => {
    const st = b.closest('.stepper');
    const frames = [...st.querySelectorAll('.st-tabs button')].map(x => ({src: x.dataset.src, label: x.textContent.trim() === 'Foto attuale' ? 'Oggi' : x.textContent.trim()}));
    b.disabled = true; const old = b.textContent;
    try {
      const {blob, ext} = await simMakeVideo(frames, <?= json_encode($project['client_name'] ?: 'Il tuo progetto') ?>, p => b.textContent = 'Creo il video… ' + Math.round(p * 100) + '%');
      const url = URL.createObjectURL(blob), v = st.querySelector('.st-video');
      v.src = url; v.style.display = 'block'; v.play().catch(() => {});
      const acts = st.querySelector('.st-vactions'); acts.style.display = 'flex';
      const name = 'lavoro-passo-passo.' + ext, dl = acts.querySelector('[data-dl]'); dl.href = url; dl.download = name;
      acts.querySelector('[data-share]').onclick = async () => {
        const file = new File([blob], name, {type: blob.type});
        if (navigator.canShare && navigator.canShare({files: [file]})) { try { await navigator.share({files: [file], title: 'Il tuo lavoro passo passo'}); } catch (e) {} }
        else alert('Su questo dispositivo la condivisione diretta non è disponibile: scarica il video e allegalo su WhatsApp.');
      };
    } catch (e) { alert(e.message); } finally { b.disabled = false; b.textContent = old; }
  });
  document.querySelectorAll('[data-del-series]').forEach(b => b.onclick = async () => {
    if (!confirm('Eliminare tutto il percorso?')) return;
    for (const id of b.dataset.delSeries.split(',')) await api({do:'delete_variant', project:PID, variant:id});
    location.reload();
  });
  document.getElementById('genSteps').onclick = async () => {
    const m = swMain.querySelector('.on'), a = swAccent.querySelector('.on');
    const opts = {project:PID, place:document.querySelector('input[name=place]:checked').value,
      color: custom || (m ? m.dataset.c : '#F3EEE3'), color_name: custom ? '' : (m ? m.dataset.n : ''), finish:oFinish.value,
      accent: oAccent.checked && a ? a.dataset.c : '', accent_name: oAccent.checked && a ? a.dataset.n : ''};
    const names = ['', 'Pulizia', 'Rasatura', 'Prima mano', 'Risultato finale'];
    const g = document.getElementById('gBusy'), msg = document.getElementById('gMsg'), btns = [genSteps, gen];
    g.classList.add('on'); btns.forEach(x => x.disabled = true);
    let series = '';
    try {
      for (let n = 1; n <= 4; n++) {
        msg.textContent = `Passo ${n} di 4: ${names[n]}… (10-40 secondi)`;
        const d = await api({...opts, do:'step', step:n, series});
        series = d.series;
      }
      location.reload();
    } catch (e) { alert(e.message + (series ? '\nI passi già fatti sono salvati.' : '')); if (series) location.reload(); }
    finally { g.classList.remove('on'); btns.forEach(x => x.disabled = false); }
  };
  delProj.onclick = async () => { if (!confirm('Eliminare il progetto con tutte le foto? Non si può annullare.')) return; await api({do:'delete_project', project:PID}); location.href = '/admin/simulatore.php'; };
}
</script>
<?php admin_foot();
