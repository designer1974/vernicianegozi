<?php
// includes/functions.php
if (!defined('DB_HOST')) require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/content.php';
require_once __DIR__.'/ai.php';
require_once __DIR__.'/docs.php';

function getSetting(string $key, string $default = ''): string {
    $db = getDB();
    $stmt = $db->prepare("SELECT value FROM settings WHERE key_name = ? LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? (string)$row['value'] : $default;
}

function getSettings(string $group = ''): array {
    $db = getDB();
    if ($group) {
        $stmt = $db->prepare("SELECT key_name, value FROM settings WHERE group_name = ?");
        $stmt->execute([$group]);
    } else {
        $stmt = $db->query("SELECT key_name, value FROM settings");
    }
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['key_name']] = $row['value'];
    }
    return $result;
}

function setSetting(string $key, string $value): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?)
                          ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = NOW()");
    $stmt->execute([$key, $value]);
}

function getSeoPage(string $slug): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM seo_pages WHERE page_slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: [];
}

function getActivePromo(): ?array {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM promotions WHERE is_active=1 AND is_featured=1
                        AND NOW() BETWEEN starts_at AND ends_at LIMIT 1");
    return $stmt->fetch() ?: null;
}

function getHeroVideo(): ?array {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM videos WHERE is_hero=1 AND is_active=1 LIMIT 1");
    return $stmt->fetch() ?: null;
}

function getSlideshow(): array {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM slideshow_images WHERE is_active=1 ORDER BY sort_order ASC");
    return $stmt->fetchAll();
}

function getGallery(int $limit = 0): array {
    $db = getDB();
    $sql = "SELECT * FROM gallery_items WHERE is_active=1 ORDER BY sort_order ASC";
    if ($limit > 0) $sql .= " LIMIT $limit";
    return $db->query($sql)->fetchAll();
}

function getVideos(int $limit = 0): array {
    $db = getDB();
    $sql = "SELECT * FROM videos WHERE is_active=1 ORDER BY sort_order ASC";
    if ($limit > 0) $sql .= " LIMIT $limit";
    return $db->query($sql)->fetchAll();
}

function getServices(): array {
    $db = getDB();
    return $db->query("SELECT * FROM services WHERE is_active=1 ORDER BY sort_order ASC")->fetchAll();
}

function getReviews(): array {
    $db = getDB();
    return $db->query("SELECT * FROM reviews WHERE is_active=1 ORDER BY sort_order ASC")->fetchAll();
}

function getContentSection(string $key): string {
    $db = getDB();
    $stmt = $db->prepare("SELECT content FROM content_sections WHERE section_key=? AND is_active=1 LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['content'] : '';
}

function saveContentSection(string $key, string $content, int $userId): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO content_sections (section_key, content, updated_by)
                          VALUES (?, ?, ?)
                          ON DUPLICATE KEY UPDATE content=VALUES(content), updated_by=VALUES(updated_by), updated_at=NOW()");
    $stmt->execute([$key, $content, $userId]);
}

function startAdminSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS'])]);
        session_start();
    }
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_user_id']) && !empty($_SESSION['admin_user_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function saveQuote(array $data): int {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO quotes (name,phone,email,address,locale_type,sqm_range,schedule_pref,notes,zone)
                          VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $data['name'] ?? '',
        $data['phone'] ?? '',
        $data['email'] ?? '',
        $data['address'] ?? '',
        $data['locale_type'] ?? '',
        $data['sqm_range'] ?? '',
        $data['schedule_pref'] ?? '',
        $data['notes'] ?? '',
        $data['zone'] ?? 'Ferrara'
    ]);
    return (int)$db->lastInsertId();
}

/** Email + WhatsApp all'amministratore */
function notifyAdmin(string $subject, string $text, string $replyTo = ''): void {
    $to = getSetting('notify_email', ADMIN_EMAIL);
    if ($to) {
        $headers = "From: VerniciaNegozi <noreply@vernicianegozi.it>\r\n".($replyTo ? "Reply-To: $replyTo\r\n" : '')."Content-Type: text/plain; charset=UTF-8\r\n";
        @mail($to, '=?UTF-8?B?'.base64_encode($subject).'?=', $text, $headers);
    }
    foreach (array_filter(array_map('trim', explode(',', getSetting('whatsapp_notify', '')))) as $pair) {
        [$phone, $key] = array_pad(explode(':', $pair, 2), 2, '');
        $phone = preg_replace('/\D/', '', $phone);
        if (!$phone || !$key) continue;
        $ch = curl_init('https://api.callmebot.com/whatsapp.php?phone='.$phone.'&apikey='.urlencode(trim($key)).'&text='.urlencode($text));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>8]);
        curl_exec($ch); curl_close($ch);
    }
}

function notifyNewQuote(int $id, string $text, array $data): void {
    notifyAdmin("Nuovo preventivo #$id da {$data['name']}", $text, $data['email'] ?? '');
}

function h(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
