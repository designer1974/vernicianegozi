<?php
// Modifica di una foto con Google Gemini (Nano Banana). Restituisce i byte dell'immagine o lancia un'eccezione.
function ai_edit_image(string $jpegBytes, string $prompt): string {
    $key = getSetting('gemini_api_key', '');
    if ($key === '') throw new RuntimeException('Manca la chiave di Google: inseriscila in Impostazioni.');
    $model = getSetting('gemini_model', 'gemini-3-pro-image-preview') ?: 'gemini-3-pro-image-preview';
    $body = json_encode([
        'contents' => [['parts' => [
            ['text' => $prompt],
            ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => base64_encode($jpegBytes)]],
        ]]],
        'generationConfig' => ['responseModalities' => ['TEXT', 'IMAGE']],
    ]);
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 150,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: '.$key],
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('Google non risponde: '.$err);
    $res = json_decode($raw, true);
    if ($code !== 200) {
        $msg = $res['error']['message'] ?? ('errore '.$code);
        if ($code === 400 && stripos($msg, 'API key') !== false) $msg = 'La chiave di Google non è valida.';
        if ($code === 429) $msg = 'Troppe richieste o credito Google esaurito. Riprova tra poco.';
        throw new RuntimeException('Google: '.$msg);
    }
    foreach ($res['candidates'][0]['content']['parts'] ?? [] as $part) {
        $d = $part['inlineData']['data'] ?? $part['inline_data']['data'] ?? null;
        if ($d) {
            setSetting('ai_images_count', (string)((int)getSetting('ai_images_count', '0') + 1));
            return base64_decode($d);
        }
    }
    $why = $res['candidates'][0]['finishReason'] ?? '';
    throw new RuntimeException('Google non ha restituito un\'immagine'.($why ? " ($why)" : '').'. Prova con un\'altra foto o meno richieste insieme.');
}

/** Prompt per il simulatore, costruito dalle scelte fatte nella pagina */
function sim_prompt(array $o): string {
    $place = ['negozio'=>'a shop interior','casa'=>'a room in a home','facciata'=>'the exterior facade of a building'][$o['place'] ?? 'casa'] ?? 'a room';
    $steps = [];
    if (!empty($o['cracks'])) $steps[] = 'repair every crack, hole, chip and peeling paint on the walls so they are completely sound';
    if (!empty($o['skim']))   $steps[] = 'skim coat the walls so they are perfectly smooth, flat and even';
    $finish = [
        'opaco'     => 'matte smooth paint finish',
        'satinato'  => 'satin smooth paint finish with a soft sheen',
        'spatolato' => 'Venetian stucco (spatolato) finish with subtle polished marble-like movement',
        'cemento'   => 'decorative concrete-effect finish',
        'resina'    => 'seamless microcement / resin finish',
    ][$o['finish'] ?? 'opaco'] ?? 'matte smooth paint finish';
    $color = trim(($o['color_name'] ?? '').' '.(preg_match('/^#[0-9a-f]{6}$/i', $o['color'] ?? '') ? '('.$o['color'].')' : ''));
    $paint = $color ? "paint the walls in $color with a $finish" : "paint the walls with a $finish";
    if (!empty($o['accent']) && preg_match('/^#[0-9a-f]{6}$/i', $o['accent'])) $paint .= ', and paint only the main wall facing the camera in '.trim(($o['accent_name'] ?? '').' ('.$o['accent'].')').' as an accent wall';
    $steps[] = $paint;
    $extra = trim(mb_substr($o['notes'] ?? '', 0, 300));
    return "Edit this real photo of $place to show the finished result of professional painting work. "
         . "Keep EXACTLY the same camera angle, perspective, room shape, furniture, objects, doors, windows, floor, ceiling lights, cables and daylight. "
         . "Change only the wall surfaces: ".implode('; ', $steps).". "
         . ($extra ? "Client request: $extra. " : '')
         . "Clean sharp edges along ceiling, floor, doors and windows. Photorealistic, same photo quality and resolution, no text, no logos, do not add people.";
}

const SIM_STEPS = [1 => 'Pulizia', 2 => 'Rasatura', 3 => 'Prima mano', 4 => 'Risultato finale'];

/** Prompt per un passaggio del percorso passo passo (ogni passo parte dall'immagine del passo prima) */
function sim_step_prompt(int $step, array $o): string {
    $keep = "Edit this real photo. Keep EXACTLY the same camera angle, perspective, room or building, furniture, objects, doors, windows, floor and light. Change only the wall surfaces. Photorealistic, same photo quality, no text, do not add people. ";
    $color = trim(($o['color_name'] ?? '').' '.(preg_match('/^#[0-9a-f]{6}$/i', $o['color'] ?? '') ? '('.$o['color'].')' : '')) ?: 'warm white';
    $finish = ['opaco'=>'smooth matte paint','satinato'=>'smooth satin paint','spatolato'=>'Venetian stucco (spatolato) finish','cemento'=>'decorative concrete-effect finish','resina'=>'seamless microcement finish'][$o['finish'] ?? 'opaco'] ?? 'smooth matte paint';
    $accent = (!empty($o['accent']) && preg_match('/^#[0-9a-f]{6}$/i', $o['accent'])) ? ' The main wall facing the camera is an accent wall in '.trim(($o['accent_name'] ?? '').' ('.$o['accent'].')').'.' : '';
    switch ($step) {
        case 1: return $keep."Show the walls after preparation and cleaning: old loose and peeling paint scraped off, cracks opened and cleaned out, holes cleaned, dust removed. Bare clean surfaces with patches of old plaster visible, protective sheets on the floor. Nothing painted yet.";
        case 2: return $keep."Show the same walls just after professional skim coating: every crack and hole filled, walls perfectly flat and smooth, covered with fresh white-grey finishing plaster with slight natural tone variations where it is still drying. Not painted yet. Protective sheets on the floor.";
        case 3: return $keep."Show the same smooth walls with only the FIRST coat of $color paint applied with a roller: walls mostly covered but slightly uneven, a few lighter patches and soft roller marks where the plaster shows through. A paint roller and tray on the protective sheet.".$accent;
        default: return $keep."Show the FINAL result: the same walls finished with two perfect coats of $color $finish, completely uniform color, crisp clean edges along ceiling, floor, doors and windows. Protective sheets and tools removed, everything clean and ready to use.".$accent;
    }
}
