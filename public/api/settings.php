<?php
session_start();
require_once __DIR__.'/../../config/database.php';
require_once __DIR__.'/../../includes/functions.php';

header('Content-Type: application/json');

if (!isAdminLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success'=>false,'error'=>'Non autorizzato']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['key']) || !isset($data['value'])) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Parametri mancanti']);
    exit;
}

$allowed = ['hero_mode','promo_active','accent_color','accent_color2','primary_color','nav_hover_color','site_phone','site_email','site_whatsapp'];
if (!in_array($data['key'], $allowed)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Chiave non permessa']);
    exit;
}

try {
    setSetting($data['key'], $data['value']);
    echo json_encode(['success'=>true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
