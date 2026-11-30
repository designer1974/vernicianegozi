<?php
require_once __DIR__.'/_inc.php';
header('Content-Type: application/json');
if (!isAdminLoggedIn()) { http_response_code(403); echo '{}'; exit; }
$db = getDB();
$since = (int)($_GET['since'] ?? 0);
$st = $db->prepare("SELECT id,name,phone,locale_type,created_at FROM quotes WHERE id>? ORDER BY id DESC LIMIT 10");
$st->execute([$since]);
echo json_encode([
  'max_id' => (int)$db->query("SELECT COALESCE(MAX(id),0) FROM quotes")->fetchColumn(),
  'new_count' => (int)$db->query("SELECT COUNT(*) FROM quotes WHERE status='new'")->fetchColumn(),
  'latest' => $st->fetchAll(),
]);
