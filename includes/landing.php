<?php
// Pagina servizio/zona ottimizzata per Google. $L = ['slug','title','desc','h1','intro','sections'=>[[h2,html]],'faq'=>[[q,a]]]
require_once __DIR__.'/functions.php';
$settings = getSettings();
$phone = $settings['site_phone'] ?? '+39 389 315 7932';
$tel = preg_replace('/[^+\d]/', '', $phone);
$wa = preg_replace('/\D/', '', $settings['site_whatsapp'] ?? '393893157932');
$url = SITE_URL.'/'.$L['slug'].'/';
$PAGES = [
  'imbianchino-ferrara' => 'Imbianchino a Ferrara',
  'tinteggiatura-negozi-ferrara' => 'Tinteggiatura negozi e locali',
  'rasatura-pareti-ferrara' => 'Rasatura pareti',
  'pittura-facciate-ferrara' => 'Pittura facciate',
  'imbianchino-domenica-ferrara' => 'Lavori di domenica e a negozio chiuso',
  'zone-servite' => 'Zone servite in provincia',
];
$TOWNS = ['imbianchino-codigoro'=>'Codigoro','imbianchino-portomaggiore'=>'Portomaggiore','imbianchino-fiscaglia'=>'Fiscaglia','imbianchino-comacchio-porto-garibaldi'=>'Comacchio e Porto Garibaldi','imbianchino-argenta'=>'Argenta','imbianchino-copparo'=>'Copparo','imbianchino-cento'=>'Cento','imbianchino-bondeno'=>'Bondeno'];
$faqLd = ['@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>array_map(fn($f)=>['@type'=>'Question','name'=>$f[0],'acceptedAnswer'=>['@type'=>'Answer','text'=>strip_tags($f[1])]], $L['faq'])];
?><!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($L['title']) ?></title>
<meta name="description" content="<?= h($L['desc']) ?>">
<link rel="canonical" href="<?= h($url) ?>">
<meta property="og:type" content="website"><meta property="og:url" content="<?= h($url) ?>">
<meta property="og:title" content="<?= h($L['title']) ?>"><meta property="og:description" content="<?= h($L['desc']) ?>">
<meta property="og:image" content="<?= SITE_URL ?>/img/slides/slide-01.webp"><meta property="og:locale" content="it_IT">
<?php if (!empty($settings['google_site_verification'])): ?><meta name="google-site-verification" content="<?= h($settings['google_site_verification']) ?>"><?php endif; ?>
<script type="application/ld+json"><?= json_encode($faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
  ['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>SITE_URL.'/'],['@type'=>'ListItem','position'=>2,'name'=>$L['h1'],'item'=>$url]]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{--ink:#0D1B2A;--sun:#F5C518;--paper:#F4F6F8;--line:#DDE3EA;--mute:#56657a}
*{box-sizing:border-box}body{margin:0;font:17px/1.65 Inter,system-ui,sans-serif;color:var(--ink);background:#fff}
a{color:inherit}
.top{background:var(--ink);padding:14px 20px;display:flex;justify-content:space-between;align-items:center;gap:12px}
.logo{color:#fff;font-weight:800;text-decoration:none;font-size:19px}.logo span{color:var(--sun)}
.top a.cta{background:var(--sun);color:var(--ink);text-decoration:none;font-weight:700;padding:9px 14px;border-radius:8px;font-size:15px}
.hero{background:var(--ink);color:#fff;padding:36px 20px 44px}
.wrap{max-width:860px;margin:0 auto}
.crumbs{font-size:14px;color:rgba(255,255,255,.6);margin-bottom:10px}.crumbs a{color:rgba(255,255,255,.8)}
h1{font-family:'Barlow Condensed',sans-serif;font-size:clamp(2.1rem,6vw,3.4rem);line-height:1.02;margin:0 0 14px;text-transform:uppercase}
.hero p{color:rgba(255,255,255,.82);margin:0 0 22px;max-width:62ch}
.btns{display:flex;flex-wrap:wrap;gap:10px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:10px 18px;border-radius:9px;font-weight:700;text-decoration:none}
.b1{background:var(--sun);color:var(--ink)}.b2{border:1.5px solid rgba(255,255,255,.4);color:#fff}.b3{background:#25D366;color:#fff}
main{padding:34px 20px 20px}
main h2{font-size:1.45rem;margin:30px 0 8px;line-height:1.25}
main p,main li{color:#2b3747;max-width:68ch}
.facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:24px 0}
.facts div{border-left:3px solid var(--sun);padding:4px 0 4px 12px;font-size:15px;color:var(--mute)}.facts b{display:block;color:var(--ink);font-size:16px}
details{border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin:10px 0}summary{font-weight:700;cursor:pointer}
.more{background:var(--paper);padding:28px 20px;margin-top:30px}
.more ul{list-style:none;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:8px}
.more a{display:block;background:#fff;border:1px solid var(--line);border-radius:9px;padding:11px 13px;text-decoration:none;font-weight:600}
.final{background:var(--ink);color:#fff;padding:34px 20px;text-align:center}.final h2{margin:0 0 8px}.final p{color:rgba(255,255,255,.75);margin:0 auto 18px;max-width:52ch}.final .btns{justify-content:center}
footer{padding:20px;text-align:center;font-size:14px;color:var(--mute)}
@media(max-width:600px){.btns .btn{flex:1 1 100%}}
</style></head><body>
<div class="top"><a class="logo" href="/">Vernicia<span>Negozi</span>.it</a><a class="cta" href="/#preventivo">Preventivo gratis</a></div>
<section class="hero"><div class="wrap">
  <div class="crumbs"><a href="/">Home</a> › <?= h($L['h1']) ?></div>
  <h1><?= h($L['h1']) ?></h1>
  <p><?= $L['intro'] ?></p>
  <div class="btns"><a class="btn b1" href="/#preventivo">Chiedi un preventivo gratuito</a><a class="btn b2" href="tel:<?= h($tel) ?>">Chiama <?= h($phone) ?></a><a class="btn b3" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('Buongiorno, vi contatto dalla pagina "'.$L['h1'].'". Vorrei un preventivo.') ?>" target="_blank" rel="noopener">WhatsApp</a></div>
</div></section>
<main><div class="wrap">
  <div class="facts">
    <div><b>Preventivo gratuito</b>Sopralluogo e prezzo fisso scritto</div>
    <div><b>Anche di domenica</b>Lavoriamo quando sei chiuso</div>
    <div><b>Partita IVA e fattura</b>Imbianchini verificati</div>
    <div><b>Ferrara e provincia</b>Città e comuni vicini</div>
  </div>
  <?php foreach ($L['sections'] as [$h2, $html]): ?><h2><?= h($h2) ?></h2><?= $html ?><?php endforeach; ?>
  <h2>Domande frequenti</h2>
  <?php foreach ($L['faq'] as [$q, $a]): ?><details><summary><?= h($q) ?></summary><p><?= $a ?></p></details><?php endforeach; ?>
</div></main>
<section class="more"><div class="wrap"><h2 style="margin-top:0">Altri servizi</h2><ul>
  <?php foreach ($PAGES as $s => $n): if ($s !== $L['slug']): ?><li><a href="/<?= $s ?>/"><?= h($n) ?></a></li><?php endif; endforeach; ?>
  <li><a href="/">Torna alla home</a></li></ul>
  <h2>Zone</h2><ul><?php foreach ($TOWNS as $s => $n): if ($s !== $L['slug']): ?><li><a href="/<?= $s ?>/">Imbianchino a <?= h($n) ?></a></li><?php endif; endforeach; ?></ul></div></section>
<section class="final"><h2>Ti facciamo il preventivo gratis</h2><p>Mandaci una foto delle pareti su WhatsApp o chiamaci: ti rispondiamo in giornata, anche la domenica.</p>
  <div class="btns"><a class="btn b1" href="/#preventivo">Compila il modulo</a><a class="btn b3" href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener">Scrivici su WhatsApp</a></div></section>
<footer>© <?= date('Y') ?> VerniciaNegozi.it · Imbianchini a Ferrara e provincia · <a href="tel:<?= h($tel) ?>"><?= h($phone) ?></a></footer>
</body></html>
