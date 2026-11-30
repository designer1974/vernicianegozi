<?php
session_start();
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/functions.php';

// Config azienda — sovrascrivibile da DB
$azienda = [
    'nome'          => 'VerniciaNegozi.it — Bianchino',
    'indirizzo'     => 'Ferrara e Provincia',
    'citta'         => 'Ferrara (FE)',
    'cap'           => '44121',
    'tel'           => '+39 389 391 7932',
    'tel2'          => '+39 351 224 6406',
    'email'         => 'info@vernicianegozi.it',
    'sito'          => 'www.vernicianegozi.it',
    'piva'          => 'da definire',
    'cf'            => 'da definire',
    'iban'          => 'IT00 X000 0000 0000 0000 0000 000',
    'banca'         => 'Banca da definire',
    'responsabile'  => 'Bianchino',
    'firma_label'   => 'Responsabile / Titolare',
];

// Genera numero fattura automatico
function genNumFattura(PDO $pdo): string {
    $y = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM quotes WHERE YEAR(created_at)=? AND status='fatturata'");
    $stmt->execute([$y]);
    $n = (int)$stmt->fetchColumn() + 1;
    return sprintf('FT-%s-%04d', $y, $n);
}

// Modal POST — genera/scarica fattura
$action  = $_GET['action'] ?? 'form';
$fattura = [];
$errors  = [];

if ($action === 'preview' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fattura = [
        'numero'          => $_POST['numero']        ?? genNumFattura(getDB()),
        'data'            => $_POST['data']           ?? date('d/m/Y'),
        'scadenza'        => $_POST['scadenza']       ?? date('d/m/Y', strtotime('+30 days')),
        'cliente_nome'    => trim($_POST['cliente_nome'] ?? ''),
        'cliente_piva'    => trim($_POST['cliente_piva'] ?? ''),
        'cliente_cf'      => trim($_POST['cliente_cf']   ?? ''),
        'cliente_indirizzo'=> trim($_POST['cliente_indirizzo'] ?? ''),
        'cliente_cap_citta'=> trim($_POST['cliente_cap_citta'] ?? ''),
        'cliente_email'   => trim($_POST['cliente_email'] ?? ''),
        'cliente_tel'     => trim($_POST['cliente_tel'] ?? ''),
        'righe'           => [],
        'note'            => trim($_POST['note'] ?? ''),
        'pagamento'       => $_POST['pagamento'] ?? 'Bonifico bancario 30 gg data fattura',
        'firma'           => $_POST['firma'] ?? '1',
        'bollo'           => $_POST['bollo'] ?? '0',
        'iva_regime'      => $_POST['iva_regime'] ?? 'ordinaria',
    ];
    // Righe dinamiche
    $rDescs  = $_POST['r_desc']  ?? [];
    $rQty    = $_POST['r_qty']   ?? [];
    $rUnit   = $_POST['r_unit']  ?? [];
    $rPrice  = $_POST['r_price'] ?? [];
    $rIva    = $_POST['r_iva']   ?? [];
    foreach ($rDescs as $i => $desc) {
        if (empty(trim($desc))) continue;
        $qty    = floatval($rQty[$i] ?? 1);
        $price  = floatval(str_replace(',','.',$rPrice[$i] ?? 0));
        $iva    = intval($rIva[$i] ?? 22);
        $fattura['righe'][] = [
            'desc'      => trim($desc),
            'qty'       => $qty,
            'unit'      => $rUnit[$i] ?? 'cadauno',
            'price'     => $price,
            'iva'       => $iva,
            'imponibile'=> round($qty * $price, 2),
            'imposta'   => round($qty * $price * $iva / 100, 2),
            'totale'    => round($qty * $price * (1 + $iva/100), 2),
        ];
    }
    // Totali
    $fattura['tot_imponibile'] = array_sum(array_column($fattura['righe'], 'imponibile'));
    $fattura['tot_iva']        = array_sum(array_column($fattura['righe'], 'imposta'));
    $fattura['bollo_valore']   = $fattura['bollo'] === '1' ? 2.00 : 0.00;
    $fattura['tot_finale']     = $fattura['tot_imponibile'] + $fattura['tot_iva'] + $fattura['bollo_valore'];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Fattura — VerniciaNegozi.it</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Barlow+Condensed:wght@700;800&display=swap" rel="stylesheet">
<style>
:root{
  --blu:#0D1B2A;--giallo:#F5C518;--grigio:#8B9099;
  --grigio-ch:#F0F1F3;--mid:#1A2F46;--white:#fff;--red:#E63946;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:var(--grigio-ch);color:var(--blu);min-height:100vh;}

/* ===== HEADER BUILDER ===== */
.builder-header{
  background:var(--blu);padding:1rem 2rem;display:flex;
  align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:100;
  border-bottom:3px solid var(--giallo);
}
.bh-logo{
  font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:1.3rem;
  color:white;text-decoration:none;
}
.bh-logo span{color:var(--giallo);}
.bh-title{color:rgba(255,255,255,0.7);font-size:0.875rem;}
.bh-actions{display:flex;gap:0.75rem;}
.btn{
  padding:0.5rem 1.25rem;border-radius:6px;font-weight:600;font-size:0.875rem;
  border:none;cursor:pointer;font-family:'Inter',sans-serif;
  display:inline-flex;align-items:center;gap:0.4rem;text-decoration:none;
}
.btn-primary{background:var(--giallo);color:var(--blu);}
.btn-ghost{background:rgba(255,255,255,0.1);color:white;border:1px solid rgba(255,255,255,0.25);}
.btn-ghost:hover{background:rgba(255,255,255,0.18);}

/* ===== LAYOUT BUILDER ===== */
.builder-wrap{
  display:grid;grid-template-columns:400px 1fr;
  min-height:calc(100vh - 60px);
}
.builder-panel{
  background:white;padding:2rem;overflow-y:auto;
  border-right:1px solid #e2e5ea;
}
.preview-area{
  padding:2rem;overflow-y:auto;
  display:flex;flex-direction:column;align-items:center;
}

/* ===== FORM ===== */
.form-section{margin-bottom:2rem;}
.form-section-title{
  font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:1rem;
  text-transform:uppercase;letter-spacing:0.07em;
  color:var(--mid);margin-bottom:1rem;padding-bottom:0.5rem;
  border-bottom:2px solid var(--giallo);
}
.f-row{margin-bottom:0.9rem;}
.f-row label{
  display:block;font-size:0.72rem;font-weight:600;
  color:var(--grigio);text-transform:uppercase;letter-spacing:0.07em;
  margin-bottom:0.3rem;
}
.f-row input,.f-row select,.f-row textarea{
  width:100%;border:1.5px solid #d8d9dc;border-radius:6px;
  padding:0.6rem 0.75rem;font-family:'Inter',sans-serif;font-size:0.875rem;
  color:var(--blu);background:white;outline:none;
  transition:border-color 0.2s;
}
.f-row input:focus,.f-row select:focus,.f-row textarea:focus{border-color:var(--giallo);}
.f-row textarea{resize:vertical;min-height:70px;}
.f-2col{display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;}
.f-3col{display:grid;grid-template-columns:2fr 1fr 1fr;gap:0.5rem;}
.toggle-row{display:flex;align-items:center;justify-content:space-between;padding:0.5rem 0;}
.toggle{position:relative;display:inline-block;width:36px;height:20px;}
.toggle input{opacity:0;width:0;height:0;}
.toggle-slider{position:absolute;inset:0;background:#d1d5db;border-radius:20px;cursor:pointer;transition:background 0.2s;}
.toggle-slider::before{content:'';position:absolute;height:14px;width:14px;left:3px;bottom:3px;background:white;border-radius:50%;transition:transform 0.2s;}
.toggle input:checked+.toggle-slider{background:var(--giallo);}
.toggle input:checked+.toggle-slider::before{transform:translateX(16px);}

/* RIGHE FATTURA */
.riga-row{
  background:var(--grigio-ch);border-radius:6px;padding:0.75rem;
  margin-bottom:0.5rem;border:1px solid #e2e5ea;position:relative;
}
.riga-desc{margin-bottom:0.5rem;}
.riga-desc input{width:100%;border:1.5px solid #d8d9dc;border-radius:5px;padding:0.5rem 0.6rem;font-size:0.85rem;font-family:'Inter',sans-serif;outline:none;}
.riga-desc input:focus{border-color:var(--giallo);}
.riga-nums{display:grid;grid-template-columns:60px 80px 80px 60px;gap:0.4rem;align-items:center;}
.riga-nums input,.riga-nums select{border:1.5px solid #d8d9dc;border-radius:5px;padding:0.4rem 0.5rem;font-size:0.8rem;font-family:'Inter',sans-serif;outline:none;width:100%;}
.riga-nums input:focus,.riga-nums select:focus{border-color:var(--giallo);}
.riga-label{font-size:0.65rem;color:var(--grigio);text-align:center;margin-bottom:2px;}
.riga-del{
  position:absolute;top:0.5rem;right:0.5rem;
  background:none;border:none;cursor:pointer;
  color:#ccc;font-size:1rem;line-height:1;
  transition:color 0.15s;
}
.riga-del:hover{color:var(--red);}
.add-riga-btn{
  width:100%;padding:0.6rem;border:1.5px dashed var(--giallo);
  background:rgba(245,197,24,0.07);border-radius:6px;cursor:pointer;
  font-size:0.85rem;font-weight:600;color:var(--mid);
  transition:background 0.15s;
}
.add-riga-btn:hover{background:rgba(245,197,24,0.15);}

/* ===== PREVIEW FATTURA ===== */
.fattura-preview{
  width:794px;min-height:1123px;background:white;
  box-shadow:0 4px 32px rgba(0,0,0,0.12);
  border-radius:4px;overflow:hidden;
  font-family:'Inter',sans-serif;
  position:relative;
}
/* Logo area */
.ft-head{
  background:var(--blu);color:white;
  padding:2.5rem 3rem 2rem;
  display:grid;grid-template-columns:1fr auto;gap:2rem;align-items:center;
}
.ft-logo-box{display:flex;flex-direction:column;gap:0.4rem;}
.ft-logo-txt{
  font-family:'Barlow Condensed',sans-serif;font-weight:800;
  font-size:2.4rem;line-height:1;letter-spacing:0.02em;
}
.ft-logo-txt span{color:var(--giallo);}
.ft-tagline{font-size:0.75rem;color:rgba(255,255,255,0.5);letter-spacing:0.07em;}
.ft-azienda-info{text-align:right;font-size:0.78rem;line-height:1.75;color:rgba(255,255,255,0.75);}
.ft-azienda-info strong{color:white;display:block;font-size:0.85rem;margin-bottom:0.3rem;}

/* Nastro colore */
.ft-stripe{height:5px;background:linear-gradient(90deg,var(--giallo) 0%,#d4a900 100%);}

/* Intestazione fattura */
.ft-meta{
  padding:2rem 3rem 1.5rem;
  display:grid;grid-template-columns:1fr 1fr;gap:3rem;
  border-bottom:1px solid #e8eaed;
}
.ft-numero{
  font-family:'Barlow Condensed',sans-serif;font-weight:800;
  font-size:2.2rem;color:var(--blu);line-height:1;
}
.ft-numero-label{font-size:0.7rem;color:var(--grigio);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.3rem;}
.ft-dates{display:flex;gap:2rem;margin-top:1rem;}
.ft-date-item label{font-size:0.65rem;color:var(--grigio);text-transform:uppercase;letter-spacing:0.07em;display:block;margin-bottom:2px;}
.ft-date-item span{font-size:0.875rem;font-weight:600;}

/* Cliente */
.ft-cliente-box{
  background:var(--grigio-ch);border-radius:6px;padding:1.25rem 1.5rem;
  border-left:3px solid var(--giallo);align-self:start;
}
.ft-cliente-label{font-size:0.65rem;color:var(--grigio);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.5rem;}
.ft-cliente-nome{font-weight:700;font-size:1rem;margin-bottom:0.3rem;}
.ft-cliente-info{font-size:0.8rem;color:var(--grigio);line-height:1.75;}

/* Tabella righe */
.ft-table{padding:0 3rem 1.5rem;}
.ft-table table{width:100%;border-collapse:collapse;font-size:0.85rem;}
.ft-table th{
  background:var(--blu);color:white;
  padding:0.6rem 0.75rem;text-align:left;
  font-size:0.7rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;
}
.ft-table th:last-child,.ft-table td:last-child{text-align:right;}
.ft-table th:nth-child(2),.ft-table td:nth-child(2),
.ft-table th:nth-child(3),.ft-table td:nth-child(3),
.ft-table th:nth-child(4),.ft-table td:nth-child(4){text-align:center;}
.ft-table td{padding:0.75rem 0.75rem;border-bottom:1px solid #e8eaed;vertical-align:top;}
.ft-table tr:last-child td{border-bottom:none;}
.ft-table tr:nth-child(even) td{background:rgba(240,241,243,0.5);}
.ft-table .riga-desc-cell{max-width:280px;}

/* Totali */
.ft-totali{
  padding:0 3rem 2rem;
  display:grid;grid-template-columns:1fr 280px;gap:3rem;
}
.ft-note-box{font-size:0.8rem;color:var(--grigio);line-height:1.75;}
.ft-note-box strong{color:var(--blu);display:block;margin-bottom:0.3rem;font-size:0.75rem;text-transform:uppercase;letter-spacing:0.06em;}
.ft-tot-table{background:var(--grigio-ch);border-radius:8px;padding:1.25rem 1.5rem;}
.ft-tot-row{display:flex;justify-content:space-between;padding:0.35rem 0;font-size:0.875rem;}
.ft-tot-row.iva{color:var(--grigio);font-size:0.8rem;}
.ft-tot-row.bollo{color:var(--grigio);font-size:0.8rem;}
.ft-tot-sep{height:1px;background:#d8d9dc;margin:0.6rem 0;}
.ft-tot-finale{
  display:flex;justify-content:space-between;
  font-weight:800;font-size:1.1rem;color:var(--blu);
  padding:0.5rem 0 0;margin-top:0.25rem;
}
.ft-tot-finale .amount{color:var(--giallo);background:var(--blu);padding:0.3rem 0.75rem;border-radius:4px;}

/* Pagamento */
.ft-pagamento{
  padding:1rem 3rem 1.5rem;
  display:grid;grid-template-columns:1fr 1fr;gap:2rem;
  border-top:1px solid #e8eaed;
}
.ft-pag-label{font-size:0.65rem;color:var(--grigio);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.3rem;}
.ft-pag-value{font-size:0.85rem;font-weight:600;}
.ft-iban-box{background:rgba(245,197,24,0.1);border:1px solid rgba(245,197,24,0.3);border-radius:5px;padding:0.5rem 0.75rem;font-size:0.8rem;font-weight:700;letter-spacing:0.04em;}

/* Firma */
.ft-firma{
  padding:1.5rem 3rem 2.5rem;
  display:grid;grid-template-columns:1fr 1fr;gap:3rem;
  border-top:1px solid #e8eaed;
}
.ft-firma-box{text-align:center;}
.ft-firma-label{font-size:0.65rem;color:var(--grigio);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:0.75rem;}
.ft-firma-line{height:1px;background:#ccc;margin:2.5rem 0 0.4rem;}
.ft-firma-name{font-size:0.8rem;font-weight:600;}
.ft-firma-role{font-size:0.7rem;color:var(--grigio);}
.ft-qr-box{
  display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0.5rem;
  border:1.5px dashed #d8d9dc;border-radius:6px;padding:1rem;
}
.ft-qr-placeholder{
  width:70px;height:70px;background:var(--grigio-ch);border-radius:4px;
  display:flex;align-items:center;justify-content:center;font-size:0.65rem;color:var(--grigio);text-align:center;
}
.ft-qr-label{font-size:0.65rem;color:var(--grigio);text-align:center;}

/* Footer fattura */
.ft-footer{
  background:var(--grigio-ch);padding:1rem 3rem;
  border-top:1px solid #e8eaed;
  display:flex;justify-content:space-between;align-items:center;
  font-size:0.72rem;color:var(--grigio);
}
.ft-footer a{color:var(--grigio);}

/* ===== PRINT ===== */
@media print {
  .builder-header,.builder-panel,.preview-area>:not(.fattura-preview){display:none!important;}
  body{background:white;}
  .builder-wrap{display:block;}
  .preview-area{padding:0;}
  .fattura-preview{box-shadow:none;width:100%;min-height:auto;}
  .ft-head{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
  .ft-stripe{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
  .ft-table th{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
  .ft-tot-finale .amount{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
}
</style>
</head>
<body>

<!-- BUILDER HEADER -->
<div class="builder-header">
  <div>
    <a href="/" class="bh-logo">Vernicia<span>Negozi</span>.it</a>
    <div class="bh-title">Generatore Fattura</div>
  </div>
  <div class="bh-actions">
    <button class="btn btn-ghost" onclick="window.print()">🖨 Stampa / PDF</button>
    <button class="btn btn-primary" onclick="document.getElementById('builderForm').submit()">👁 Aggiorna anteprima</button>
  </div>
</div>

<div class="builder-wrap">

<!-- PANNELLO SINISTRO — FORM -->
<div class="builder-panel" id="builderPanelLeft">
<form id="builderForm" method="POST" action="?action=preview">

  <!-- INTESTAZIONE FATTURA -->
  <div class="form-section">
    <div class="form-section-title">📄 Intestazione</div>
    <div class="f-2col">
      <div class="f-row">
        <label>Numero fattura</label>
        <input type="text" name="numero" value="<?= h($fattura['numero'] ?? 'FT-'.date('Y').'-0001') ?>">
      </div>
      <div class="f-row">
        <label>Data emissione</label>
        <input type="date" name="data" value="<?= date('Y-m-d') ?>">
      </div>
    </div>
    <div class="f-row">
      <label>Scadenza pagamento</label>
      <input type="date" name="scadenza" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
    </div>
  </div>

  <!-- CLIENTE -->
  <div class="form-section">
    <div class="form-section-title">🏢 Dati cliente</div>
    <div class="f-row">
      <label>Ragione sociale / Nome</label>
      <input type="text" name="cliente_nome" placeholder="Bar Rossi S.r.l." value="<?= h($fattura['cliente_nome'] ?? '') ?>">
    </div>
    <div class="f-2col">
      <div class="f-row">
        <label>Partita IVA</label>
        <input type="text" name="cliente_piva" placeholder="IT00000000000" value="<?= h($fattura['cliente_piva'] ?? '') ?>">
      </div>
      <div class="f-row">
        <label>Codice Fiscale</label>
        <input type="text" name="cliente_cf" placeholder="RSSMRA80A01H501A" value="<?= h($fattura['cliente_cf'] ?? '') ?>">
      </div>
    </div>
    <div class="f-row">
      <label>Indirizzo</label>
      <input type="text" name="cliente_indirizzo" placeholder="Via Roma 10" value="<?= h($fattura['cliente_indirizzo'] ?? '') ?>">
    </div>
    <div class="f-row">
      <label>CAP e Città</label>
      <input type="text" name="cliente_cap_citta" placeholder="44121 Ferrara (FE)" value="<?= h($fattura['cliente_cap_citta'] ?? '') ?>">
    </div>
    <div class="f-2col">
      <div class="f-row">
        <label>Email</label>
        <input type="email" name="cliente_email" placeholder="cliente@email.it" value="<?= h($fattura['cliente_email'] ?? '') ?>">
      </div>
      <div class="f-row">
        <label>Telefono</label>
        <input type="tel" name="cliente_tel" placeholder="+39 333 000 0000" value="<?= h($fattura['cliente_tel'] ?? '') ?>">
      </div>
    </div>
  </div>

  <!-- RIGHE -->
  <div class="form-section">
    <div class="form-section-title">🔧 Voci di spesa</div>
    <div id="righeContainer">
      <?php
      $defaultRighe = [
        ['Verniciatura pareti — <?= date("Y") ?>', 1, 'cadauno', 0, 22],
        ['Materiali (vernici, primer, stucco)', 1, 'cadauno', 0, 22],
      ];
      $righeToShow = !empty($fattura['righe']) ? $fattura['righe'] : [];
      if(empty($righeToShow)){
        for($i=0;$i<2;$i++):
      ?>
      <div class="riga-row" id="riga-<?= $i ?>">
        <button type="button" class="riga-del" onclick="removeRiga(this)">✕</button>
        <div class="riga-desc">
          <div class="riga-label">Descrizione</div>
          <input type="text" name="r_desc[]" placeholder="Descrizione servizio o materiale..." value="<?= $i===0?'Verniciatura pareti — lavoro notturno':($i===1?'Materiali (vernice, primer, stucco)':'') ?>">
        </div>
        <div class="riga-nums">
          <div>
            <div class="riga-label">Qtà</div>
            <input type="number" name="r_qty[]" value="1" min="0.01" step="0.01">
          </div>
          <div>
            <div class="riga-label">Unità</div>
            <select name="r_unit[]">
              <option>cadauno</option><option>m²</option><option>ore</option>
              <option>kg</option><option>l</option><option>servizio</option>
            </select>
          </div>
          <div>
            <div class="riga-label">Prezzo €</div>
            <input type="number" name="r_price[]" value="0.00" min="0" step="0.01">
          </div>
          <div>
            <div class="riga-label">IVA %</div>
            <select name="r_iva[]">
              <option value="22" selected>22%</option>
              <option value="10">10%</option>
              <option value="4">4%</option>
              <option value="0">0%</option>
            </select>
          </div>
        </div>
      </div>
      <?php endfor; } else {
        foreach($fattura['righe'] as $i => $r):
      ?>
      <div class="riga-row" id="riga-<?= $i ?>">
        <button type="button" class="riga-del" onclick="removeRiga(this)">✕</button>
        <div class="riga-desc">
          <div class="riga-label">Descrizione</div>
          <input type="text" name="r_desc[]" value="<?= h($r['desc']) ?>" placeholder="Descrizione...">
        </div>
        <div class="riga-nums">
          <div>
            <div class="riga-label">Qtà</div>
            <input type="number" name="r_qty[]" value="<?= h($r['qty']) ?>" min="0.01" step="0.01">
          </div>
          <div>
            <div class="riga-label">Unità</div>
            <select name="r_unit[]">
              <?php foreach(['cadauno','m²','ore','kg','l','servizio'] as $u): ?>
              <option <?= $r['unit']===$u?'selected':'' ?>><?= h($u) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <div class="riga-label">Prezzo €</div>
            <input type="number" name="r_price[]" value="<?= h(number_format($r['price'],2,'.','')) ?>" min="0" step="0.01">
          </div>
          <div>
            <div class="riga-label">IVA %</div>
            <select name="r_iva[]">
              <?php foreach([22,10,4,0] as $iv): ?>
              <option value="<?= $iv ?>" <?= $r['iva']==$iv?'selected':'' ?>><?= $iv ?>%</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
      <?php endforeach; } ?>
    </div>
    <button type="button" class="add-riga-btn" onclick="addRiga()">+ Aggiungi voce</button>
  </div>

  <!-- OPZIONI -->
  <div class="form-section">
    <div class="form-section-title">⚙️ Opzioni</div>
    <div class="f-row">
      <label>Metodo di pagamento</label>
      <select name="pagamento">
        <option>Bonifico bancario 30 gg data fattura</option>
        <option>Contanti alla consegna</option>
        <option>Carta di credito</option>
        <option>PayPal / Satispay</option>
        <option>Pagamento immediato</option>
      </select>
    </div>
    <div class="f-row">
      <label>Regime IVA</label>
      <select name="iva_regime">
        <option value="ordinaria">Regime ordinario 22%</option>
        <option value="forfettario">Regime forfettario — no IVA</option>
        <option value="minimo">Regime dei minimi</option>
      </select>
    </div>
    <div class="toggle-row">
      <span style="font-size:0.875rem;font-weight:500;">Firma digitale</span>
      <label class="toggle"><input type="checkbox" name="firma" value="1" <?= ($fattura['firma'] ?? '1')==='1'?'checked':'' ?>><span class="toggle-slider"></span></label>
    </div>
    <div class="toggle-row">
      <span style="font-size:0.875rem;font-weight:500;">Bollo virtuale (€2,00)</span>
      <label class="toggle"><input type="checkbox" name="bollo" value="1" <?= ($fattura['bollo'] ?? '0')==='1'?'checked':'' ?>><span class="toggle-slider"></span></label>
    </div>
    <div class="f-row" style="margin-top:0.75rem;">
      <label>Note aggiuntive</label>
      <textarea name="note" placeholder="Note per il cliente, riferimento ordine, condizioni speciali..."><?= h($fattura['note'] ?? '') ?></textarea>
    </div>
  </div>

  <button type="submit" class="btn btn-primary" style="width:100%;padding:0.9rem;font-size:1rem;justify-content:center;">
    👁 Aggiorna anteprima fattura
  </button>

</form>
</div>

<!-- AREA PREVIEW FATTURA -->
<div class="preview-area">

<?php if ($action === 'preview' && !empty($fattura['righe'])): ?>

<div class="fattura-preview" id="fatturaDoc">

  <!-- HEADER DOCUMENTO -->
  <div class="ft-head">
    <div class="ft-logo-box">
      <div class="ft-logo-txt">Vernicia<span>Negozi</span>.it</div>
      <div class="ft-tagline">Verniciatura professionale verificata — Ferrara e Provincia</div>
    </div>
    <div class="ft-azienda-info">
      <strong><?= h($azienda['nome']) ?></strong>
      <?= h($azienda['indirizzo']) ?><br>
      <?= h($azienda['citta']) ?><br>
      📞 <?= h($azienda['tel']) ?><br>
      📞 <?= h($azienda['tel2']) ?><br>
      ✉ <?= h($azienda['email']) ?><br>
      🌐 <?= h($azienda['sito']) ?><br>
      P.IVA: <?= h($azienda['piva']) ?>
    </div>
  </div>
  <div class="ft-stripe"></div>

  <!-- META FATTURA + CLIENTE -->
  <div class="ft-meta">
    <div>
      <div class="ft-numero-label">Documento</div>
      <div class="ft-numero">FATTURA<br><?= h($fattura['numero']) ?></div>
      <div class="ft-dates">
        <div class="ft-date-item">
          <label>Data emissione</label>
          <span><?= h(date('d/m/Y', strtotime(str_replace('/','-',$fattura['data'])))) ?></span>
        </div>
        <div class="ft-date-item">
          <label>Scadenza</label>
          <span><?= h(date('d/m/Y', strtotime(str_replace('/','-',$fattura['scadenza'])))) ?></span>
        </div>
      </div>
    </div>
    <div class="ft-cliente-box">
      <div class="ft-cliente-label">Fatturato a</div>
      <div class="ft-cliente-nome"><?= h($fattura['cliente_nome'] ?: '—') ?></div>
      <div class="ft-cliente-info">
        <?php if($fattura['cliente_indirizzo']): ?><?= h($fattura['cliente_indirizzo']) ?><br><?php endif; ?>
        <?php if($fattura['cliente_cap_citta']): ?><?= h($fattura['cliente_cap_citta']) ?><br><?php endif; ?>
        <?php if($fattura['cliente_piva']): ?>P.IVA: <?= h($fattura['cliente_piva']) ?><br><?php endif; ?>
        <?php if($fattura['cliente_cf']): ?>C.F.: <?= h($fattura['cliente_cf']) ?><br><?php endif; ?>
        <?php if($fattura['cliente_email']): ?>✉ <?= h($fattura['cliente_email']) ?><br><?php endif; ?>
        <?php if($fattura['cliente_tel']): ?>📞 <?= h($fattura['cliente_tel']) ?><?php endif; ?>
      </div>
    </div>
  </div>

  <!-- TABELLA RIGHE -->
  <div class="ft-table">
    <table>
      <thead>
        <tr>
          <th style="width:40%">Descrizione</th>
          <th style="width:8%">Qtà</th>
          <th style="width:10%">U.M.</th>
          <th style="width:14%">Prezzo unit.</th>
          <th style="width:7%">IVA</th>
          <th style="width:14%">Imponibile</th>
          <th style="width:14%">Totale</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($fattura['righe'] as $r): ?>
        <tr>
          <td class="riga-desc-cell"><?= h($r['desc']) ?></td>
          <td style="text-align:center"><?= h(number_format($r['qty'],2,',','')) ?></td>
          <td style="text-align:center"><?= h($r['unit']) ?></td>
          <td style="text-align:right">€ <?= h(number_format($r['price'],2,',','.')) ?></td>
          <td style="text-align:center"><?= h($r['iva']) ?>%</td>
          <td style="text-align:right">€ <?= h(number_format($r['imponibile'],2,',','.')) ?></td>
          <td style="text-align:right;font-weight:600">€ <?= h(number_format($r['totale'],2,',','.')) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- TOTALI + NOTE -->
  <div class="ft-totali">
    <div class="ft-note-box">
      <?php if($fattura['note']): ?>
      <strong>Note</strong>
      <?= nl2br(h($fattura['note'])) ?>
      <?php endif; ?>
      <br>
      <strong style="margin-top:0.5rem;">Regime fiscale</strong>
      <?= h($fattura['iva_regime'] === 'ordinaria' ? 'Regime IVA ordinario' : ($fattura['iva_regime'] === 'forfettario' ? 'Regime forfettario — operazione esente IVA ai sensi dell\'art. 1, commi 54-89, Legge n. 190/2014' : 'Regime dei contribuenti minimi')) ?>
    </div>
    <div class="ft-tot-table">
      <div class="ft-tot-row">
        <span>Imponibile totale</span>
        <span>€ <?= number_format($fattura['tot_imponibile'],2,',','.') ?></span>
      </div>
      <?php
      // Raggruppa IVA per aliquota
      $ivaGruppi = [];
      foreach($fattura['righe'] as $r){
        $ivaGruppi[$r['iva']] = ($ivaGruppi[$r['iva']] ?? 0) + $r['imposta'];
      }
      foreach($ivaGruppi as $aliq => $imp):
      ?>
      <div class="ft-tot-row iva">
        <span>IVA <?= $aliq ?>%</span>
        <span>€ <?= number_format($imp,2,',','.') ?></span>
      </div>
      <?php endforeach; ?>
      <?php if($fattura['bollo_valore'] > 0): ?>
      <div class="ft-tot-row bollo">
        <span>Bollo virtuale</span>
        <span>€ 2,00</span>
      </div>
      <?php endif; ?>
      <div class="ft-tot-sep"></div>
      <div class="ft-tot-finale">
        <span>TOTALE</span>
        <span class="amount">€ <?= number_format($fattura['tot_finale'],2,',','.') ?></span>
      </div>
    </div>
  </div>

  <!-- PAGAMENTO -->
  <div class="ft-pagamento">
    <div>
      <div class="ft-pag-label">Modalità di pagamento</div>
      <div class="ft-pag-value"><?= h($fattura['pagamento']) ?></div>
    </div>
    <div>
      <div class="ft-pag-label">Coordinate bancarie</div>
      <div class="ft-iban-box"><?= h($azienda['iban']) ?></div>
      <div style="font-size:0.72rem;color:var(--grigio);margin-top:0.3rem;"><?= h($azienda['banca']) ?> — Causale: <?= h($fattura['numero']) ?></div>
    </div>
  </div>

  <!-- FIRMA -->
  <?php if($fattura['firma'] === '1'): ?>
  <div class="ft-firma">
    <div class="ft-firma-box">
      <div class="ft-firma-label">Firma cliente (accettazione)</div>
      <div style="height:60px;border:1px dashed #ccc;border-radius:4px;background:rgba(240,241,243,0.5);"></div>
      <div class="ft-firma-line"></div>
      <div class="ft-firma-name">Cliente</div>
      <div class="ft-firma-role">Data: ___/___/______</div>
    </div>
    <div class="ft-firma-box">
      <div class="ft-firma-label">Firma fornitore / Timbro</div>
      <div style="height:60px;display:flex;align-items:center;justify-content:center;">
        <div style="border:2px solid var(--giallo);border-radius:50%;width:70px;height:60px;display:flex;align-items:center;justify-content:center;font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:0.65rem;text-align:center;color:var(--mid);letter-spacing:0.03em;line-height:1.3;">VERNCIA<br>NEGOZI<br><span style="color:var(--giallo)">✓</span></div>
      </div>
      <div class="ft-firma-line"></div>
      <div class="ft-firma-name"><?= h($azienda['responsabile']) ?></div>
      <div class="ft-firma-role"><?= h($azienda['firma_label']) ?></div>
    </div>
  </div>
  <?php endif; ?>

  <!-- FOOTER DOCUMENTO -->
  <div class="ft-footer">
    <span><?= h($azienda['nome']) ?> — P.IVA <?= h($azienda['piva']) ?></span>
    <span><?= h($azienda['email']) ?> · <?= h($azienda['tel']) ?></span>
    <span>Pagina 1 di 1 · <?= h($fattura['numero']) ?></span>
  </div>

</div><!-- /fattura-preview -->

<div style="margin-top:1.5rem;display:flex;gap:1rem;justify-content:center;">
  <button onclick="window.print()" class="btn btn-primary" style="font-size:1rem;padding:0.75rem 2rem;">🖨 Stampa / Salva PDF</button>
  <a href="fattura.php" class="btn btn-ghost" style="font-size:1rem;padding:0.75rem 2rem;color:var(--blu);border-color:#ccc;">+ Nuova fattura</a>
</div>

<?php else: ?>
<!-- Placeholder preview -->
<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:500px;color:var(--grigio);text-align:center;gap:1.5rem;">
  <div style="font-size:4rem;">📄</div>
  <div>
    <div style="font-weight:700;font-size:1.1rem;color:var(--mid);margin-bottom:0.5rem;">Compila il modulo e clicca "Aggiorna anteprima"</div>
    <div style="font-size:0.875rem;">La fattura apparirà qui in tempo reale</div>
  </div>
  <button onclick="document.getElementById('builderForm').submit()" class="btn btn-primary" style="font-size:1rem;padding:0.75rem 2rem;">
    👁 Genera anteprima
  </button>
</div>
<?php endif; ?>

</div><!-- /preview-area -->
</div><!-- /builder-wrap -->

<script>
let rigaIdx = <?= max(count($fattura['righe'] ?? []), 2) ?>;

function addRiga() {
  const c = document.getElementById('righeContainer');
  const div = document.createElement('div');
  div.className = 'riga-row';
  div.id = 'riga-' + rigaIdx;
  div.innerHTML = `
    <button type="button" class="riga-del" onclick="removeRiga(this)">✕</button>
    <div class="riga-desc">
      <div class="riga-label">Descrizione</div>
      <input type="text" name="r_desc[]" placeholder="Descrizione servizio o materiale...">
    </div>
    <div class="riga-nums">
      <div><div class="riga-label">Qtà</div><input type="number" name="r_qty[]" value="1" min="0.01" step="0.01"></div>
      <div><div class="riga-label">Unità</div>
        <select name="r_unit[]">
          <option>cadauno</option><option>m²</option><option>ore</option>
          <option>kg</option><option>l</option><option>servizio</option>
        </select>
      </div>
      <div><div class="riga-label">Prezzo €</div><input type="number" name="r_price[]" value="0.00" min="0" step="0.01"></div>
      <div><div class="riga-label">IVA %</div>
        <select name="r_iva[]">
          <option value="22" selected>22%</option>
          <option value="10">10%</option>
          <option value="4">4%</option>
          <option value="0">0%</option>
        </select>
      </div>
    </div>`;
  c.appendChild(div);
  rigaIdx++;
}

function removeRiga(btn) {
  const row = btn.closest('.riga-row');
  if(document.querySelectorAll('.riga-row').length > 1) row.remove();
  else alert('Deve esserci almeno una voce in fattura.');
}

// Auto-preview on price/qty change
document.addEventListener('change', e => {
  if(e.target.name && (e.target.name.startsWith('r_') || e.target.name === 'bollo' || e.target.name === 'iva_regime')) {
    document.getElementById('builderForm').submit();
  }
});
</script>
</body>
</html>
