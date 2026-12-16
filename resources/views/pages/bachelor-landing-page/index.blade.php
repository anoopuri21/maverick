<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>
document.documentElement.classList.add('js');
if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  document.documentElement.classList.add('js-motion');
}
</script>
@php
    // Keep the first-paint image resilient if view data is stale or partially deployed.
    $heroBackgroundImage = $heroBackgroundImage
        ?? media_url(data_get($pageContent, 'media.hero_background'))
        ?? 'https://plus.unsplash.com/premium_photo-1682075199514-0cf57960bfa5?q=80&w=1600&auto=format&fit=crop';
    $defaultMetaTitle = 'Bachelor’s Degrees in UAE & GCC | Maverick Business Academy';
    $defaultMetaDescription = 'Compare UAE and GCC bachelor’s routes: Rushford’s online BBA, GAU’s North Cyprus BSc options, entry guidance, documents and fee details.';
    $metaTitle = filled($seo->meta_title) ? $seo->meta_title : $defaultMetaTitle;
    $metaDescription = filled($seo->meta_description) ? $seo->meta_description : $defaultMetaDescription;
    $socialTitle = filled($seo->og_title) ? $seo->og_title : $metaTitle;
    $socialDescription = filled($seo->og_description) ? $seo->og_description : $metaDescription;
    $twitterTitle = filled($seo->twitter_title) ? $seo->twitter_title : $metaTitle;
    $twitterDescription = filled($seo->twitter_description) ? $seo->twitter_description : $metaDescription;
    $defaultSocialImage = 'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1200&q=80&auto=format&fit=crop';
@endphp
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<meta name="robots" content="{{ $seo->robots ?: 'index, follow' }}">
<link rel="canonical" href="{{ route('bachelor-landing-page') }}">
<meta property="og:url" content="{{ route('bachelor-landing-page') }}">
<meta property="og:image" content="{{ $seo->og_image_url ?: $defaultSocialImage }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Maverick Business Academy">
<meta property="og:title" content="{{ $socialTitle }}">
<meta property="og:description" content="{{ $socialDescription }}">
<meta name="twitter:card" content="{{ $seo->twitter_card ?: 'summary_large_image' }}">
<meta name="twitter:title" content="{{ $twitterTitle }}">
<meta name="twitter:description" content="{{ $twitterDescription }}">
<meta name="twitter:image" content="{{ $seo->twitter_image_url ?: ($seo->og_image_url ?: $defaultSocialImage) }}">
<link rel="preload" as="image" href="{{ $heroBackgroundImage }}" fetchpriority="high">
<script type="application/ld+json">{!! json_encode([
  '@context' => 'https://schema.org',
  '@type' => 'WebPage',
  'name' => $metaTitle,
  'description' => $metaDescription,
  'url' => route('bachelor-landing-page'),
  'inLanguage' => 'en',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode([
  '@context' => 'https://schema.org',
  '@type' => 'BreadcrumbList',
  'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Bachelor’s Degrees UAE & GCC', 'item' => route('bachelor-landing-page')],
  ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-motion.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-hero-form.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-sections.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-shared.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/voices-testimonials.css') }}">
<script src="{{ cached_asset('assets/js/bachelor-landing-motion.js') }}" defer></script>
<script src="{{ cached_asset('assets/js/voices-testimonials.js') }}" defer></script>

<style>
:root {
  --color-black: #000000;
  --color-near-black: #0a0a0a;
  --color-dark-charcoal: #111111;
  --color-muted-grey: #2a2a2a;
  --color-light-grey: #a0a0a0;
  --color-mba-blue: #0f2983;
  --color-mba-dark-blue: #071444;
  --color-mba-red: #b20202;
  --color-warm-white: #f5f0eb;
  --color-white: #ffffff;
  --color-accent: #ebebf3;
  --color-accent-light: #beafff;

  --font-display: "PP Neue Montreal", "Helvetica Neue", Arial, sans-serif;
  --font-body: "Poppins", sans-serif;

  --fs-hero: clamp(42px, 8vw, 120px);
  --fs-hero-sub: clamp(32px, 5vw, 72px);
  --fs-section-title: clamp(32px, 4.2vw, 56px);
  --fs-card-title: clamp(20px, 2.5vw, 32px);
  --fs-body: clamp(15px, 1.2vw, 18px);
  --fs-caption: 13px;

  --fw-light: 300; --fw-regular: 400; --fw-medium: 500; --fw-semibold: 600; --fw-bold: 700;

  --section-padding: clamp(40px, 4.5vw, 64px);
  --container-padding: clamp(24px, 5vw, 80px);
  --grid-gap: 32px; --grid-gap-tight: 24px; --grid-gap-loose: 48px;

  --max-width: 1400px;
  --navbar-height: 80px;

  --transition-fast: 0.3s ease;
  --transition-normal: 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  --transition-slow: 1s cubic-bezier(0.25, 0.46, 0.45, 0.94);

  --z-base: 1; --z-content: 10; --z-overlay: 100; --z-navbar: 1000; --z-preloader: 9999; --z-cursor: 99999;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body { background: var(--color-warm-white); color: var(--color-dark-charcoal); font-family: var(--font-body); font-size: var(--fs-body); line-height: 1.65; overflow-x: hidden; cursor: none; }
img, svg, video { display: block; max-width: 100%; }
a { color: inherit; text-decoration: none; }
ul { list-style: none; }
button { font-family: inherit; cursor: none; border: none; background: none; color: inherit; }
h1,h2,h3,h4 { font-family: var(--font-display); font-weight: var(--fw-semibold); line-height: 1.15; letter-spacing: -0.02em; }
.container { max-width: var(--max-width); margin: 0 auto; padding-inline: var(--container-padding); position:relative; z-index:2; }
section { position: relative; padding-block: var(--section-padding); overflow: hidden; }
@media (hover:none){ body, button, a { cursor: auto; } }
.icon { width: 22px; height: 22px; stroke: currentColor; fill: none; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; flex-shrink:0; }

/* ============ THEME CONTEXTS ============ */
.theme-light {
  --bg: var(--color-warm-white); --surface: var(--color-white); --surface-2: rgba(10,10,10,0.03);
  --text-h: var(--color-near-black); --text-body: rgba(10,10,10,0.64); --text-strong: var(--color-dark-charcoal);
  --border: rgba(10,10,10,0.1); --accent: var(--color-mba-blue); --accent-2: var(--color-mba-red);
  --chip-bg: rgba(15,41,131,0.07); --icon-bg: rgba(15,41,131,0.08);
  background: var(--bg); color: var(--text-body);
}
.theme-dark {
  --bg: var(--color-mba-dark-blue); --surface: rgba(255,255,255,0.05); --surface-2: rgba(255,255,255,0.03);
  --text-h: var(--color-white); --text-body: rgba(245,240,235,0.68); --text-strong: var(--color-warm-white);
  --border: rgba(255,255,255,0.14); --accent: var(--color-accent-light); --accent-2: var(--color-mba-red);
  --chip-bg: rgba(255,255,255,0.07); --icon-bg: rgba(255,255,255,0.09);
  background: var(--bg); color: var(--text-body);
}

.eyebrow { display: inline-flex; align-items: center; gap: 10px; font-size: var(--fs-caption); text-transform: uppercase; letter-spacing: 0.16em; color: var(--accent); font-weight: var(--fw-semibold); margin-bottom: 18px; }
.eyebrow::before { content:""; width: 26px; height: 2px; background: var(--accent-2); border-radius:2px; }
.section-title { font-size: var(--fs-section-title); color: var(--text-h); max-width: 900px; }
.section-lede { font-size: var(--fs-body); color: var(--text-body); max-width: 640px; margin-top: 20px; }
.hairline { height: 1px; width: 100%; background: var(--border); }

/* ============ BACKGROUND DECORATIVE SHAPES (per-section, non-repetitive) ============ */
.bg-decor { position:absolute; inset:0; z-index:0; pointer-events:none; overflow:hidden; }
.blob { position:absolute; border-radius:50%; filter: blur(70px); opacity:0.35; }
.dot-grid { position:absolute; background-image: radial-gradient(circle, currentColor 1px, transparent 1px); background-size: 22px 22px; opacity:0.15; }
.diag-lines { position:absolute; background-image: repeating-linear-gradient(45deg, currentColor 0, currentColor 1px, transparent 1px, transparent 18px); opacity:0.06; }
.ring-decor { position:absolute; border-radius:50%; border:1px solid currentColor; opacity:0.12; }

/* ============ CURSOR ============ */
.cursor { position: fixed; top:0; left:0; width: 9px; height: 9px; border-radius: 50%; background: var(--color-white); pointer-events: none; z-index: var(--z-cursor); transform: translate(-50%,-50%); mix-blend-mode: difference; opacity: 0; transition: opacity .25s ease; }
.cursor.ring { width: 36px; height: 36px; border-radius: 50%; background:transparent; border: 1px solid var(--color-white); transition: width .3s ease, height .3s ease, opacity .3s ease; }
.cursor.active { opacity: 1; }
.cursor.ring.grow { width: 68px; height: 68px; }
@media (hover:none){ .cursor { display:none; } }

/* ============ PRELOADER ============ */
.preloader { position: fixed; inset: 0; background: var(--color-mba-dark-blue); z-index: var(--z-preloader); display: flex; align-items:center; justify-content:center; flex-direction: column; gap: 18px; transition: transform .35s cubic-bezier(.76,0,.24,1), opacity .2s ease, visibility 0s linear .35s; }
.preloader.hidden { transform: translateY(-100%); opacity: 0; visibility:hidden; pointer-events:none; }
.preloader__word { font-family: var(--font-display); font-size: clamp(22px,4vw,40px); color: var(--color-white); overflow: hidden; font-weight:600; }
.preloader__word span { display: inline-block; transform: translateY(110%); animation: rise .8s cubic-bezier(.25,.46,.45,.94) forwards; }
.preloader__word span:nth-child(2){ animation-delay: .08s; color: var(--color-accent-light); }
.preloader__word span:nth-child(3){ animation-delay: .16s; }
@keyframes rise { to { transform: translateY(0); } }
.preloader__bar { width: 200px; height: 2px; background: rgba(255,255,255,0.15); overflow: hidden; border-radius:2px; }
.preloader__bar i { display:block; height: 100%; width: 0%; background: var(--color-mba-red); animation: load 1.6s ease forwards; }
@keyframes load { to { width: 100%; } }

.progress-bar { position: fixed; top: 0; left: 0; height: 3px; width: 100%; transform: scaleX(0); transform-origin: left center; background: linear-gradient(90deg, var(--color-mba-red), var(--color-accent-light)); z-index: 1001; will-change: transform; }

.topbar { background: var(--color-mba-dark-blue); color: var(--color-accent); font-size: var(--fs-caption); overflow: hidden; white-space: nowrap; position: relative; z-index: var(--z-navbar); }
.topbar__track { display: inline-flex; gap: 60px; padding: 9px 0; animation: marquee 22s linear infinite; }
.topbar__track span { display:inline-flex; align-items:center; gap: 10px; }
.topbar__track span::after { content:"•"; color: var(--color-mba-red); margin-left: 60px; }
@keyframes marquee { from { transform: translateX(0); } to { transform: translateX(-50%); } }

.navbar { position: sticky; top: 0; z-index: var(--z-navbar); height: var(--navbar-height); display: flex; align-items: center; background: rgba(245,240,235,0.7); border-bottom: 1px solid transparent; transition: all var(--transition-fast); backdrop-filter: blur(0px); }
.navbar.scrolled { background: rgba(245,240,235,0.92); backdrop-filter: blur(14px); border-bottom-color: rgba(10,10,10,0.08); }
.navbar .container { display:flex; align-items:center; justify-content: space-between; width:100%; }
.navbar__logo-img.regular-logo {
    height: 56px;
    object-fit: contain;
}
.logo { font-family: var(--font-display); font-weight: 700; font-size: 20px; color: var(--color-near-black); }
.logo span { color: var(--color-mba-red); }
.nav-links { display:flex; align-items:center; gap: clamp(12px, 1.25vw, 18px); flex-shrink: 0; }
.nav-links a { font-size: 13px; font-weight: var(--fw-medium); color: var(--color-dark-charcoal); position:relative; white-space:nowrap; }
.nav-links a::after { content:""; position:absolute; left:0; bottom:-6px; width:0; height:2px; background: var(--color-mba-red); transition: width var(--transition-fast); }
.nav-links a:hover::after { width:100%; }
.btn { display: inline-flex; align-items:center; justify-content:center; gap: 8px; padding: 13px 26px; font-size: 14px; font-weight: var(--fw-semibold); border-radius: 100px; transition: all var(--transition-fast); white-space: nowrap; }
.btn-primary { background: linear-gradient(135deg, var(--color-mba-blue), var(--color-mba-dark-blue)); color: var(--color-white); }
.btn-primary:hover { box-shadow: 0 10px 30px rgba(15,41,131,0.35); transform: translateY(-2px); }
.btn-outline { border: 1.5px solid var(--border); color: var(--text-strong); }
.theme-light .btn-outline:hover { border-color: var(--color-mba-blue); color: var(--color-mba-blue); }
.theme-dark .btn-outline:hover { border-color: var(--color-accent-light); color: var(--color-accent-light); }
.nav-cta { display:none; padding: 10px 17px; font-size: 12px; }
@media (min-width: 1200px){ .nav-cta { display:inline-flex; } }
.burger { display:flex; flex-direction:column; gap:5px; width:24px; }
.burger span { height:2px; background: var(--color-near-black); display:block; border-radius:2px; }
@media (min-width:1200px){ .burger{ display:none; } }
@media (max-width:1199px){ .nav-links{ display:none; } }

/* Motion is opt-in so content remains readable without JavaScript or IntersectionObserver. */
.reveal { opacity:1; transform:none; transition:opacity .9s cubic-bezier(.25,.46,.45,.94), transform .9s cubic-bezier(.25,.46,.45,.94); }
.js-motion .reveal { opacity:0; transform:translateY(40px); }
.js-motion .reveal.is-visible { opacity:1; transform:translateY(0); }
.reveal--scale { transform:none; }
.js-motion .reveal--scale { transform:scale(.94); }
.js-motion .reveal--scale.is-visible { transform:scale(1); }
.mask { overflow:hidden; display:block; }
.mask__inner { display:block; transform:none; transition:transform 1s cubic-bezier(.19,1,.22,1); }
.js-motion .mask__inner { transform:translateY(105%); }
.js-motion .mask.is-visible .mask__inner { transform:translateY(0); }

/* ============ HERO ============ */
.hero { min-height: 100vh; display:flex; flex-direction: column; justify-content:center;}
.hero-bg { position:absolute; inset:0; z-index:0; }
.hero-bg img { width:100%; height:100%; object-fit:cover; }
.hero-bg::after { content:""; position:absolute; inset:0; background: linear-gradient(180deg, rgba(7,20,68,0.68), rgba(7,20,68,0.94) 40%, var(--color-mba-dark-blue) 85%), radial-gradient(circle at 15% 20%, rgba(15,41,131,0.4), transparent 35%); }
.hero__grid { position:relative; z-index:2; display:grid; grid-template-columns: 1.05fr 0.95fr; gap: var(--grid-gap-loose); align-items: center; }
@media (max-width: 1000px){ .hero__grid{ grid-template-columns: 1fr; } }

.hero h1 { font-size: clamp(24px, 2.8vw, 42px); font-weight: 700; color: #fff; line-height: 1.32; max-width: 740px; opacity:0; animation: fadeUp 1s ease .3s forwards; }
.hero h1 em { font-style: normal; color: var(--color-accent-light); }
.hero__sub { margin-top: 22px; max-width: 560px; color: rgba(255,255,255,0.7); opacity:0; animation: fadeUp 1s ease 1.1s forwards; }
@keyframes fadeUp { from{ opacity:0; transform: translateY(18px);} to{ opacity:1; transform: translateY(0);} }
.hero__points { margin-top: 30px; display:grid; grid-template-columns: 1fr 1fr; gap: 14px; max-width: 560px; }
.hero__points li { display:flex; gap: 10px; align-items:flex-start; font-size: 14px; color: #fff; }
.hero__actions { margin-top: 34px; display:flex; gap: 18px; flex-wrap:wrap; opacity:0; animation: fadeUp .9s ease 1.7s forwards; }

.orbit-wrap { position:relative; opacity:0; animation: fadeUp 1.2s ease 1s forwards; }
.orbit-wrap svg { width:100%; height:auto; }
.orbit-ring { transform-origin: 200px 200px; animation: rotate 40s linear infinite; }
@keyframes rotate { to { transform: rotate(360deg); } }
.orbit-node circle { fill: var(--color-mba-dark-blue); stroke: var(--color-accent-light); stroke-width:1.5; }
.orbit-node text { fill: var(--color-warm-white); font-size: 10px; font-weight:500; }
.orbit-center circle { fill: url(#centerGrad); }
.orbit-center text { fill: var(--color-white); font-family: var(--font-display); font-size: 13px; font-weight:600; }
.orbit-line { stroke: rgba(190,175,255,0.3); stroke-width:1; stroke-dasharray: 3 4; }
.cert-float { position:absolute; bottom: 4%; left: -4%; background: var(--color-white); color: var(--color-near-black); padding: 14px 18px; border-radius: 14px; box-shadow: 0 20px 50px rgba(0,0,0,0.35); display:flex; align-items:center; gap:12px; animation: floatY 4s ease-in-out infinite; max-width: 220px; }
@keyframes floatY { 0%,100%{ transform: translateY(0);} 50%{ transform: translateY(-10px);} }
.cert-float .icon-badge { width:38px; height:38px; border-radius:10px; background: rgba(15,41,131,0.1); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.cert-float .icon-badge .icon { color: var(--color-mba-blue); width:20px; height:20px; }
.cert-float b { display:block; font-size:13px; }
.cert-float span { font-size: 11px; color: rgba(10,10,10,0.55); }

/* ============ FORM PANEL ============ */
.form-panel { position: relative; background: var(--color-white); border: 1px solid rgba(10,10,10,0.08); border-radius: 20px; padding: 32px; box-shadow: 0 40px 90px rgba(7,20,68,0.18); color: var(--color-dark-charcoal); }
.form-panel h3 { font-size: 21px; color: var(--color-near-black); margin-bottom: 6px; }
.form-panel p.small { color: rgba(10,10,10,0.55); font-size: 13px; margin-bottom: 20px; }
.form-panel .btn-primary { width: 100%; margin-top: 8px; padding: 14px; }

/* ============ IMAGE STRIP / PARTNERS ============ */

.accred-grid { margin-top: 46px; display:grid; grid-template-columns: repeat(auto-fit, minmax(320px,1fr)); gap: var(--grid-gap); }
.accred-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 26px; transition: all var(--transition-fast); }
.accred-card:hover { border-color: var(--color-mba-blue); transform: translateY(-6px); box-shadow: 0 20px 40px rgba(10,10,10,0.06); }
.accred-card .icon-badge { width:44px; height:44px; border-radius:12px; background: var(--icon-bg); display:flex; align-items:center; justify-content:center; margin-bottom:16px; }
.accred-card .icon-badge .icon { color: var(--color-mba-blue); }
.accred-card h4 { font-size: 17px; color: var(--text-h); margin-bottom: 8px; }
.accred-card p { font-size: 13.5px; color: var(--text-body); }
.accred-card .tag { display:inline-block; margin-top: 14px; font-size: 11px; letter-spacing: .05em; text-transform: uppercase; color: var(--color-mba-blue); border:1px solid var(--border); padding: 5px 10px; border-radius: 100px; }

.route-callout { margin-top: var(--grid-gap-loose); background: linear-gradient(135deg, var(--color-mba-dark-blue), var(--color-mba-blue)); border-radius: 20px; padding: 40px; display:grid; grid-template-columns: auto 1fr auto; align-items:center; gap: 28px; }
@media (max-width:800px){ .route-callout{ grid-template-columns: 1fr; text-align:center; } }
.route-callout .date-badge { background: var(--color-mba-red); color: var(--color-white); font-family: var(--font-display); font-size: 26px; padding: 14px 20px; border-radius: 14px; text-align:center; line-height:1.1; flex-shrink:0; }
.route-callout .date-badge small { display:block; font-size: 10.5px; font-family: var(--font-body); text-transform: uppercase; letter-spacing: .08em; opacity:.8;}
.route-callout p { color: var(--color-accent); font-size: 14.5px; max-width: 620px; }
.route-callout p strong { color: var(--color-white); }

/* ============ ROUTES ============ */
.route-flow { margin-top: 50px; display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding: 24px; background: var(--surface); border:1px solid var(--border); border-radius: 16px; }
.flow-node { display:flex; flex-direction:column; align-items:center; gap:8px; text-align:center; flex:1; min-width:90px; }
.flow-node .icon-badge { width:48px; height:48px; border-radius:50%; background: var(--icon-bg); display:flex; align-items:center; justify-content:center; }
.flow-node .icon-badge .icon { color: var(--color-mba-blue); }
.flow-node span { font-size: 14px; color: var(--color-mba-red); font-weight:700; }
.flow-arrow .icon { color: var(--color-mba-red); opacity:.5; width:18px; height:18px; }

.routes-grid { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: repeat(2,1fr); gap: var(--grid-gap); }
@media (max-width: 900px){ .routes-grid{ grid-template-columns:1fr; } }
.route-card { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; padding: 32px; transition: border-color var(--transition-fast); }
.route-card:hover { border-color: var(--color-mba-blue); }
.route-card__top { display:flex; justify-content:space-between; align-items:flex-start; gap: 14px; cursor:pointer; }
.route-icon { width:52px; height:52px; border-radius:14px; background: var(--icon-bg); display:flex; align-items:center; justify-content:center; margin-bottom:16px; }
.route-icon .icon { color: var(--color-mba-blue); width:26px; height:26px; }
.route-card h3 { font-size: var(--fs-card-title); color: var(--text-h); }
.route-card .uni { font-size: 13px; color: var(--color-mba-blue); margin-top: 6px; font-weight:500; }
.route-card p.desc { margin-top: 14px; font-size: 14px; color: var(--text-body); }
.route-toggle { width: 34px; height: 34px; border-radius:50%; border:1px solid var(--border); flex-shrink:0; display:flex; align-items:center; justify-content:center; transition: transform var(--transition-fast); font-size:18px; color: var(--text-body); }
.route-card.open .route-toggle { transform: rotate(45deg); border-color: var(--color-mba-blue); color: var(--color-mba-blue); }
.route-body { max-height: 0; overflow:hidden; transition: max-height .6s cubic-bezier(.25,.46,.45,.94); }
.route-card.open .route-body { max-height: 500px; }
.route-tags { margin-top: 18px; padding-top: 18px; border-top: 1px solid var(--border); display:flex; flex-wrap:wrap; gap: 9px; }
.route-tags span { font-size: 12px; background: var(--surface-2); border: 1px solid var(--border); padding: 6px 12px; border-radius: 100px; color: var(--text-strong); }

.checker-grid { margin-top: 30px; display:grid; grid-template-columns: repeat(3,1fr); gap: var(--grid-gap); }
@media (max-width:900px){ .checker-grid{ grid-template-columns:1fr; } }
.checker-card { border-left: 3px solid var(--color-mba-red); padding-left: 20px; }
.checker-card h4 { color: var(--text-h); font-size: 16.5px; margin-bottom: 8px; }
.checker-card p { font-size: 13.5px; color: var(--text-body); }

.ladder-strip { margin-top: var(--grid-gap-loose); display:flex; gap: 40px; flex-wrap:wrap; padding: 28px; border-radius: 16px; background: var(--surface); border: 1px dashed var(--border); }
.ladder-strip div h5 { color: var(--color-mba-blue); font-size: 24px; font-family: var(--font-display); }
.ladder-strip div p { font-size: 12px; color: var(--text-body); text-transform: uppercase; letter-spacing: .04em; margin-top: 4px; }

/* ============ CATALOGUE ============ */
.subject-legend { margin-top: 34px; display:flex; flex-wrap:wrap; gap:10px; }
.subject-legend span { display:flex; align-items:center; gap:6px; font-size: 12.5px; background: var(--surface); border:1px solid var(--border); padding: 7px 13px; border-radius: 100px; color: var(--text-strong); }
.subject-legend .icon { width:14px; height:14px; color: var(--color-mba-blue); }
.filters { margin-top: 22px; display:flex; gap: 10px; flex-wrap:wrap; }
.filter-btn { padding: 9px 18px; border-radius: 100px; border: 1px solid var(--border); font-size: 13px; color: var(--text-body); transition: all var(--transition-fast); }
.filter-btn.active, .filter-btn:hover { background: var(--color-mba-blue); color: var(--color-white); border-color: var(--color-mba-blue); }
.table-wrap { margin-top: 26px; overflow-x: auto; border: 1px solid var(--border); border-radius: 16px; }
table { width:100%; border-collapse: collapse; min-width: 640px; }
thead th { text-align:left; font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: var(--text-body); padding: 16px 20px; border-bottom: 1px solid var(--border); background: var(--surface-2); }
tbody td { padding: 16px 20px; font-size: 14px; border-bottom: 1px solid var(--border); color: var(--text-strong); }
tbody tr { background: var(--surface); transition: background var(--transition-fast); }
tbody tr:hover { background: var(--chip-bg); }
tbody tr:last-child td { border-bottom:none; }
.badge-demand { font-size: 11px; padding: 4px 10px; border-radius: 100px; background: rgba(178,2,2,0.1); color: var(--color-mba-red); border: 1px solid rgba(178,2,2,0.25); font-weight:500; }
.ask-link { font-size: 13px; color: var(--color-mba-blue); font-weight:500; }
tbody tr.fade-hide { display:none; }

/* ============ ROUTE QUESTIONS ============ */
.questions-grid { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: 1.2fr 1fr; gap: var(--grid-gap-loose); align-items:center; }
@media (max-width:900px){ .questions-grid{ grid-template-columns:1fr; } }
.qa-item { padding: 22px 0; border-bottom: 1px solid var(--border); display:flex; gap:16px; }
.qa-item .icon-badge { width:38px; height:38px; border-radius:10px; background: var(--icon-bg); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.qa-item .icon-badge .icon { width:18px; height:18px; color: var(--color-mba-blue); }
.qa-item h4 { font-size: 16px; color: var(--text-h); margin-bottom: 8px; }
.qa-item p { font-size: 13.5px; color: var(--text-body); }
/* ============ BENEFITS ============ */
.benefits-grid { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: repeat(3,1fr); gap: var(--grid-gap); }
@media (max-width:900px){ .benefits-grid{ grid-template-columns:1fr; } }
.stat-card { background: var(--surface); border:1px solid var(--border); border-radius: 18px; padding: 28px; }
.stat-card .icon-badge { width:44px; height:44px; border-radius:12px; background: rgba(190,175,255,0.12); display:flex; align-items:center; justify-content:center; margin-bottom:18px; }
.stat-card .icon-badge .icon { color: var(--color-accent-light); }
.stat-card .num { font-family: var(--font-display); font-size: 38px; color: var(--color-accent-light); }
.stat-card p { margin-top: 12px; font-size: 13.5px; color: var(--text-body); }
.stat-card .src { margin-top: 14px; font-size: 11px; color: var(--color-mba-red); text-transform: uppercase; letter-spacing: .04em; }
.benefits-list { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: 1fr 1fr; gap: 14px 40px; }
@media (max-width:900px){ .benefits-list{ grid-template-columns:1fr; } }
.benefits-list li { display:flex; gap: 12px; font-size: 14px; color: var(--text-strong); padding: 14px 0; border-bottom: 1px solid var(--border); }
.benefits-list li .icon { color: var(--color-mba-red); width:16px; height:16px; margin-top:2px; }
.pf-grid { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: repeat(4,1fr); gap: var(--grid-gap); }
@media (max-width:900px){ .pf-grid{ grid-template-columns:1fr 1fr; } }
.pf-card { background: var(--surface); border:1px solid var(--border); border-radius:14px; padding:22px; }
.pf-card h5 { color: var(--text-h); font-size:15px; margin-bottom:8px; }
.pf-card p { font-size:12.5px; color:var(--text-body); }

/* ============ AUDIENCE ============ */
.audience-grid { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: repeat(3,1fr); gap: var(--grid-gap); }
@media (max-width:900px){ .audience-grid{ grid-template-columns:1fr; } }
.audience-card { border-radius: 20px; background: var(--surface); border: 1px solid var(--border); overflow:hidden; transition: transform var(--transition-fast), border-color var(--transition-fast); }
.audience-card:hover { transform: translateY(-8px); border-color: var(--color-mba-blue); box-shadow: 0 24px 50px rgba(10,10,10,0.07); }
.audience-img { height: 180px; overflow:hidden; position:relative; }
.audience-img img { width:100%; height:100%; object-fit:cover; transition: transform .5s ease; }
.audience-card:hover .audience-img img { transform: scale(1.08); }
.audience-img::after { content:""; position:absolute; inset:0; background: linear-gradient(180deg, transparent 50%, rgba(7,20,68,0.5)); }
.audience-body { padding: 28px; }
.audience-card h3 { font-size: 20px; color: var(--text-h); margin-bottom: 12px; }
.audience-card p { font-size: 13.5px; color: var(--text-body); margin-bottom: 22px; }

/* ============ PROCESS ============ */
.stepper { margin-top: var(--grid-gap-loose); position:relative; }
.step { display:grid; grid-template-columns: 64px 1fr; gap: 24px; padding-bottom: 46px; position:relative; }
.step:last-child { padding-bottom: 0; }
.step::before { content:""; position:absolute; left: 31px; top: 56px; bottom:0; width:1px; background: var(--border); }
.step:last-child::before { display:none; }
.step-num { width: 64px; height: 64px; border-radius:50%; border: 1px solid var(--border); display:flex; align-items:center; justify-content:center; background: var(--surface); flex-shrink:0; z-index:1; transition: border-color .4s ease, box-shadow .4s ease; }
.step-num .icon { color: var(--color-mba-blue); width:24px; height:24px; }
.step.is-visible .step-num { border-color: var(--color-mba-red); box-shadow: 0 0 0 4px rgba(178,2,2,.08); }
.step-content h4 { font-size: 18px; color: var(--text-h); margin-bottom: 8px; }
.step-content p { font-size: 14px; color: var(--text-body); max-width: 600px; }

/* ============ FEES ============ */
.fees-grid { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: 1fr 1fr; gap: var(--grid-gap-loose); align-items:start; }
@media (max-width:900px){ .fees-grid{ grid-template-columns:1fr; } }
.fee-list li { padding: 16px 0; border-bottom: 1px solid var(--border); font-size: 14px; color: var(--text-body); display:flex; gap:14px; }
.fee-list li .icon-badge { width:36px; height:36px; border-radius:10px; background: var(--surface); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.fee-list li .icon-badge .icon { width:16px; height:16px; color: var(--color-accent-light); }
.fee-list li strong { color: var(--text-h); display:block; margin-bottom: 3px; font-size: 15px; }
.fee-highlight { margin-top: 22px; background: rgba(255,255,255,0.06); border:1px solid var(--border); border-radius: 16px; padding: 26px; }
.fee-highlight p { color: var(--text-body); font-size: 14px; }
.fee-highlight strong { color: var(--text-h); }
.bar-chart { background: var(--surface); border:1px solid var(--border); border-radius: 20px; padding: 32px; }
/* ============ ROUTE CHECKLIST ============ */
.roles-grid { margin-top: var(--grid-gap-loose); display:grid; grid-template-columns: repeat(3,1fr); gap: var(--grid-gap); }
@media (max-width:900px){ .roles-grid{ grid-template-columns:1fr; } }
.role-card { padding: 22px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; }
.role-card h5 { font-size: 14.5px; color: var(--color-mba-blue); margin-bottom: 8px; }
.role-card p { font-size: 13px; color: var(--text-body); }

/* ============ COUNSELLOR ============ */
.counsellor-grid { margin-top: 50px; display:grid; grid-template-columns: 1fr 1fr; gap: var(--grid-gap-loose); align-items:center; text-align:left; }
@media (max-width:900px){ .counsellor-grid{ grid-template-columns:1fr; text-align:center; } }
.counsellor-photo { border-radius:20px; overflow:hidden; height: 340px; position:relative; }
.counsellor-photo img { width:100%; height:100%; object-fit:cover; }
.counsellor-chip { position:absolute; bottom:20px; left:20px; background:#fff; padding:12px 18px; border-radius:14px; display:flex; align-items:center; gap:10px; box-shadow:0 15px 30px rgba(0,0,0,0.2); }
.counsellor-chip .dot { width:8px; height:8px; border-radius:50%; background:#22c55e; }
.counsellor-chip span { font-size:12.5px; font-weight:500; color:#111; }
.city-pills { margin-top: 30px; display:flex; flex-wrap:wrap; gap:10px; }
@media (max-width:900px){ .city-pills{ justify-content:center; } }
.city-pills span { display:flex; align-items:center; gap:6px; padding: 9px 16px; border: 1px solid var(--border); border-radius: 100px; font-size: 13px; color: var(--text-body); transition: all var(--transition-fast); }
.city-pills span .icon { width:12px; height:12px; color: var(--color-mba-red); }
.city-pills span:hover { border-color: var(--color-mba-blue); color: var(--color-mba-blue); }
.counsellor-actions { margin-top: 32px; display:flex; gap: 18px; flex-wrap:wrap; }
@media (max-width:900px){ .counsellor-actions{ justify-content:center; } }

/* ============ FAQ ============ */
.faq-list { margin-top: var(--grid-gap-loose); max-width: 900px; }
.faq-item { border-bottom: 1px solid var(--border); }
.faq-q { width:100%; display:flex; justify-content:space-between; align-items:center; gap:16px; padding:24px 0; text-align:left; font:inherit; color:var(--text-h); background:none; border:0; cursor:pointer; }
.faq-q > span:first-child { font-size:16px; font-weight:var(--fw-medium); }
.faq-q:focus-visible { outline:2px solid var(--color-mba-blue); outline-offset:4px; border-radius:4px; }
.faq-plus { width: 26px; height:26px; border-radius:50%; border:1px solid var(--border); flex-shrink:0; position:relative; transition: transform var(--transition-fast), border-color var(--transition-fast); }
.faq-plus::before, .faq-plus::after { content:""; position:absolute; background: var(--text-strong); top:50%; left:50%; transform: translate(-50%,-50%); }
.faq-plus::before { width:10px; height:1.5px; }
.faq-plus::after { width:1.5px; height:10px; }
.faq-item.open .faq-plus { transform: rotate(45deg); border-color: var(--color-mba-blue); }
.faq-a { max-height:0; overflow:hidden; transition: max-height .5s cubic-bezier(.25,.46,.45,.94); }
.faq-a p { font-size: 14px; color: var(--text-body); padding-bottom: 24px; max-width: 740px; }

/* ============ FINAL CTA ============ */
.cta-final-bg { position:absolute; inset:0; z-index:0; }
.cta-final-bg img { width:100%; height:100%; object-fit:cover; opacity:0.15; }
.reassure-grid { margin-top: 30px; display:grid; grid-template-columns: repeat(4,1fr); gap: 14px; max-width: 900px; margin-inline:auto; }
@media (max-width:900px){ .reassure-grid{ grid-template-columns:1fr 1fr; } }
.reassure-grid div { display:flex; align-items:center; gap:8px; padding: 14px 16px; border: 1px solid var(--border); border-radius: 12px; font-size: 12px; color: var(--text-body); }
.reassure-grid .icon { width:15px; height:15px; color: var(--color-accent-light); flex-shrink:0; }

footer { padding-block: 56px 28px; }
.footer-grid { display:grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: var(--grid-gap-loose); }
@media (max-width:800px){ .footer-grid{ grid-template-columns:1fr 1fr; } }
.footer-grid h5 { color: var(--text-h); font-size: 14px; margin-bottom: 16px; }
.footer-grid li { margin-bottom: 9px; }
.footer-grid a, .footer-grid p { font-size: 13px; color: var(--text-body); }
.footer-bottom { margin-top: 46px; padding-top: 22px; border-top:1px solid var(--border); display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; font-size: 12px; color: var(--text-body); }

.wa-float { position: fixed; bottom: 26px; right: 26px; width: 56px; height:56px; border-radius:50%; background: var(--color-mba-red); display:flex; align-items:center; justify-content:center; z-index: 900; box-shadow: 0 10px 30px rgba(178,2,2,.4); animation: pulse 2.4s ease infinite; }
@keyframes pulse { 0%,100%{ box-shadow: 0 10px 30px rgba(178,2,2,.4);} 50%{ box-shadow: 0 10px 44px rgba(178,2,2,.7);} }
.wa-float .icon { width: 24px; height:24px; color: var(--color-white); stroke-width:0; fill: var(--color-white); }

/* ============ DESIGN PASS: unified palette, grid, and motion ============ */
:root {
  --motion-expo: cubic-bezier(.16,1,.3,1);
  --motion-smooth: cubic-bezier(.22,1,.36,1);
  --radius-card: 20px;
  --shadow-blue: 0 24px 64px rgba(7,20,68,.14);
  --grid-gap: clamp(18px, 2.3vw, 32px);
}
html { scroll-behavior:smooth; scroll-padding-top:calc(var(--navbar-height) + 18px); }
body { background:var(--color-warm-white); color:var(--color-near-black); }
section { border-radius:0; transition: background-color 1s var(--motion-expo), border-radius 1s var(--motion-expo); }
#partners { border-radius:28px 28px 0 0; z-index:3; box-shadow:0 -18px 50px rgba(7,20,68,.12); }
#audience, #process, #faq { background:var(--color-white)!important; }
#questions { background:radial-gradient(circle at 12% 18%,rgba(190,175,255,.26),transparent 26%),radial-gradient(circle at 92% 78%,rgba(232,174,139,.2),transparent 28%),linear-gradient(145deg,#f5f2fb,#efeff7 58%,#f8f3f0); }
#stats { background:linear-gradient(135deg,var(--color-mba-blue),var(--color-mba-dark-blue)); }
#stats .bg-decor { opacity:.28; }
#hero { padding:0; min-height:calc(100svh - 80px); background:var(--color-mba-dark-blue); }
.hero { min-height:calc(100svh - 80px); padding-block:clamp(70px,9vh,120px); }
.hero-bg img { transform:scale(1.15); animation:hero-photo-settle 2.3s var(--motion-expo) forwards; }
@keyframes hero-photo-settle { to { transform:scale(1); } }
.hero-bg::after { background:linear-gradient(90deg,rgba(7,20,68,.94) 0%,rgba(7,20,68,.82) 46%,rgba(7,20,68,.55) 100%),linear-gradient(180deg,rgba(7,20,68,.18),rgba(7,20,68,.72)); }
.hero__grid { grid-template-columns:minmax(0,1.08fr) minmax(330px,.92fr); gap:clamp(34px,6vw,92px); }
.hero h1 { font-size:clamp(40px,5.4vw,76px); line-height:1.06; letter-spacing:-.045em; max-width:780px; }
.hero h1 em { color:var(--color-accent-light); }
.hero__sub { max-width:590px; font-size:clamp(15px,1.25vw,18px); }
.orbit-wrap { filter:drop-shadow(0 15px 35px rgba(7,20,68,.3)); }
.orbit-ring { animation-duration:60s; }
.orbit-node circle { fill:rgba(7,20,68,.78); stroke:var(--color-accent-light); filter:drop-shadow(0 0 5px rgba(190,175,255,.55)); }
.orbit-node:nth-of-type(2) circle { stroke:var(--color-mba-red); animation:node-pulse 2.6s ease-in-out infinite; }
@keyframes node-pulse { 50% { filter:drop-shadow(0 0 12px rgba(178,2,2,.8)); } }
.cert-float { border-radius:var(--radius-card); box-shadow:var(--shadow-blue); }
.btn { border-radius:var(--radius-card); transition:transform .35s var(--motion-expo),box-shadow .35s var(--motion-expo),background-color .35s ease; }
.btn-primary { background:var(--color-mba-blue); }
.btn-primary:hover { box-shadow:0 14px 34px rgba(7,20,68,.28); }
.form-panel,.bar-chart,.route-flow,.route-card,.accred-card,.stat-card,.audience-card,.role-card,.route-callout,.fee-highlight { border-radius:var(--radius-card); }
.form-panel { box-shadow:var(--shadow-blue); }
.reveal { transform:translate3d(0,32px,0); transition:opacity .9s var(--motion-expo),transform .9s var(--motion-expo); }
.reveal--scale { transform:scale(.965); }
.mask__inner { transition:transform 1s var(--motion-expo); }
/* Split heading into clean line masks without changing its copy. */
.mask.is-visible .mask__inner { transition-delay:.04s; }
.accred-card,.route-card,.stat-card,.audience-card,.role-card { border-radius:var(--radius-card); box-shadow:0 0 0 rgba(7,20,68,0); transition:transform .55s var(--motion-expo),border-color .35s ease,box-shadow .55s var(--motion-expo); }
.accred-card:hover,.route-card:hover,.stat-card:hover,.role-card:hover { transform:translateY(-6px); box-shadow:var(--shadow-blue); }
.accred-card .icon-badge,.route-icon,.flow-node .icon-badge,.qa-item .icon-badge { border-radius:12px; }
.accred-card .tag,.subject-legend span,.route-tags span,.filter-btn { border-radius:var(--radius-card); }
/* Independent programme options use staggered markers, not a progression line. */
.route-flow { position:relative; overflow:hidden; }
.flow-node { position:relative; z-index:1; }
.flow-node .icon-badge { background:var(--color-white); border:1px solid rgba(15,41,131,.22); transition:background .45s ease,border-color .45s ease,box-shadow .45s ease; }
.route-flow.is-visible .flow-node .icon-badge { animation:node-arrive .55s var(--motion-expo) both; }
.route-flow.is-visible .flow-node:nth-child(1) .icon-badge { animation-delay:.12s; }
.route-flow.is-visible .flow-node:nth-child(2) .icon-badge { animation-delay:.24s; }
.route-flow.is-visible .flow-node:nth-child(3) .icon-badge { animation-delay:.36s; }
.route-flow.is-visible .flow-node:nth-child(4) .icon-badge { animation-delay:.48s; }
@keyframes node-arrive { 60% { background:var(--color-mba-red); border-color:var(--color-mba-red); box-shadow:0 0 0 8px rgba(178,2,2,.10); } to { background:var(--color-mba-red); border-color:var(--color-mba-red); box-shadow:0 0 0 4px rgba(178,2,2,.08); } }
.stat-card { position:relative; overflow:hidden; }
.stat-card::after { content:""; position:absolute; width:180px; height:180px; right:-100px; top:-100px; border-radius:50%; background:radial-gradient(circle,rgba(190,175,255,.18),transparent 68%); pointer-events:none; }
/* Application steps draw on reveal. */
#process .stepper::before { content:""; position:absolute; left:31px; top:30px; bottom:30px; width:2px; background:linear-gradient(var(--color-mba-red),rgba(178,2,2,.08)); transform:scaleY(0); transform-origin:top; transition:transform 1.5s var(--motion-expo); }
#process .stepper.is-visible::before { transform:scaleY(1); }
#process .step::before { display:none; }
.fee-highlight,.route-callout { box-shadow:var(--shadow-blue); }
/* Hover tilt stays restrained and disappears for touch/reduced motion. */
.audience-card { overflow:hidden; }
.audience-img { clip-path:inset(0 round 20px 20px 0 0); }
.audience-card:hover { transform:translateY(-7px) rotate(.25deg); box-shadow:var(--shadow-blue); }
.city-pills a,.city-pills span { transition:background .3s ease,color .3s ease,box-shadow .3s ease,transform .3s var(--motion-expo); }
.city-pills a:hover,.city-pills span:hover { background:var(--color-mba-blue); color:var(--color-white); box-shadow:0 0 20px rgba(15,41,131,.2); transform:translateY(-2px); }
#cta { isolation:isolate; }
#cta::before { content:""; position:absolute; z-index:0; width:min(80vw,850px); aspect-ratio:1; left:50%; top:8%; transform:translateX(-50%); border-radius:50%; background:radial-gradient(circle,rgba(190,175,255,.2),rgba(15,41,131,.14) 34%,transparent 68%); filter:blur(20px); animation:aurora 11s ease-in-out infinite alternate; pointer-events:none; }
@keyframes aurora { to { transform:translateX(-46%) translateY(30px) scale(1.08); opacity:.65; } }
.progress-bar { background:linear-gradient(90deg,var(--color-mba-red),var(--color-accent-light)); }

.study-overview { background:var(--color-warm-white); }
.study-overview__container { display:grid; grid-template-columns:repeat(12,minmax(0,1fr)); column-gap:var(--grid-gap); row-gap:54px; align-items:center; }
.study-overview__intro { grid-column:span 7; }
.study-overview__intro .section-title { font-size:clamp(34px,4.2vw,58px); max-width:760px; }
.study-overview__copy { max-width:740px; color:var(--text-body); font-size:15px; margin-top:18px; }
.study-overview__actions { display:flex; align-items:center; flex-wrap:wrap; gap:22px; margin-top:28px; }
.study-overview__text-link { font-size:13px; color:var(--color-mba-blue); font-weight:600; border-bottom:1px solid rgba(15,41,131,.25); padding:6px 0; }
.degree-model-wrap { grid-column:span 5; perspective:1100px; }
.degree-model { min-height:440px; position:relative; display:grid; place-items:center; isolation:isolate; transform-style:preserve-3d; perspective:900px; }
.degree-model::before { content:""; position:absolute; width:88%; aspect-ratio:1; border-radius:50%; background:radial-gradient(circle,rgba(190,175,255,.48),rgba(190,175,255,.12) 44%,transparent 72%); filter:blur(5px); z-index:-2; }
.degree-model__orbit { position:absolute; width:96%; height:48%; border:1px solid rgba(15,41,131,.26); border-radius:50%; transform-style:preserve-3d; box-shadow:0 0 26px rgba(15,41,131,.06); }
.degree-model__orbit--one { transform:rotateX(67deg) rotateZ(-18deg) translateZ(40px); }
.degree-model__orbit--two { width:78%; height:73%; border-color:rgba(178,2,2,.24); transform:rotateY(64deg) rotateX(18deg) translateZ(-20px); }
.degree-model__credential { width:min(74%,330px); min-height:280px; padding:29px 27px; position:relative; z-index:2; display:flex; flex-direction:column; align-items:flex-start; justify-content:center; gap:12px; background:linear-gradient(145deg,var(--color-white),var(--color-warm-white)); border:1px solid rgba(15,41,131,.18); border-radius:20px; color:var(--color-mba-dark-blue); box-shadow:0 30px 0 -18px rgba(15,41,131,.12),0 46px 0 -28px rgba(7,20,68,.09),0 35px 60px rgba(7,20,68,.18); transform:rotateY(-14deg) rotateX(7deg) translateZ(45px); transform-style:preserve-3d; transition:transform .8s var(--motion-expo),box-shadow .8s var(--motion-expo); }
.degree-model-wrap:hover .degree-model__credential { transform:rotateY(-5deg) rotateX(2deg) translateZ(65px) translateY(-6px); box-shadow:0 30px 0 -18px rgba(15,41,131,.14),0 46px 0 -28px rgba(7,20,68,.1),0 45px 72px rgba(7,20,68,.22); }
.degree-model__seal { width:42px; height:42px; display:grid; place-items:center; border-radius:50%; color:var(--color-white); background:var(--color-mba-blue); box-shadow:0 0 0 6px rgba(15,41,131,.08); }
.degree-model__seal .icon { width:22px; height:22px; }
.degree-model__overline { color:var(--color-mba-red); font-size:9px; letter-spacing:.15em; text-transform:uppercase; font-weight:700; }
.degree-model__credential strong { font-family:var(--font-display); font-size:clamp(30px,3.2vw,45px); letter-spacing:-.055em; line-height:.94; }
.degree-model__rule { width:100%; height:1px; background:rgba(15,41,131,.2); }
.degree-model__issuer { font-size:10px; line-height:1.6; color:rgba(7,20,68,.65); }
.degree-model__issuer b { color:var(--color-mba-blue); }
.degree-model__node { position:absolute; z-index:3; display:grid; place-items:center; width:70px; height:70px; border:1px solid rgba(190,175,255,.72); border-radius:50%; color:var(--color-white); background:var(--color-mba-blue); box-shadow:0 12px 26px rgba(7,20,68,.2),inset 0 0 0 5px rgba(255,255,255,.08); font-size:10px; font-weight:600; animation:degree-float 5s ease-in-out infinite; }
.degree-model__node--dubai { top:12%; right:4%; background:var(--color-mba-red); animation-delay:-.4s; }
.degree-model__node--riyadh { right:0; bottom:19%; animation-delay:-1.8s; }
.degree-model__node--doha { left:7%; bottom:13%; background:var(--color-mba-dark-blue); animation-delay:-2.7s; }
.degree-model__node--muscat { left:2%; top:17%; animation-delay:-3.6s; }
.degree-model__spark { position:absolute; width:10px; height:10px; border-radius:50%; background:var(--color-accent-light); box-shadow:0 0 18px rgba(190,175,255,.8); }
.degree-model__spark--one { right:17%; top:24%; }
.degree-model__spark--two { left:22%; bottom:22%; width:6px; height:6px; background:var(--color-mba-red); }
@keyframes degree-float { 0%,100% { transform:translate3d(0,0,20px); } 50% { transform:translate3d(0,-9px,30px); } }
.degree-model-caption { display:flex; align-items:center; justify-content:center; gap:9px; font-size:11px; color:rgba(10,10,10,.55); text-align:center; }
.degree-model-caption span { width:7px; height:7px; border-radius:50%; background:var(--color-mba-red); box-shadow:0 0 0 4px rgba(178,2,2,.1); }
.study-route-cards { grid-column:1/-1; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:var(--grid-gap); }
.study-route-card { min-height:280px; position:relative; overflow:hidden; padding:28px; background:var(--color-white); border:1px solid rgba(7,20,68,.09); border-radius:20px; box-shadow:0 12px 32px rgba(7,20,68,.045); transition:transform .55s var(--motion-expo),box-shadow .55s var(--motion-expo); }
.study-route-card:hover { transform:translateY(-7px); box-shadow:var(--shadow-blue); }
.study-route-card .icon-badge { width:46px; height:46px; display:grid; place-items:center; margin-bottom:18px; background:rgba(15,41,131,.08); border-radius:12px; }
.study-route-card .icon { width:22px; height:22px; color:var(--color-mba-blue); }
.study-route-card h3 { position:relative; color:var(--color-near-black); font-size:19px; margin-bottom:10px; }
.study-route-card p { color:rgba(10,10,10,.64); font-size:12.5px; line-height:1.7; }
.study-route-card a,.study-overview__footer a { display:inline-flex; align-items:center; gap:8px; margin-top:18px; color:var(--color-mba-blue); font-size:12px; font-weight:600; }
.study-route-card a .icon,.study-overview__footer a .icon { width:16px; height:16px; }
.study-overview__footer { grid-column:1/-1; display:grid; grid-template-columns:auto 1fr auto; gap:20px; align-items:center; padding:24px 28px; border-radius:20px; background:var(--color-mba-dark-blue); color:rgba(245,240,235,.78); }
.study-overview__footer > .icon { width:28px; height:28px; color:var(--color-accent-light); }
.study-overview__footer p { font-size:12px; line-height:1.7; }
.study-overview__footer p strong { color:var(--color-white); }
.study-overview__footer a { margin-top:0; color:var(--color-accent-light); white-space:nowrap; }
@media (max-width:1000px) {
 .study-overview__intro { grid-column:span 7; }
 .degree-model-wrap { grid-column:span 5; }
}
@media (max-width:760px) {
 .study-overview__intro,.degree-model-wrap { grid-column:1/-1; }
 .degree-model { min-height:390px; }
 .study-route-cards { grid-template-columns:1fr; }
 .study-route-card { min-height:0; }
 .study-overview__footer { grid-template-columns:auto 1fr; }
 .study-overview__footer a { grid-column:2; }
}
@media (max-width:480px) {
 .degree-model { min-height:335px; transform:scale(.92); margin-inline:-12px; }
 .degree-model__credential { min-height:245px; padding:22px; }
 .degree-model__node { width:58px; height:58px; font-size:9px; }
 .study-overview__footer { padding:20px; }
}
@media (prefers-reduced-motion:reduce) {
 .degree-model__node,.degree-model__orbit,.degree-model::before { animation:none!important; }
 .degree-model__credential,.degree-model-wrap:hover .degree-model__credential { transform:none; }
}

/* Respect reduced motion; keep content visible and interaction immediate. */
@media (max-width:900px) {
  .hero__grid { grid-template-columns:1fr; }
  .orbit-wrap { max-width:460px; margin-inline:auto; }
  .hero h1 { font-size:clamp(38px,8vw,62px); }
  #partners { border-radius:22px 22px 0 0; }
  .route-card:nth-child(even),.route-card:nth-child(even).is-visible { transform:none; }
}
@media (max-width:600px) {
  :root { --container-padding:22px; }
  .hero { padding-block:72px 96px; }
  .hero h1 { font-size:clamp(35px,10vw,50px); }
  .hero__points { grid-template-columns:1fr; }
  .orbit-wrap { width:100%; }
  .cert-float { left:0; bottom:0; }
  .route-flow { justify-content:center; padding:18px 10px; gap:10px 4px; }
  .route-flow::before { display:none; }
  .flow-node { min-width:76px; }
  .flow-arrow .icon { width:14px; }
  .form-panel { padding:24px; }
}
@media (prefers-reduced-motion:reduce) {
  *,*::before,*::after { scroll-behavior:auto!important; animation-duration:.01ms!important; animation-iteration-count:1!important; transition-duration:.01ms!important; }
  .reveal,.reveal--scale,.mask__inner { opacity:1!important; transform:none!important; }
  .hero-bg img { transform:none!important; }
  .cursor { display:none!important; }
}

/* Phase 3 polish: clearer decision checklist and slow, dimensional orbit motion. */
.study-overview__guide { margin-top:22px; padding:20px; border:1px solid rgba(15,41,131,.12); border-radius:20px; background:rgba(255,255,255,.62); }
.study-overview__guide h3 { color:var(--color-mba-dark-blue); font-size:15px; margin-bottom:12px; }
.study-overview__guide ul { display:grid; grid-template-columns:1fr 1fr; gap:12px 16px; }
.study-overview__guide li { display:grid; grid-template-columns:minmax(0,1fr); align-items:start; }
.study-overview__guide li p { color:rgba(10,10,10,.62); font-size:10.5px; line-height:1.55; }
.study-overview__guide li strong { color:var(--color-near-black); }
.degree-model { perspective:1000px; }
.degree-model__orbit { backface-visibility:hidden; }
.degree-model__orbit::after { content:""; position:absolute; top:-4px; left:50%; width:8px; height:8px; border-radius:50%; background:var(--color-accent-light); box-shadow:0 0 14px rgba(190,175,255,.72); }
.degree-model__orbit--one { animation:degree-orbit-one 42s linear infinite; }
.degree-model__orbit--two { animation:degree-orbit-two 58s linear infinite reverse; }
.degree-model__orbit--two::after { width:6px; height:6px; background:var(--color-mba-red); box-shadow:0 0 12px rgba(178,2,2,.45); }
@keyframes degree-orbit-one {
  from { transform:rotateX(67deg) rotateZ(-18deg) rotateZ(0deg) translateZ(40px); }
  to { transform:rotateX(67deg) rotateZ(-18deg) rotateZ(360deg) translateZ(40px); }
}
@keyframes degree-orbit-two {
  from { transform:rotateY(64deg) rotateX(18deg) rotateZ(0deg) translateZ(-20px); }
  to { transform:rotateY(64deg) rotateX(18deg) rotateZ(360deg) translateZ(-20px); }
}
.degree-model-caption { max-width:360px; margin:0 auto; }
@media (max-width:760px) {
  .study-overview__guide ul { grid-template-columns:1fr; }
}
@media (prefers-reduced-motion:reduce) {
  .degree-model__orbit--one,.degree-model__orbit--two { animation:none!important; }
  .degree-model__orbit--one { transform:rotateX(67deg) rotateZ(-18deg) translateZ(40px); }
  .degree-model__orbit--two { transform:rotateY(64deg) rotateX(18deg) translateZ(-20px); }
}

/* Keep the vertical breathing room consistent across every primary section. */
main > section { padding-block: var(--section-padding); }
main > section#accreditations,
main > section#mlp-testimonials { padding-block: var(--section-padding); }
footer { padding-block: var(--section-padding) 28px; }

</style>
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-cover.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-surreal.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-cards-3d.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-responsive.css') }}">
<link rel="stylesheet" href="{{ cached_asset('assets/css/bachelor-landing-foundation.css') }}">
</head>
<body class="bachelor-landing">

{{--
    Cinematic 3D foundation (decorative only): fixed scene canvas behind all
    content. aria-hidden, pointer-events:none, and hidden outright by
    html.scene-off / prefers-reduced-motion in the foundation stylesheet.
    No essential content lives here — see docs/bachelor-redesign/redesign-blueprint.md §F.3.
--}}
<canvas id="bachelor-scene" class="scene-layer" aria-hidden="true" data-scene-layer></canvas>

<svg width="0" height="0" style="position:absolute">
<defs>
<symbol id="i-cap" viewBox="0 0 24 24"><path d="M12 3 2 8l10 5 10-5-10-5Z"/><path d="M6 10.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-5.5"/></symbol>
<symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3Z"/><path d="M9 12l2 2 4-4"/></symbol>
<symbol id="i-novisa" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M14 10h3M14 13h3M6 21l12-18" /></symbol>
<symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/><circle cx="15" cy="15" r="1.4"/></symbol>
<symbol id="i-building" viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1"/><path d="M10 21v-4h4v4"/></symbol>
<symbol id="i-cert" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2"/><circle cx="12" cy="10" r="2.5"/><path d="M9 20l1-3.5M15 20l-1-3.5"/></symbol>
<symbol id="i-briefcase" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="12" rx="2"/><path d="M8 8V6a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 13h18"/></symbol>
<symbol id="i-book" viewBox="0 0 24 24"><path d="M4 5c3-1.5 6-1.5 8 0v14c-2-1.5-5-1.5-8 0V5Z"/><path d="M20 5c-3-1.5-6-1.5-8 0v14c2-1.5 5-1.5 8 0V5Z"/></symbol>
<symbol id="i-award" viewBox="0 0 24 24"><circle cx="12" cy="8" r="5"/><path d="M9 12.5 7 21l5-3 5 3-2-8.5"/></symbol>
<symbol id="i-layers" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/></symbol>
<symbol id="i-chat" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/></symbol>
<symbol id="i-pie" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 3v9l7 4"/></symbol>
<symbol id="i-trending" viewBox="0 0 24 24"><path d="M3 17 9 11l4 4 8-8"/><path d="M15 6h6v6"/></symbol>
<symbol id="i-coins" viewBox="0 0 24 24"><ellipse cx="9" cy="8" rx="6" ry="3.5"/><path d="M3 8v5c0 2 2.7 3.5 6 3.5s6-1.5 6-3.5V8"/><ellipse cx="16" cy="13.5" rx="5" ry="2.8"/><path d="M11 13.5v3c0 1.6 2.2 2.8 5 2.8s5-1.2 5-2.8v-3"/></symbol>
<symbol id="i-users" viewBox="0 0 24 24"><circle cx="8.5" cy="8" r="3"/><circle cx="16" cy="9" r="2.5"/><path d="M3 20c0-3 2.5-5 5.5-5s5.5 2 5.5 5"/><path d="M14 20c0-2.2 1.6-4 4-4s4 1.8 4 4"/></symbol>
<symbol id="i-laptop" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="10" rx="1"/><path d="M2 18h20l-2-4H4l-2 4Z"/></symbol>
<symbol id="i-doc-stack" viewBox="0 0 24 24"><rect x="6" y="3" width="12" height="15" rx="1"/><rect x="3" y="6" width="12" height="15" rx="1"/><path d="M6 10h6M6 13h6M6 16h4"/></symbol>
<symbol id="i-message" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4V5Z"/></symbol>
<symbol id="i-phone" viewBox="0 0 24 24"><path d="M6 3h4l1 5-2.5 2a12 12 0 0 0 5.5 5.5l2-2.5 5 1v4c0 1-1 2-2 2C11 20 4 13 4 5c0-1 1-2 2-2Z"/></symbol>
<symbol id="i-file-check" viewBox="0 0 24 24"><path d="M7 3h7l4 4v14H7V3Z"/><path d="M14 3v4h4"/><path d="M9 14l2 2 4-4"/></symbol>
<symbol id="i-rocket" viewBox="0 0 24 24"><path d="M12 2c3 2 5 6 5 10-1 1-3 2-5 2s-4-1-5-2c0-4 2-8 5-10Z"/><circle cx="12" cy="9" r="1.5"/><path d="M9 15l-3 5 5-2M15 15l3 5-5-2"/></symbol>
<symbol id="i-wallet" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16" cy="14" r="1.3"/></symbol>
<symbol id="i-scales" viewBox="0 0 24 24"><path d="M12 3v18M7 21h10"/><path d="M4 7h6M14 7h6"/><path d="M4 7l-2.5 5a3 3 0 0 0 5 0L4 7ZM20 7l-2.5 5a3 3 0 0 0 5 0L20 7Z"/></symbol>
<symbol id="i-stamp" viewBox="0 0 24 24"><path d="M9 3h6l2 6H7l2-6Z"/><rect x="6" y="9" width="12" height="6" rx="1"/><path d="M4 21h16M8 21v-3h8v3"/></symbol>
<symbol id="i-x-circle" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s7-6.5 7-12a7 7 0 0 0-14 0c0 5.5 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/></symbol>
<symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.5 4 5.7 4 9s-1.5 6.5-4 9c-2.5-2.5-4-5.7-4-9s1.5-6.5 4-9Z"/></symbol>
<symbol id="i-whatsapp" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2Z"/><path d="M8.5 8c.3-.7.8-.7 1.2-.7.3 0 .5 0 .7.5.2.5.7 1.7.7 1.9.1.2.1.4 0 .6-.1.2-.2.3-.4.5-.2.2-.4.4-.2.7.2.4 1 1.5 2.1 2.4 1.4 1.2 2.1 1.3 2.4 1 .3-.3.6-.9.9-1.2.2-.2.4-.2.7-.1.3.1 1.8.9 2.1 1 .3.2.5.2.6.4.1.2.1 1-.3 1.9-.4.9-2.2 1.6-3 1.6-.8 0-1.7 0-3.4-.8-2.9-1.3-4.7-4.2-4.9-4.4-.1-.2-1.3-1.7-1.3-3.3 0-1.6.8-2.3 1.1-2.6Z" fill="none"/></symbol>
<symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
</defs>
</svg>

<div class="cursor" id="cursorDot"></div>
<div class="cursor ring" id="cursorRing"></div>

<div class="preloader" id="preloader">
  <div class="preloader__word"><span>{{ data_get($pageContent, 'ui.chrome.preloader_brand', 'MAVERICK') }}</span> <span>{{ data_get($pageContent, 'ui.chrome.preloader_line_one', 'BUSINESS') }}</span> <span>{{ data_get($pageContent, 'ui.chrome.preloader_line_two', 'ACADEMY') }}</span></div>
  <div class="preloader__bar"><i></i></div>
</div>

<div class="progress-bar" id="progressBar"></div>

<div class="topbar">
  <div class="topbar__track">
    <span>{{ data_get($pageContent, 'ui.chrome.marquee', 'Compare online and on-campus bachelor’s routes for the UAE and GCC.') }}</span>
    <span>{{ data_get($pageContent, 'ui.chrome.marquee', 'Compare online and on-campus bachelor’s routes for the UAE and GCC.') }}</span>
  </div>
</div>

<nav class="navbar" id="navbar">
  <div class="container">
    <a href="#hero" class="logo hover-target">
      <img src="{{ asset('assets/images/logo.png') }}" alt="{{ data_get($pageContent, 'ui.chrome.logo_alt', 'Maverick Business Academy Logo') }}"
        class="navbar__logo-img regular-logo" width="1360" height="363" decoding="async" />
  </a>
    <div class="nav-links" id="bachelor-nav-links">
      <a href="#partners" class="hover-target">{{ data_get($pageContent, 'ui.chrome.nav_partners', 'Partners') }}</a>
      <a href="#programmes" class="hover-target">{{ data_get($pageContent, 'ui.chrome.nav_courses', 'Courses') }}</a>
      <a href="#admission-documents" class="hover-target">{{ data_get($pageContent, 'ui.chrome.nav_documents', 'Documents') }}</a>
      <a href="#fees" class="hover-target">{{ data_get($pageContent, 'ui.chrome.nav_fees', 'Fees') }}</a>
      <a href="#route-checklist" class="hover-target">{{ data_get($pageContent, 'ui.chrome.nav_checklist', 'Checklist') }}</a>
      <a href="#faq" class="hover-target">{{ data_get($pageContent, 'ui.chrome.nav_faq', 'FAQ') }}</a>
    </div>
    <a href="#hero-enquiry" class="btn btn-primary nav-cta hover-target">{{ data_get($pageContent, 'ui.chrome.nav_cta', 'Enquire') }}</a>
    <button type="button" class="burger hover-target" id="burger" aria-label="Open navigation" aria-expanded="false" aria-controls="bachelor-nav-links"><span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span></button>
  </div>
</nav>

<main>
@include('pages.bachelor-landing-page.sections.hero')
@include('pages.bachelor-landing-page.sections.online-bachelor-s-routes-seo-overview')
@include('sections.accreditations', ['bachelorLanding' => true])
@include('pages.bachelor-landing-page.sections.partners-light')
@include('pages.bachelor-landing-page.sections.programme-overview-light')
@include('pages.bachelor-landing-page.sections.programme-directory')
@include('pages.mba-masters-landing.testimonials')
@include('pages.bachelor-landing-page.sections.route-questions-light')
@include('pages.bachelor-landing-page.sections.benefits-dark')
@include('pages.bachelor-landing-page.sections.who-it-s-for-light')
@include('pages.bachelor-landing-page.sections.enrolment-process-light')
@include('pages.bachelor-landing-page.sections.documents-required-for-admission')
@include('pages.bachelor-landing-page.sections.cost-time-advantage')
@include('pages.bachelor-landing-page.sections.fees-comparison-dark')
@include('pages.bachelor-landing-page.sections.route-checklist-light')
@include('pages.bachelor-landing-page.sections.counsellor-light')
@include('pages.bachelor-landing-page.sections.faq-light')
@include('pages.bachelor-landing-page.sections.final-cta-dark')
</main>

<footer class="theme-dark">
  <div class="container">
    <div class="footer-grid">
      <div><div class="logo" style="margin-bottom:16px; color:#fff;">{{ data_get($pageContent, 'ui.chrome.footer_brand', 'MAVERICK') }}<span>.</span></div><p>{{ data_get($pageContent, 'ui.chrome.footer_description', 'Maverick Business Academy — programme information and admissions guidance for students comparing bachelor’s routes in the UAE and GCC.') }}</p></div>
      <div><h5>{{ data_get($pageContent, 'ui.chrome.footer_programmes', 'Programmes') }}</h5><ul><li><a href="#programmes">{{ data_get($pageContent, 'ui.chrome.footer_bba', 'BBA') }}</a></li><li><a href="#programmes">{{ data_get($pageContent, 'ui.chrome.footer_bsc', 'BSc') }}</a></li><li><a href="#programmes">{{ data_get($pageContent, 'ui.chrome.footer_ba', 'BA Global Business listing') }}</a></li><li><a href="#programmes">{{ data_get($pageContent, 'ui.chrome.footer_topup', 'Top-up route') }}</a></li></ul></div>
      <div><h5>{{ data_get($pageContent, 'ui.chrome.footer_company', 'Company') }}</h5><ul><li><a href="#partners">{{ data_get($pageContent, 'ui.chrome.footer_universities', 'Universities') }}</a></li><li><a href="#fees">{{ data_get($pageContent, 'ui.chrome.footer_fees', 'Fees') }}</a></li><li><a href="#route-checklist">{{ data_get($pageContent, 'ui.chrome.footer_before_apply', 'Before you apply') }}</a></li><li><a href="#faq">{{ data_get($pageContent, 'ui.chrome.footer_faq', 'FAQ') }}</a></li></ul></div>
      <div><h5>{{ data_get($pageContent, 'ui.chrome.footer_contact', 'Contact') }}</h5><ul><li><a href="/contact">{{ data_get($pageContent, 'ui.chrome.footer_contact_options', 'Contact options') }}</a></li><li><a href="/contact">{{ data_get($pageContent, 'ui.chrome.footer_call', 'Request an admissions call') }}</a></li><li><a href="/contact">{{ data_get($pageContent, 'ui.chrome.footer_question', 'Send a programme question') }}</a></li></ul></div>
    </div>
    <div class="footer-bottom"><span>© <span id="currentYear">2026</span> {{ data_get($pageContent, 'ui.chrome.copyright_name', 'Maverick Business Academy') }}.</span><span>.</span></div>
  </div>
</footer>

<a href="#hero-enquiry" class="wa-float hover-target" aria-label="{{ data_get($pageContent, 'ui.chrome.floating_form_label', 'Open the bachelor programme enquiry form') }}"><svg class="icon"><use href="#i-message"/></svg></a>

<script>
const bachelorEnquiryForm = document.getElementById('heroEnquiryForm');
if (bachelorEnquiryForm) {
  const formStatus = document.getElementById('heroFormStatus');
  const submitButton = bachelorEnquiryForm.querySelector('button[type="submit"]');
  let enquiryFormReady = false;
  let enquirySetupFailed = false;
  let recaptchaEnabled = false;
  let recaptchaWidget = null;
  let enquirySetupPromise = null;

  const setFormStatus = (message, state = '') => {
    formStatus.textContent = message;
    if (state) formStatus.dataset.state = state;
    else delete formStatus.dataset.state;
  };

  const loadRecaptcha = () => new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'https://www.google.com/recaptcha/api.js?render=explicit';
    script.async = true;
    script.onload = resolve;
    script.onerror = reject;
    document.head.appendChild(script);
  });

  const prepareEnquiryForm = () => {
    if (enquirySetupPromise) return enquirySetupPromise;

    enquirySetupPromise = (async () => {
      try {
        const response = await fetch('/bachelor-enquiry/config', { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('The enquiry form could not be prepared.');
        const config = await response.json();
        recaptchaEnabled = Boolean(config.recaptcha_enabled);

        if (recaptchaEnabled) {
          await loadRecaptcha();
          await new Promise(resolve => window.grecaptcha.ready(resolve));
          recaptchaWidget = window.grecaptcha.render('heroCaptcha', { sitekey: config.recaptcha_site_key });
        }
      } catch (error) {
        // Never assume CAPTCHA is disabled when configuration could not be loaded.
        enquirySetupFailed = true;
      } finally {
        enquiryFormReady = true;
      }
    })();

    return enquirySetupPromise;
  };

  // Avoid config/network and reCAPTCHA work until a visitor intends to use the form.
  bachelorEnquiryForm.addEventListener('focusin', () => { void prepareEnquiryForm(); }, { once: true });

  bachelorEnquiryForm.addEventListener('submit', async event => {
    event.preventDefault();
    if (!enquiryFormReady) {
      setFormStatus(bachelorEnquiryForm.dataset.waitMessage);
      await prepareEnquiryForm();
    }
    if (enquirySetupFailed) {
      setFormStatus(bachelorEnquiryForm.dataset.captchaLoadError, 'error');
      return;
    }
    if (recaptchaEnabled && (!window.grecaptcha || recaptchaWidget === null)) {
      setFormStatus(bachelorEnquiryForm.dataset.captchaLoadError, 'error');
      return;
    }
    if (recaptchaEnabled && !window.grecaptcha.getResponse(recaptchaWidget)) {
      setFormStatus(bachelorEnquiryForm.dataset.captchaRequired, 'error');
      return;
    }

    submitButton.disabled = true;
    submitButton.querySelector('span').textContent = bachelorEnquiryForm.dataset.sendingLabel;
    setFormStatus('');

    try {
      const response = await fetch(bachelorEnquiryForm.action, {
        method: 'POST',
        body: new FormData(bachelorEnquiryForm),
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok) {
        const firstError = Object.values(result.errors || {}).flat()[0];
        throw new Error(firstError || result.message || 'We could not send your enquiry. Please try again.');
      }

      setFormStatus(result.message, 'success');
      bachelorEnquiryForm.reset();
      if (recaptchaEnabled) window.grecaptcha.reset(recaptchaWidget);
    } catch (error) {
      setFormStatus(error.message || bachelorEnquiryForm.dataset.submitError, 'error');
      if (recaptchaEnabled) window.grecaptcha.reset(recaptchaWidget);
    } finally {
      submitButton.disabled = false;
      submitButton.querySelector('span').textContent = submitButton.dataset.label;
    }
  });
}

document.getElementById('currentYear').textContent = new Date().getFullYear();
const preloader = document.getElementById('preloader');
const dismissPreloader = () => preloader?.classList.add('hidden');
dismissPreloader();

const dot = document.getElementById('cursorDot');
const ring = document.getElementById('cursorRing');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (finePointer && !reducedMotion && dot && ring) {
  let targetX = 0, targetY = 0, ringX = 0, ringY = 0, cursorFrame = 0;
  const animateRing = () => {
    cursorFrame = 0;
    ringX += (targetX - ringX) * 0.18;
    ringY += (targetY - ringY) * 0.18;
    ring.style.left = `${ringX}px`;
    ring.style.top = `${ringY}px`;
    if (Math.abs(targetX - ringX) > 0.5 || Math.abs(targetY - ringY) > 0.5) {
      cursorFrame = requestAnimationFrame(animateRing);
    }
  };

  window.addEventListener('mousemove', event => {
    targetX = event.clientX;
    targetY = event.clientY;
    dot.style.left = `${targetX}px`;
    dot.style.top = `${targetY}px`;
    dot.classList.add('active');
    ring.classList.add('active');
    if (!cursorFrame) cursorFrame = requestAnimationFrame(animateRing);
  }, { passive: true });
  document.addEventListener('mouseover', event => {
    if (event.target.closest?.('.hover-target')) ring.classList.add('grow');
  });
  document.addEventListener('mouseout', event => {
    if (event.target.closest?.('.hover-target')) ring.classList.remove('grow');
  });
}

const progressBar = document.getElementById('progressBar');
const navbar = document.getElementById('navbar');
let scrollFrame = 0;
const updateScrollIndicators = () => {
  scrollFrame = 0;
  const documentHeight = document.documentElement.scrollHeight - window.innerHeight;
  const progress = documentHeight > 0 ? window.scrollY / documentHeight : 0;
  progressBar.style.transform = `scaleX(${Math.max(0, Math.min(1, progress))})`;
  navbar.classList.toggle('scrolled', window.scrollY > 30);
};
window.addEventListener('scroll', () => {
  if (!scrollFrame) scrollFrame = requestAnimationFrame(updateScrollIndicators);
}, { passive: true });
updateScrollIndicators();

const revealTargets = document.querySelectorAll('.reveal, .reveal--scale, .mask, .step, .route-flow, .stepper');
if ('IntersectionObserver' in window && !reducedMotion) {
  const revealObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-visible');
      revealObserver.unobserve(entry.target);
    });
  }, { threshold: 0.15, rootMargin: '0px 0px -60px 0px' });
  revealTargets.forEach(element => revealObserver.observe(element));

  const sectionObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('section-entered');
        sectionObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });
  document.querySelectorAll('main > section').forEach(section => sectionObserver.observe(section));
} else {
  revealTargets.forEach(element => element.classList.add('is-visible'));
  document.querySelectorAll('main > section').forEach(section => section.classList.add('section-entered'));
}

document.querySelectorAll('[data-toggle-route]').forEach(top => {
  const card = top.closest('.route-card');
  const sync = () => top.setAttribute('aria-expanded', card.classList.contains('open') ? 'true' : 'false');
  top.addEventListener('click', () => { card.classList.toggle('open'); sync(); });
  top.addEventListener('keydown', event => {
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      card.classList.toggle('open');
      sync();
    }
  });
  sync();
});

// Progressive enhancement: the server renders answers open (no-JS readers
// see and reach every answer); this script collapses them for assistive
// tech the moment the accordion initializes — same runtime contract as
// before (aria-hidden + inert while collapsed, single-open toggling).
document.querySelectorAll('.faq-a').forEach(answer => {
  answer.setAttribute('aria-hidden', 'true');
  answer.setAttribute('inert', '');
});

document.querySelectorAll('[data-faq]').forEach(button => {
  button.addEventListener('click', () => {
    const item = button.closest('.faq-item');
    const answer = item?.querySelector('.faq-a');
    const wasOpen = item?.classList.contains('open') ?? false;
    if (!item || !answer) return;

    document.querySelectorAll('.faq-item.open').forEach(openItem => {
      openItem.classList.remove('open');
      openItem.querySelector('[data-faq]')?.setAttribute('aria-expanded', 'false');
      const closedAnswer = openItem.querySelector('.faq-a');
      closedAnswer?.setAttribute('aria-hidden', 'true');
      closedAnswer?.setAttribute('inert', '');
      closedAnswer?.style.removeProperty('max-height');
    });

    if (!wasOpen) {
      item.classList.add('open');
      button.setAttribute('aria-expanded', 'true');
      answer.setAttribute('aria-hidden', 'false');
      answer.removeAttribute('inert');
      answer.style.maxHeight = `${answer.scrollHeight}px`;
    }
  });
});

const catalogueRows = Array.from(document.querySelectorAll('#catalogueTable tbody tr'));
const catalogueFilters = Array.from(document.querySelectorAll('#catalogue .filter-btn'));
const catalogueCount = document.getElementById('catalogueCount');
const catalogueTotal = document.getElementById('catalogueTotal');

if (catalogueRows.length && catalogueFilters.length) {
  catalogueTotal.textContent = catalogueRows.length;

  catalogueFilters.forEach(button => {
    const filter = button.dataset.filter;
    const count = filter === 'all'
      ? catalogueRows.length
      : catalogueRows.filter(row => row.dataset.subject === filter).length;
    const countLabel = button.querySelector('.filter-count');
    if (countLabel) countLabel.textContent = count;

    button.addEventListener('click', () => {
      catalogueFilters.forEach(filterButton => {
        const selected = filterButton === button;
        filterButton.classList.toggle('active', selected);
        filterButton.setAttribute('aria-pressed', String(selected));
      });

      let visibleCount = 0;
      catalogueRows.forEach(row => {
        const visible = filter === 'all' || row.dataset.subject === filter;
        row.classList.toggle('fade-hide', !visible);
        if (visible) visibleCount += 1;
      });

      const countPrefix = catalogueCount.dataset.countPrefix || 'Showing';
      const singularLabel = catalogueCount.dataset.countSingular || 'programme';
      const pluralLabel = catalogueCount.dataset.countPlural || 'programmes';
      catalogueCount.textContent = `${countPrefix} ${visibleCount} ${visibleCount === 1 ? singularLabel : pluralLabel}`;
    });
  });
}


const bachelorNavBurger = document.getElementById('burger');
const bachelorNavLinks = document.getElementById('bachelor-nav-links');
if (bachelorNavBurger && bachelorNavLinks) {
  const setBurgerOpen = (open, options = {}) => {
    bachelorNavBurger.setAttribute('aria-expanded', open ? 'true' : 'false');
    bachelorNavBurger.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    document.body.classList.toggle('nav-open', open);
    if (open) {
      bachelorNavLinks.querySelector('a')?.focus();
    } else if (options.returnFocus) {
      bachelorNavBurger.focus();
    }
  };

  bachelorNavBurger.addEventListener('click', () => {
    setBurgerOpen(bachelorNavBurger.getAttribute('aria-expanded') !== 'true');
  });

  // Follow a navigation link, then close the panel.
  bachelorNavLinks.addEventListener('click', event => {
    if (event.target.closest('a')) setBurgerOpen(false);
  });

  // Escape dismisses the open panel and returns focus to the burger.
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && bachelorNavBurger.getAttribute('aria-expanded') === 'true') {
      setBurgerOpen(false, { returnFocus: true });
    }
  });

  // A click outside the navbar dismisses the open panel.
  document.addEventListener('click', event => {
    if (
      bachelorNavBurger.getAttribute('aria-expanded') === 'true' &&
      !event.target.closest('#navbar')
    ) {
      setBurgerOpen(false);
    }
  });

  // Reset the disclosure when the desktop navigation takes over.
  window.matchMedia('(min-width: 1200px)').addEventListener('change', event => {
    if (event.matches) setBurgerOpen(false);
  });
}
</script>
{{-- Cinematic 3D foundation: page-scoped, gated (capability checks run before
     any scene code is fetched), with a clean static fallback. --}}
<script type="module" src="{{ cached_asset('assets/js/bachelor-landing-scene.js') }}"></script>
</body>
</html>