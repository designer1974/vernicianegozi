<?php
// Credenziali DB: stanno SOLO sul server in config/db.local.php (mai su GitHub)
$__db = @include __DIR__.'/db.local.php';
if (!is_array($__db)) { http_response_code(500); die('Configurazione mancante.'); }
define('DB_HOST',    $__db['host']);
define('DB_NAME',    $__db['name']);
define('DB_USER',    $__db['user']);
define('DB_PASS',    $__db['pass']);
define('DB_CHARSET', 'utf8mb4');
define('SITE_URL',   'https://vernicianegozi.it');
define('UPLOADS_PATH', __DIR__.'/../public/uploads');
define('DEBUG_MODE', false);
define('ADMIN_EMAIL','info@vernicianegozi.it');
date_default_timezone_set('Europe/Rome');
