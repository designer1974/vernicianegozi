<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$db = getDB();
$KEYS = ['company_name','company_owner','company_address','company_vat','company_cf','company_iban','company_regime','doc_footer','doc_payment_terms','doc_notes_default','default_vat','google_site_verification','google_business_url','facebook_url','instagram_url','slider_seconds','site_phone','site_whatsapp','site_email','notify_email','whatsapp_notify','hero_mode','accent_color','accent_color2','primary_color','nav_hover_color'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? '';
    if ($do === 'settings') {
        foreach ($KEYS as $k) if (isset($_POST[$k])) setSetting($k, trim($_POST[$k]));
        back('Impostazioni salvate.');
    }
    if ($do === 'logo') {
        try { if ($f = store_upload('logo', 'brand', ['png','jpg','jpeg','webp'])) setSetting('company_logo', $f); }
        catch (RuntimeException $e) { back($e->getMessage()); }
        if (isset($_POST['remove_logo'])) setSetting('company_logo', '');
        back('Logo aggiornato.');
    }
    if ($do === 'ai') {
        if (trim($_POST['gemini_api_key'] ?? '') !== '') setSetting('gemini_api_key', trim($_POST['gemini_api_key']));
        if (isset($_POST['remove_key'])) setSetting('gemini_api_key', '');
        setSetting('gemini_model', in_array($_POST['gemini_model'] ?? '', ['gemini-3-pro-image-preview','gemini-3.1-flash-image-preview'], true) ? $_POST['gemini_model'] : 'gemini-3-pro-image-preview');
        back('Impostazioni intelligenza artificiale salvate.');
    }
    if ($do === 'promo') {
        setSetting('promo_active', isset($_POST['promo_active']) ? '1' : '0');
        $p = $db->query("SELECT id FROM promotions WHERE is_featured=1 ORDER BY id DESC LIMIT 1")->fetchColumn();
        $vals = [trim($_POST['title'] ?? ''), trim($_POST['description'] ?? ''), (int)($_POST['discount_pct'] ?? 0),
                 str_replace('T', ' ', $_POST['starts_at'] ?: date('Y-m-d H:i')), str_replace('T', ' ', $_POST['ends_at'] ?: date('Y-m-d H:i', strtotime('+30 days')))];
        if ($p) $db->prepare("UPDATE promotions SET title=?,description=?,discount_pct=?,starts_at=?,ends_at=?,is_active=1 WHERE id=?")->execute([...$vals, $p]);
        else $db->prepare("INSERT INTO promotions (title,description,discount_pct,starts_at,ends_at,is_active,is_featured) VALUES (?,?,?,?,?,1,1)")->execute($vals);
        back('Promozione salvata.');
    }
    if ($do === 'password') {
        $u = $db->prepare("SELECT password FROM users WHERE id=?"); $u->execute([$_SESSION['admin_user_id']]);
        if (!password_verify($_POST['old'] ?? '', (string)$u->fetchColumn())) back('La password attuale non è giusta.');
        if (strlen($_POST['new'] ?? '') < 8) back('La nuova password deve avere almeno 8 caratteri.');
        $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $_SESSION['admin_user_id']]);
        back('Password cambiata.');
    }
}
$s = getSettings();
$promo = $db->query("SELECT * FROM promotions WHERE is_featured=1 ORDER BY id DESC LIMIT 1")->fetch() ?: [];
$v = fn($k, $d = '') => h($s[$k] ?? $d);
$dt = fn($x) => $x ? date('Y-m-d\TH:i', strtotime($x)) : '';
admin_head('Impostazioni', 'impostazioni');
?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="settings">
<div class="card"><h2>Contatti mostrati sul sito</h2><div class="grid">
  <div class="f"><label>Telefono</label><input type="text" name="site_phone" value="<?= $v('site_phone') ?>"></div>
  <div class="f"><label>WhatsApp (con prefisso, es. 393510514272)</label><input type="text" name="site_whatsapp" value="<?= $v('site_whatsapp') ?>"></div>
  <div class="f"><label>Email</label><input type="email" name="site_email" value="<?= $v('site_email') ?>"></div>
</div></div>

<div class="card" id="azienda"><h2>Dati azienda (per preventivi e fatture)</h2><div class="grid">
  <div class="f"><label>Nome attività</label><input type="text" name="company_name" value="<?= $v('company_name', 'VerniciaNegozi.it') ?>"></div>
  <div class="f"><label>Titolare</label><input type="text" name="company_owner" value="<?= $v('company_owner') ?>"></div>
  <div class="f"><label>Partita IVA</label><input type="text" name="company_vat" value="<?= $v('company_vat') ?>"></div>
  <div class="f"><label>Codice fiscale</label><input type="text" name="company_cf" value="<?= $v('company_cf') ?>"></div>
  <div class="f"><label>IBAN</label><input type="text" name="company_iban" value="<?= $v('company_iban') ?>"></div>
  <div class="f"><label>IVA predefinita</label><select name="default_vat"><?php foreach (VAT_RATES as $r => $l): ?><option value="<?= $r ?>" <?= ($s['default_vat'] ?? '22') === $r ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
</div>
  <div class="f"><label>Indirizzo sede</label><textarea name="company_address" style="min-height:60px"><?= $v('company_address', 'Ferrara (FE)') ?></textarea></div>
  <div class="grid">
  <div class="f"><label>Pagamento predefinito</label><input type="text" name="doc_payment_terms" value="<?= $v('doc_payment_terms', 'Saldo a fine lavori') ?>"></div></div>
  <div class="f"><label>Note predefinite nei preventivi</label><textarea name="doc_notes_default"><?= $v('doc_notes_default') ?></textarea></div>
  <div class="f"><label>Dicitura regime fiscale (es. forfettario)</label><textarea name="company_regime" style="min-height:60px" placeholder="es. Operazione effettuata ai sensi dell'art. 1, commi 54-89, L. 190/2014 – regime forfettario"><?= $v('company_regime') ?></textarea>
    <div class="hint">Se sei in regime forfettario metti IVA 0% e la dicitura corretta: chiedi conferma al tuo commercialista.</div></div>
  <div class="f"><label>Piè di pagina dei documenti</label><input type="text" name="doc_footer" value="<?= $v('doc_footer') ?>"></div>
</div>

<div class="card"><h2>Google e social</h2><div class="grid">
  <div class="f"><label>Codice verifica Google Search Console</label><input type="text" name="google_site_verification" value="<?= $v('google_site_verification') ?>" placeholder="es. abc123XYZ...">
    <div class="hint">Solo il codice dentro content="…" del metodo "Tag HTML".</div></div>
  <div class="f"><label>Link scheda Google (Maps)</label><input type="text" name="google_business_url" value="<?= $v('google_business_url') ?>"></div>
  <div class="f"><label>Pagina Facebook</label><input type="text" name="facebook_url" value="<?= $v('facebook_url') ?>"></div>
  <div class="f"><label>Instagram</label><input type="text" name="instagram_url" value="<?= $v('instagram_url') ?>"></div>
</div></div>

<div class="card"><h2>Dove ricevi i nuovi preventivi</h2>
  <div class="f"><label>Email per le notifiche</label><input type="email" name="notify_email" value="<?= $v('notify_email', ADMIN_EMAIL) ?>"></div>
  <div class="f"><label>WhatsApp per le notifiche</label><input type="text" name="whatsapp_notify" value="<?= $v('whatsapp_notify') ?>" placeholder="393510514272:123456">
    <div class="hint">Formato <b>numero:chiave</b>. Per più numeri separali con una virgola.<br>
    Per avere la chiave (gratis): apri <a href="https://www.callmebot.com/blog/free-api-whatsapp-messages/" target="_blank">callmebot.com</a>,
    salva in rubrica il numero che trovi lì, mandagli su WhatsApp il messaggio <b>I allow callmebot to send me messages</b>
    e ti risponde con la tua chiave (apikey).<br>
    Per il suono forte: su WhatsApp apri la chat di CallMeBot → Notifiche personalizzate → scegli una suoneria forte.</div></div>
</div>

<div class="card"><h2>Aspetto</h2><div class="grid">
  <div class="f"><label>Sfondo del titolo in alto</label><select name="hero_mode">
    <option value="video" <?= ($s['hero_mode'] ?? '') === 'video' ? 'selected' : '' ?>>Video (se ne hai caricato uno)</option>
    <option value="slideshow" <?= ($s['hero_mode'] ?? '') === 'slideshow' ? 'selected' : '' ?>>Foto fissa</option></select></div>
  <div class="f"><label>Slider lavori: secondi per slide</label><input type="number" name="slider_seconds" min="2" max="30" value="<?= $v('slider_seconds', '4') ?>"></div>
  <div class="f"><label>Colore principale</label><input type="color" name="accent_color" value="<?= $v('accent_color', '#F5C518') ?>"></div>
  <div class="f"><label>Colore secondario</label><input type="color" name="accent_color2" value="<?= $v('accent_color2', '#F5A623') ?>"></div>
  <div class="f"><label>Sfondo scuro</label><input type="color" name="primary_color" value="<?= $v('primary_color', '#0D1B2A') ?>"></div>
  <div class="f"><label>Menu al passaggio del mouse</label><input type="color" name="nav_hover_color" value="<?= $v('nav_hover_color', '#F5C518') ?>"></div>
</div></div>
<button class="btn sun">Salva impostazioni</button>
</form><br>

<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="promo">
  <h2>Promozione in cima al sito</h2>
  <div class="f"><label><input type="checkbox" name="promo_active" <?= ($s['promo_active'] ?? '') === '1' ? 'checked' : '' ?>> Mostra la promozione</label></div>
  <div class="grid">
    <div class="f"><label>Titolo</label><input type="text" name="title" value="<?= h($promo['title'] ?? 'Promo Invernale') ?>"></div>
    <div class="f"><label>Sconto %</label><input type="number" name="discount_pct" min="0" max="90" value="<?= h($promo['discount_pct'] ?? '20') ?>"></div>
    <div class="f"><label>Inizio</label><input type="datetime-local" name="starts_at" value="<?= $dt($promo['starts_at'] ?? '') ?>"></div>
    <div class="f"><label>Fine</label><input type="datetime-local" name="ends_at" value="<?= $dt($promo['ends_at'] ?? '') ?>"></div>
  </div>
  <div class="f"><label>Testo</label><input type="text" name="description" value="<?= h($promo['description'] ?? '') ?>" placeholder="Prenota entro fine mese"></div>
  <button class="btn">Salva promozione</button>
</form>

<form method="post" class="card" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="logo">
  <h2>Logo</h2>
  <?php if (!empty($s['company_logo'])): ?><img src="/uploads/brand/<?= h($s['company_logo']) ?>" alt="Logo" style="max-height:70px;display:block;margin-bottom:10px"><?php endif; ?>
  <div class="f"><input type="file" name="logo" accept="image/png,image/jpeg,image/webp"><div class="hint">Meglio PNG con sfondo trasparente. Compare in alto su preventivi e fatture.</div></div>
  <div class="row"><button class="btn">Carica logo</button><?php if (!empty($s['company_logo'])): ?><button class="btn danger" name="remove_logo" value="1">Togli logo</button><?php endif; ?></div>
</form>

<form method="post" class="card" id="ai"><?= csrf_field() ?><input type="hidden" name="do" value="ai">
  <h2>Intelligenza artificiale (Simulatore lavori)</h2>
  <div class="f"><label>Chiave di Google (Gemini API)</label>
    <input type="password" name="gemini_api_key" autocomplete="off" placeholder="<?= ($s['gemini_api_key'] ?? '') !== '' ? 'Chiave inserita ✓ (scrivi qui solo per cambiarla)' : 'Incolla qui la chiave' ?>">
    <div class="hint">Come averla: apri <a href="https://aistudio.google.com/apikey" target="_blank">aistudio.google.com/apikey</a> con il tuo account Google → <b>Create API key</b> → copiala e incollala qui. Per creare immagini Google chiede di attivare la fatturazione (paghi solo le immagini create). La chiave resta solo sul server e non la mostriamo mai.</div></div>
  <div class="f"><label>Qualità</label><select name="gemini_model">
    <option value="gemini-3-pro-image-preview" <?= ($s['gemini_model'] ?? '') !== 'gemini-3.1-flash-image-preview' ? 'selected' : '' ?>>Nano Banana Pro: la migliore (circa 0,13 $ per immagine)</option>
    <option value="gemini-3.1-flash-image-preview" <?= ($s['gemini_model'] ?? '') === 'gemini-3.1-flash-image-preview' ? 'selected' : '' ?>>Nano Banana 2: più veloce ed economica (circa 0,07 $)</option></select></div>
  <p class="hint">Immagini create finora: <b><?= (int)($s['ai_images_count'] ?? 0) ?></b></p>
  <div class="row"><button class="btn">Salva</button><?php if (($s['gemini_api_key'] ?? '') !== ''): ?><button class="btn danger" name="remove_key" value="1" onclick="return confirm('Togliere la chiave?')">Togli chiave</button><?php endif; ?></div>
</form>

<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="password">
  <h2>Cambia password</h2><div class="grid">
  <div class="f"><label>Password attuale</label><input type="password" name="old" autocomplete="current-password"></div>
  <div class="f"><label>Nuova password</label><input type="password" name="new" autocomplete="new-password"></div></div>
  <button class="btn ghost">Cambia password</button>
</form>
<?php admin_foot();
