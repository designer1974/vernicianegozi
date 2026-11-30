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
        '2026_11_30_slides_lavori' => [
            "INSERT INTO slideshow_images (title,subtitle,image_path,cta_text,cta_url,sort_order) VALUES ('Negozi: lavoriamo a serranda abbassata','Rasatura e pittura mentre sei chiuso, anche di domenica. Il giorno dopo riapri con il locale nuovo.','/img/slides/slide-01.webp','Prenota sopralluogo','#preventivo',1),('Locale da rifare? Te lo consegniamo pronto','Da muri grezzi a pareti bianche e lisce, pronte per arredare e aprire. Bar, ristoranti, uffici.','/img/slides/slide-02.webp','Prenota sopralluogo','#preventivo',2),('Muri rovinati, macchie e umidità','Raschiamo la pittura vecchia, trattiamo le macchie, rasiamo e pitturiamo: la stanza cambia faccia.','/img/slides/slide-03.webp','Prenota sopralluogo','#preventivo',3),('Carteggiatura e rasatura completa','Togliamo pittura vecchia e rattoppi, rasiamo tutta la parete: superfici lisce come nuove.','/img/slides/slide-04.webp','Prenota sopralluogo','#preventivo',4),('Due mani di pittura, finitura perfetta','Dopo la rasatura passiamo prima e seconda mano: colore pieno e uniforme, senza aloni.','/img/slides/slide-05.webp','Prenota sopralluogo','#preventivo',5),('Facciate: crepe sistemate per davvero','Stucchiamo le crepe e rifiniamo a frattazzo: il muro torna liscio e protetto da pioggia e gelo.','/img/slides/slide-06.webp','Prenota sopralluogo','#preventivo',6),('Crepe riparate prima di pitturare','Apriamo e riempiamo le crepe con malta, poi rasiamo: niente crepe che ricompaiono dopo un inverno.','/img/slides/slide-07.webp','Prenota sopralluogo','#preventivo',7),('Rasatura esterna a regola d''arte','Intonaco rifinito a frattazzo, superficie uniforme e pronta per la pittura della facciata.','/img/slides/slide-08.webp','Prenota sopralluogo','#preventivo',8),('Squadre da 3 a 6 imbianchini','Più persone sullo stesso lavoro: tempi brevi e locale chiuso il meno possibile. Tutti con partita IVA.','/img/slides/slide-09.webp','Prenota sopralluogo','#preventivo',9)",
        ],
        '2026_11_30_simulatore' => [
            "CREATE TABLE IF NOT EXISTS sim_projects (id INT AUTO_INCREMENT PRIMARY KEY, token CHAR(24) NOT NULL UNIQUE, client_name VARCHAR(150), client_phone VARCHAR(40), quote_id INT NULL, before_img VARCHAR(255) NOT NULL, chosen_variant INT NULL, chosen_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS sim_variants (id INT AUTO_INCREMENT PRIMARY KEY, project_id INT NOT NULL, image VARCHAR(255) NOT NULL, label VARCHAR(200), prompt TEXT, shared TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(project_id)) ENGINE=InnoDB",
        ],
        '2026_11_30_sim_steps' => [
            "ALTER TABLE sim_variants ADD COLUMN series VARCHAR(16) NULL",
            "ALTER TABLE sim_variants ADD COLUMN step TINYINT DEFAULT 0",
        ],
        '2026_11_30_seo_home' => [
            "UPDATE seo_pages SET meta_title='Imbianchino Ferrara – Tinteggiatura negozi e case, anche di domenica | VerniciaNegozi.it', meta_description='Imbianchini a Ferrara e provincia per negozi, case e uffici: rasatura, tinteggiatura e facciate. Lavoriamo quando sei chiuso, anche di domenica. Preventivo gratuito.', meta_keywords='imbianchino ferrara, tinteggiatura negozi ferrara, rasatura pareti ferrara, pittura facciate ferrara, imbianchino domenica' WHERE page_slug='home'",
        ],
        '2026_11_30_documenti' => [
            "CREATE TABLE IF NOT EXISTS doc_clients (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(200) NOT NULL, vat VARCHAR(20), cf VARCHAR(20), address VARCHAR(255), cap VARCHAR(10), city VARCHAR(120), prov VARCHAR(5), email VARCHAR(150), pec VARCHAR(150), sdi VARCHAR(10), phone VARCHAR(40), notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS doc_items (id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40), name VARCHAR(200) NOT NULL, description TEXT, unit VARCHAR(20) DEFAULT 'mq', price DECIMAL(12,2) DEFAULT 0, vat_rate DECIMAL(5,2) DEFAULT 22, active TINYINT(1) DEFAULT 1) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS documents (id INT AUTO_INCREMENT PRIMARY KEY, type ENUM('preventivo','fattura') NOT NULL DEFAULT 'preventivo', number INT NOT NULL, year SMALLINT NOT NULL, doc_date DATE NOT NULL, valid_until DATE NULL, client_id INT NULL, client_json TEXT, status VARCHAR(20) DEFAULT 'bozza', discount_on TINYINT(1) DEFAULT 0, discount_type ENUM('pct','eur') DEFAULT 'pct', discount_value DECIMAL(12,2) DEFAULT 0, subject VARCHAR(255), notes TEXT, payment_terms VARCHAR(255), subtotal DECIMAL(12,2) DEFAULT 0, discount_amount DECIMAL(12,2) DEFAULT 0, taxable DECIMAL(12,2) DEFAULT 0, vat_total DECIMAL(12,2) DEFAULT 0, total DECIMAL(12,2) DEFAULT 0, token CHAR(24) NOT NULL, quote_id INT NULL, from_doc INT NULL, client_sign VARCHAR(255), client_sign_name VARCHAR(150), client_signed_at DATETIME NULL, company_sign VARCHAR(255), company_signed_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY tnum (type, year, number), UNIQUE KEY tok (token)) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS document_lines (id INT AUTO_INCREMENT PRIMARY KEY, document_id INT NOT NULL, sort INT DEFAULT 0, item_id INT NULL, description TEXT, unit VARCHAR(20), qty DECIMAL(12,2) DEFAULT 1, price DECIMAL(12,2) DEFAULT 0, discount_pct DECIMAL(5,2) DEFAULT 0, vat_rate DECIMAL(5,2) DEFAULT 22, INDEX(document_id)) ENGINE=InnoDB",
            "INSERT INTO doc_items (code,name,description,unit,price,vat_rate) VALUES ('TINT','Tinteggiatura pareti interne','Due mani di idropittura lavabile, colore a scelta','mq',0,22),('RAS','Rasatura pareti','Rasatura completa con stucco e carteggiatura','mq',0,22),('CREP','Riparazione crepe','Apertura, riempimento e rasatura delle crepe','ml',0,22),('FAC','Pittura facciata','Pulizia, fissativo e due mani di pittura per esterni','mq',0,22),('PROT','Protezione e pulizia','Protezione pavimenti e arredi, pulizia finale','corpo',0,22)",
        ],
    ];
    foreach ($steps as $name => $sqls) {
        if (in_array($name, $done, true)) continue;
        foreach ($sqls as $sql) { try { $pdo->exec($sql); } catch (PDOException $e) { /* colonna già presente */ } }
        $pdo->prepare("INSERT INTO migrations (name) VALUES (?)")->execute([$name]);
    }
}
