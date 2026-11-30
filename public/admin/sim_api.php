<?php
require_once __DIR__.'/_inc.php';
header('Content-Type: application/json');
if (!isAdminLoggedIn()) { http_response_code(403); echo json_encode(['error'=>'Accesso scaduto: rientra nel pannello']); exit; }
check_csrf();
@set_time_limit(200);
$db = getDB();
$in = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$do = $in['do'] ?? '';
$dir = UPLOADS_PATH.'/sim';
if (!is_dir($dir)) @mkdir($dir, 0775, true);
$out = fn(array $a, int $c = 200) => (http_response_code($c) && print(json_encode($a))) && exit;

function decode_jpeg(string $dataUrl): string {
    if (!preg_match('~^data:image/(jpeg|png|webp);base64,~', $dataUrl)) throw new RuntimeException('Foto non valida');
    $bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if (!$bin || strlen($bin) > 12 * 1024 * 1024) throw new RuntimeException('Foto troppo grande');
    return $bin;
}

try {
    if ($do === 'create') {
        $img = decode_jpeg($in['photo'] ?? '');
        $token = bin2hex(random_bytes(12));
        $file = "$token-prima.jpg";
        if (!file_put_contents("$dir/$file", $img)) throw new RuntimeException('Cartella foto non scrivibile');
        $db->prepare("INSERT INTO sim_projects (token,client_name,client_phone,quote_id,before_img) VALUES (?,?,?,?,?)")
           ->execute([$token, mb_substr(trim($in['name'] ?? ''), 0, 150), mb_substr(trim($in['phone'] ?? ''), 0, 40), ((int)($in['quote'] ?? 0)) ?: null, $file]);
        $out(['ok'=>true, 'id'=>(int)$db->lastInsertId()]);
    }
    $id = (int)($in['project'] ?? 0);
    $st = $db->prepare("SELECT * FROM sim_projects WHERE id=?"); $st->execute([$id]); $p = $st->fetch();
    if (!$p) $out(['error'=>'Progetto non trovato'], 404);

    if ($do === 'generate') {
        $prompt = sim_prompt($in);
        $img = ai_edit_image(file_get_contents("$dir/{$p['before_img']}"), $prompt);
        $file = $p['token'].'-'.bin2hex(random_bytes(4)).'.png';
        file_put_contents("$dir/$file", $img);
        $label = mb_substr(trim($in['label'] ?? ''), 0, 200);
        $db->prepare("INSERT INTO sim_variants (project_id,image,label,prompt) VALUES (?,?,?,?)")->execute([$id, $file, $label, $prompt]);
        $out(['ok'=>true, 'id'=>(int)$db->lastInsertId(), 'url'=>"/uploads/sim/$file", 'label'=>$label]);
    }
    if ($do === 'step') {
        $n = max(1, min(4, (int)($in['step'] ?? 1)));
        $series = preg_replace('/[^a-f0-9]/', '', (string)($in['series'] ?? '')) ?: bin2hex(random_bytes(4));
        $src = "$dir/{$p['before_img']}";
        if ($n > 1) {
            $q = $db->prepare("SELECT image FROM sim_variants WHERE project_id=? AND series=? AND step=?");
            $q->execute([$id, $series, $n - 1]);
            $prev = $q->fetchColumn();
            if (!$prev) throw new RuntimeException('Manca il passo precedente: riparti dal passo 1');
            $src = "$dir/".basename($prev);
        }
        $prompt = sim_step_prompt($n, $in);
        $img = ai_edit_image(file_get_contents($src), $prompt);
        $file = $p['token'].'-'.$series.'-'.$n.'.png';
        file_put_contents("$dir/$file", $img);
        $label = $n.'. '.SIM_STEPS[$n].(($in['color_name'] ?? '') && $n >= 3 ? ' · '.$in['color_name'] : '');
        $db->prepare("DELETE FROM sim_variants WHERE project_id=? AND series=? AND step=?")->execute([$id, $series, $n]);
        $db->prepare("INSERT INTO sim_variants (project_id,image,label,prompt,series,step) VALUES (?,?,?,?,?,?)")->execute([$id, $file, $label, $prompt, $series, $n]);
        $out(['ok'=>true, 'id'=>(int)$db->lastInsertId(), 'url'=>"/uploads/sim/$file?".time(), 'label'=>$label, 'series'=>$series, 'step'=>$n]);
    }
    if ($do === 'delete_variant') {
        $v = $db->prepare("SELECT image FROM sim_variants WHERE id=? AND project_id=?"); $v->execute([(int)$in['variant'], $id]);
        if ($f = $v->fetchColumn()) @unlink("$dir/".basename($f));
        $db->prepare("DELETE FROM sim_variants WHERE id=? AND project_id=?")->execute([(int)$in['variant'], $id]);
        $out(['ok'=>true]);
    }
    if ($do === 'toggle_variant') {
        $db->prepare("UPDATE sim_variants SET shared=1-shared WHERE id=? AND project_id=?")->execute([(int)$in['variant'], $id]);
        $out(['ok'=>true]);
    }
    if ($do === 'delete_project') {
        foreach ($db->query("SELECT image FROM sim_variants WHERE project_id=$id")->fetchAll(PDO::FETCH_COLUMN) as $f) @unlink("$dir/".basename($f));
        @unlink("$dir/".basename($p['before_img']));
        $db->prepare("DELETE FROM sim_variants WHERE project_id=?")->execute([$id]);
        $db->prepare("DELETE FROM sim_projects WHERE id=?")->execute([$id]);
        $out(['ok'=>true]);
    }
    $out(['error'=>'Azione sconosciuta'], 400);
} catch (RuntimeException $e) {
    $out(['error'=>$e->getMessage()], 422);
}
