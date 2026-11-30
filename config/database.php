<?php
// Le costanti DB vengono da config.php — caricato da index.php/functions.php
// database.php fornisce solo la funzione getDB()

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Primo avvio: crea le tabelle dallo schema se mancano
            if (!$pdo->query("SHOW TABLES LIKE 'settings'")->fetch()) {
                $pdo->exec(file_get_contents(__DIR__.'/schema.sql'));
            }
            migrate($pdo);
        } catch (PDOException $e) {
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                die('DB Error: '.$e->getMessage());
            }
            http_response_code(500);
            die('Errore di connessione al database.');
        }
    }
    return $pdo;
}

/** Aggiornamenti del database, eseguiti una volta sola */
function migrate(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(100) PRIMARY KEY, done_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    $done = $pdo->query("SELECT name FROM migrations")->fetchAll(PDO::FETCH_COLUMN);
    $steps = [
        '2026_11_30_team' => [
            "ALTER TABLE workers ADD COLUMN role VARCHAR(100) NULL AFTER full_name",
            "ALTER TABLE workers ADD COLUMN photo VARCHAR(255) NULL",
            "ALTER TABLE workers ADD COLUMN show_public TINYINT(1) DEFAULT 1",
            "ALTER TABLE workers ADD COLUMN sort_order INT DEFAULT 0",
            "ALTER TABLE workers ADD COLUMN notes TEXT NULL",
        ],
        '2026_11_30_contatti' => [
            "UPDATE settings SET value='+39 389 315 7932' WHERE key_name='site_phone' AND value LIKE '%000000%'",
            "UPDATE settings SET value='393510514272' WHERE key_name='site_whatsapp' AND value LIKE '%000000%'",
        ],
        '2026_11_30_whatsapp_business' => [
            "UPDATE settings SET value='393893157932' WHERE key_name='site_whatsapp'",
            "UPDATE settings SET value='+39 389 315 7932' WHERE key_name='site_phone'",
            "DELETE FROM content_sections WHERE section_key='hero_sub' AND content LIKE '%Squadre da 3 a 6%'",
        ],
        '2026_11_30_gallery_demo' => [
            "ALTER TABLE gallery_items ADD COLUMN is_demo TINYINT(1) DEFAULT 0",
        ],
    ];
    foreach ($steps as $name => $sqls) {
        if (in_array($name, $done, true)) continue;
        foreach ($sqls as $sql) { try { $pdo->exec($sql); } catch (PDOException $e) { /* colonna già presente */ } }
        $pdo->prepare("INSERT INTO migrations (name) VALUES (?)")->execute([$name]);
    }
}
