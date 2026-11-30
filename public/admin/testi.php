<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (CONTENT_DEFAULTS as $k => $_) {
        if (!isset($_POST['c'][$k])) continue;
        $html = clean_html((string)$_POST['c'][$k]);
        if (isset($_POST['reset'][$k])) $html = '';
        saveContentSection($k, $html, (int)$_SESSION['admin_user_id']);
    }
    back('Testi salvati. Sono già visibili sul sito.');
}
admin_head('Testi del sito', 'testi');
?>
<p class="hint" style="margin-top:0">Puoi modificare i testi qui oppure direttamente sul sito con <a href="/?edit=1">Modifica sul sito</a>: sono gli stessi testi.</p>
<form method="post" id="txtForm"><?= csrf_field() ?>
<div class="card" style="position:sticky;top:0;z-index:5;padding:10px 14px">
  <div class="row">
    <button type="button" class="btn sm ghost" data-cmd="bold"><b>G</b></button>
    <button type="button" class="btn sm ghost" data-cmd="italic"><i>C</i></button>
    <button type="button" class="btn sm ghost" data-cmd="underline"><u>S</u></button>
    <label class="btn sm ghost" style="margin:0">Colore <input type="color" id="fg" value="#F5C518" style="width:28px;height:22px;padding:0;border:0"></label>
    <button type="button" class="btn sm ghost" id="linkBtn"><i data-lucide="link"></i>Link</button>
    <button type="button" class="btn sm ghost" data-cmd="removeFormat">Togli formattazione</button>
    <button class="btn sun sm" style="margin-left:auto">Salva tutti i testi</button>
  </div>
</div>
<?php foreach (CONTENT_DEFAULTS as $k => [$label, $def]): ?>
<div class="card">
  <h2 style="font-size:15px"><?= h($label) ?></h2>
  <div class="rte" contenteditable="true" data-key="<?= $k ?>" style="border:1px solid var(--line);border-radius:8px;padding:10px 12px;min-height:44px;background:#fff"><?= content($k) ?></div>
  <input type="hidden" name="c[<?= $k ?>]">
  <label style="font-weight:400;margin-top:8px"><input type="checkbox" name="reset[<?= $k ?>]"> Rimetti il testo iniziale</label>
</div>
<?php endforeach; ?>
</form>
<script>
document.querySelectorAll('[data-cmd]').forEach(b => b.onmousedown = e => { e.preventDefault(); document.execCommand(b.dataset.cmd); });
document.getElementById('fg').oninput = e => document.execCommand('foreColor', false, e.target.value);
document.getElementById('linkBtn').onmousedown = e => { e.preventDefault(); const u = prompt('Indirizzo del link (es. #preventivo o https://...)'); if (u) document.execCommand('createLink', false, u); };
document.getElementById('txtForm').onsubmit = () => {
  document.querySelectorAll('.rte').forEach(el => { document.querySelector('input[name="c[' + el.dataset.key + ']"]').value = el.innerHTML; });
};
</script>
<?php admin_foot();
