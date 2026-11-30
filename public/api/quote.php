<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Metodo non consentito'], 405);
}

$nome    = trim($_POST['nome'] ?? '');
$email   = trim($_POST['email'] ?? '');
$tel     = trim($_POST['tel'] ?? '');
$tipo    = trim($_POST['tipo'] ?? '');
$mq      = trim($_POST['mq'] ?? '');
$msg     = trim($_POST['messaggio'] ?? '');

if (!$nome || !$tel) {
    jsonResponse(['error' => 'Nome e telefono obbligatori'], 400);
}

// Salva nel DB
$id = saveQuote([
    'nome'      => $nome,
    'email'     => $email,
    'telefono'  => $tel,
    'tipo'      => $tipo,
    'mq'        => $mq,
    'messaggio' => $msg,
    'ip'        => $_SERVER['REMOTE_ADDR'] ?? '',
]);

// === NOTIFICA EMAIL ===
$subject = "🎨 Nuovo preventivo da $nome — VerniciaNegozi.it";
$body = "Nuovo preventivo ricevuto!\n\n"
    . "Nome: $nome\n"
    . "Telefono: $tel\n"
    . "Email: $email\n"
    . "Tipo lavoro: $tipo\n"
    . "Metri quadri: $mq\n"
    . "Messaggio: $msg\n\n"
    . "Ricevuto il: " . date('d/m/Y H:i') . "\n"
    . "ID preventivo: #$id";

$headers = "From: noreply@vernicianegozi.it\r\n"
         . "Reply-To: $email\r\n"
         . "Content-Type: text/plain; charset=UTF-8\r\n";

mail(ADMIN_EMAIL, $subject, $body, $headers);

// === NOTIFICA WHATSAPP via CallMeBot ===
// Imposta il tuo numero e API key su callmebot.com (gratis)
$wa_phone  = getSetting('whatsapp_phone', '');   // es. 393893917932
$wa_apikey = getSetting('whatsapp_apikey', '');   // da callmebot.com

if ($wa_phone && $wa_apikey) {
    $wa_msg = urlencode("🎨 NUOVO PREVENTIVO!\nDa: $nome\nTel: $tel\nTipo: $tipo\nMQ: $mq\nMsg: $msg");
    $wa_url = "https://api.callmebot.com/whatsapp.php?phone={$wa_phone}&text={$wa_msg}&apikey={$wa_apikey}";

    $ch = curl_init($wa_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_exec($ch);
    curl_close($ch);
}

jsonResponse(['success' => true, 'id' => $id, 'message' => 'Preventivo inviato! Ti contatteremo presto.']);
