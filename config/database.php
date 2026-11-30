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
