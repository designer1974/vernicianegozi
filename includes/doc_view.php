<?php
/** Stampa il documento in formato A4 (usato nel pannello, nella pagina del cliente e per il PDF) */
function render_doc(array $d, array $lines, array $calc, array $co, array $cl): void {
    $isF = $d['type'] === 'fattura';
    ?>
<div class="doc">
  <div class="doc-head">
    <div class="doc-co">
      <?php if ($co['logo']): ?><img class="doc-logo" src="/uploads/brand/<?= h($co['logo']) ?>" alt="<?= h($co['name']) ?>"><?php else: ?><div class="doc-name"><?= h($co['name']) ?></div><?php endif; ?>
      <div class="doc-small"><?= $co['logo'] ? '<b>'.h($co['name']).'</b><br>' : '' ?><?= h($co['owner']) ?><?= $co['owner'] ? '<br>' : '' ?><?= nl2br(h($co['address'])) ?><br>
        <?= $co['vat'] ? 'P.IVA '.h($co['vat']).'<br>' : '' ?><?= $co['cf'] ? 'C.F. '.h($co['cf']).'<br>' : '' ?><?= h($co['phone']) ?> · <?= h($co['email']) ?></div>
    </div>
    <div class="doc-meta">
      <div class="doc-type"><?= $isF ? 'Fattura' : 'Preventivo' ?></div>
      <div class="doc-small">N° <b><?= h(doc_code($d)) ?></b><br>Data <?= date('d/m/Y', strtotime($d['doc_date'])) ?>
        <?= !$isF && $d['valid_until'] ? '<br>Valido fino al '.date('d/m/Y', strtotime($d['valid_until'])) : '' ?></div>
    </div>
  </div>
  <div class="doc-to"><div class="doc-label">Cliente</div>
    <b><?= h($cl['name'] ?? '') ?></b><br>
    <?= h(trim(($cl['address'] ?? '').' '.($cl['cap'] ?? '').' '.($cl['city'] ?? '').(!empty($cl['prov']) ? ' ('.$cl['prov'].')' : ''))) ?>
    <?= !empty($cl['vat']) ? '<br>P.IVA '.h($cl['vat']) : '' ?><?= !empty($cl['cf']) ? '<br>C.F. '.h($cl['cf']) : '' ?>
    <?= !empty($cl['sdi']) ? '<br>SDI '.h($cl['sdi']) : '' ?><?= !empty($cl['pec']) ? ' · PEC '.h($cl['pec']) : '' ?>
  </div>
  <?php if ($d['subject']): ?><div class="doc-subject"><b>Oggetto:</b> <?= h($d['subject']) ?></div><?php endif; ?>
  <table class="doc-lines"><thead><tr><th>Descrizione</th><th class="r">Q.tà</th><th class="r">Prezzo</th><th class="r">Sconto</th><th class="r">IVA</th><th class="r">Importo</th></tr></thead><tbody>
  <?php foreach ($calc['lines'] as $l): ?><tr>
    <td><?= nl2br(h($l['description'])) ?></td>
    <td class="r"><?= rtrim(rtrim(number_format((float)$l['qty'], 2, ',', '.'), '0'), ',') ?> <?= h($l['unit']) ?></td>
    <td class="r"><?= eur($l['price']) ?></td>
    <td class="r"><?= (float)$l['discount_pct'] ? (float)$l['discount_pct'].'%' : '–' ?></td>
    <td class="r"><?= (float)$l['vat_rate'] ?>%</td>
    <td class="r"><?= eur($l['net']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <div class="doc-totals"><table>
    <tr><td>Imponibile</td><td class="r"><?= eur($calc['subtotal']) ?></td></tr>
    <?php if ($calc['discount'] > 0): ?><tr><td>Sconto<?= $d['discount_type'] === 'pct' ? ' '.(float)$d['discount_value'].'%' : '' ?></td><td class="r">– <?= eur($calc['discount']) ?></td></tr>
    <tr><td>Imponibile scontato</td><td class="r"><?= eur($calc['taxable']) ?></td></tr><?php endif; ?>
    <?php foreach ($calc['vat'] as $r => $v): ?><tr><td>IVA <?= (float)$r ?>% su <?= eur($v['base']) ?></td><td class="r"><?= eur($v['vat']) ?></td></tr><?php endforeach; ?>
    <tr class="tot"><td>Totale</td><td class="r"><?= eur($calc['total']) ?></td></tr>
  </table></div>
  <?php if ($d['payment_terms'] || $co['iban']): ?><div class="doc-small doc-pay"><?= $d['payment_terms'] ? '<b>Pagamento:</b> '.h($d['payment_terms']).'<br>' : '' ?><?= $co['iban'] ? '<b>IBAN:</b> '.h($co['iban']) : '' ?></div><?php endif; ?>
  <?php if ($d['notes']): ?><div class="doc-notes"><?= nl2br(h($d['notes'])) ?></div><?php endif; ?>
  <?php if ($co['regime']): ?><div class="doc-small"><?= nl2br(h($co['regime'])) ?></div><?php endif; ?>
  <div class="doc-signs">
    <div><div class="doc-label">Firma <?= h($co['name']) ?></div>
      <?= $d['company_sign'] ? '<img src="/uploads/firme/'.h($d['company_sign']).'" alt="Firma azienda">' : '<div class="doc-sign-empty"></div>' ?>
      <div class="doc-small"><?= $d['company_signed_at'] ? 'Firmato il '.date('d/m/Y H:i', strtotime($d['company_signed_at'])) : '' ?></div></div>
    <div><div class="doc-label">Firma del cliente<?= $isF ? '' : ' per accettazione' ?></div>
      <?= $d['client_sign'] ? '<img src="/uploads/firme/'.h($d['client_sign']).'" alt="Firma cliente">' : '<div class="doc-sign-empty"></div>' ?>
      <div class="doc-small"><?= $d['client_signed_at'] ? h($d['client_sign_name']).' · firmato il '.date('d/m/Y H:i', strtotime($d['client_signed_at'])) : '' ?></div></div>
  </div>
  <?php if ($co['footer']): ?><div class="doc-foot"><?= nl2br(h($co['footer'])) ?></div><?php endif; ?>
</div>
<?php }

function doc_css(): string { return <<<'CSS'
.doc{background:#fff;color:#14202e;max-width:820px;margin:0 auto;padding:40px 44px;font:14px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;box-shadow:0 1px 4px rgba(0,0,0,.08);border-radius:6px}
.doc-head{display:flex;justify-content:space-between;gap:24px;border-bottom:3px solid #F5C518;padding-bottom:18px;margin-bottom:18px}
.doc-logo{max-height:70px;max-width:240px;display:block;margin-bottom:8px}.doc-name{font-size:22px;font-weight:800;margin-bottom:6px}
.doc-small{font-size:12.5px;color:#4b5868}.doc-meta{text-align:right}.doc-type{font-size:26px;font-weight:800;text-transform:uppercase;letter-spacing:.02em}
.doc-label{font-size:11.5px;font-weight:700;color:#6a7a8c;text-transform:uppercase;letter-spacing:.06em;margin-bottom:3px}
.doc-to{background:#F4F6F8;border-radius:6px;padding:12px 14px;margin-bottom:14px;max-width:60%}
.doc-subject{margin:10px 0 14px}
.doc-lines{width:100%;border-collapse:collapse;margin-bottom:14px}.doc-lines th{background:#0D1B2A;color:#fff;font-size:12px;text-align:left;padding:8px}
.doc-lines td{border-bottom:1px solid #E3E7EC;padding:8px;vertical-align:top}.doc-lines .r,.doc-totals .r{text-align:right;white-space:nowrap}
.doc-totals{display:flex;justify-content:flex-end}.doc-totals table{min-width:300px;border-collapse:collapse}.doc-totals td{padding:5px 8px}
.doc-totals .tot td{border-top:2px solid #0D1B2A;font-size:18px;font-weight:800;padding-top:8px}
.doc-pay{margin-top:14px}.doc-notes{margin-top:12px;padding:10px 12px;border-left:3px solid #F5C518;background:#FFFBEA;font-size:13px}
.doc-signs{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-top:30px}.doc-signs img{max-height:90px;max-width:100%;display:block;border-bottom:1px solid #9aa5b1}
.doc-sign-empty{height:70px;border-bottom:1px solid #9aa5b1}
.doc-foot{margin-top:26px;font-size:11.5px;color:#6a7a8c;text-align:center;border-top:1px solid #E3E7EC;padding-top:10px}
@media(max-width:640px){.doc{padding:20px 16px}.doc-head{flex-direction:column}.doc-meta{text-align:left}.doc-to{max-width:none}.doc-lines th:nth-child(4),.doc-lines td:nth-child(4){display:none}.doc-signs{grid-template-columns:1fr}}
@media print{body{background:#fff!important}.noprint{display:none!important}.doc{box-shadow:none;max-width:none;padding:0;border-radius:0}@page{size:A4;margin:14mm}}
CSS; }
