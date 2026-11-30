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
if (empty($data['sections']) || !is_array($data['sections'])) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Nessun contenuto da salvare']);
    exit;
}

try {
    $saved = 0;
    foreach ($data['sections'] as $key => $html) {
        $key = preg_replace('/[^a-z0-9_]/', '', strtolower($key));
        if (!$key) continue;
        saveContentSection($key, clean_html((string)$html), (int)$_SESSION['admin_user_id']);
        $saved++;
    }
    echo json_encode(['success'=>true,'saved'=>$saved]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
