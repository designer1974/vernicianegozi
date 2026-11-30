<?php
// Testi modificabili del sito: chiave => [nome mostrato in admin, testo iniziale]
const CONTENT_DEFAULTS = [
  'hero_eyebrow' => ['In alto: frase piccola', 'Verniciatura professionale verificata'],
  'hero_h1'      => ['In alto: titolo grande', 'Il tuo negozio <em>rifatto</em> mentre sei chiuso'],
  'hero_sub'     => ['In alto: descrizione', 'Zero problemi, zero remore. Lavoriamo anche la domenica. Ferrara e provincia — preventivo gratuito.'],
  'who_title'    => ['Chi viene da te: titolo', 'Chi viene da te'],
  'who_text'     => ['Chi viene da te: testo', '<b>Foto vera, non creata al computer.</b> La persona che vedi è quella che viene da te per il sopralluogo e ti fa il preventivo. Niente call center, niente intermediari: parli direttamente con chi fa il lavoro.'],
  'team_title'   => ['Squadra: titolo', 'La nostra squadra'],
  'team_sub'     => ['Squadra: descrizione', 'Imbianchini esperti, tutti con partita IVA, identità verificata con documento e riconoscimento facciale. Lavorano in squadre da 3 a 6 persone.'],
  'orari_title'  => ['Orari: titolo', 'Lavoriamo quando tu non puoi'],
  'orari_sub'    => ['Orari: descrizione', 'Sette giorni su sette, domenica compresa. Scegli il momento che pesa meno sulla tua attività.'],
  'quote_intro'  => ['Preventivo: testo sopra il modulo', 'Nessun impegno. Ti rispondiamo entro 2 ore, anche la domenica, con un prezzo fisso senza sorprese.'],
  'footer_about' => ['Piè di pagina: chi siamo', 'Imbianchini verificati per negozi e piccole imprese. Lavoriamo quando sei chiuso, anche la domenica, con identità verificata e partita IVA.'],
];

function clean_html(string $html): string {
    $html = preg_replace('~<(script|style|iframe|object|embed)[^>]*>.*?</\1>~is', '', $html);
    $html = preg_replace('~\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $html);
    $html = preg_replace('~(href|src)\s*=\s*(["\']?)\s*javascript:~i', '$1=$2#', $html);
    return strip_tags($html, '<b><strong><i><em><u><br><span><a><p><ul><ol><li><h2><h3><mark><small><font>');
}

/** Testo modificabile: quello salvato dall'admin, altrimenti quello iniziale */
function content(string $key, string $fallback = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (getDB()->query("SELECT section_key, content FROM content_sections WHERE is_active=1") as $r) $cache[$r['section_key']] = $r['content']; }
        catch (Throwable $e) {}
    }
    if (isset($cache[$key]) && trim(strip_tags($cache[$key])) !== '') return $cache[$key];
    return CONTENT_DEFAULTS[$key][1] ?? $fallback;
}

/** Elemento modificabile dal sito quando l'admin è collegato */
function editable(string $tag, string $key, string $class = '', string $fallback = ''): string {
    return "<$tag class=\"wysiwyg-editable $class\" data-section=\"$key\">".content($key, $fallback)."</$tag>";
}
