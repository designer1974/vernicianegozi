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
        '2026_11_30_listino_completo' => [
            "ALTER TABLE doc_items ADD COLUMN category VARCHAR(80) NULL",
            "CREATE TABLE IF NOT EXISTS doc_packages (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, codes TEXT NOT NULL, sort_order INT DEFAULT 0) ENGINE=InnoDB",
            "CREATE TEMPORARY TABLE tmp_items (code VARCHAR(40), name VARCHAR(200), description TEXT, unit VARCHAR(20), price DECIMAL(12,2), vat_rate DECIMAL(5,2), category VARCHAR(80))",
            "INSERT INTO tmp_items VALUES ('PROT','Protezione pavimenti e arredi','Copertura con teli e cartoni, nastratura','corpo',0,22,'Preparazione e protezione'),('MASC','Mascheratura infissi e battiscopa','Nastratura di porte, finestre, prese e battiscopa','ml',0,22,'Preparazione e protezione'),('MOB','Spostamento e copertura mobili','Spostamento arredi e ricollocazione a fine lavori','corpo',0,22,'Preparazione e protezione'),('TRAB','Trabattello / ponteggio mobile','Noleggio e montaggio per lavori in altezza','giorno',0,22,'Preparazione e protezione'),('PUL','Pulizia finale','Pulizia del locale a fine lavori, rimozione teli','corpo',0,22,'Preparazione e protezione'),('RASCH','Raschiatura pittura vecchia','Rimozione di pittura sfogliata e parti non aderenti','mq',0,22,'Rimozione e pulizia supporti'),('CART','Carteggiatura pareti','Carteggiatura e spolveratura delle superfici','mq',0,22,'Rimozione e pulizia supporti'),('CARTA','Rimozione carta da parati','Distacco carta, lavaggio residui colla','mq',0,22,'Rimozione e pulizia supporti'),('LAV','Lavaggio e sgrassaggio pareti','Lavaggio con detergente per cucine, bar, locali','mq',0,22,'Rimozione e pulizia supporti'),('IDRO','Idrolavaggio facciata','Lavaggio a pressione di facciate e muri esterni','mq',0,22,'Rimozione e pulizia supporti'),('STUC','Stuccatura buchi e imperfezioni','Riempimento di fori, tasselli e piccoli difetti','mq',0,22,'Riparazioni e crepe'),('CREP','Riparazione crepe con rete','Apertura, riempimento, rete in fibra e rasatura','ml',0,22,'Riparazioni e crepe'),('INT','Ripristino intonaco ammalorato','Rifacimento di intonaco staccato o rovinato','mq',0,22,'Riparazioni e crepe'),('SPIG','Ripristino spigoli','Paraspigoli e ricostruzione degli angoli','ml',0,22,'Riparazioni e crepe'),('CLS','Ripristino calcestruzzo e ferri','Trattamento ferri con passivante e malta da ripristino','mq',0,22,'Riparazioni e crepe'),('RAS','Rasatura pareti a gesso','Rasatura completa a due passate e carteggiatura','mq',0,22,'Rasatura'),('RASOF','Rasatura soffitti','Rasatura completa del soffitto','mq',0,22,'Rasatura'),('RASRT','Rasatura armata con rete','Rasatura con rete in fibra di vetro su pareti fessurate','mq',0,22,'Rasatura'),('RASEST','Rasatura esterna a civile','Rasante cementizio per esterni, finitura a frattazzo','mq',0,22,'Rasatura'),('GIUNTI','Stuccatura giunti cartongesso','Nastro e stuccatura dei giunti','ml',0,22,'Rasatura'),('FISS','Fissativo / isolante','Mano di fondo consolidante prima della pittura','mq',0,22,'Fondi e trattamenti'),('MUFFA','Trattamento antimuffa','Bonifica con prodotto antimuffa specifico','mq',0,22,'Fondi e trattamenti'),('PRIM','Primer aggrappante','Fondo per superfici lisce o difficili','mq',0,22,'Fondi e trattamenti'),('IMPER','Impermeabilizzante','Trattamento impermeabilizzante per esterni','mq',0,22,'Fondi e trattamenti'),('TBIA','Idropittura traspirante bianca','Due mani di idropittura traspirante','mq',0,22,'Tinteggiatura interni'),('TINT','Idropittura lavabile','Due mani di idropittura lavabile, colore a scelta','mq',0,22,'Tinteggiatura interni'),('TCOL','Pittura colorata','Due mani di pittura colorata a campione','mq',0,22,'Tinteggiatura interni'),('TSOF','Tinteggiatura soffitti','Due mani di pittura per soffitti','mq',0,22,'Tinteggiatura interni'),('TMUF','Pittura antimuffa','Due mani di pittura antimuffa per bagni e cucine','mq',0,22,'Tinteggiatura interni'),('TSMA','Smalto murale lavabile','Per zone ad alto traffico, locali pubblici, corridoi','mq',0,22,'Tinteggiatura interni'),('TTER','Pittura anticondensa / termica','Pittura che riduce condensa e muffa','mq',0,22,'Tinteggiatura interni'),('TACC','Parete di accento','Parete in colore diverso con bordi netti','mq',0,22,'Tinteggiatura interni'),('SPAT','Spatolato veneziano','Stucco veneziano a più mani, lucidato','mq',0,22,'Finiture decorative'),('CEM','Effetto cemento','Finitura decorativa effetto cemento','mq',0,22,'Finiture decorative'),('MICRO','Microcemento','Rivestimento continuo in microcemento','mq',0,22,'Finiture decorative'),('VEL','Velatura / effetto decorativo','Velature, effetto seta o anticato','mq',0,22,'Finiture decorative'),('STANT','Stucco antico / marmorino','Finitura a calce lucida','mq',0,22,'Finiture decorative'),('FAC','Pittura facciata silossanica','Fissativo e due mani di pittura silossanica','mq',0,22,'Esterni e facciate'),('QUAR','Pittura al quarzo','Due mani di pittura al quarzo per esterni','mq',0,22,'Esterni e facciate'),('ELAST','Pittura elastomerica antifessura','Per facciate con microfessure','mq',0,22,'Esterni e facciate'),('RIVE','Rivestimento colorato a spessore','Intonachino colorato di finitura','mq',0,22,'Esterni e facciate'),('ZOCC','Zoccolatura','Fascia di base della facciata','ml',0,22,'Esterni e facciate'),('GRON','Gronde e cornicioni','Pulizia e verniciatura','ml',0,22,'Esterni e facciate'),('PORT','Verniciatura porte','Carteggiatura e due mani di smalto, per porta','pz',0,22,'Legno e ferro'),('PERS','Verniciatura persiane / scuri','Carteggiatura e verniciatura, per anta','pz',0,22,'Legno e ferro'),('RING','Verniciatura ringhiere e cancelli','Spazzolatura, antiruggine e smalto','ml',0,22,'Legno e ferro'),('ANTIR','Antiruggine','Mano di antiruggine su ferro','mq',0,22,'Legno e ferro'),('IMPR','Impregnante per legno','Due mani di impregnante','mq',0,22,'Legno e ferro'),('TERM','Verniciatura termosifoni','Smalto per radiatori, per elemento','pz',0,22,'Legno e ferro'),('CGPAR','Parete in cartongesso','Struttura, lastre, stuccatura','mq',0,22,'Cartongesso'),('CGCON','Controsoffitto in cartongesso','Struttura, lastre, stuccatura','mq',0,22,'Cartongesso'),('ORA','Manodopera oraria','Ora di lavoro per singolo operaio','ore',0,22,'Altre voci'),('SMALT','Smaltimento materiali','Carico e smaltimento dei rifiuti di cantiere','corpo',0,22,'Altre voci'),('TRASF','Uscita fuori zona','Spese di trasferta','corpo',0,22,'Altre voci'),('FUORI','Lavoro di domenica / fuori orario','Maggiorazione per lavori a locale chiuso','corpo',0,22,'Altre voci'),('MAT','Materiali','Materiali e pitture a parte','corpo',0,22,'Altre voci')",
            "UPDATE doc_items d JOIN tmp_items t ON t.code=d.code SET d.category=t.category WHERE d.category IS NULL",
            "INSERT INTO doc_items (code,name,description,unit,price,vat_rate,category) SELECT t.code,t.name,t.description,t.unit,t.price,t.vat_rate,t.category FROM tmp_items t WHERE NOT EXISTS (SELECT 1 FROM doc_items d WHERE d.code=t.code)",
            "INSERT INTO doc_packages (name,codes,sort_order) VALUES ('Tinteggiatura stanza (pareti e soffitto)','PROT,MASC,STUC,FISS,TINT,TSOF,PUL',0),('Rasatura completa + tinteggiatura','PROT,MASC,RASCH,CART,RAS,FISS,TINT,PUL',1),('Negozio a serranda chiusa','PROT,MASC,LAV,STUC,FISS,TSMA,FUORI,PUL',2),('Bonifica muffa (bagno / cucina)','PROT,RASCH,MUFFA,FISS,TMUF,PUL',3),('Pareti con crepe da rinnovare','PROT,RASCH,CREP,RASRT,FISS,TINT,PUL',4),('Facciata villetta','IDRO,CREP,RASEST,FISS,FAC,ZOCC,TRAB,SMALT',5),('Finitura decorativa','PROT,MASC,RAS,PRIM,SPAT,PUL',6),('Porte, persiane e ringhiere','PORT,PERS,RING,ANTIR',7)",
        ],
    ];
    foreach ($steps as $name => $sqls) {
        if (in_array($name, $done, true)) continue;
        foreach ($sqls as $sql) { try { $pdo->exec($sql); } catch (PDOException $e) { /* colonna già presente */ } }
        $pdo->prepare("INSERT INTO migrations (name) VALUES (?)")->execute([$name]);
    }
}
