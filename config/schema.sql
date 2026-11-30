-- ============================================================
-- VerniciaNegozi.it — Schema MySQL completo
-- Versione 1.0 — PHP puro (pronto per migrazione Laravel)
-- ============================================================


-- ---- UTENTI ADMIN ----
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('superadmin','admin','editor') DEFAULT 'editor',
    avatar      VARCHAR(255),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- IMPOSTAZIONI SITO ----
CREATE TABLE IF NOT EXISTS settings (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    key_name    VARCHAR(100) NOT NULL UNIQUE,
    value       TEXT,
    type        ENUM('text','number','boolean','json','color','image') DEFAULT 'text',
    group_name  VARCHAR(50) DEFAULT 'general',
    label       VARCHAR(150),
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- SEO PER PAGINA ----
CREATE TABLE IF NOT EXISTS seo_pages (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    page_slug       VARCHAR(100) NOT NULL UNIQUE,
    page_name       VARCHAR(150),
    meta_title      VARCHAR(255),
    meta_description TEXT,
    meta_keywords   TEXT,
    og_title        VARCHAR(255),
    og_description  TEXT,
    og_image        VARCHAR(255),
    canonical_url   VARCHAR(255),
    robots          VARCHAR(100) DEFAULT 'index,follow',
    schema_json     LONGTEXT,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- SEZIONI FRONTEND WYSIWYG ----
CREATE TABLE IF NOT EXISTS content_sections (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(100) NOT NULL UNIQUE,
    section_name VARCHAR(150),
    content     LONGTEXT,
    styles_json TEXT,
    is_active   TINYINT(1) DEFAULT 1,
    sort_order  INT DEFAULT 0,
    updated_by  INT,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---- GALLERY BEFORE/AFTER ----
CREATE TABLE IF NOT EXISTS gallery_items (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200),
    location        VARCHAR(150),
    type            ENUM('negozio','bar','ufficio','capannone','hotel','salone','altro') DEFAULT 'negozio',
    image_before    VARCHAR(255),
    image_after     VARCHAR(255),
    description     TEXT,
    is_featured     TINYINT(1) DEFAULT 0,
    is_active       TINYINT(1) DEFAULT 1,
    sort_order      INT DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- VIDEO ----
CREATE TABLE IF NOT EXISTS videos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(200),
    description TEXT,
    type        ENUM('upload','youtube','vimeo') DEFAULT 'upload',
    source      VARCHAR(500),
    thumbnail   VARCHAR(255),
    duration    VARCHAR(20),
    is_hero     TINYINT(1) DEFAULT 0,
    is_active   TINYINT(1) DEFAULT 1,
    sort_order  INT DEFAULT 0,
    views       INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- SLIDESHOW IMMAGINI HERO ----
CREATE TABLE IF NOT EXISTS slideshow_images (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(200),
    subtitle    VARCHAR(300),
    image_path  VARCHAR(255) NOT NULL,
    cta_text    VARCHAR(100),
    cta_url     VARCHAR(255),
    overlay_pct INT DEFAULT 50,
    is_active   TINYINT(1) DEFAULT 1,
    sort_order  INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- SERVIZI ----
CREATE TABLE IF NOT EXISTS services (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    icon        VARCHAR(50),
    title       VARCHAR(150) NOT NULL,
    description TEXT,
    badge       VARCHAR(80),
    price_from  DECIMAL(10,2),
    is_active   TINYINT(1) DEFAULT 1,
    sort_order  INT DEFAULT 0
) ENGINE=InnoDB;

-- ---- RECENSIONI ----
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    author_name VARCHAR(100) NOT NULL,
    author_role VARCHAR(150),
    location    VARCHAR(150),
    stars       TINYINT DEFAULT 5,
    text_review TEXT NOT NULL,
    avatar_initials VARCHAR(5),
    is_verified TINYINT(1) DEFAULT 1,
    is_active   TINYINT(1) DEFAULT 1,
    sort_order  INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- RICHIESTE PREVENTIVO ----
CREATE TABLE IF NOT EXISTS quotes (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    phone           VARCHAR(30) NOT NULL,
    email           VARCHAR(150),
    address         VARCHAR(255),
    locale_type     VARCHAR(100),
    sqm_range       VARCHAR(50),
    schedule_pref   VARCHAR(100),
    notes           TEXT,
    status          ENUM('new','contacted','quoted','accepted','rejected') DEFAULT 'new',
    zone            VARCHAR(100),
    assigned_to     INT,
    admin_notes     TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---- IMBIANCHINI VERIFICATI ----
CREATE TABLE IF NOT EXISTS workers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(150) NOT NULL,
    phone           VARCHAR(30),
    email           VARCHAR(150),
    vat_number      VARCHAR(20),
    zone_coverage   TEXT,
    id_doc_path     VARCHAR(255),
    selfie_path     VARCHAR(255),
    verified        TINYINT(1) DEFAULT 0,
    rating          DECIMAL(3,2) DEFAULT 0.00,
    jobs_done       INT DEFAULT 0,
    is_active       TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---- PROMOZIONI ----
CREATE TABLE IF NOT EXISTS promotions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(200) NOT NULL,
    description TEXT,
    discount_pct INT,
    code        VARCHAR(50),
    starts_at   DATETIME,
    ends_at     DATETIME,
    is_active   TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- DATI INIZIALI
-- ============================================================

-- Admin: creato dal pannello al primo accesso

-- Impostazioni base
INSERT INTO settings (key_name, value, type, group_name, label) VALUES
('site_name',          'VerniciaNegozi.it',           'text',    'general',   'Nome sito'),
('site_phone',         '+39 0532 000000',              'text',    'contact',   'Telefono'),
('site_whatsapp',      '+390532000000',                'text',    'contact',   'WhatsApp'),
('site_email',         'info@vernicianegozi.it',       'text',    'contact',   'Email'),
('site_zone',          'Ferrara e provincia',          'text',    'general',   'Zona servita'),
('hero_mode',          'video',                        'text',    'hero',      'Modalità hero (video/slideshow)'),
('hero_video_active',  '1',                            'boolean', 'hero',      'Video attivo'),
('hero_slide_active',  '0',                            'boolean', 'hero',      'Slideshow attivo'),
('promo_active',       '1',                            'boolean', 'promo',     'Promo banner attivo'),
('promo_title',        '❄️ Promo Invernale 2026',      'text',    'promo',     'Titolo promo'),
('promo_discount',     '20',                           'number',  'promo',     'Sconto %'),
('promo_ends',         '2026-12-31 23:59:59',          'text',    'promo',     'Scadenza promo'),
('accent_color',       '#F5C518',                      'color',   'design',    'Colore accento principale'),
('accent_color2',      '#F5A623',                      'color',   'design',    'Colore accento badge/promo'),
('primary_color',      '#0D1B2A',                      'color',   'design',    'Sfondo scuro principale'),
('nav_hover_color',    '#F5C518',                      'color',   'design',    'Colore hover nav');

-- SEO homepage
INSERT INTO seo_pages (page_slug, page_name, meta_title, meta_description, meta_keywords, robots) VALUES
('home', 'Homepage',
 'Verniciatura Negozi Ferrara — Imbianchini 24h | VerniciaNegozi.it',
 'Verniciatura professionale per negozi, bar, uffici a Ferrara. Squadre 3-6 imbianchini verificati. Lavoriamo di notte, 24/24. Preventivo gratuito.',
 'imbianchino ferrara, verniciatura negozi ferrara, tinteggiatura locali commerciali, verniciatura notturna, imbianchino partita iva ferrara',
 'index,follow');

-- Promo invernale
INSERT INTO promotions (title, description, discount_pct, starts_at, ends_at, is_active, is_featured) VALUES
('Promo Invernale 2026', 'Sconto 20% su tutti i lavori prenotati entro il 31 dicembre. Verniciatura completa da €290 per negozi fino a 80 m².',
 20, '2026-11-01 00:00:00', '2026-12-31 23:59:59', 1, 1);

-- Servizi base
INSERT INTO services (icon, title, description, badge, sort_order) VALUES
('🏪', 'Negozi e boutique', 'Tinteggiatura completa in una notte. Nessun giorno di chiusura extra.', 'Più richiesto', 1),
('☕', 'Bar e ristoranti',  'Lavoriamo dalla chiusura alla riapertura. Vernici alimentari dove serve.', NULL, 2),
('🏢', 'Uffici e studi',    'Open space, sale riunioni, reception. Weekend, nessun disagio.', NULL, 3),
('🏭', 'Capannoni',         'Grandi superfici, vernici industriali, pavimenti epossidici.', NULL, 4),
('🎨', 'Restyling colore',  'Consulenza colori inclusa. Campioni fisici portati da noi.', NULL, 5),
('🛡️', 'Manutenzione',     'Contratto annuale. Tariffe ridotte, priorità nelle urgenze.', 'Risparmio', 6);

-- Recensioni base
INSERT INTO reviews (author_name, author_role, location, stars, text_review, avatar_initials, sort_order) VALUES
('Marco R.', 'Negozio abbigliamento', 'Ferrara', 5, 'Avevo bisogno di rifare il negozio in un weekend senza chiudere il lunedì. La squadra è arrivata sabato sera alle 22, e il lunedì mattina era tutto pronto. Professionalità totale, nessun odore residuo.', 'MR', 1),
('Stefania L.', 'Gruppo ristorazione', 'Cento', 5, 'Gestisco 4 bar in provincia. Finalmente un servizio che lavora di notte e rispetta i tempi. Preventivo fisso, nessuna sorpresa in fattura. Li richiamo ogni volta.', 'SL', 2),
('Dott. M. Ferrari', 'Studio dentistico', 'Bondeno', 5, 'Studio dentistico con pareti da rifare urgente. Mi hanno risposto in 2 ore anche di sera. Lavori finiti nella notte. Pazienti non si sono accorti di niente.', 'DM', 3),
('Anna L.', 'Boutique moda', 'Ferrara centro', 5, 'Ho usato il form online la sera tardi, mi hanno risposto alle 23. Lavori partiti il giorno dopo di notte. Rasatura perfetta, colore esatto. Consiglio a tutti.', 'AL', 4),
('Giorgio P.', 'Magazzino logistica', 'Argenta', 5, 'Capannone di 400 m², pensavo ci volessero giorni. Squadra di 6 persone, tutto finito in due notti. Vernice industriale perfetta. Prezzo ottimo.', 'GP', 5),
('Roberto P.', 'Property manager', 'Ferrara', 5, 'Gestisco 12 appartamenti. Tra un inquilino e l altro ho sempre bisogno di ritinteggiare veloce. Questi ragazzi sono la soluzione: 24 ore e tutto pronto.', 'RP', 6);
