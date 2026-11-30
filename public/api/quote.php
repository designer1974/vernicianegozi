<?php
require_once __DIR__.'/../../includes/functions.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['success'=>false,'error'=>'Metodo non consentito'], 405);

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) $in = $_POST;
$f = fn($k, $max = 255) => mb_substr(trim((string)($in[$k] ?? '')), 0, $max);

if ($f('website') !== '') jsonResponse(['success'=>true]); // anti-spam (campo nascosto)

$data = [
  'name' => $f('name', 100), 'phone' => $f('phone', 30), 'email' => $f('email', 150),
  'address' => $f('address'), 'locale_type' => $f('locale_type', 100), 'sqm_range' => $f('sqm_range', 50),
  'schedule_pref' => $f('schedule_pref', 100), 'notes' => $f('notes', 3000), 'zone' => 'Ferrara',
];
if ($data['name'] === '' || $data['phone'] === '') jsonResponse(['success'=>false,'error'=>'Nome e telefono sono obbligatori'], 400);
if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $data['email'] = '';

// max 5 richieste ogni 10 minuti per indirizzo IP
$ipKey = sys_get_temp_dir().'/vn_rl_'.md5($_SERVER['REMOTE_ADDR'] ?? '');
$hits = array_filter((array)@json_decode(@file_get_contents($ipKey), true), fn($t) => $t > time() - 600);
if (count($hits) >= 5) jsonResponse(['success'=>false,'error'=>'Troppe richieste, riprova tra qualche minuto'], 429);
$hits[] = time(); @file_put_contents($ipKey, json_encode(array_values($hits)));

try { $id = saveQuote($data); }
catch (Throwable $e) { jsonResponse(['success'=>false,'error'=>'Errore nel salvataggio, chiamaci o scrivici su WhatsApp'], 500); }

$text = "NUOVO PREVENTIVO #$id\n"
      . "Nome: {$data['name']}\nTelefono: {$data['phone']}\n"
      . ($data['email'] ? "Email: {$data['email']}\n" : '')
      . "Indirizzo: {$data['address']}\nLocale: {$data['locale_type']}\n"
      . "Metratura: {$data['sqm_range']}\nOrario: {$data['schedule_pref']}\n"
      . ($data['notes'] ? "Note: {$data['notes']}\n" : '')
      . "Ricevuto: ".date('d/m/Y H:i');

notifyNewQuote($id, $text, $data);
jsonResponse(['success'=>true, 'id'=>$id]);
