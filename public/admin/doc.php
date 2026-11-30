<?php
require_once __DIR__.'/_inc.php';
requireAdmin();
$st = getDB()->prepare("SELECT id_doc_path, selfie_path FROM workers WHERE id=?");
$st->execute([(int)($_GET['id'] ?? 0)]);
$w = $st->fetch();
$file = $w ? basename((string)($_GET['f'] === 'selfie' ? $w['selfie_path'] : $w['id_doc_path'])) : '';
$path = PRIVATE_PATH.'/docs/'.$file;
if (!$file || !is_file($path)) { http_response_code(404); exit('Documento non trovato'); }
$types = ['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
header('Content-Type: '.($types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
header('Cache-Control: private, no-store');
header('Content-Disposition: inline; filename="'.$file.'"');
readfile($path);
