<?php
// Calcoli e utilità per preventivi e fatture
const DOC_STATUS = [
  'preventivo' => ['bozza'=>'Bozza','inviato'=>'Inviato','accettato'=>'Accettato','rifiutato'=>'Rifiutato'],
  'fattura'    => ['bozza'=>'Bozza','emessa'=>'Emessa','pagata'=>'Pagata','annullata'=>'Annullata'],
];
const VAT_RATES = ['22'=>'22%','10'=>'10%','4'=>'4%','0'=>'0% (esente / forfettario)'];

function eur($n): string { return '€ '.number_format((float)$n, 2, ',', '.'); }

/** Calcola righe e totali. Lo sconto documento si applica all'imponibile, proporzionalmente su ogni aliquota. */
function doc_compute(array $lines, bool $discOn, string $discType, float $discValue): array {
    $sub = 0; $byRate = [];
    foreach ($lines as &$l) {
        $net = round((float)$l['qty'] * (float)$l['price'] * (1 - min(100, max(0, (float)$l['discount_pct'])) / 100), 2);
        $l['net'] = $net; $sub += $net;
        $r = (string)(float)$l['vat_rate']; $byRate[$r] = ($byRate[$r] ?? 0) + $net;
    }
    unset($l);
    $disc = 0;
    if ($discOn && $discValue > 0 && $sub > 0) $disc = $discType === 'pct' ? round($sub * min(100, $discValue) / 100, 2) : min($sub, round($discValue, 2));
    $factor = $sub > 0 ? ($sub - $disc) / $sub : 0;
    $vat = []; $taxable = 0; $vatTot = 0;
    foreach ($byRate as $r => $base) {
        $b = round($base * $factor, 2); $v = round($b * (float)$r / 100, 2);
        $vat[$r] = ['base'=>$b, 'vat'=>$v]; $taxable += $b; $vatTot += $v;
    }
    krsort($vat, SORT_NUMERIC);
    return ['lines'=>$lines, 'subtotal'=>round($sub, 2), 'discount'=>$disc, 'taxable'=>round($taxable, 2), 'vat'=>$vat, 'vat_total'=>round($vatTot, 2), 'total'=>round($taxable + $vatTot, 2)];
}

function doc_code(array $d): string { return ($d['type'] === 'fattura' ? 'FT' : 'PR').'-'.$d['year'].'-'.str_pad($d['number'], 4, '0', STR_PAD_LEFT); }

function doc_company(): array {
    $s = getSettings();
    return [
      'name' => $s['company_name'] ?? 'VerniciaNegozi.it', 'owner' => $s['company_owner'] ?? '',
      'address' => $s['company_address'] ?? 'Ferrara (FE)', 'vat' => $s['company_vat'] ?? '', 'cf' => $s['company_cf'] ?? '',
      'phone' => $s['site_phone'] ?? '', 'email' => $s['site_email'] ?? '', 'iban' => $s['company_iban'] ?? '',
      'logo' => $s['company_logo'] ?? '', 'footer' => $s['doc_footer'] ?? '', 'regime' => $s['company_regime'] ?? '',
    ];
}

function doc_next_number(PDO $db, string $type, int $year): int {
    $st = $db->prepare("SELECT COALESCE(MAX(number),0)+1 FROM documents WHERE type=? AND year=?"); $st->execute([$type, $year]);
    return (int)$st->fetchColumn();
}

function save_signature(string $dataUrl, string $prefix): ?string {
    if (!preg_match('~^data:image/png;base64,~', $dataUrl)) return null;
    $bin = base64_decode(substr($dataUrl, 22), true);
    if (!$bin || strlen($bin) > 2 * 1024 * 1024 || substr($bin, 0, 8) !== "\x89PNG\r\n\x1a\n") return null;
    $dir = UPLOADS_PATH.'/firme'; if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = $prefix.'-'.bin2hex(random_bytes(8)).'.png';
    return file_put_contents("$dir/$name", $bin) ? $name : null;
}
