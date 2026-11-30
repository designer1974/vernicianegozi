<?php
session_start();
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/functions.php';

$seo      = getSeoPage('home');
$settings = getSettings();
$promo    = getActivePromo();
$heroMode = $settings['hero_mode'] ?? 'video';
$heroVideo = getHeroVideo();
$slides   = getSlideshow();
$gallery  = getGallery();
$videos   = getVideos();
$services = getServices();
$reviews  = getReviews();
$team     = getDB()->query("SELECT full_name, role, photo, verified, vat_number FROM workers WHERE is_active=1 AND show_public=1 ORDER BY sort_order, id")->fetchAll();
$isEditor = isAdminLoggedIn();

$accentColor   = $settings['accent_color']   ?? '#F5C518';
$primaryColor  = $settings['primary_color']  ?? '#0D1B2A';
$accentColor2  = $settings['accent_color2']  ?? '#F5A623'; // secondo accento (badge promo, hover)
$navHoverColor = $settings['nav_hover_color'] ?? '#F5C518';
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($seo['meta_title'] ?? 'VerniciaNegozi.it') ?></title>
<meta name="description" content="<?= h($seo['meta_description'] ?? '') ?>">
<meta name="keywords"    content="<?= h($seo['meta_keywords'] ?? '') ?>">
<meta name="robots"      content="<?= h($seo['robots'] ?? 'index,follow') ?>">
<link rel="canonical" href="<?= SITE_URL ?>/">
<meta property="og:type" content="website"><meta property="og:url" content="<?= SITE_URL ?>/"><meta property="og:locale" content="it_IT">
<?php if (!empty($settings['google_site_verification'])): ?><meta name="google-site-verification" content="<?= h($settings['google_site_verification']) ?>"><?php endif; ?>
<script type="application/ld+json"><?= json_encode([
  '@context' => 'https://schema.org', '@type' => 'HousePainter', '@id' => SITE_URL.'/#azienda',
  'name' => 'VerniciaNegozi.it', 'url' => SITE_URL.'/', 'image' => SITE_URL.'/img/hero-imbianchino.webp',
  'telephone' => $settings['site_phone'] ?? '', 'email' => $settings['site_email'] ?? '', 'priceRange' => '€€',
  'description' => 'Imbianchini a Ferrara e provincia: tinteggiatura negozi e case, rasatura pareti, pittura facciate. Lavoriamo anche di domenica.',
  'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Ferrara', 'addressRegion' => 'FE', 'addressCountry' => 'IT'],
  'areaServed' => array_map(fn($c) => ['@type' => 'City', 'name' => $c], ['Ferrara','Cento','Comacchio','Porto Garibaldi','Argenta','Bondeno','Copparo','Codigoro','Portomaggiore','Fiscaglia','Migliarino','Massa Fiscaglia','Vigarano Mainarda','Poggio Renatico']),
  'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'], 'opens' => '07:00', 'closes' => '21:00']],
  'sameAs' => array_values(array_filter([$settings['google_business_url'] ?? '', $settings['facebook_url'] ?? '', $settings['instagram_url'] ?? ''])),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<meta property="og:title"       content="<?= h($seo['og_title'] ?? $seo['meta_title'] ?? '') ?>">
<meta property="og:description" content="<?= h($seo['og_description'] ?? $seo['meta_description'] ?? '') ?>">
<meta property="og:image" content="<?= h(!empty($seo['og_image']) ? $seo['og_image'] : SITE_URL.'/img/slides/slide-01.webp') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<style>
:root {
  --accent:      <?= h($accentColor) ?>;
  --accent2:     <?= h($accentColor2) ?>;
  --nav-hover:   <?= h($navHoverColor) ?>;
  --primary:     <?= h($primaryColor) ?>;
  --primary-mid: #1A2F46;
  --white:       #ffffff;
  --grey:        #8B9099;
  --grey-light:  #F0F1F3;
}

*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth}
body{font-family:'Inter',sans-serif;background:var(--white);color:var(--primary);font-size:16px;line-height:1.6}

/* ===== NAV ===== */
nav{
  position:fixed;top:0;left:0;right:0;z-index:200;
  background:rgba(13,27,42,0.97);backdrop-filter:blur(14px);
  -webkit-backdrop-filter:blur(14px);
  border-bottom:1px solid rgba(255,255,255,0.08);
  height:64px;display:flex;align-items:center;justify-content:space-between;
  padding:0 2rem;
  transition:background 0.3s,box-shadow 0.3s;
}
nav.scrolled{background:rgba(13,27,42,1);box-shadow:0 2px 20px rgba(0,0,0,0.3);}
.nav-logo{
  font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:1.5rem;
  color:var(--white);text-decoration:none;letter-spacing:0.03em;flex-shrink:0;
  display:flex;align-items:center;gap:0.4rem;
}
.nav-logo span{color:var(--accent);}
.nav-logo-icon{
  width:32px;height:32px;border-radius:6px;background:var(--accent);
  display:flex;align-items:center;justify-content:center;font-size:1rem;
}

/* Desktop links */
.nav-links{display:flex;gap:0.25rem;align-items:center;}
.nav-links a{
  color:rgba(255,255,255,0.72);text-decoration:none;
  font-size:0.84rem;font-weight:500;
  padding:0.45rem 0.85rem;border-radius:6px;
  position:relative;transition:color 0.2s,background 0.2s;
  white-space:nowrap;
}
.nav-links a::after{
  content:'';position:absolute;bottom:4px;left:0.85rem;right:0.85rem;
  height:2px;background:var(--nav-hover);
  transform:scaleX(0);transform-origin:center;
  transition:transform 0.22s ease;border-radius:2px;
}
.nav-links a:hover{color:var(--white);background:rgba(255,255,255,0.06);}
.nav-links a:hover::after{transform:scaleX(1);}
.nav-cta{
  background:var(--accent)!important;color:var(--primary)!important;
  font-weight:700!important;padding:0.5rem 1.2rem!important;
  border-radius:7px!important;margin-left:0.5rem;
  transition:transform 0.15s,box-shadow 0.15s,background 0.15s!important;
}
.nav-cta::after{display:none!important;}
.nav-login{border:1px solid rgba(255,255,255,0.25);border-radius:7px;margin-left:0.25rem;}
.nav-login::after{display:none!important;}
/* SLIDER LAVORI */
.works{background:var(--primary);padding:2.5rem 0 2rem;overflow:hidden;}
.works-track{position:relative;max-width:1280px;margin:0 auto;padding:0 1.5rem;display:grid;}
.works-slide{grid-area:1/1;display:grid;grid-template-columns:minmax(0,1.75fr) minmax(0,1fr);gap:2rem;align-items:center;opacity:0;visibility:hidden;transition:opacity .45s ease,visibility .45s;}
.works-slide.is-active{opacity:1;visibility:visible;}
.works-media{position:relative;border-radius:10px;overflow:hidden;background:#0a1420;aspect-ratio:16/9;}
.works-media img{width:100%;height:100%;object-fit:cover;display:block;}
.works-note{position:absolute;right:8px;bottom:8px;font-size:.68rem;color:rgba(255,255,255,.75);background:rgba(0,0,0,.35);padding:2px 7px;border-radius:4px;}
.works-body{color:var(--white);}
.works-count{color:var(--accent);font-weight:700;font-size:.85rem;margin-bottom:.5rem;}
.works-title{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:clamp(1.7rem,3.2vw,2.6rem);line-height:1.05;margin-bottom:.8rem;}
.works-text{color:rgba(255,255,255,.75);font-size:1rem;line-height:1.55;margin-bottom:1.4rem;max-width:42ch;}
.works-actions{display:flex;flex-wrap:wrap;gap:.6rem;}
.w-btn{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:48px;padding:.7rem 1.1rem;border-radius:8px;font-weight:700;text-decoration:none;font-size:.95rem;}
.w-btn svg{width:18px;height:18px;}
.w-book{background:var(--accent);color:var(--primary);}
.w-call{background:transparent;color:var(--white);border:1.5px solid rgba(255,255,255,.35);}
.w-wa{background:#25D366;color:#fff;}
.w-btn:focus-visible,.works-arrow:focus-visible,.works-dots button:focus-visible{outline:3px solid var(--accent);outline-offset:2px;}
.works-nav{display:flex;align-items:center;justify-content:center;gap:1rem;margin-top:1.5rem;}
.works-arrow{width:44px;height:44px;border-radius:50%;border:1.5px solid rgba(255,255,255,.3);background:transparent;color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;}
.works-dots{display:flex;gap:6px;flex-wrap:wrap;justify-content:center;}
.works-dots button{width:9px;height:9px;border-radius:99px;border:0;padding:0;background:rgba(255,255,255,.3);cursor:pointer;transition:width .25s,background .25s;}
.works-dots button.on{width:26px;background:var(--accent);}
@media (max-width:900px){
  .works{padding:1.25rem 0 1.5rem;}
  .works-track{padding:0 .75rem;}
  .works-slide{grid-template-columns:1fr;gap:1rem;}
  .works-media{border-radius:8px;}
  .works-text{margin-bottom:1rem;}
  .works-actions{display:grid;grid-template-columns:1fr 1fr;}
  .w-book{grid-column:1/-1;}
}
@media (prefers-reduced-motion:reduce){.works-slide{transition:none;}}
/* CHI VIENE DA TE */
.who{background:#132235;padding:3.5rem 1.5rem;}
.who-inner{max-width:1100px;margin:0 auto;display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1fr);gap:3rem;align-items:center;}
.who-photo{position:relative;border-radius:12px;overflow:hidden;aspect-ratio:4/5;}
.who-photo img{width:100%;height:100%;object-fit:cover;object-position:30% 20%;display:block;}
.who-badge{position:absolute;left:12px;top:12px;background:var(--accent);color:var(--primary);font-weight:800;font-size:.8rem;padding:4px 10px;border-radius:6px;}
.who-title{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:clamp(2rem,4vw,3rem);color:#fff;line-height:1;margin-bottom:1rem;text-transform:uppercase;}
.who-text{color:rgba(255,255,255,.8);font-size:1.05rem;line-height:1.6;margin-bottom:1.5rem;max-width:46ch;}
.who-text b{color:var(--accent);}
@media(max-width:900px){
  .who{padding:2rem .75rem 2.5rem;}
  .who-inner{grid-template-columns:1fr;gap:1.25rem;}
  .who-photo{max-height:75vh;}
}
/* SQUADRA */
.team-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1.5rem;margin-top:2.5rem;}
.team-card{background:var(--white);border:1px solid #E3E6EA;border-radius:10px;overflow:hidden;}
.team-photo{aspect-ratio:4/5;background:var(--primary);display:flex;align-items:center;justify-content:center;color:var(--accent);font-family:'Barlow Condensed',sans-serif;font-size:3.5rem;font-weight:800;}
.team-photo img{width:100%;height:100%;object-fit:cover;display:block;}
.team-body{padding:1rem 1.1rem 1.2rem;}
.team-name{font-weight:700;font-size:1.05rem;}
.team-role{color:var(--grey);font-size:0.88rem;margin-bottom:0.6rem;}
.team-badges{display:flex;flex-wrap:wrap;gap:0.35rem;}
.team-badge{font-size:0.72rem;font-weight:700;padding:3px 8px;border-radius:4px;background:#E8F6EE;color:#17663D;}
.team-proof{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;margin-top:2rem;}
.team-proof div{border-left:3px solid var(--accent);padding:0.25rem 0 0.25rem 1rem;font-size:0.92rem;color:#3A4350;}
.team-proof b{display:block;color:var(--primary);font-size:1rem;}
.nav-cta:hover{transform:translateY(-2px)!important;box-shadow:0 6px 18px rgba(245,197,24,0.35)!important;}

/* Hamburger */
.nav-burger{
  display:none;flex-direction:column;justify-content:center;
  gap:5px;width:40px;height:40px;border:none;background:transparent;
  cursor:pointer;padding:6px;border-radius:6px;
  transition:background 0.15s;
}
.nav-burger:hover{background:rgba(255,255,255,0.08);}
.nav-burger span{
  display:block;height:2px;background:var(--white);border-radius:2px;
  transition:transform 0.25s,opacity 0.25s,width 0.25s;transform-origin:center;
}
.nav-burger span:nth-child(1){width:22px;}
.nav-burger span:nth-child(2){width:28px;}
.nav-burger span:nth-child(3){width:18px;}
.nav-burger.open span:nth-child(1){transform:translateY(7px) rotate(45deg);width:24px;}
.nav-burger.open span:nth-child(2){opacity:0;transform:scaleX(0);}
.nav-burger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg);width:24px;}

/* Mobile drawer */
.nav-drawer{
  position:fixed;top:64px;left:0;right:0;bottom:0;z-index:190;
  background:rgba(13,27,42,0.98);backdrop-filter:blur(16px);
  display:flex;flex-direction:column;padding:1.5rem 1.5rem 2.5rem;
  transform:translateX(100%);transition:transform 0.3s cubic-bezier(.4,0,.2,1);
  overflow-y:auto;
}
.nav-drawer.open{transform:translateX(0);}
.drawer-links{display:flex;flex-direction:column;gap:0.25rem;flex:1;}
.drawer-links a{
  color:rgba(255,255,255,0.8);text-decoration:none;
  font-size:1.1rem;font-weight:600;
  padding:1rem 1.25rem;border-radius:10px;
  display:flex;align-items:center;gap:0.75rem;
  border-left:3px solid transparent;
  transition:background 0.15s,border-color 0.15s,color 0.15s;
}
.drawer-links a:hover,.drawer-links a.active-link{
  background:rgba(255,255,255,0.07);
  border-left-color:var(--accent);color:var(--white);
}
.drawer-links a .link-icon{font-size:1.2rem;width:28px;text-align:center;}
.drawer-cta{
  margin-top:1.5rem;background:var(--accent);color:var(--primary);
  border:none;padding:1.1rem;border-radius:10px;
  font-size:1rem;font-weight:800;cursor:pointer;
  font-family:'Inter',sans-serif;text-align:center;
  text-decoration:none;display:block;
  transition:transform 0.15s,box-shadow 0.15s;
}
.drawer-cta:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(245,197,24,0.4);}
.drawer-tel{
  margin-top:1rem;text-align:center;
  color:rgba(255,255,255,0.4);font-size:0.8rem;
}
.drawer-tel a{color:rgba(255,255,255,0.6);text-decoration:none;font-weight:600;}
.drawer-tel a:hover{color:var(--accent);}

/* ===== PROMO BANNER ===== */
.promo-banner{
  background:linear-gradient(90deg,#0a3060 0%,#1a1a2e 50%,#0a3060 100%);
  padding:0.9rem 2rem;
  display:flex;align-items:center;justify-content:center;gap:2rem;flex-wrap:wrap;
  position:relative;overflow:hidden;
  border-bottom:2px solid rgba(245,197,24,0.3);
}
.promo-snow{position:absolute;inset:0;pointer-events:none;overflow:hidden;}
.snowflake{
  position:absolute;top:-15px;color:rgba(255,255,255,0.4);font-size:1rem;
  animation:snowfall linear infinite;
}
@keyframes snowfall{to{transform:translateY(70px) rotate(360deg);opacity:0;}}
.promo-badge{
  background:var(--accent2);color:var(--primary);
  font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:1rem;
  text-transform:uppercase;padding:0.4rem 1.1rem;border-radius:6px;
  letter-spacing:0.06em;white-space:nowrap;
  animation:badgePulse 1.2s ease-in-out infinite alternate;
}
@keyframes badgePulse{
  0%{box-shadow:0 0 0 rgba(245,166,35,0.3);transform:scale(1);}
  100%{box-shadow:0 0 22px rgba(245,166,35,0.75);transform:scale(1.05);}
}
.promo-text{color:var(--white);font-size:0.9rem;font-weight:600;text-align:center;}
.promo-text strong{color:var(--accent);}
.countdown{display:flex;gap:0.5rem;align-items:center;}
.cd-box{
  background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.2);
  border-radius:6px;padding:0.3rem 0.6rem;text-align:center;min-width:52px;
}
.cd-num{
  font-family:'Barlow Condensed',sans-serif;
  font-size:1.6rem;font-weight:800;color:var(--accent);line-height:1;display:block;
}
.cd-lbl{font-size:0.6rem;color:rgba(255,255,255,0.5);text-transform:uppercase;letter-spacing:0.08em;}
.cd-sep{color:rgba(255,255,255,0.3);font-size:1.3rem;}

/* ===== HERO ===== */
.hero{
  position:relative;padding-top:64px;background:var(--primary);
  display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);align-items:center;
  min-height:min(92vh,860px);overflow:hidden;
}
.hero-photo{grid-column:2;grid-row:1;align-self:stretch;position:relative;}
.hero-photo img{width:100%;height:100%;object-fit:cover;object-position:22% 30%;display:block;}
.hero-photo::before{content:'';position:absolute;inset:0;background:linear-gradient(90deg,var(--primary) 0%,rgba(13,27,42,0) 35%);z-index:1;pointer-events:none;}
.hero > .hero-content{grid-column:1;grid-row:1;}
.hero-photo-caption-unused{position:absolute;z-index:2;left:auto;right:1.25rem;bottom:1.25rem;max-width:340px;margin:0;background:rgba(13,27,42,.88);color:#fff;border-left:4px solid var(--accent);border-radius:8px;padding:.8rem 1rem;font-size:.9rem;line-height:1.45;}
.hero-photo-caption b{color:var(--accent);}
.hero-video-bg,.hero-slide-bg{display:none;}
.hero-content{
  position:relative;z-index:10;
  padding:5rem 4rem;max-width:700px;
}
.hero-eyebrow{
  font-size:0.75rem;font-weight:700;letter-spacing:0.14em;
  color:var(--accent);text-transform:uppercase;margin-bottom:1.5rem;
  display:flex;align-items:center;gap:0.6rem;
}
.eyebrow-dot{width:6px;height:6px;border-radius:50%;background:var(--accent);}
.hero h1{
  font-family:'Barlow Condensed',sans-serif;
  font-weight:800;font-size:clamp(3.5rem,6vw,6rem);
  line-height:0.92;color:var(--white);text-transform:uppercase;
  margin-bottom:1.5rem;
}
.hero h1 em{color:var(--accent);font-style:normal;display:block;}
.hero-sub{
  color:rgba(255,255,255,0.7);font-size:1rem;
  max-width:46ch;margin-bottom:2.5rem;line-height:1.75;
}
.hero-actions{display:flex;gap:1rem;flex-wrap:wrap;}
.btn-primary{
  background:var(--accent);color:var(--primary);
  border:none;cursor:pointer;padding:0.95rem 2rem;
  font-size:0.95rem;font-weight:700;font-family:'Inter',sans-serif;
  border-radius:8px;text-decoration:none;
  display:inline-flex;align-items:center;gap:0.5rem;
  transition:transform 0.2s,box-shadow 0.2s;
}
.btn-primary:hover{transform:translateY(-3px);box-shadow:0 8px 24px rgba(245,197,24,0.4);}
.btn-ghost{
  background:transparent;color:rgba(255,255,255,0.85);
  border:1.5px solid rgba(255,255,255,0.3);
  padding:0.95rem 2rem;font-size:0.95rem;font-weight:500;
  font-family:'Inter',sans-serif;border-radius:8px;text-decoration:none;
  display:inline-flex;align-items:center;gap:0.5rem;
  transition:border-color 0.2s,background 0.2s,color 0.2s;
}
.btn-ghost:hover{border-color:rgba(255,255,255,0.7);background:rgba(255,255,255,0.08);color:white;}

.hero-scroll-hint{
  position:absolute;bottom:2rem;left:50%;transform:translateX(-50%);z-index:10;
  display:flex;flex-direction:column;align-items:center;gap:0.4rem;
  color:rgba(255,255,255,0.4);font-size:0.72rem;letter-spacing:0.1em;text-transform:uppercase;
  animation:bounce 2s ease-in-out infinite;
}
@keyframes bounce{0%,100%{transform:translateX(-50%) translateY(0);}50%{transform:translateX(-50%) translateY(-6px);}}

/* ===== STATS ===== */
.stats-bar{
  background:var(--primary-mid);
  display:grid;grid-template-columns:repeat(4,1fr);
  border-top:2px solid rgba(245,197,24,0.2);
}
.stat-item{
  padding:2rem 1.5rem;text-align:center;
  border-right:1px solid rgba(255,255,255,0.07);
  position:relative;overflow:hidden;
  transition:background 0.25s;
}
.stat-item:last-child{border-right:none;}
.stat-item:hover{background:rgba(245,197,24,0.07);}
.stat-num{
  font-family:'Barlow Condensed',sans-serif;
  font-size:2.8rem;font-weight:800;color:var(--accent);line-height:1;
}
.stat-lbl{font-size:0.78rem;color:rgba(255,255,255,0.5);margin-top:0.4rem;}

/* ===== SECTION BASE ===== */
.section{padding:6rem 4rem;}
.section-inner{max-width:1140px;margin:0 auto;}
.section-title{
  font-family:'Barlow Condensed',sans-serif;
  font-weight:800;font-size:clamp(2.2rem,4vw,3.8rem);
  text-transform:uppercase;line-height:0.95;margin-bottom:0.8rem;
}
.section-sub{color:var(--grey);max-width:52ch;margin-bottom:3.5rem;font-size:0.95rem;}

/* ===== SERVIZI ===== */
.servizi-grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:1rem;
}
.serv-card{
  background:var(--white);
  padding:2rem 1.75rem;
  border-radius:12px;
  border:1.5px solid #E2E5EA;
  transition:background 0.22s,border-color 0.22s,transform 0.22s,box-shadow 0.22s;
  position:relative;cursor:pointer;
  -webkit-tap-highlight-color:transparent;
  user-select:none;
}
.serv-card:hover,.serv-card:focus-visible{
  background:var(--primary);
  border-color:var(--primary);
  transform:translateY(-4px);
  box-shadow:0 12px 32px rgba(13,27,42,0.18);
  outline:none;
}
.serv-card:active{transform:translateY(-1px);}
.serv-icon{
  font-size:2rem;margin-bottom:1rem;
  display:block;
  transition:transform 0.22s;
}
.serv-card:hover .serv-icon{transform:scale(1.15);}
.serv-title{
  font-family:'Barlow Condensed',sans-serif;font-weight:700;
  font-size:1.2rem;text-transform:uppercase;margin-bottom:0.5rem;
  transition:color 0.22s;line-height:1.1;
}
.serv-desc{font-size:0.875rem;color:var(--grey);line-height:1.65;transition:color 0.22s;}
.serv-card:hover .serv-title{color:var(--white);}
.serv-card:hover .serv-desc{color:rgba(255,255,255,0.6);}
.serv-badge{
  display:inline-block;margin-top:1rem;
  background:var(--accent);color:var(--primary);
  font-size:0.7rem;font-weight:800;padding:3px 10px;border-radius:4px;
  transition:background 0.22s;
}
.serv-card:hover .serv-badge{background:var(--accent2);}

/* ===== VIDEO GALLERY ===== */
.video-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem;}
.video-card{
  position:relative;border-radius:8px;overflow:hidden;
  aspect-ratio:16/9;background:#111;cursor:pointer;
  group:hover transform 0.3s;
}
.video-card img{width:100%;height:100%;object-fit:cover;transition:transform 0.4s,filter 0.4s;}
.video-card:hover img{transform:scale(1.06);filter:brightness(0.6);}
.video-play-btn{
  position:absolute;inset:0;display:flex;align-items:center;justify-content:center;
  opacity:0.8;transition:opacity 0.2s;
}
.video-card:hover .video-play-btn{opacity:1;}
.play-circle{
  width:60px;height:60px;border-radius:50%;
  background:rgba(245,197,24,0.9);
  display:flex;align-items:center;justify-content:center;
  transition:transform 0.2s;
}
.video-card:hover .play-circle{transform:scale(1.15);}
.video-info{
  position:absolute;bottom:0;left:0;right:0;
  background:linear-gradient(transparent,rgba(13,27,42,0.9));
  padding:2rem 1rem 0.75rem;
  color:white;font-size:0.82rem;font-weight:600;
  opacity:0;transition:opacity 0.3s;
}
.video-card:hover .video-info{opacity:1;}

/* ===== BEFORE/AFTER CAROUSEL ===== */
.ba-slide{
  min-width:100%;position:relative;height:520px;overflow:hidden;
  border-radius:10px;flex-shrink:0;
}
.ba-slide img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;}
.img-after{clip-path:inset(0 50% 0 0);transition:none;}
.ba-handle{
  position:absolute;top:0;bottom:0;left:50%;transform:translateX(-50%);
  width:3px;background:var(--accent);cursor:ew-resize;z-index:10;
  display:flex;align-items:center;justify-content:center;
}
.ba-handle-btn{
  width:46px;height:46px;border-radius:50%;
  background:var(--accent);color:var(--primary);
  display:flex;align-items:center;justify-content:center;
  box-shadow:0 2px 12px rgba(0,0,0,0.4);pointer-events:none;
  font-size:0.75rem;font-weight:800;
}
.ba-label-pill{
  position:absolute;bottom:1rem;
  background:var(--accent);color:var(--primary);
  font-size:0.7rem;font-weight:800;padding:4px 12px;border-radius:20px;
  text-transform:uppercase;letter-spacing:0.08em;z-index:5;pointer-events:none;
}
.ba-label-pill.left{left:1rem;}
.ba-label-pill.right{right:1rem;}
.ba-info-pill{
  position:absolute;top:1rem;left:1rem;z-index:5;
  background:rgba(13,27,42,0.75);backdrop-filter:blur(6px);
  padding:0.5rem 1rem;border-radius:6px;
  color:white;font-size:0.8rem;font-weight:600;
}
.ba-nav{display:flex;align-items:center;justify-content:center;gap:1.5rem;margin-top:2rem;}
.ba-btn{
  background:rgba(255,255,255,0.1);border:1.5px solid rgba(255,255,255,0.2);
  color:white;width:46px;height:46px;border-radius:50%;cursor:pointer;
  font-size:1.1rem;display:flex;align-items:center;justify-content:center;
  transition:background 0.2s,border-color 0.2s;
}
.ba-btn:hover{background:var(--accent);color:var(--primary);border-color:var(--accent);}
.ba-dots{display:flex;gap:0.5rem;}
.ba-dot{
  width:8px;height:8px;border-radius:50%;border:none;cursor:pointer;
  background:rgba(255,255,255,0.25);transition:background 0.2s,transform 0.2s;
}
.ba-dot.active{background:var(--accent);transform:scale(1.4);}
.ba-track{display:flex;overflow:hidden;}

/* ===== GARANZIE ===== */
.garanzie-grid{display:flex;flex-direction:column;gap:1rem;}
.garanzia-item{
  display:flex;gap:1rem;align-items:flex-start;
  padding:1.25rem 1.5rem;
  background:rgba(255,255,255,0.05);
  border-radius:8px;border-left:3px solid var(--accent);
  transition:background 0.2s,transform 0.2s;
}
.garanzia-item:hover{background:rgba(255,255,255,0.09);transform:translateX(4px);}
.garanzia-icon{font-size:1.5rem;flex-shrink:0;}
.garanzia-item strong{color:var(--white);display:block;margin-bottom:0.25rem;}
.garanzia-item span{color:rgba(255,255,255,0.55);font-size:0.85rem;}
.pagamento-box{
  background:var(--accent);border-radius:10px;padding:2.5rem;text-align:center;
  box-shadow:0 8px 32px rgba(245,197,24,0.25);
}
.pagamento-box .big{
  font-family:'Barlow Condensed',sans-serif;
  font-size:5rem;font-weight:800;color:var(--primary);line-height:1;
}
.pagamento-box .label{font-weight:700;color:var(--primary);font-size:1.1rem;margin-top:0.25rem;}
.pagamento-box .sub{color:rgba(13,27,42,0.6);font-size:0.85rem;margin-top:0.5rem;}
.pay-methods{background:rgba(255,255,255,0.07);border-radius:8px;padding:1.5rem;border:1.5px solid rgba(255,255,255,0.1);}
.pay-title{color:var(--accent);font-weight:700;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.08em;margin-bottom:1rem;}
.pay-tags{display:flex;flex-wrap:wrap;gap:0.5rem;}
.pay-tag{background:rgba(255,255,255,0.1);color:white;padding:0.4rem 0.9rem;border-radius:6px;font-size:0.82rem;}
.pay-note{margin-top:1rem;color:rgba(255,255,255,0.4);font-size:0.78rem;}

/* ===== RECENSIONI ===== */
.rec-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem;}
.rec-card{
  background:white;border-radius:10px;padding:1.75rem 1.5rem;
  box-shadow:0 2px 16px rgba(0,0,0,0.07);
  display:flex;flex-direction:column;gap:1rem;
  border-bottom:3px solid var(--accent);
  transition:transform 0.25s,box-shadow 0.25s;
}
.rec-card:hover{transform:translateY(-4px);box-shadow:0 8px 28px rgba(0,0,0,0.12);}
.rec-stars{color:var(--accent);font-size:1.1rem;letter-spacing:2px;}
.rec-text{font-size:0.875rem;color:#444;line-height:1.75;flex:1;font-style:italic;}
.rec-author{display:flex;align-items:center;gap:0.75rem;margin-top:auto;}
.rec-avatar{
  width:42px;height:42px;border-radius:50%;
  background:var(--primary);color:var(--accent);
  font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:0.9rem;
  display:flex;align-items:center;justify-content:center;flex-shrink:0;
}
.rec-name{font-size:0.875rem;font-weight:700;color:var(--primary);}
.rec-role{font-size:0.75rem;color:var(--grey);}
.rec-rating-bar{
  display:flex;align-items:center;gap:1.5rem;
  background:white;border-radius:10px;padding:1.5rem 2rem;
  box-shadow:0 2px 16px rgba(0,0,0,0.07);
  margin-top:2.5rem;justify-content:center;
}
.rec-rating-num{
  font-family:'Barlow Condensed',sans-serif;
  font-size:4rem;font-weight:800;color:var(--primary);line-height:1;
}
.rec-stars-big{color:var(--accent);font-size:1.5rem;}
.rec-rating-sub{font-size:0.8rem;color:var(--grey);margin-top:0.2rem;}

/* ===== ZONE ===== */
.zone-tags{display:flex;flex-wrap:wrap;gap:0.75rem;}
.zone-tag{
  background:rgba(255,255,255,0.08);color:rgba(255,255,255,0.8);
  padding:0.5rem 1.25rem;border-radius:6px;font-size:0.875rem;
  border:1px solid rgba(255,255,255,0.12);font-weight:500;
  transition:background 0.2s,color 0.2s;
}
.zone-tag:hover{background:rgba(245,197,24,0.15);color:var(--accent);}
.zone-tag.feat{background:var(--accent);color:var(--primary);font-weight:700;border-color:transparent;}

/* ===== PREVENTIVO ===== */
.prev-layout{display:grid;grid-template-columns:1fr 1.3fr;gap:5rem;align-items:start;}
.prev-bullets{list-style:none;display:flex;flex-direction:column;gap:1rem;margin-top:1.5rem;}
.prev-bullets li{
  display:flex;align-items:flex-start;gap:0.75rem;
  font-size:0.9rem;font-weight:500;
}
.prev-bullets li::before{
  content:'✓';background:var(--accent);color:var(--primary);
  width:22px;height:22px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  font-size:0.7rem;font-weight:900;flex-shrink:0;margin-top:2px;
}
.form-card{background:var(--primary);padding:2.5rem 2rem;border-radius:12px;}
.form-title{
  font-family:'Barlow Condensed',sans-serif;font-weight:800;
  font-size:2rem;color:var(--white);text-transform:uppercase;margin-bottom:0.3rem;
}
.form-free{color:var(--accent);font-size:0.8rem;font-weight:600;margin-bottom:2rem;}
.form-row{margin-bottom:1.1rem;}
.form-row label{
  display:block;font-size:0.75rem;font-weight:600;
  color:rgba(255,255,255,0.5);margin-bottom:0.4rem;
  text-transform:uppercase;letter-spacing:0.07em;
}
.form-row input,.form-row select,.form-row textarea{
  width:100%;background:rgba(255,255,255,0.08);
  border:1.5px solid rgba(255,255,255,0.15);
  color:var(--white);padding:0.78rem 1rem;
  border-radius:8px;font-family:'Inter',sans-serif;font-size:0.9rem;
  outline:none;transition:border-color 0.2s,background 0.2s;
  -webkit-appearance:none;
}
.form-row input::placeholder,.form-row textarea::placeholder{color:rgba(255,255,255,0.3);}
.form-row input:focus,.form-row select:focus,.form-row textarea:focus{
  border-color:var(--accent);background:rgba(255,255,255,0.1);
}
.form-row select option{background:var(--primary);color:white;}
.form-row textarea{resize:vertical;min-height:90px;}
.form-2col{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
.form-submit{
  width:100%;padding:1rem;background:var(--accent);color:var(--primary);
  border:none;cursor:pointer;font-weight:700;font-size:1rem;
  font-family:'Inter',sans-serif;border-radius:8px;margin-top:0.5rem;
  transition:transform 0.15s,box-shadow 0.15s;
  display:flex;align-items:center;justify-content:center;gap:0.5rem;
}
.form-submit:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(245,197,24,0.35);}
.form-note{font-size:0.75rem;color:rgba(255,255,255,0.35);text-align:center;margin-top:0.75rem;}

/* ===== FOOTER ===== */
footer{background:var(--primary);border-top:1px solid rgba(255,255,255,0.08);padding:3.5rem 4rem 2rem;}
.footer-inner{max-width:1140px;margin:0 auto;}
.footer-top{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:3rem;margin-bottom:3rem;}
.footer-brand .nav-logo{font-size:1.5rem;display:block;margin-bottom:1rem;}
.footer-brand p{color:rgba(255,255,255,0.4);font-size:0.875rem;max-width:34ch;}
.footer-col h4{color:white;font-weight:700;font-size:0.875rem;margin-bottom:1.25rem;}
.footer-col ul{list-style:none;display:flex;flex-direction:column;gap:0.6rem;}
.footer-col ul li{font-size:0.85rem;color:rgba(255,255,255,0.4);}
.footer-col ul li a{color:inherit;text-decoration:none;transition:color 0.2s;}
.footer-col ul li a:hover{color:var(--accent);}
.footer-bottom{
  border-top:1px solid rgba(255,255,255,0.08);padding-top:1.5rem;
  display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;
}
.footer-bottom p{font-size:0.8rem;color:rgba(255,255,255,0.3);}
.footer-bottom a{color:inherit;text-decoration:none;}
.footer-bottom a:hover{color:var(--accent);}

/* ===== B2B ===== */
.b2b-layout{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:center;}
.b2b-visual-box{
  background:var(--primary);border-radius:12px;padding:3rem 2.5rem;
  position:relative;overflow:hidden;
}
.b2b-visual-box::before{
  content:'';position:absolute;top:-50px;right:-50px;
  width:200px;height:200px;border-radius:50%;
  background:rgba(245,197,24,0.07);
}
.b2b-big{
  font-family:'Barlow Condensed',sans-serif;
  font-size:5rem;font-weight:800;color:var(--accent);line-height:1;margin-bottom:0.5rem;
}
.b2b-features{display:flex;flex-direction:column;gap:1.25rem;margin-top:2rem;}
.b2b-feat{
  display:flex;gap:1rem;align-items:flex-start;
  padding:1.25rem 1.5rem;border:1.5px solid var(--grey-light);border-radius:8px;
  transition:border-color 0.2s,box-shadow 0.2s;
}
.b2b-feat:hover{border-color:var(--accent);box-shadow:0 2px 12px rgba(245,197,24,0.15);}
.b2b-feat-icon{font-size:1.75rem;flex-shrink:0;}
.b2b-feat h4{font-size:0.95rem;font-weight:700;margin-bottom:0.3rem;}
.b2b-feat p{font-size:0.85rem;color:var(--grey);}

/* ===== KW TAGS ===== */
.kw-cloud{display:flex;flex-wrap:wrap;gap:0.6rem;}
.kw-tag{
  background:white;border:1.5px solid #D8D9DC;color:var(--primary);
  font-size:0.82rem;font-weight:500;padding:0.4rem 0.9rem;border-radius:20px;
  cursor:default;transition:background 0.2s,border-color 0.2s,color 0.2s;
}
.kw-tag:hover{background:var(--primary);color:white;border-color:var(--primary);}
.kw-tag.main{background:var(--accent);border-color:var(--accent);color:var(--primary);font-weight:700;}
.kw-tag.main:hover{background:#d4a900;border-color:#d4a900;}

/* ===== WYSIWYG EDITOR (admin) ===== */
.wysiwyg-toolbar{
  position:fixed;bottom:2rem;left:50%;transform:translateX(-50%);z-index:500;
  background:rgba(13,27,42,0.97);backdrop-filter:blur(12px);
  border:1px solid rgba(255,255,255,0.15);border-radius:12px;
  padding:0.5rem 0.75rem;display:flex;align-items:center;gap:0.4rem;
  box-shadow:0 8px 32px rgba(0,0,0,0.4);
  opacity:0;pointer-events:none;transition:opacity 0.25s;
}
.wysiwyg-toolbar.visible{opacity:1;pointer-events:all;}
.wt-btn{
  width:34px;height:34px;border:none;border-radius:6px;cursor:pointer;
  background:transparent;color:rgba(255,255,255,0.75);
  display:flex;align-items:center;justify-content:center;font-size:0.85rem;
  transition:background 0.15s,color 0.15s;font-family:'Inter',sans-serif;font-weight:700;
}
.wt-btn:hover{background:rgba(255,255,255,0.12);color:white;}
.wt-btn.active{background:var(--accent);color:var(--primary);}
.wt-sep{width:1px;height:22px;background:rgba(255,255,255,0.15);margin:0 0.2rem;}
.wt-color{position:relative;}
.wt-color input[type=color]{
  width:34px;height:34px;border:none;border-radius:6px;cursor:pointer;
  padding:2px;background:rgba(255,255,255,0.1);
}
.wt-save-btn{
  background:var(--accent);color:var(--primary);border:none;
  padding:0.4rem 1rem;border-radius:6px;font-weight:700;font-size:0.8rem;
  cursor:pointer;margin-left:0.4rem;
}
.wysiwyg-editable{outline:none;min-height:1em;}
.wysiwyg-editable:focus{outline:2px dashed rgba(245,197,24,0.5);outline-offset:4px;border-radius:4px;}
.edit-mode-bar{
  position:fixed;top:64px;left:0;right:0;z-index:300;
  background:#1e3a5f;border-bottom:2px solid var(--accent);
  padding:0.5rem 2rem;display:flex;align-items:center;justify-content:space-between;
  font-size:0.82rem;color:white;
}
.edit-badge{background:var(--accent);color:var(--primary);font-weight:800;font-size:0.72rem;padding:3px 8px;border-radius:4px;text-transform:uppercase;}
.edit-actions{display:flex;gap:0.75rem;}
.edit-save{background:var(--accent);color:var(--primary);border:none;padding:0.4rem 1rem;border-radius:6px;font-weight:700;font-size:0.8rem;cursor:pointer;}
.edit-exit{background:transparent;color:rgba(255,255,255,0.7);border:1px solid rgba(255,255,255,0.3);padding:0.4rem 1rem;border-radius:6px;font-size:0.8rem;cursor:pointer;}

/* ===== WA FLOAT ===== */
.wa-float{
  position:fixed;bottom:2rem;right:2rem;z-index:200;
  background:#25D366;color:white;width:60px;height:60px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  box-shadow:0 4px 20px rgba(37,211,102,0.4);text-decoration:none;
  transition:transform 0.2s;
}
.wa-float:hover{transform:scale(1.12);}

/* ===== TOAST ===== */
.toast{
  display:none;position:fixed;bottom:7rem;right:2rem;z-index:400;
  background:var(--primary);color:white;padding:1rem 1.5rem;border-radius:8px;
  font-size:0.875rem;border-left:4px solid var(--accent);
  box-shadow:0 4px 20px rgba(0,0,0,0.3);
}
.toast.show{display:block;animation:slideIn 0.3s ease;}
@keyframes slideIn{from{transform:translateX(20px);opacity:0;}to{transform:translateX(0);opacity:1;}}

/* ===== MODAL VIDEO ===== */
.video-modal{
  display:none;position:fixed;inset:0;z-index:1000;
  background:rgba(0,0,0,0.9);backdrop-filter:blur(6px);
  align-items:center;justify-content:center;
}
.video-modal.open{display:flex;}
.video-modal-inner{position:relative;width:90%;max-width:900px;}
.video-modal video,.video-modal iframe{width:100%;border-radius:8px;aspect-ratio:16/9;}
.video-modal-close{
  position:absolute;top:-2.5rem;right:0;background:transparent;
  border:none;color:white;font-size:1.5rem;cursor:pointer;
  display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;
}

/* ===== RESPONSIVE ===== */
@media(max-width:1024px){
  .nav-links{display:none;}
  .nav-burger{display:flex;}
  .footer-top{grid-template-columns:1fr 1fr;}
}
@media(max-width:900px){
  .stats-bar,.rec-grid{grid-template-columns:1fr 1fr;}
  .servizi-grid{grid-template-columns:1fr 1fr;}
  .prev-layout,.b2b-layout{grid-template-columns:1fr;}
  .video-grid{grid-template-columns:1fr 1fr;}
  .hero-content{padding:3rem 1.5rem;}
  .section{padding:4rem 1.5rem;}
  nav{padding:0 1.25rem;}
  .footer-top{grid-template-columns:1fr 1fr;}
  footer{padding:2.5rem 1.5rem;}
}
@media(max-width:640px){
  .stats-bar{grid-template-columns:1fr 1fr;}
  .servizi-grid{grid-template-columns:1fr;}
  .rec-grid{grid-template-columns:1fr;}
  .video-grid{grid-template-columns:1fr;}
  .footer-top{grid-template-columns:1fr;}
  .hero h1{font-size:3rem;}
  .ba-slide{height:340px;}
  .promo-banner{flex-direction:column;gap:0.75rem;padding:0.75rem 1rem;}
  .countdown{gap:0.3rem;}
  .cd-num{font-size:1.3rem;}
  .cd-box{min-width:42px;padding:0.25rem 0.4rem;}
  .section{padding:3rem 1.25rem;}
  .section-title{font-size:2rem;}
  nav{padding:0 1rem;}
  .hero-content{padding:2.5rem 1.25rem;}
  .form-2col{grid-template-columns:1fr;}
}
@media(max-width:420px){
  .stats-bar{grid-template-columns:1fr 1fr;}
  .servizi-grid{grid-template-columns:1fr;}
  .hero h1{font-size:2.5rem;}
}
/* HERO + layout su telefono */
html,body{max-width:100%;overflow-x:hidden;}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:start;}
.grid-3{display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem;}
@media(max-width:900px){
  .hero{grid-template-columns:1fr;min-height:0;}
  .hero-photo{grid-column:1;grid-row:1;aspect-ratio:4/5;max-height:72vh;}
  .hero-photo img{object-position:22% 30%;}
  .hero-photo::before{background:linear-gradient(0deg,var(--primary) 0%,rgba(13,27,42,0) 30%);}
  .hero > .hero-content{grid-column:1;grid-row:2;padding:1.5rem 1.25rem 2.5rem;max-width:none;}
  .hero-actions{flex-direction:column;}
  .hero-actions a{justify-content:center;width:100%;}
  .hero-scroll-hint{display:none;}
  .hero-photo-caption-unused{left:.75rem;right:.75rem;bottom:.75rem;max-width:none;font-size:.85rem;}
  .grid-2,.grid-3{grid-template-columns:1fr;gap:2rem;}
}
@media(prefers-reduced-motion:reduce){
  *{transition:none!important;animation:none!important;}
  .snowflake{display:none;}
}
</style>
</head>
<body>

<?php if ($isEditor): ?>
<!-- EDIT MODE BAR -->
<div class="edit-mode-bar" id="editBar" style="display:none;">
  <span><span class="edit-badge">✏️ Modalità editor</span> &nbsp; Clicca su qualsiasi testo per modificarlo</span>
  <div class="edit-actions">
    <button class="edit-save" onclick="document.getElementById('colorPanel').style.display=document.getElementById('colorPanel').style.display==='none'?'flex':'none'" style="background:rgba(255,255,255,0.15);">🎨 Colori</button>
    <button class="edit-save" onclick="saveAllEdits()">💾 Salva tutto</button>
    <button class="edit-exit" onclick="toggleEditMode(false)">✕ Esci</button>
  </div>
</div>
<?php endif; ?>

<!-- NAV -->
<nav id="mainNav">
  <a href="#" class="nav-logo">
    <span class="nav-logo-icon">🖌</span>
    Vernicia<span>Negozi</span>.it
  </a>
  <!-- Desktop links -->
  <div class="nav-links">
    <a href="#servizi">Servizi</a>
    <?php if ($videos): ?><a href="#video">Video</a><?php endif; ?>
    <?php if ($gallery): ?><a href="#lavori">Prima &amp; Dopo</a><?php endif; ?>
    <a href="#squadra">Squadra</a>
    <a href="#recensioni">Recensioni</a>
    <a href="#b2b">Aziende</a>
    <a href="#preventivo">Preventivo</a>
    <?php if (!$isEditor): ?>
    <a href="/admin/login.php" class="nav-login" title="Area riservata">Accedi</a>
    <?php else: ?>
    <a href="/admin/" class="nav-login">Dashboard</a>
    <button onclick="toggleEditMode(true)" style="background:rgba(255,255,255,0.1);color:white;border:1px solid rgba(255,255,255,0.25);padding:0.4rem 0.9rem;border-radius:6px;font-weight:600;cursor:pointer;font-size:0.8rem;margin-left:0.25rem;">✏️ Modifica</button>
    <?php endif; ?>
    <a href="#preventivo" class="nav-cta">Preventivo gratis</a>
  </div>
  <!-- Hamburger -->
  <button class="nav-burger" id="navBurger" aria-label="Menu" aria-expanded="false" onclick="toggleDrawer()">
    <span></span><span></span><span></span>
  </button>
</nav>

<!-- Mobile Drawer -->
<div class="nav-drawer" id="navDrawer" aria-hidden="true">
  <div class="drawer-links">
    <a href="#servizi"    onclick="closeDrawer()"><span class="link-icon">🖌</span> Servizi</a>
    <?php if ($videos): ?><a href="#video"      onclick="closeDrawer()"><span class="link-icon">🎬</span> I nostri video</a><?php endif; ?>
    <?php if ($gallery): ?><a href="#lavori"     onclick="closeDrawer()"><span class="link-icon">🔄</span> Prima &amp; Dopo</a><?php endif; ?>
    <a href="#squadra"    onclick="closeDrawer()"><span class="link-icon">👷</span> La squadra</a>
    <a href="#recensioni" onclick="closeDrawer()"><span class="link-icon">⭐</span> Recensioni</a>
    <a href="#b2b"        onclick="closeDrawer()"><span class="link-icon">🏢</span> Aziende B2B</a>
    <a href="#orari"      onclick="closeDrawer()"><span class="link-icon">🕐</span> Orari</a>
    <a href="#preventivo" onclick="closeDrawer()"><span class="link-icon">📍</span> Zone coperte</a>
    <?php if ($isEditor): ?>
    <a href="#" onclick="toggleEditMode(true);closeDrawer();return false;"><span class="link-icon">✏️</span> Modalità modifica</a>
    <a href="/admin/"><span class="link-icon">📊</span> Dashboard</a>
    <?php else: ?>
    <a href="/admin/login.php"><span class="link-icon">🔐</span> Accedi</a>
    <?php endif; ?>
  </div>
  <a href="#preventivo" class="drawer-cta" onclick="closeDrawer()">📄 Preventivo gratuito</a>
  <div class="drawer-tel">
    Chiamaci ora: <a href="tel:<?= h(preg_replace('/[^+\d]/', '', $settings['site_phone'] ?? '')) ?>"><?= h($settings['site_phone'] ?? '') ?></a>
  </div>
</div>

<!-- HERO -->
<section class="hero" id="hero">

  <div class="hero-photo">
    <picture>
      <source media="(max-width: 900px)" srcset="/img/slides/slide-08-m.webp">
      <img src="/img/slides/slide-08.webp" alt="Imbianchino che rifinisce a frattazzo una parete esterna" width="1600" height="900" fetchpriority="high">
    </picture>
  </div>

  <div class="hero-content">
    <p class="hero-eyebrow"><span class="eyebrow-dot"></span><?= editable('span', 'hero_eyebrow') ?></p>
    <?= editable('h1', 'hero_h1') ?>
    <?= editable('p', 'hero_sub', 'hero-sub') ?>
    <div class="hero-actions">
      <a href="#preventivo" class="btn-primary"><i data-lucide="file-text" style="width:18px;height:18px;"></i> Preventivo gratuito</a>
      <a href="tel:<?= h($settings['site_phone'] ?? '') ?>" class="btn-ghost"><i data-lucide="phone" style="width:18px;height:18px;"></i> Chiama ora</a>
      <a href="https://wa.me/<?= h(preg_replace('/\D/', '', $settings['site_whatsapp'] ?? '393893157932')) ?>?text=<?= rawurlencode('Buongiorno, vorrei un preventivo per il mio locale.') ?>" class="btn-ghost" target="_blank" rel="noopener"><i data-lucide="message-circle" style="width:18px;height:18px;"></i> WhatsApp <?= h($settings['site_phone'] ?? '+39 389 315 7932') ?></a>
    </div>
  </div>

  <div class="hero-scroll-hint">
    <i data-lucide="chevrons-down" style="width:20px;height:20px;"></i>
    Scorri
  </div>
</section>

<!-- CHI VIENE DA TE (foto vera) -->
<section class="who" id="chi-siamo">
  <div class="who-inner">
    <div class="who-photo">
      <picture>
        <source media="(max-width: 900px)" srcset="/img/hero-imbianchino-m.webp">
        <img src="/img/hero-imbianchino.webp" alt="Il nostro imbianchino al lavoro durante un cantiere vero" width="1080" height="1490" loading="lazy">
      </picture>
      <span class="who-badge">📷 Foto vera</span>
    </div>
    <div class="who-body">
      <?= editable('h2', 'who_title', 'who-title') ?>
      <?= editable('p', 'who_text', 'who-text') ?>
      <div class="works-actions">
        <a class="w-btn w-book" href="#preventivo"><i data-lucide="calendar-check"></i>Prenota sopralluogo</a>
        <a class="w-btn w-call" href="tel:<?= h(preg_replace('/[^+\d]/', '', $settings['site_phone'] ?? '')) ?>"><i data-lucide="phone"></i>Chiama</a>
        <a class="w-btn w-wa" href="https://wa.me/<?= h(preg_replace('/\D/', '', $settings['site_whatsapp'] ?? '')) ?>" target="_blank" rel="noopener"><i data-lucide="message-circle"></i>WhatsApp</a>
      </div>
    </div>
  </div>
</section>


<?php if ($promo && $settings['promo_active'] === '1'): ?>
<!-- PROMO INVERNALE -->
<div class="promo-banner">
  <div class="promo-snow" id="snowContainer"></div>
  <span class="promo-badge">❄️ <?= h($promo['title']) ?></span>
  <div class="promo-text">
    <strong>–<?= h($promo['discount_pct']) ?>% su tutti i lavori</strong> &nbsp;·&nbsp;
    <?= h($promo['description']) ?>
  </div>
  <div class="countdown">
    <div class="cd-box"><span class="cd-num" id="cdD">00</span><span class="cd-lbl">giorni</span></div>
    <span class="cd-sep">:</span>
    <div class="cd-box"><span class="cd-num" id="cdH">00</span><span class="cd-lbl">ore</span></div>
    <span class="cd-sep">:</span>
    <div class="cd-box"><span class="cd-num" id="cdM">00</span><span class="cd-lbl">min</span></div>
    <span class="cd-sep">:</span>
    <div class="cd-box"><span class="cd-num" id="cdS">00</span><span class="cd-lbl">sec</span></div>
  </div>
</div>
<?php endif; ?>



<!-- SLIDER LAVORI -->
<?php if ($slides): ?>
<section class="works" id="lavori-slider" data-seconds="<?= max(2, min(30, (int)($settings['slider_seconds'] ?? 4))) ?>" aria-roledescription="carosello" aria-label="I nostri lavori">
  <div class="works-track" id="worksTrack">
    <?php foreach ($slides as $i => $sl):
      $src = str_starts_with($sl['image_path'], '/') ? $sl['image_path'] : '/uploads/'.$sl['image_path'];
      $srcM = str_starts_with($src, '/img/') ? preg_replace('/\.webp$/', '-m.webp', $src) : $src;
      $waText = rawurlencode('Buongiorno, ho visto sul sito "'.$sl['title'].'". Vorrei un preventivo.'); ?>
    <article class="works-slide<?= $i === 0 ? ' is-active' : '' ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> di <?= count($slides) ?>" <?= $i ? 'aria-hidden="true"' : '' ?>>
      <div class="works-media">
        <picture>
          <source media="(max-width: 700px)" srcset="<?= h($srcM) ?>">
          <img src="<?= h($src) ?>" alt="<?= h($sl['title']) ?>" <?= $i ? 'loading="lazy"' : '' ?> width="1600" height="900">
        </picture>
        <span class="works-note">Immagine illustrativa</span>
      </div>
      <div class="works-body">
        <p class="works-count"><?= $i + 1 ?> / <?= count($slides) ?></p>
        <h2 class="works-title"><?= h($sl['title']) ?></h2>
        <p class="works-text"><?= h($sl['subtitle']) ?></p>
        <div class="works-actions">
          <a class="w-btn w-book" href="<?= h($sl['cta_url'] ?: '#preventivo') ?>"><i data-lucide="calendar-check"></i><?= h($sl['cta_text'] ?: 'Prenota sopralluogo') ?></a>
          <a class="w-btn w-call" href="tel:<?= h(preg_replace('/[^+\d]/', '', $settings['site_phone'] ?? '')) ?>"><i data-lucide="phone"></i>Chiama</a>
          <a class="w-btn w-wa" href="https://wa.me/<?= h(preg_replace('/\D/', '', $settings['site_whatsapp'] ?? '')) ?>?text=<?= $waText ?>" target="_blank" rel="noopener"><i data-lucide="message-circle"></i>WhatsApp</a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if (count($slides) > 1): ?>
  <div class="works-nav">
    <button class="works-arrow" id="worksPrev" aria-label="Lavoro precedente"><i data-lucide="chevron-left"></i></button>
    <div class="works-dots" id="worksDots" role="tablist">
      <?php foreach ($slides as $i => $sl): ?><button role="tab" aria-label="Vai alla slide <?= $i + 1 ?>" class="<?= $i === 0 ? 'on' : '' ?>"></button><?php endforeach; ?>
    </div>
    <button class="works-arrow" id="worksNext" aria-label="Lavoro successivo"><i data-lucide="chevron-right"></i></button>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- STATS -->
<div class="stats-bar">
  <div class="stat-item">
    <div class="stat-num">7/7</div>
    <div class="stat-lbl">Anche la domenica</div>
  </div>
  <div class="stat-item">
    <div class="stat-num">3–6</div>
    <div class="stat-lbl">Persone per squadra</div>
  </div>
  <div class="stat-item">
    <div class="stat-num">100%</div>
    <div class="stat-lbl">Partita IVA verificata</div>
  </div>
  <div class="stat-item">
    <div class="stat-num">€0</div>
    <div class="stat-lbl">Anticipo — paghi dopo</div>
  </div>
</div>

<!-- SERVIZI -->
<section class="section" id="servizi" style="background:var(--grey-light);">
  <div class="section-inner">
    <h2 class="section-title">Cosa facciamo</h2>
    <p class="section-sub">Per negozi, uffici, bar, studi professionali e spazi commerciali di ogni dimensione.</p>
    <div class="servizi-grid">
      <?php foreach ($services as $s): ?>
      <div class="serv-card" tabindex="0" role="article">
        <div class="serv-icon"><?= h($s['icon']) ?></div>
        <?= editable('div', 'serv_'.$s['id'].'_title', 'serv-title', h($s['title'])) ?>
        <?= editable('p', 'serv_'.$s['id'].'_desc', 'serv-desc', h($s['description'])) ?>
        <?php if ($s['badge']): ?><span class="serv-badge"><?= h($s['badge']) ?></span><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- VIDEO GALLERY -->
<?php if ($videos || $isEditor): ?>
<section class="section" id="video" style="background:var(--primary);">
  <div class="section-inner">
    <h2 class="section-title" style="color:white;">I nostri lavori <span style="color:var(--accent);">in video</span></h2>
    <p class="section-sub">Guarda le nostre squadre al lavoro — trasformazioni in time-lapse, interventi a negozio chiuso, risultati reali.</p>
    <?php if (!empty($videos)): ?>
    <div class="video-grid">
      <?php foreach ($videos as $v): ?>
      <div class="video-card" onclick="openVideo('<?= h($v['type']) ?>','<?= h($v['source']) ?>')">
        <img src="<?= $v['thumbnail'] ? '/uploads/'.h($v['thumbnail']) : 'https://images.pexels.com/photos/3747132/pexels-photo-3747132.jpeg?auto=compress&cs=tinysrgb&w=600' ?>" alt="<?= h($v['title']) ?>">
        <div class="video-play-btn"><div class="play-circle"><i data-lucide="play" style="width:22px;height:22px;margin-left:3px;"></i></div></div>
        <div class="video-info"><?= h($v['title']) ?> <?= $v['duration'] ? '('.$v['duration'].')' : '' ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="border:2px dashed rgba(255,255,255,0.25);border-radius:12px;padding:3rem 1.5rem;text-align:center;color:rgba(255,255,255,0.75);">
      <p style="font-size:1.1rem;margin-bottom:1rem;">Questa sezione la vedi solo tu finché non carichi almeno un video.</p>
      <a href="/admin/media.php" class="btn-primary">Carica un video</a>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- BEFORE/AFTER GALLERY -->
<?php if ($gallery || $isEditor): ?>
<section class="section" id="lavori" style="background:var(--primary-mid);">
  <div class="section-inner">
    <h2 class="section-title" style="color:white;">Prima e <span style="color:var(--accent);">dopo</span></h2>
    <?php if (!$gallery): ?>
    <div style="border:2px dashed rgba(255,255,255,0.25);border-radius:12px;padding:3rem 1.5rem;text-align:center;color:rgba(255,255,255,0.75);">
      <p style="font-size:1.1rem;margin-bottom:1rem;">Questa sezione la vedi solo tu: i visitatori non la vedono finché non carichi almeno un lavoro.</p>
      <a href="/admin/galleria.php" class="btn-primary">Carica il primo prima / dopo</a>
    </div>
    <?php else: ?>
    <p class="section-sub" style="color:rgba(255,255,255,0.55);">Trascina il cursore per vedere la trasformazione. Usa le frecce per scorrere tra i lavori.</p>
    <div class="ba-track" id="baTrack">
      <?php foreach ($gallery as $i => $item): ?>
      <div class="ba-slide" data-idx="<?= $i ?>">
        <img src="/uploads/gallery/<?= h($item['image_before']) ?>" alt="Prima — <?= h($item['title']) ?>" class="img-before">
        <img src="/uploads/gallery/<?= h($item['image_after']) ?>"  alt="Dopo — <?= h($item['title']) ?>"  class="img-after">
        <div class="ba-info-pill"><?= h($item['title']) ?><?= $item['location'] ? ' — '.h($item['location']) : '' ?><?= !empty($item['is_demo']) ? ' · Immagine dimostrativa' : '' ?></div>
        <div class="ba-label-pill left">Prima</div>
        <div class="ba-label-pill right">Dopo</div>
        <div class="ba-handle">
          <div class="ba-handle-btn">◀▶</div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="ba-nav">
      <button class="ba-btn" id="baPrev" aria-label="Lavoro precedente">&#8592;</button>
      <div class="ba-dots" id="baDots"></div>
      <span style="color:rgba(255,255,255,0.5);font-size:0.85rem;min-width:60px;text-align:center;" id="baCounter">1 / <?= count($gallery) ?></span>
      <button class="ba-btn" id="baNext" aria-label="Lavoro successivo">&#8594;</button>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- GARANZIE & PAGAMENTO -->
<section class="section" style="background:var(--primary);">
  <div class="section-inner">
    <div class="grid-2">
      <div>
        <h2 class="section-title" style="color:white;">Paghi solo dopo<br><em style="color:var(--accent);font-style:normal;">che sei soddisfatto</em></h2>
        <p style="color:rgba(255,255,255,0.6);margin-bottom:2rem;font-size:0.95rem;">Nessun acconto. Lavoriamo, mostriamo il risultato, e paghi solo quando sei contento.</p>
        <div class="garanzie-grid">
          <?php $garanzie = [
            ['🤝','Zero acconti — paghi dopo','Il pagamento avviene solo a lavoro finito e approvato da te.'],
            ['📄','Preventivo scritto e vincolante','Prezzo fisso concordato. Nessun costo extra a sorpresa.'],
            ['🛡️','Garanzia 12 mesi','Se qualcosa non va, torniamo e risolviamo gratis.'],
            ['🔒','Identità verificata','Documento + selfie per ogni imbianchino. Sai chi entra.'],
            ['🧹','Pulizia totale inclusa','Lasciamo il locale pulito come lo abbiamo trovato.'],
          ]; foreach ($garanzie as $g): ?>
          <div class="garanzia-item">
            <div class="garanzia-icon"><?= $g[0] ?></div>
            <div><strong><?= h($g[1]) ?></strong><span><?= h($g[2]) ?></span></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div style="display:flex;flex-direction:column;gap:1.5rem;">
        <div class="pagamento-box">
          <div class="big">€0</div>
          <div class="label">Anticipo richiesto</div>
          <div class="sub">Paghi solo dopo aver visto il risultato</div>
        </div>
        <div class="pay-methods">
          <div class="pay-title">Metodi di pagamento</div>
          <div class="pay-tags">
            <span class="pay-tag">💳 Carta di credito</span>
            <span class="pay-tag">🏦 Bonifico bancario</span>
            <span class="pay-tag">💵 Contanti</span>
            <span class="pay-tag">📱 PayPal / Satispay</span>
          </div>
          <p class="pay-note">Fattura con P.IVA sempre disponibile — detraibile per le imprese</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- SQUADRA -->
<section class="section" id="squadra">
  <div class="section-inner">
    <?= editable('h2', 'team_title', 'section-title') ?>
    <?= editable('p', 'team_sub', 'section-sub') ?>
    <div class="team-proof">
      <div><b>Documento verificato</b>Ogni imbianchino è identificato con documento d'identità.</div>
      <div><b>Riconoscimento facciale</b>Il volto viene confrontato con il documento prima di entrare in squadra.</div>
      <div><b>Partita IVA</b>Tutti lavorano con partita IVA e fattura regolare.</div>
      <div><b>Squadre da 3 a 6</b>Più persone, meno ore: il lavoro finisce prima che riapri.</div>
    </div>
    <?php if ($team): ?>
    <div class="team-grid">
      <?php foreach ($team as $w):
        $parts = preg_split('/\s+/', trim($w['full_name']));
        $shown = $parts[0].(isset($parts[1]) ? ' '.mb_substr($parts[1], 0, 1).'.' : '');
        $ini = mb_strtoupper(mb_substr($parts[0], 0, 1).(isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '')); ?>
      <div class="team-card">
        <div class="team-photo"><?php if ($w['photo']): ?><img src="/uploads/team/<?= h($w['photo']) ?>" alt="<?= h($shown) ?>" loading="lazy"><?php else: ?><?= h($ini) ?><?php endif; ?></div>
        <div class="team-body">
          <div class="team-name"><?= h($shown) ?></div>
          <div class="team-role"><?= h($w['role'] ?: 'Imbianchino') ?></div>
          <div class="team-badges">
            <?php if ($w['verified']): ?><span class="team-badge">✓ Identità verificata</span><?php endif; ?>
            <?php if ($w['vat_number']): ?><span class="team-badge">✓ Partita IVA</span><?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- RECENSIONI -->
<?php if ($reviews): ?>
<section class="section" id="recensioni" style="background:var(--grey-light);">
  <div class="section-inner">
    <h2 class="section-title">Cosa dicono i clienti</h2>
    <p class="section-sub">Recensioni reali da negozi e imprese di Ferrara e provincia.</p>
    <div class="rec-grid">
      <?php foreach ($reviews as $r): ?>
      <div class="rec-card">
        <div class="rec-stars"><?= str_repeat('★', (int)$r['stars']) ?><?= str_repeat('☆', 5-(int)$r['stars']) ?></div>
        <p class="rec-text">"<?= h($r['text_review']) ?>"</p>
        <div class="rec-author">
          <div class="rec-avatar"><?= h($r['avatar_initials']) ?></div>
          <div>
            <div class="rec-name"><?= h($r['author_name']) ?></div>
            <div class="rec-role"><?= h($r['author_role']) ?> — <?= h($r['location']) ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="rec-rating-bar">
      <?php $avg = array_sum(array_column($reviews, 'stars')) / count($reviews); ?>
      <div class="rec-rating-num"><?= number_format($avg, 1, ',', '') ?></div>
      <div>
        <div class="rec-stars-big"><?= str_repeat('★', (int)round($avg)) ?></div>
        <div class="rec-rating-sub">Media di <?= count($reviews) ?> recension<?= count($reviews) === 1 ? 'e' : 'i' ?> dei nostri clienti</div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- B2B -->
<section class="section" id="b2b">
  <div class="section-inner">
    <div class="b2b-layout">
      <div class="b2b-visual-box">
        <div class="b2b-big">B2B</div>
        <p style="color:var(--accent);font-weight:700;font-size:1.1rem;margin-bottom:0.75rem;">Sei un'azienda?</p>
        <p style="color:rgba(255,255,255,0.6);">Gestiamo la verniciatura per catene di negozi, gruppi alberghieri e property manager. Un unico interlocutore, più cantieri in parallelo.</p>
      </div>
      <div>
        <h2 class="section-title">Servizi per aziende</h2>
        <p class="section-sub">Hai più sedi? Gestiamo immobili commerciali? Siamo il tuo partner verniciatura.</p>
        <div class="b2b-features">
          <?php $b2bs = [
            ['🏬','Catene di negozi','Rinnovo uniforme di più punti vendita. Stesso colore, stesso standard ovunque.'],
            ['🏨','Gruppi alberghieri','Camera per camera senza fermare la struttura. Rotazione programmata.'],
            ['🏗️','Property manager','Interveniamo tra un inquilino e l\'altro, in 24 ore, con fattura.'],
            ['📊','Report fotografico','Foto prima/dopo, schede tecniche, fattura per sede. Tutto tracciato.'],
          ]; foreach ($b2bs as $b): ?>
          <div class="b2b-feat">
            <div class="b2b-feat-icon"><?= $b[0] ?></div>
            <div><h4><?= h($b[1]) ?></h4><p><?= h($b[2]) ?></p></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- PAROLE CHIAVE SEO -->
<div style="background:var(--grey-light);padding:2.5rem 4rem;">
  <div class="section-inner">
    <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.1em;color:var(--grey);margin-bottom:1.25rem;">Servizi — parole chiave</div>
    <div class="kw-cloud">
      <?php $kws = [
        ['Verniciatura negozi',true],['Tinteggiatura locali commerciali',true],['Imbianchino Ferrara',true],
        ['Rasatura pareti',false],['Stucco veneziano',false],['Cartongesso e lisciatura',false],
        ['Vernice lavabile',false],['Vernice antimuffa',false],['Pittura a rullo',false],
        ['Trattamento pareti umide',false],['Verniciatura capannoni',false],['Pavimenti epossidici',false],
        ['Pittura bar e ristoranti',false],['Tinteggiatura hotel',false],['Lavori di domenica',false],
        ['Lavori weekend',false],['Squadra imbianchini',false],['Verniciatore Cento',false],
        ['Pitturare negozio veloce',false],['Verniciatura a negozio chiuso',false],
        ['Colori pareti negozio',false],['Consulenza colori gratuita',false],
        ['Finitura opaca satinata',false],['Trattamento antigraffio',false],
        ['Preventivo gratuito',false],['Imbianchino con partita IVA',true],
      ]; foreach ($kws as $kw): ?>
      <span class="kw-tag <?= $kw[1] ? 'main' : '' ?>"><?= h($kw[0]) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- ORARI -->
<section class="section" id="orari">
  <div class="section-inner">
    <?= editable('h2', 'orari_title', 'section-title') ?>
    <?= editable('p', 'orari_sub', 'section-sub') ?>
    <div class="grid-3">
      <?php $orari = [
        ['A negozio chiuso','Dopo la chiusura','Squadra da 3–6 persone. Entriamo quando chiudi, quando riapri abbiamo già finito.', true,'Più scelto'],
        ['Di domenica','Dom','Il giorno di chiusura diventa il giorno dei lavori: lunedì riapri con il locale rinnovato.', false,null],
        ['Orario concordato','Su misura','Hai esigenze particolari? Organizziamo intorno alla tua agenda.', false,null],
      ]; foreach ($orari as $o): ?>
      <div style="border:1.5px solid <?= $o[3] ? 'var(--accent)' : 'var(--grey-light)' ?>;padding:2rem 1.75rem;border-radius:8px;position:relative;background:<?= $o[3] ? '#FEFCE8' : 'white' ?>;">
        <?php if ($o[4]): ?><span style="position:absolute;top:-12px;left:1.5rem;background:var(--accent);color:var(--primary);font-size:0.7rem;font-weight:800;padding:3px 10px;border-radius:4px;text-transform:uppercase;letter-spacing:0.06em;"><?= h($o[4]) ?></span><?php endif; ?>
        <div style="font-weight:700;font-size:1rem;margin-bottom:0.5rem;"><?= h($o[0]) ?></div>
        <div style="font-family:'Barlow Condensed',sans-serif;font-size:2.5rem;font-weight:800;color:var(--primary);line-height:1;margin-bottom:0.5rem;"><?= h($o[1]) ?></div>
        <p style="font-size:0.85rem;color:var(--grey);"><?= h($o[2]) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ZONE -->
<section class="section" style="background:var(--primary-mid);">
  <div class="section-inner">
    <h2 class="section-title" style="color:white;">Ferrara e provincia</h2>
    <p class="section-sub" style="color:rgba(255,255,255,0.55);">Preventivo gratuito senza spostamento minimo richiesto.</p>
    <div class="zone-tags">
      <?php $zone = ['Ferrara'=>true,'Cento'=>false,'Comacchio'=>false,'Argenta'=>false,'Bondeno'=>false,'Codigoro'=>false,'Portomaggiore'=>false,'Poggio Renatico'=>false,'Vigarano Mainarda'=>false,'Migliarino'=>false,'Ro Ferrarese'=>false,'Ostellato'=>false];
      foreach ($zone as $z => $f): ?>
      <span class="zone-tag <?= $f ? 'feat' : '' ?>"><?= h($z) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- PREVENTIVO -->
<section class="section" id="preventivo" style="background:var(--grey-light);">
  <div class="section-inner">
    <div class="prev-layout">
      <div>
        <h2 class="section-title">Preventivo<br>gratuito</h2>
        <p style="color:var(--grey);font-size:0.95rem;margin-bottom:1.5rem;"><?= content('quote_intro') ?></p>
        <ul class="prev-bullets">
          <?php $bullets = ['Risposta entro 2 ore, anche nei weekend','Prezzo fisso concordato prima di iniziare','Nessun costo di sopralluogo','Puoi mandare le foto via WhatsApp','Fattura con P.IVA, detraibile','Garanzia scritta sul lavoro eseguito']; foreach ($bullets as $b): ?>
          <li><?= h($b) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="form-card">
        <div class="form-title">Richiedi ora</div>
        <div class="form-free">✓ Completamente gratuito — nessun impegno</div>
        <form id="quoteForm" onsubmit="submitQuote(event)">
          <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
          <div class="form-row"><label>Email (facoltativa)</label><input type="email" name="email" placeholder="mario@email.it"></div>
          <div class="form-2col">
            <div class="form-row"><label>Nome</label><input type="text" name="name" placeholder="Mario Rossi" required></div>
            <div class="form-row"><label>Telefono / WhatsApp</label><input type="tel" name="phone" placeholder="+39 333 000 0000" required></div>
          </div>
          <div class="form-row"><label>Indirizzo del locale</label><input type="text" name="address" placeholder="Via Roma 10, Ferrara" required></div>
          <div class="form-2col">
            <div class="form-row">
              <label>Tipo di locale</label>
              <select name="locale_type" required>
                <option value="" disabled selected>Scegli...</option>
                <option>Negozio</option><option>Bar / Ristorante</option><option>Ufficio</option>
                <option>Studio professionale</option><option>Magazzino / Capannone</option><option>Altro</option>
              </select>
            </div>
            <div class="form-row">
              <label>Metratura</label>
              <select name="sqm_range">
                <option value="" disabled selected>Scegli...</option>
                <option>Meno di 50 m²</option><option>50 – 100 m²</option>
                <option>100 – 300 m²</option><option>Più di 300 m²</option><option>Non lo so</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <label>Orario preferito</label>
            <select name="schedule_pref" required>
              <option value="" disabled selected>Quando preferisci?</option>
              <option>Dopo la chiusura del negozio</option><option>Domenica</option><option>Weekend completo</option>
              <option>Giorno feriale</option><option>Da concordare</option>
            </select>
          </div>
          <div class="form-row"><label>Note</label><textarea name="notes" placeholder="Descrivi brevemente il lavoro, i colori che hai in mente..."></textarea></div>
          <button type="submit" class="form-submit"><i data-lucide="send" style="width:18px;height:18px;"></i> Invia richiesta preventivo</button>
          <p class="form-note">I tuoi dati sono usati solo per risponderti. Nessuna pubblicità.</p>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer>
  <div class="footer-inner">
    <div class="footer-top">
      <div class="footer-brand">
        <a href="#" class="nav-logo">Vernicia<span>Negozi</span>.it</a>
        <?= editable('p', 'footer_about') ?>
      </div>
      <div class="footer-col">
        <h4>Servizi</h4>
        <ul>
          <li><a href="/imbianchino-ferrara/">Imbianchino a Ferrara</a></li>
          <li><a href="/tinteggiatura-negozi-ferrara/">Tinteggiatura negozi</a></li>
          <li><a href="/rasatura-pareti-ferrara/">Rasatura pareti</a></li>
          <li><a href="/pittura-facciate-ferrara/">Pittura facciate</a></li>
          <li><a href="/imbianchino-domenica-ferrara/">Lavori di domenica</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Zona</h4>
        <ul>
          <li><a href="/imbianchino-ferrara/">Ferrara</a></li>
          <li><a href="/imbianchino-comacchio-porto-garibaldi/">Comacchio e Porto Garibaldi</a></li>
          <li><a href="/imbianchino-codigoro/">Codigoro</a></li>
          <li><a href="/imbianchino-portomaggiore/">Portomaggiore</a></li>
          <li><a href="/imbianchino-fiscaglia/">Migliarino e Fiscaglia</a></li>
          <li><a href="/imbianchino-argenta/">Argenta</a></li>
          <li><a href="/imbianchino-copparo/">Copparo</a></li>
          <li><a href="/imbianchino-cento/">Cento</a></li>
          <li><a href="/imbianchino-bondeno/">Bondeno</a></li>
          <li><a href="/zone-servite/">Tutte le zone</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h4>Contatti</h4>
        <ul>
          <li><a href="tel:<?= h($settings['site_phone'] ?? '') ?>">📞 <?= h($settings['site_phone'] ?? '000 000 0000') ?></a></li>
          <li><a href="https://wa.me/<?= h(preg_replace('/\D/', '', $settings['site_whatsapp'] ?? '')) ?>">💬 WhatsApp Business</a></li>
          <li><a href="mailto:<?= h($settings['site_email'] ?? '') ?>">✉ <?= h($settings['site_email'] ?? '') ?></a></li>
          <li>📍 Ferrara e provincia</li>
          <li><a href="/admin/login.php">🔐 Area riservata</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>© <?= date('Y') ?> VerniciaNegozi.it — Tutti i diritti riservati</p>
      <p><a href="#">Privacy Policy</a> · <a href="#">Cookie</a> · <a href="#">P.IVA da definire</a></p>
    </div>
  </div>
</footer>

<!-- WA FLOAT -->
<a href="https://wa.me/<?= h(preg_replace('/\D/', '', $settings['site_whatsapp'] ?? '393893157932')) ?>" class="wa-float" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
</a>

<!-- VIDEO MODAL -->
<div class="video-modal" id="videoModal">
  <div class="video-modal-inner">
    <button class="video-modal-close" onclick="closeVideo()"><i data-lucide="x" style="width:20px;height:20px;"></i> Chiudi</button>
    <div id="videoModalContent"></div>
  </div>
</div>

<!-- TOAST -->
<div class="toast" id="toast"></div>

<?php if ($isEditor): ?>
<!-- PANNELLO COLORI SITO -->
<div id="colorPanel" style="
  position:fixed;right:1.5rem;top:50%;transform:translateY(-50%);z-index:400;
  background:rgba(13,27,42,0.97);border:1px solid rgba(255,255,255,0.15);
  backdrop-filter:blur(10px);border-radius:12px;padding:1rem;
  display:none;flex-direction:column;gap:0.75rem;min-width:200px;
  box-shadow:0 8px 32px rgba(0,0,0,0.4);
">
  <div style="font-size:0.7rem;font-weight:700;color:var(--accent);text-transform:uppercase;letter-spacing:0.08em;border-bottom:1px solid rgba(255,255,255,0.1);padding-bottom:0.5rem;">🎨 Colori sito</div>
  <?php $colorFields = [
    ['accent_color',  'Colore principale', $accentColor],
    ['accent_color2', 'Badge / accento 2', $accentColor2],
    ['primary_color', 'Sfondo scuro',      $primaryColor],
    ['nav_hover_color','Nav hover',         $navHoverColor],
  ]; foreach ($colorFields as [$key, $label, $val]): ?>
  <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;">
    <span style="font-size:0.78rem;color:rgba(255,255,255,0.7);"><?= h($label) ?></span>
    <input type="color" value="<?= h($val) ?>"
      style="width:38px;height:28px;border:none;border-radius:5px;cursor:pointer;padding:2px;background:rgba(255,255,255,0.1);"
      onchange="applySiteColor('<?= h($key) ?>',this.value)">
  </div>
  <?php endforeach; ?>
  <button onclick="saveSiteColors()" style="margin-top:0.25rem;background:var(--accent);color:var(--primary);border:none;padding:0.5rem;border-radius:6px;font-weight:700;font-size:0.78rem;cursor:pointer;width:100%;">💾 Salva colori</button>
</div>

<!-- WYSIWYG TOOLBAR -->
<div class="wysiwyg-toolbar" id="wysiwygToolbar">
  <button class="wt-btn" onclick="fmt('bold')" title="Grassetto"><b>B</b></button>
  <button class="wt-btn" onclick="fmt('italic')" title="Corsivo"><i>I</i></button>
  <button class="wt-btn" onclick="fmt('underline')" title="Sottolineato"><u>U</u></button>
  <div class="wt-sep"></div>
  <button class="wt-btn" onclick="fmt('justifyLeft')" title="Sinistra"><i data-lucide="align-left" style="width:16px;height:16px;"></i></button>
  <button class="wt-btn" onclick="fmt('justifyCenter')" title="Centro"><i data-lucide="align-center" style="width:16px;height:16px;"></i></button>
  <button class="wt-btn" onclick="fmt('justifyRight')" title="Destra"><i data-lucide="align-right" style="width:16px;height:16px;"></i></button>
  <div class="wt-sep"></div>
  <button class="wt-btn" onclick="changeFontSize(-1)" title="Riduci">A−</button>
  <button class="wt-btn" onclick="changeFontSize(1)" title="Aumenta">A+</button>
  <div class="wt-sep"></div>
  <div class="wt-color" title="Colore testo">
    <input type="color" id="textColorPicker" value="#ffffff" onchange="fmt('foreColor',this.value)" title="Colore testo">
  </div>
  <div class="wt-color" title="Sfondo testo">
    <input type="color" id="bgColorPicker" value="#F5C518" onchange="fmt('hiliteColor',this.value)" title="Sfondo">
  </div>
  <div class="wt-sep"></div>
  <button class="wt-save-btn" onclick="saveAllEdits()">💾 Salva</button>
</div>
<?php endif; ?>

<script>
// ===== LUCIDE ICONS =====
lucide.createIcons();

// ===== NAV SCROLL =====
window.addEventListener('scroll',()=>{
  document.getElementById('mainNav').classList.toggle('scrolled',window.scrollY>60);
});

// ===== MOBILE DRAWER =====
let drawerOpen = false;
function toggleDrawer(){
  drawerOpen = !drawerOpen;
  const burger = document.getElementById('navBurger');
  const drawer = document.getElementById('navDrawer');
  burger.classList.toggle('open', drawerOpen);
  drawer.classList.toggle('open', drawerOpen);
  drawer.setAttribute('aria-hidden', !drawerOpen);
  burger.setAttribute('aria-expanded', drawerOpen);
  document.body.style.overflow = drawerOpen ? 'hidden' : '';
}
function closeDrawer(){
  if(!drawerOpen) return;
  drawerOpen = false;
  document.getElementById('navBurger').classList.remove('open');
  document.getElementById('navDrawer').classList.remove('open');
  document.getElementById('navDrawer').setAttribute('aria-hidden','true');
  document.getElementById('navBurger').setAttribute('aria-expanded','false');
  document.body.style.overflow = '';
}
// Chiudi drawer su ESC
document.addEventListener('keydown',e=>{ if(e.key==='Escape') closeDrawer(); });
// Active link nel drawer
function updateActiveLinks(){
  const sections = ['servizi','video','lavori','recensioni','b2b','preventivo'];
  const scrollY = window.scrollY + 120;
  sections.forEach(id=>{
    const el = document.getElementById(id);
    const link = document.querySelector(`.drawer-links a[href="#${id}"]`);
    if(!el||!link) return;
    const inView = scrollY >= el.offsetTop && scrollY < el.offsetTop + el.offsetHeight;
    link.classList.toggle('active-link', inView);
  });
}
window.addEventListener('scroll', updateActiveLinks, {passive:true});

// ===== SNOW =====
(function(){
  const c=document.getElementById('snowContainer');
  if(!c)return;
  for(let i=0;i<20;i++){
    const s=document.createElement('span');s.className='snowflake';
    s.textContent=['❄','❅','❆','✻'][i%4];
    s.style.cssText=`left:${Math.random()*100}%;animation-duration:${1.5+Math.random()*2.5}s;animation-delay:${Math.random()*3}s;font-size:${0.6+Math.random()*0.8}rem;`;
    c.appendChild(s);
  }
})();

// ===== COUNTDOWN =====
(function(){
  function update(){
    const now=new Date();
    const end=new Date('<?= isset($promo) && $promo ? date('Y-m-d', strtotime($promo['ends_at'])).'T23:59:59' : '2026-12-31T23:59:59' ?>');
    const diff=Math.max(0,end-now);
    const pad=n=>String(Math.floor(n)).padStart(2,'0');
    const el=id=>{const e=document.getElementById(id);if(e)e.textContent=id;};
    ['cdD','cdH','cdM','cdS'].forEach(id=>document.getElementById(id)&&null);
    const d=Math.floor(diff/86400000),h=Math.floor(diff%86400000/3600000),m=Math.floor(diff%3600000/60000),s=Math.floor(diff%60000/1000);
    if(document.getElementById('cdD'))document.getElementById('cdD').textContent=pad(d);
    if(document.getElementById('cdH'))document.getElementById('cdH').textContent=pad(h);
    if(document.getElementById('cdM'))document.getElementById('cdM').textContent=pad(m);
    if(document.getElementById('cdS'))document.getElementById('cdS').textContent=pad(s);
  }
  update();setInterval(update,1000);
})();

// ===== HERO SWITCH =====
function switchHero(type,on){
  const video=document.getElementById('heroBgVideo');
  const slide=document.getElementById('heroBgSlide');
  const svCheck=document.getElementById('switchVideo');
  const ssCheck=document.getElementById('switchSlide');
  if(type==='video'){
    if(video)video.style.display=on?'':'none';
    if(slide)slide.style.display=on?'none':'';
    if(ssCheck)ssCheck.checked=!on;
    fetch('/api/settings.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({key:'hero_mode',value:on?'video':'slideshow'})});
  } else {
    if(slide)slide.style.display=on?'':'none';
    if(video)video.style.display=on?'none':'';
    if(svCheck)svCheck.checked=!on;
    fetch('/api/settings.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({key:'hero_mode',value:on?'slideshow':'video'})});
  }
  if(on&&type==='slideshow')initSlideshow();
}

// ===== SLIDESHOW =====
(function initSlideshow(){
  const frames=document.querySelectorAll('.slide-frame');
  if(frames.length<2)return;
  let cur=0;
  setInterval(()=>{
    frames[cur].classList.remove('active');
    cur=(cur+1)%frames.length;
    frames[cur].classList.add('active');
  },5000);
})();

// ===== SLIDER LAVORI =====
(function(){
  const slides=[...document.querySelectorAll('.works-slide')];
  if(slides.length<2)return;
  const dots=[...document.querySelectorAll('#worksDots button')];
  const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
  let cur=0,timer=null;
  function go(n){
    cur=(n+slides.length)%slides.length;
    slides.forEach((s,i)=>{s.classList.toggle('is-active',i===cur);s.setAttribute('aria-hidden',i===cur?'false':'true');
      s.querySelectorAll('a,button').forEach(el=>el.tabIndex=i===cur?0:-1);});
    dots.forEach((d,i)=>d.classList.toggle('on',i===cur));
  }
  const secs=parseInt(document.getElementById('lavori-slider').dataset.seconds,10)||4;
  function play(){if(reduce)return;stop();timer=setInterval(()=>go(cur+1),secs*1000);}
  function stop(){clearInterval(timer);}
  document.getElementById('worksPrev').onclick=()=>{go(cur-1);play();};
  document.getElementById('worksNext').onclick=()=>{go(cur+1);play();};
  dots.forEach((d,i)=>d.onclick=()=>{go(i);play();});
  const track=document.getElementById('worksTrack');
  let x0=null,y0=null;
  track.addEventListener('touchstart',e=>{x0=e.touches[0].clientX;y0=e.touches[0].clientY;stop();},{passive:true});
  track.addEventListener('touchend',e=>{if(x0===null)return;const dx=e.changedTouches[0].clientX-x0,dy=e.changedTouches[0].clientY-y0;
    if(Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy))go(cur+(dx<0?1:-1));x0=null;play();});
  track.addEventListener('focusin',stop);track.addEventListener('focusout',play);
  document.addEventListener('keydown',e=>{if(!track.matches(':hover'))return;if(e.key==='ArrowRight')go(cur+1);if(e.key==='ArrowLeft')go(cur-1);});
  go(0);play();
})();

// ===== BEFORE/AFTER =====
(function(){
  const TOTAL=document.querySelectorAll('.ba-slide').length;
  let current=0;
  const track=document.getElementById('baTrack');
  const dots=document.getElementById('baDots');
  const counter=document.getElementById('baCounter');
  if(!track)return;

  for(let i=0;i<TOTAL;i++){
    const d=document.createElement('button');
    d.className='ba-dot'+(i===0?' active':'');
    d.onclick=()=>{goTo(i);resetAuto();};
    dots.appendChild(d);
  }

  function goTo(idx){
    current=(idx+TOTAL)%TOTAL;
    track.style.transform=`translateX(-${current*100}%)`;
    track.style.transition='transform 0.4s cubic-bezier(.4,0,.2,1)';
    document.querySelectorAll('.ba-dot').forEach((d,i)=>d.classList.toggle('active',i===current));
    if(counter)counter.textContent=`${current+1} / ${TOTAL}`;
  }

  document.getElementById('baPrev').onclick=()=>{goTo(current-1);resetAuto();};
  document.getElementById('baNext').onclick=()=>{goTo(current+1);resetAuto();};
  document.addEventListener('keydown',e=>{
    if(e.key==='ArrowLeft')goTo(current-1);
    if(e.key==='ArrowRight')goTo(current+1);
  });

  let auto=setInterval(()=>goTo(current+1),6000);
  function resetAuto(){clearInterval(auto);auto=setInterval(()=>goTo(current+1),6000);}

  function setHandle(slide,pct){
    pct=Math.max(1,Math.min(99,pct));
    slide.querySelector('.img-after').style.clipPath=`inset(0 ${100-pct}% 0 0)`;
    slide.querySelector('.ba-handle').style.left=pct+'%';
  }

  document.querySelectorAll('.ba-slide').forEach(slide=>{
    setHandle(slide,50);
    const handle=slide.querySelector('.ba-handle');
    let drag=false;
    const getX=e=>e.touches?e.touches[0].clientX:e.clientX;
    const onMove=e=>{
      if(!drag)return;e.preventDefault();
      const r=slide.getBoundingClientRect();
      setHandle(slide,((getX(e)-r.left)/r.width)*100);
    };
    handle.addEventListener('mousedown',e=>{drag=true;e.preventDefault();resetAuto();});
    slide.addEventListener('mousemove',onMove);
    document.addEventListener('mouseup',()=>{drag=false;});
    handle.addEventListener('touchstart',e=>{drag=true;e.preventDefault();resetAuto();},{passive:false});
    slide.addEventListener('touchmove',onMove,{passive:false});
    document.addEventListener('touchend',()=>{drag=false;});
    slide.addEventListener('click',e=>{
      if(handle.contains(e.target))return;
      const r=slide.getBoundingClientRect();
      setHandle(slide,((e.clientX-r.left)/r.width)*100);
    });
  });

  let tx=0;
  track.addEventListener('touchstart',e=>{tx=e.touches[0].clientX;},{passive:true});
  track.addEventListener('touchend',e=>{
    const dx=e.changedTouches[0].clientX-tx;
    if(Math.abs(dx)>50){goTo(dx<0?current+1:current-1);resetAuto();}
  });
})();

// ===== VIDEO MODAL =====
function openVideo(type,src){
  const modal=document.getElementById('videoModal');
  const content=document.getElementById('videoModalContent');
  modal.classList.add('open');
  if(type==='upload'){
    content.innerHTML=`<video controls autoplay style="width:100%;border-radius:8px;"><source src="/uploads/videos/${src}" type="video/mp4"></video>`;
  } else if(type==='youtube'){
    content.innerHTML=`<iframe src="https://www.youtube.com/embed/${src}?autoplay=1" frameborder="0" allow="autoplay;fullscreen" style="width:100%;aspect-ratio:16/9;border-radius:8px;"></iframe>`;
  } else if(type==='vimeo'){
    content.innerHTML=`<iframe src="https://player.vimeo.com/video/${src}?autoplay=1" frameborder="0" allow="autoplay;fullscreen" style="width:100%;aspect-ratio:16/9;border-radius:8px;"></iframe>`;
  }
  lucide.createIcons();
}
function closeVideo(){
  document.getElementById('videoModal').classList.remove('open');
  document.getElementById('videoModalContent').innerHTML='';
}
document.getElementById('videoModal').addEventListener('click',e=>{
  if(e.target===e.currentTarget)closeVideo();
});

// ===== FORM PREVENTIVO =====
function submitQuote(e){
  e.preventDefault();
  const form=e.target;
  const data=Object.fromEntries(new FormData(form));
  fetch('/api/quote.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify(data)
  })
  .then(r=>r.json())
  .then(res=>{
    if(res.success){
      showToast('✓ Richiesta inviata! Ti rispondiamo entro 2 ore.');
      form.reset();
    } else {
      showToast('⚠ Errore: '+res.error);
    }
  })
  .catch(()=>showToast('⚠ Connessione assente. Riprova o scrivici su WhatsApp.'));
}

function showToast(msg){
  const t=document.getElementById('toast');
  t.textContent=msg;t.classList.add('show');
  setTimeout(()=>t.classList.remove('show'),4500);
}

// ===== WYSIWYG EDITOR =====
<?php if ($isEditor): ?>
let editMode=false;
const editables=document.querySelectorAll('.wysiwyg-editable');
const toolbar=document.getElementById('wysiwygToolbar');
const editBar=document.getElementById('editBar');

function toggleEditMode(on){
  editMode=on;
  if(editBar)editBar.style.display=on?'flex':'none';
  editables.forEach(el=>{
    el.contentEditable=on?'true':'false';
    el.style.cursor=on?'text':'';
  });
  if(!on&&toolbar)toolbar.classList.remove('visible');
  // pannello colori
  const cp=document.getElementById('colorPanel');
  if(cp)cp.style.display=on?'flex':'none';
}

// ===== COLORI SITO (live preview + salva) =====
const pendingColors={};
function applySiteColor(key,val){
  pendingColors[key]=val;
  // Aggiorna CSS live
  const map={
    'accent_color':'--accent',
    'accent_color2':'--accent2',
    'primary_color':'--primary',
    'nav_hover_color':'--nav-hover',
  };
  if(map[key]) document.documentElement.style.setProperty(map[key],val);
}
function saveSiteColors(){
  const promises=Object.entries(pendingColors).map(([k,v])=>
    fetch('/api/settings.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({key:k,value:v})})
  );
  Promise.all(promises).then(()=>showToast('✓ Colori salvati!')).catch(()=>showToast('⚠ Errore salvataggio'));
}

editables.forEach(el=>{
  el.addEventListener('focus',()=>{
    if(editMode&&toolbar)toolbar.classList.add('visible');
  });
  el.addEventListener('blur',()=>{
    setTimeout(()=>{
      if(!document.activeElement.closest('#wysiwygToolbar')){
        if(toolbar)toolbar.classList.remove('visible');
      }
    },150);
  });
});

function fmt(cmd,val=null){
  document.execCommand(cmd,false,val);
}
function changeFontSize(dir){
  const sel=window.getSelection();
  if(!sel.rangeCount)return;
  const range=sel.getRangeAt(0);
  const span=document.createElement('span');
  const curSize=parseFloat(window.getComputedStyle(range.startContainer.parentElement).fontSize)||16;
  span.style.fontSize=(curSize+(dir*2))+'px';
  range.surroundContents(span);
}
if(new URLSearchParams(location.search).has('edit'))document.addEventListener('DOMContentLoaded',()=>toggleEditMode(true));
function saveAllEdits(){
  const sections={};
  editables.forEach(el=>{
    const key=el.dataset.section;
    if(key)sections[key]=el.innerHTML;
  });
  fetch('/api/content.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify({sections})
  })
  .then(r=>r.json())
  .then(res=>{
    showToast(res.success?'✓ Contenuti salvati!':'⚠ Errore nel salvataggio');
  })
  .catch(()=>showToast('⚠ Errore di connessione'));
}
<?php endif; ?>
</script>
</body>
</html>
