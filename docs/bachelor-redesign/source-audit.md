# Source Audit — Bachelor Degrees UAE/GCC Landing Page (`/bachelor-degrees-uae-gcc`)

**Type:** read-only codebase audit (no production files modified; this document is the only artefact created).
**Method:** static analysis of the repository checkout at branch `arena/a0b706b7-maverick` (commit `de84e04`).
**Limits of this audit:** PHP, Composer, a database runtime and a browser are not available in this workspace, so no page was rendered, no test suite was executed, and **no live URL, screenshot or rendered browser page was inspected**. Everything below is derived from repository files only. Content stored in the database (Spatie settings rows, models) is marked as *unavailable* wherever its live value could not be read from the repository; config-file defaults and settings-migration defaults are quoted because they exist in the repository, but they are defaults — the live row may have been edited in Filament.

---

## 1. Active page / file map

### 1.1 Route chain (single, unambiguous)

| Step | Evidence |
|---|---|
| Route | `routes/web.php:34–35` — `GET /bachelor-degrees-uae-gcc` → `App\Http\Controllers\BachelorLandingPageController::show`, name `bachelor-landing-page`. Registered **before** the catch-all `/{slug}` insight route (`routes/web.php:95`), so it wins. |
| Legacy redirect | `routes/web.php:37–38` — `301` from `/assets/bachelor-landing-page.html` to the page (the physical HTML file no longer exists). |
| Enquiry endpoints | `routes/web.php:53–54` — `GET /bachelor-enquiry/config` (name `bachelor-enquiry.config`); `routes/web.php:55–57` — `POST /bachelor-enquiry` with `throttle:5,1` (name `bachelor-enquiry.submit`). |
| Controller | `app/Http/Controllers/BachelorLandingPageController.php` (75 lines) — see data flow below. |
| View | `resources/views/pages/bachelor-landing-page/index.blade.php` (1029 lines) — a **standalone full HTML document** (`<!DOCTYPE html>` … `</html>`); it does **not** extend `resources/views/layouts/app.blade.php`. |

**Ambiguity check:** exactly one GET route maps to this URL slug, with one controller method and one view. No Filament page, Livewire component, page-builder or alternate template serves this path. No ambiguity — implementation can proceed against this map.

### 1.2 Controller data flow

`BachelorLandingPageController::show()` (lines 17–74):

1. `safe_settings(BachelorLandingPageSettings::class)` → saved `content` array (Spatie settings group `bachelor_landing_page`, DB-backed).
2. `BachelorLandingPageContentDefaults::merge(BachelorLandingPageContentDefaults::all(), $settings->content)` — defaults come from `config/bachelor_landing_page/base.php` + `microcopy.php` + `remaining.php` (merged in `app/Support/BachelorLandingPageContentDefaults.php:18–26`); saved values win key-by-key, missing keys fall back to defaults, explicit empty lists are preserved.
3. `BachelorLandingPageContentSanitizer` (`app/Services/BachelorLandingPageContentSanitizer.php`, 278 lines): `resolveMediaAssets()` (lines 14–59, resolves `*_asset_id` → `MediaAsset.url`), `sanitizeContent()` (lines 61–143, filters repeaters, constrains link anchors to `BachelorLandingPageOptions`, constrains icons, normalises catalogue filters), `renderRichText()` (lines 145–278, wraps whitelisted fields with `MlpProse::inline()` → `HtmlString`).
4. `$heroBackgroundImage = media_url($pageContent['media.hero_background']) ?? <Unsplash fallback URL>` (line 30–32).
5. `$directoryData = BachelorProgrammeDirectory::get()` → `catalogueRows`, `catalogueFilters` (DB-derived; see §2.6).
6. `faqItems = data_get($pageContent, 'faq.items')`; `seo = sanitizeSeo(BachelorLandingSeoSettings)`; `testimonials = MbaMastersTestimonialsSettings`; `bachelorFeesComparison = GbpComparisonSettings` (cards passed through `settings_array()`).
7. `$universityPartners` — `GupPartnerUniversity` where `is_active`, public slug, and a usable logo, ordered by `sort_order` (lines 46–57).
8. `$accreditationLogos` — `PartnerLogo` where `type in ('accreditation','recognition')`, `is_active`, ordered by `sort_order` (lines 58–65).
9. Returns `view('pages.bachelor-landing-page.index', …)` with keys: `pageContent`, `heroBackgroundImage`, `catalogueRows`, `catalogueFilters`, `faqItems`, `seo`, `accreditationLogos`, `universityPartners`, `testimonials`, `bachelorFeesComparison` (lines 67–73).

`$homepageChrome` is **not** passed by this controller; it is injected into every view by the wildcard view composer `View::composer('*', …)` in `app/Providers/AppServiceProvider.php:86–98` from `HomepageChromeSettings` (Spatie settings, DB-backed) — used by the accreditations partial.

### 1.3 The active template and its includes (source order, `index.blade.php:733–752`)

| # | Include (line) | Partial file | Lines | Section `id` |
|---|---|---|---|---|
| 1 | `:734` | `sections/hero` | 68 | `#hero` |
| 2 | `:735` | `sections/online-bachelor-s-routes-seo-overview` | 82 | `#online-degrees-uae` |
| 3 | `:736` | `sections/accreditations` (shared) | 56 | `#accreditations` (conditional) |
| 4 | `:737` | `sections/partners-light` | 48 | `#partners` |
| 5 | `:738` | `sections/programme-overview-light` | 40 | `#programmes` |
| 6 | `:739` | `sections/programme-directory` | 62 | `#catalogue` |
| 7 | `:740` | `pages/mba-masters-landing/testimonials` (shared) | 13 | `#mlp-testimonials` |
| 8 | `:741` | `sections/route-questions-light` | 20 | `#questions` |
| 9 | `:742` | `sections/benefits-dark` | 27 | `#benefits` |
| 10 | `:743` | `sections/who-it-s-for-light` | 26 | `#audience` |
| 11 | `:744` | `sections/enrolment-process-light` | 18 | `#process` |
| 12 | `:745` | `sections/documents-required-for-admission` | 22 | `#admission-documents` |
| 13 | `:746` | `sections/cost-time-advantage` | 20 | `#cost-time-advantage` |
| 14 | `:747` | `sections/fees-comparison-dark` | 18 | `#fees` (via shared partial) |
| 15 | `:748` | `sections/route-checklist-light` | 22 | `#route-checklist` |
| 16 | `:749` | `sections/counsellor-light` | 19 | `#counsellor` |
| 17 | `:750` | `sections/faq-light` | 22 | `#faq` |
| 18 | `:751` | `sections/final-cta-dark` | 23 | `#cta` |

All section paths above are under `resources/views/pages/bachelor-landing-page/` except rows 3, 7, 14 (`resources/views/sections/accreditations.blade.php`, `resources/views/pages/mba-masters-landing/testimonials.blade.php`, which includes `resources/views/pages/global-bachelors-pathway/comparison.blade.php`).

### 1.4 Classification: active / shared / legacy / similar

- **Active production template (edit target):** `pages/bachelor-landing-page/index.blade.php` + the 16 page-local partials in `pages/bachelor-landing-page/sections/` + the 9 page-local stylesheets + 2 page-local scripts listed in §4.1.
- **Shared files used by this page that are ALSO used by other pages (changes affect them — scope carefully):**
  - `resources/views/sections/accreditations.blade.php` — also included by `pages/home.blade.php` and `pages/mba-masters-landing.blade.php`.
  - `resources/views/pages/global-bachelors-pathway/comparison.blade.php` — also included by `pages/global-bachelors-pathway.blade.php`.
  - `resources/views/pages/mba-masters-landing/testimonials.blade.php` — also included by `pages/mba-masters-landing.blade.php`.
  - `resources/views/components/voices-testimonials.blade.php` + `assets/css/voices-testimonials.css` + `assets/js/voices-testimonials.js` — shared component stack for multiple pages.
  - `HomepageChromeSettings` (accreditation labels) — shared with home/MBA pages.
- **Similar pages that must NOT be modified:** `/online-mba-masters-uae` (`pages/mba-masters-landing.blade.php`), `/global-bachelors-pathway`, the homepage, and all other Blade pages. Filament admin styling (`app/Filament/*`) must remain untouched.
- **Legacy:** the removed physical `/assets/bachelor-landing-page.html` (301 redirect only, `routes/web.php:37–38`). No second/older Bachelor template exists in the repository.
- **Not present:** no Livewire components on this page (server-rendered Blade only; confirmed by `BachelorLandingPageTest::test_bachelor_landing_page_is_server_rendered_at_its_approved_url` and the absence of any `<livewire:` tag in the template). Filament is present only as admin editors for the settings (§4.5).

### 1.5 Content-source configuration

| Layer | File | Role |
|---|---|---|
| Canonical default copy | `config/bachelor_landing_page/base.php` (189 lines) | Full default copy for every section. |
| UI labels (defaults) | `config/bachelor_landing_page/microcopy.php` (34 lines) | `ui.eyebrows.*`, `ui.actions.*`. |
| UI labels (defaults) | `config/bachelor_landing_page/remaining.php` (148 lines) | `ui.hero_form_kicker`, `ui.hero_graphic`, `ui.hero_points`, `ui.overview_graphic`, `ui.overview_guide`, `ui.overview_routes`, `ui.overview_footer`, `ui.prior_study`, `ui.form_copy`, `ui.catalogue_ui`, `ui.chrome`. |
| Merge helper | `app/Support/BachelorLandingPageContentDefaults.php` | `all()` requires the three config files; `merge()` fills missing keys from defaults. |
| Saved overrides (DB) | `App\Settings\BachelorLandingPageSettings` → `settings` table, group `bachelor_landing_page`, key `content` | Filament edits land here; unavailable locally. |
| Settings seed (repo) | `database/settings/2026_12_07_180000_create_bachelor_landing_page_settings.php` (+ `…180200`, `…180300`, `…180400`, `…180500`) | Writes the default content into the settings table on migrate; values may have been edited since. |
| SEO defaults (repo) | `database/settings/2026_12_07_180100_create_bachelor_landing_seo_settings.php` | Default `meta_title`, `meta_description`, `robots`, OG/Twitter fields. |
| Fee comparison (DB) | `App\Settings\GbpComparisonSettings` → group `gbp_comparison`; defaults seeded by `database/settings/2026_08_21_203000_create_gbp_page_settings.php:184–240` | Cards + callout for `#fees`. |
| Testimonials (DB) | `App\Settings\MbaMastersTestimonialsSettings` (group `mba_masters_testimonials`) + `OurStoryTestimonial` model rows | Section copy and quotes. |
| Catalogue (DB) | `app/Services/BachelorProgrammeDirectory.php` over `Program` / `ProgramCategory` / `UniversityPartner` | Rows and filter counts. |

**Reading rule used throughout §2:** each string below is rendered as `data_get($pageContent, '<key>', '<default>')` (or an equivalent Blade expression). The quoted text is the **default that exists in the repository**; if an administrator saved an override, the live value differs and is *unavailable* to this audit. The dynamic Blade key is the content source of record — no value has been rewritten, summarised or invented here.

---

## 2. Exact top-to-bottom content inventory

### 2.0 Page chrome before `<main>` (`index.blade.php`)

| Area | Lines | Source type | Content (repository default, verbatim) |
|---|---|---|---|
| Motion gate script | 6–10 | hardcoded JS | Adds `js-motion` class only when `IntersectionObserver` exists and `prefers-reduced-motion` is not `reduce`. |
| `<head>` SEO | 16–55 | DB settings (`BachelorLandingSeoSettings`) with hardcoded fallbacks | `<title>`: `$seo->meta_title` fallback `Bachelor’s Degrees in UAE & GCC | Maverick Business Academy`; description fallback `Compare UAE and GCC bachelor’s routes: Rushford’s online BBA, GAU’s North Cyprus BSc options, entry guidance, documents and fee details.`; `robots` fallback `index, follow`; canonical `route('bachelor-landing-page')`; OG/Twitter fields with `og_image_url`/`twitter_image_url` fallback `https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1200&q=80&auto=format&fit=crop`; two JSON-LD blocks: `WebPage` (name/description/url/inLanguage) and `BreadcrumbList` (Home → Bachelor’s Degrees UAE & GCC). |
| Hero preload | 56 | controller-passed | `<link rel="preload" as="image" href="{{ $heroBackgroundImage }}" fetchpriority="high">`. |
| Fonts | 57–59 | hardcoded CDN links | preconnect `fonts.googleapis.com`, `fonts.gstatic.com`; Poppins weights 300;400;500;600;700. |
| Page CSS/JS links | 61–66, 656–659 | hardcoded via `cached_asset()` | See §4.1. |
| Inline `<style>` token/component block | 68–655 | hardcoded | Design tokens + all base components (§3). |
| SVG sprite | 663–696 | hardcoded | Inline `<symbol>` icons: `i-cap`, `i-shield`, `i-novisa`, `i-calendar`, `i-building`, `i-cert`, `i-briefcase`, `i-book`, `i-award`, `i-layers`, `i-chat`, `i-pie`, `i-trending`, `i-coins`, `i-users`, `i-laptop`, `i-doc-stack`, `i-message`, `i-phone`, `i-file-check`, `i-rocket`, `i-wallet`, `i-scales`, `i-stamp`, `i-x-circle`, `i-pin`, `i-globe`, `i-whatsapp`, `i-arrow`. |
| Custom cursor | 697–698 + inline JS 877–900 | hardcoded | `#cursorDot`, `#cursorRing` (fine-pointer + no reduced-motion only). |
| Preloader | 700–703 | settings (`ui.chrome.*`, `remaining.php:114–117`) | `MAVERICK` `BUSINESS` `ACADEMY` + bar. Dismissed immediately by inline script (line 873–874). |
| Scroll progress bar | 705 | hardcoded | `#progressBar`. |
| Topbar marquee | 707–712 | settings (`ui.chrome.marquee`, `remaining.php:122`) | `Compare online and on-campus bachelor’s routes for the UAE and GCC.` (rendered twice, animated). |
| Navbar | 714–731 | mixed | Logo `<img src="{{ asset('assets/images/logo.png') }}" alt="Maverick Business Academy Logo">` (`ui.chrome.logo_alt`); nav links (settings `ui.chrome.nav_*`): `Partners`→`#partners`, `Courses`→`#programmes`, `Documents`→`#admission-documents`, `Fees`→`#fees`, `Checklist`→`#route-checklist`, `FAQ`→`#faq`; CTA `Enquire`→`#hero-enquiry` (`ui.chrome.nav_cta`); burger button (`aria-expanded`, `aria-controls="bachelor-nav-links"`). |

### 2.1 §1 — Hero (`sections/hero.blade.php:1–68`, `#hero`)

- **Source type:** all copy settings-merged (`pageContent` defaults in `base.php:18–23` and `remaining.php`); image controller-passed with settings/DB resolution.
- **Background:** `<img src="{{ $heroBackgroundImage }}" alt="{{ media.hero_background_alt, default 'Dubai skyline' }}" width="1600" height="1000" loading="eager" fetchpriority="high">`. `$heroBackgroundImage` = `media.hero_background` (may be a `MediaAsset` id resolved by the sanitizer) with repository fallback `https://plus.unsplash.com/premium_photo-1682075199514-0cf57960bfa5?q=80&w=1600&auto=format&fit=crop` (`BachelorLandingPageController.php:30–32`). *Live configured value: unavailable.*
- **Decorative layer** (`aria-hidden`, lines 8–21): halo, two orbits, eclipse, folio card with seal icon `#i-cert`, folio title `BACHELOR'S` (`ui.hero_graphic.title`), foot line `UAE · GCC · ONLINE` (`ui.hero_graphic.location_line`), two sparks.
- **H1** (line 24, `hero.heading`): `Bachelor’s degree routes for students in the UAE and GCC`
- **Subheading** (line 25, `hero.subheading`): `Explore Rushford’s online BBA and selected BSc programmes listed by Girne American University. Compare subject areas, study arrangements and entry information, then speak with admissions about the details that matter to you.`
- **Highlights list** (lines 26–31, `ul.hero__points` aria-label `What you can compare`; icons `ui.hero_points.*` in `remaining.php:10–14`):
  1. `Online BBA with live lectures` (`#i-laptop`)
  2. `Five GAU BSc titles to explore` (`#i-book`)
  3. `Programme-specific entry and study details` (`#i-calendar`)
  4. `Current fees and application documents` (`#i-file-check`)
- **Actions** (lines 32–35): `Ask about a programme` → `#hero-enquiry` (`ui.actions.hero_primary`); `Compare programmes` → `#programmes` (`ui.actions.hero_secondary`).
- **Form panel** `#hero-enquiry` (lines 38–65), class `hero-enquiry form-panel card-3d`:
  - Kicker (line 39, `ui.hero_form_kicker`): `Talk with admissions`
  - H2 (line 40, `hero.form_heading`): `Get guidance on your bachelor’s options`
  - Intro (line 41, `hero.form_intro`): `Tell us what you’re looking for. An admissions adviser can help you identify the right questions about programme details, entry and fees.`
  - `<form id="heroEnquiryForm" action="{{ route('bachelor-enquiry.submit') }}" method="post">` (line 42) with data-attributes sourced from `ui.form_copy.*`: `wait_message` `Please wait while the enquiry form is prepared.`, `captcha_load_error` `The security check could not load. Refresh the page and try again.`, `captcha_required` `Complete the security check before sending your enquiry.`, `sending_label` `Sending…`, `submit_error` `We could not send your enquiry. Please try again.`; `@csrf` (line 43).

**Form fields (complete contract — values/labels from `ui.form_copy.*`, `remaining.php:66–95`; markup `hero.blade.php:49–63`):**

| `name` | Element | Label (default) | Placeholder (default) | Required | Line |
|---|---|---|---|---|---|
| `name` | text, autocomplete `name`, maxlength 100 | `Full name` | `Your name` | yes | 49 |
| `phone` | tel, autocomplete `tel`, maxlength 30 | `Phone or WhatsApp` | `+971…` | yes | 51 |
| `email` | email, autocomplete `email`, maxlength 150 | `Email` | `you@example.com` | yes | 52 |
| `country` | text, autocomplete `country-name`, maxlength 100 | `Country` | `Where are you based?` | no | 55 |
| `program` | select | `Program` | option `Select` | no | 56 |

`program` options (value = label source `ui.form_copy.programme_*`): `BBA (Rushford)` / `BSc (GAU)` / `BA Global Business (UWS listing)` / `Top-up route` / `Help me choose` (label `Not sure yet`).

| `start_timeline` | select | `How soon you want to start?` | options: `not-decided` `Not decided` (selected), `1-3-months` `1–3 months`, `3-6-months` `3–6 months`, `more-than-6-months` `More than 6 months` | no | 58 |
| `website` | hidden-by-attr honeypot text input, `tabindex="-1"`, label `Leave this field empty` (`aria-hidden` wrapper) | | | no | 60 |
| `g-recaptcha-response` | rendered into `#heroCaptcha` div (line 59) when enabled | | | no | 59 |

- Submit (line 61): `Send my enquiry` (`ui.actions.form_submit`) with `#i-arrow`.
- Privacy line (line 62): `We’ll use your details to respond to this enquiry. Read our` + link `Privacy Policy` → `/privacy-policy` (`ui.form_copy.privacy_*`).
- Status (line 63): `<p id="heroFormStatus" role="status" aria-live="polite">`.

### 2.2 §2 — SEO overview (`sections/online-bachelor-s-routes-seo-overview.blade.php:1–82`, `#online-degrees-uae`)

- **Source type:** all settings-merged; defaults in `base.php:24–28` (heading/intro/secondary) and `remaining.php:16–56` (graphic, guide, routes, footer, actions).
- Eyebrow (`ui.eyebrows.overview`, `microcopy.php:6`): `Explore your options`
- H2 (line 6, `overview.heading`): `Bachelor’s degree options for UAE and GCC students`
- Intro (line 7, `overview.intro`): `Explore an online BBA from Rushford alongside selected BSc programmes listed by Girne American University (GAU) in North Cyprus. Compare subject options, study arrangements and entry information, then confirm the current details for your preferred programme directly with its awarding institution.`
- Secondary (line 8, `overview.secondary`): `Your best-fit route depends on your academic background, interests and plans. A UWS partner listing also names BA Global Business (Level 9), while applicants with previous study can ask about top-up eligibility. Confirm the award, delivery arrangements and entry decision with the relevant institution before applying.`
- **Decorative degree model** (lines 10–31, `role="img"`): aria-label `Three-dimensional illustration of a university degree credential connected to study destinations across the Gulf`; overline `A degree journey, made clear`; credential `YOUR` / `DEGREE`; issuer `Compare the awarding institution` + `Check programme-specific details`; caption `Explore bachelor’s routes available to students in the UAE and GCC.`; city nodes `Dubai`, `Riyadh`, `Doha`, `Muscat` (`ui.overview_graphic.*`).
- **Four-question guide** (lines 33–45, `ui.overview_guide.*`): kicker `Your degree checklist`; H3 `What to compare before choosing a bachelor’s programme`; intro `Use these four questions to assess which route best fits your goals, schedule and academic background.`; list items — **each carries a decorative `<span>` counter (lines 40–43, see §5)**:
  - `Award and university`: `confirm the awarding institution and exact degree title.`
  - `Study format`: `ask about live classes, weekly workload, assessments and student support.`
  - `Entry route`: `have diplomas, HNDs or previous credits checked against the university's requirements.`
  - `Total cost`: `request the full fee and instalment plan in writing before you enrol.`
- CTA row (lines 47–50): `Compare degree routes` → `#programmes` (`ui.actions.overview_primary`); text link `Review route details` → `#route-checklist` (`ui.actions.overview_secondary`).
- **Three route cards** (lines 52–72, `ui.overview_routes.*`) — **each shows a decorative `study-route-card__number` `01`/`02`/`03` (lines 54, 61, 68; see §5)**:
  1. Icon `#i-briefcase` — `Online BBA in the UAE` / `Explore Rushford Business School’s online BBA, delivered with live lectures and listed at 20–24 months. Ask Rushford or admissions to confirm the current specialisation choices, programme length and entry requirements for your intake.` / link `View the BBA route` → `#programmes`
  2. Icon `#i-book` — `GAU BSc programmes` / `Review the GAU BSc titles in the catalogue. Business & Economics faculty programmes require classroom attendance; confirm location, duration, entry and intake availability for your chosen degree with GAU.` / link `Browse the programme catalogue` → `#catalogue`
  3. Icon `#i-layers` — `Additional award and top-up enquiries` / `A UWS partner listing names BA Global Business (Level 9), but does not establish it as a BA (Hons) route or confirm current delivery details. Ask UWS to verify the exact award and arrangement. Diploma, HND and university-credit holders can also request an individual top-up review.` / link (line 72, `ui.overview_routes.additional_link`) `Check routes and entry points` → `#programmes`
- Closing callout (lines 76–80, `ui.overview_footer.*`): `#i-shield` + `Comparing a bachelor’s route in the UAE or GCC?` `Check the awarding institution, exact programme, study format, entry requirements, full fee and refund terms in writing before you decide.` + link `Review route details` → `#route-checklist`.

### 2.3 §3 — Accreditations (`resources/views/sections/accreditations.blade.php:1–56`, `#accreditations`, conditional)

- **Conditional:** renders only `@if($accreditationLogos->isNotEmpty())` (line 5). `$accreditationLogos` = `PartnerLogo` rows (`type in ('accreditation','recognition')`, `is_active`) from the controller — **DB rows, unavailable locally**; each card: `<img src="{{ media_url($logo->logo_url) }}" alt="{{ $logo->name }}" loading="lazy">`.
- **Source type:** header labels come from `$homepageChrome` (`HomepageChromeSettings`, injected by the wildcard composer; DB-backed — **values unavailable**): `accred_label`, `accred_heading_line1`, `accred_heading_line2`, `accred_subtitle`, `accred_trust` (lines 14, 20, 26, 32, 49). Section `aria-label`: `Accreditations, Partnerships & Recognitions` (line 7).
- **Slider:** track gains `data-bachelor-logo-slider` when `$bachelorLanding` is true (line 38); `bachelor-landing-motion.js` clones children for a seamless loop when motion is allowed.
- Test lock: `BachelorLandingPageTest` asserts `id="accreditations"` appears exactly once, appears after `#online-degrees-uae` and before `#partners`, and that `accred-card reveal card-3d` (the old card class) does **not** appear.

### 2.4 §4 — Partners (`sections/partners-light.blade.php:1–48`, `#partners`)

- Eyebrow (`ui.eyebrows.partners`): `Named study routes`
- H2 (line 14, `partners.heading`): `Universities and programme providers`
- Intro (line 15, `partners.intro`): `These institutions are associated with the routes featured here. Before applying, confirm the awarding body, exact qualification and current delivery arrangements for your chosen programme.`
- **Loop** `@foreach(data_get($pageContent, 'partners.cards', []))` (line 17) — **4 default cards** (`base.php:29–38`); test asserts **exactly 4** cards with class `partner-university-card reveal card-3d`. Per card (lines 17–31): optional logo — `settings_media_url($card,'logo_url')` else a fuzzy name-match against `$universityPartners` (`GupPartnerUniversity`, DB) → `<img … alt="{title} logo" width="500" height="160">`; if matched, the `<h3>` is suppressed (logo carries the name); else icon badge `#i-{icon}` + `<h3>`; `<p>` description; `<a class="tag">` link.
  1. `briefcase` — **Rushford Business School** — `Online BBA route. Review its study format, specialisations and entry details in the programme section.` — `Review the BBA route` → `#programmes`
  2. `book` — **Girne American University** — `BSc titles listed by GAU in North Cyprus. Confirm each programme’s delivery, duration, attendance and entry details with the university.` — `Review the BSc route` → `#programmes`
  3. `award` — **University of the West of Scotland** — `A partner listing names BA Global Business (Level 9). It does not confirm this as a BA (Hons) award or establish the current delivery arrangement. Verify the exact qualification with UWS before applying.` — `Review the award note` → `#programmes`
  4. `layers` — **Diploma and top-up pathways** — `Previous diploma, HND and university-credit holders can ask for an individual document and entry review before applying.` — `See document checklist` → `#admission-documents`
- Decorative orbit rings (lines 2–8, `aria-hidden`).

### 2.5 §5 — Programme overview (`sections/programme-overview-light.blade.php:1–40`, `#programmes`)

- Eyebrow (`ui.eyebrows.programmes`): `Programme options`
- H2 (line 6, `programmes.heading`): `Compare bachelor’s and top-up options`
- Intro (line 7, `programmes.intro`): `Start with the Rushford BBA and GAU BSc options, then explore the additional BA listing and top-up enquiries. Programme availability, entry criteria and delivery arrangements vary, so confirm the current specification with the awarding institution.`
- **Route flow strip** (lines 9–12): `@foreach(programmes.routes)` renders a `flow-node` per route with icon + `flow_label`.
- **Route cards** (lines 15–30): same loop — header with icon + `<h3>{title}</h3>` + `<div class="uni">{subtitle}</div>` + `+` toggle (`data-toggle-route`, inline JS toggles `.open`); body `<p class="desc">{description}</p>`; tags `@foreach(tags)` `<span>{text}</span>`. Four routes (`base.php:39–48`):
  1. `briefcase` / flow `Online BBA` — `BBA, Rushford Business School (Switzerland)` — sub `Online with live lectures · listed at 20–24 months` — desc `Study the Rushford BBA online from the UAE, with live lectures. The route is listed at 20–24 months; ask Rushford or admissions to confirm the current duration, specialisation options and entry requirements for your intake.` — tags: `Business Administration`, `Marketing`, `Finance`, `Human Resource Management`, `Management Information Systems`, `Hospitality & Tourism Management`, `Project Management`
  2. `book` / flow `GAU BSc` — `BSc, Girne American University (North Cyprus)` — sub `GAU programmes · confirm study location and format` — desc `GAU’s BSc options are campus-based in North Cyprus. Programme title, duration, attendance and entry terms depend on the specific degree; request the current programme specification and written entry decision from GAU before planning your application.` — tags: `Programme-specific format`, `Confirm with GAU`
  3. `award` / flow `BA listing` — `BA Global Business (Level 9), UWS listing` — sub `Award and delivery details to confirm` — desc `UWS partner information lists BA Global Business (Level 9). The listing does not confirm a BA (Hons) award or current delivery details. Ask UWS for the current programme specification and entry requirements before applying.` — tags: `BA Global Business (Level 9) listing`, `Not confirmed as BA (Hons)`
  4. `layers` / flow `Top-up enquiry` — `Top-up routes for eligible prior study` — sub `Diploma, HND and university-credit holders` — desc `Applicants with prior diploma, HND or university study can ask about a top-up pathway. Eligibility, credit accepted, qualification title and awarding institution depend on an individual review; request written confirmation before applying.` — tags: `Individual document review`, `Entry depends on prior study`
- **Prior study sub-block** (lines 32–37, `ui.prior_study.*`, `remaining.php:57–64`): H3 `Prior study and top-up enquiries`; three checker cards: `Diploma or HND` / `Share your award certificate, transcript and course details. The relevant institution must confirm whether your qualification fits a listed route.`; `University credits` / `Provide official transcripts and module information for individual review. Any credit transfer or advanced entry must be confirmed in writing by the awarding institution.`; `Before you proceed` / `Ask for the exact qualification title, awarding institution, remaining study requirements, fees and refund terms in writing.`

### 2.6 §6 — Programme directory (`sections/programme-directory.blade.php:1–62`, `#catalogue`, dark)

- Eyebrow (`ui.eyebrows.catalogue`): `Programme directory`
- H2 (line 9, `catalogue.heading`): `Find your programme by subject`
- Intro (line 10, `catalogue.intro`): `Explore Rushford’s listed BBA specialisations and five BSc titles in GAU programme materials. Availability and entry terms may vary by intake. A UWS partner listing also names BA Global Business (Level 9); ask UWS to confirm its award and delivery details.`
- **Index counter** (lines 15–18): `<span id="catalogueTotal">{{ count($catalogueRows) }}</span>` + `programme` / `listings` (`ui.catalogue_ui.index_*`) — **a genuine count, not a decorative counter**.
- **Sidebar filters** (lines 21–33): `Browse subjects` / `Select one to filter`; button `All subjects` with `.filter-count`; loop `@foreach($catalogueFilters)` one button per subject with label + count — **both derived from the DB at request time**; note `Course availability is set by each institution. Confirm the current programme and intake before applying.`
- **Results** (lines 35–59): eyebrow `Browse the listings`; H3 `Programme catalogue`; live count `<span id="catalogueCount" role="status" aria-live="polite">` with data-attrs `Showing` / `programme` / `programmes`; table `#catalogueTable` with columns `Programme` / `Institution` / `Subject area`, rows from `@foreach($catalogueRows as $row)` → `<tr data-subject>` + three `<td>`s; footnote `Programme titles are listed for comparison; confirm current availability, award details and entry requirements with the institution.`
- **Catalogue data path (important):** rows come from `BachelorProgrammeDirectory::get()` (`app/Services/BachelorProgrammeDirectory.php:20–37`): `Program` where `is_active = true`, category slug in `ProgramCategory::BACHELOR_SLUG` / `BACHELORS_SLUG`, `hasPublicSlug()`, eager-loaded `programCategory` + `universityPartner`, ordered `sort_order`, `title`; `subject` derived by keyword match (lines 61–74); filter order fixed by `BachelorLandingPageOptions::subjectFilters()` (9 labels: `Business management`, `Marketing`, `Finance & accounting`, `Economics`, `Human resources`, `IT & information systems`, `Hospitality & tourism`, `Psychology`, `Other subjects`). **Row content and row count are DB-dependent and unavailable in this repository** — the audit does not assert a rendered row count.
- Note: `base.php:49–66` also defines 13 default `catalogue.rows`, but the controller passes the DB directory instead; the test proves settings rows are not rendered (`assertDontSee('Managed catalogue listing')`). The defaults exist only as an admin-editing fallback inside the settings schema.

### 2.7 §7 — Testimonials (`pages/mba-masters-landing/testimonials.blade.php:1–13`, `#mlp-testimonials`, shared)

- Thin wrapper: `<x-voices-testimonials :page="TestimonialPages::MBA_MASTERS_LANDING" id="mlp-testimonials" :label="$testimonials->label" :heading="$testimonials->heading" :intro="$testimonials->intro" :stack-caption="$testimonials->stack_caption" :show="(bool)($testimonials->show_section ?? true)">`.
- **Source type:** DB — `MbaMastersTestimonialsSettings` (label/heading/intro/stack_caption/show_section) and `OurStoryTestimonial` rows whose `pages` contain `MBA_MASTERS_LANDING` (name, role, quote, photo). **Live values unavailable.** Repository seed defaults (`database/settings/2026_08_23_215000_create_mba_masters_testimonials_settings.php`): label `Student voices`, heading `What working professionals say`, intro `Placeholders until graduate permission — then we swap in verified quotes from Our Story testimonials.` — later migrations (`2026_08_24_…` through `2026_09_22_…`) revise this copy, so treat the migration chain, not the first file, as the default of record.
- Component `components/voices-testimonials.blade.php`: pushes `voices-testimonials.css` / `voices-testimonials.js` (already linked by the page head too); renders intro (`archive-voices__label/heading/intro-copy`), portrait stack (`aria-hidden`), quote cards with `data-testimonial-prev/next/toggle` controls. Test asserts the section id appears exactly once and after `#programmes`, and that `data-testimonial-prev/next/toggle` exist.

### 2.8 §8 — Route questions (`sections/route-questions-light.blade.php:1–20`, `#questions`)

- Eyebrow (`ui.eyebrows.questions`): `Before you choose`
- H2 (line 6, `questions.heading`): `Questions about the bachelor’s routes`
- **Loop** `questions.items` (line 8) — **6 default items** (`base.php:68–78`); each card: icon badge `#i-{icon}`, `<h3>{question}</h3>`, `<p>{answer}</p>`, optional link. **Cards are numbered `01`–`06` by CSS counter — see §5.**
  1. `laptop` — `What is the difference between the two routes?` — `Rushford describes its BBA as online with live lectures. GAU’s Business & Economics faculty requires classroom attendance; confirm the format and timetable for your selected degree with the university.`
  2. `calendar` — `How long are the listed routes?` — `Rushford lists its online BBA at 20–24 months. GAU duration varies by degree; request the current programme specification and intake schedule directly from the university.`
  3. `file-check` — `What entry information is listed?` — `Entry requirements are set by each awarding institution and may vary by programme. Request a written assessment of your qualifications and English-language evidence for your selected route.`
  4. `doc-stack` — `Which documents should I prepare?` — `Start with the personal and academic documents in the checklist. Campus or visa-stage documents may also apply to the GAU route.` — link `View the documents checklist` → `#admission-documents`
  5. `coins` — `How do I compare fees?` — `Request a current itemised quote for your route and intake. Check which charges, instalments and refund terms are included.` — link `Review fee guidance` → `#fees`
  6. `message` — `Can I ask admissions to check my previous study?` — `Yes. Share your transcript and qualification documents so the relevant team can review them against the route’s entry requirements. Any decision should be confirmed in writing.`

### 2.9 §9 — Benefits (`sections/benefits-dark.blade.php:1–27`, `#benefits`, dark)

- Eyebrow (`ui.eyebrows.benefits`): `Compare what matters`
- H2 (line 6, `benefits.heading`): `Choose a programme that fits your plans`
- Intro (line 7, `benefits.intro`): `Compare study format, duration and entry requirements alongside fees, location and your other commitments.`
- **Loop** `benefits.cards` (line 9) — **3 default cards** (`base.php:79–91`), each `stat-card` with icon, `<h3>`, `<p>`, optional CTA:
  1. `laptop` — `Study format` — `Rushford describes its BBA as online with live lectures. GAU Business & Economics faculty rules require classroom attendance; confirm the study location and attendance terms for your selected programme with the university.` (no link)
  2. `calendar` — `Time commitment` — `Review the stated route durations side by side, then ask admissions how the programme schedule and assessment pattern apply to your intake.` — `Compare durations` → `#cost-time-advantage`
  3. `file-check` — `Application clarity` — `Get route-specific entry decisions, document requirements, fee details and refund terms in writing before you decide.` — `Review the checklist` → `#admission-documents`
- Callout (lines 19–25): `Compare like with like.` + `Check the exact award, study schedule, entry requirements and full fee for your chosen programme and intake.` + `See what to confirm` → `#route-checklist` (`benefits.callout_*`).

### 2.10 §10 — Who it’s for (`sections/who-it-s-for-light.blade.php:1–26`, `#audience`)

- Eyebrow (`ui.eyebrows.audience`): `Find a route that suits you`
- H2 (line 5, `audience.heading`): `Options for different study goals`
- **Images** (lines 6–12, settings `media.audience_one/two/three` with alt text defaults `Students discussing study options` / `Working professional reviewing study information` / `Applicant reviewing academic documents`); repository Unsplash fallbacks `photo-1523240795612-9a054b0db644`, `photo-1519389950473-47ba0277781c`, `photo-1600880292203-757bb62b4baf` (each `?w=600&q=80&auto=format&fit=crop`). *Configured values: unavailable.*
- **Loop** `audience.cards` (line 14) — **3 default cards** (`base.php:92–99`): each image + `<h3>` + `<p>` + button link (default `#programmes`):
  1. `School leavers and families` — `Compare Rushford’s online BBA with GAU’s BSc titles. Ask about entry criteria, study location and documents for the programme you are considering.` — `Compare the routes` → `#programmes`
  2. `Working professionals` — `Compare the Rushford BBA’s online lectures with classroom attendance for GAU Business & Economics programmes. Check the weekly schedule and location against your work commitments.` — `Review study formats` → `#programmes`
  3. `Diploma, HND and credit holders` — `Share your previous award and transcripts for an individual entry review. Ask which documents are needed and wait for the outcome in writing.` — `View the document checklist` → `#admission-documents`

### 2.11 §11 — Enrolment process (`sections/enrolment-process-light.blade.php:1–18`, `#process`)

- Eyebrow (`ui.eyebrows.process`): `Application steps`
- H2 (line 5, `process.heading`): `How to compare and apply`
- **Stepper loop** `process.steps` (line 7) — **4 steps** (`base.php:100–108`); icon in circle (no numeric label), `<h3>` + `<p>`:
  1. `message` — `Share your route preference` — `Tell admissions which programme you are considering, where you plan to study and what you have previously completed.`
  2. `file-check` — `Provide the relevant documents` — `Use the checklist below as a starting point. The final document list depends on your track and is confirmed in your written offer.`
  3. `coins` — `Review the written plan` — `Check the programme, awarding institution, delivery format, entry decision, fees, instalments and refund terms before you decide.`
  4. `rocket` — `Proceed only when details are clear` — `Admissions can explain the next application steps for the route you select. Ask for any route-specific requirement you are unsure about in writing.`
- Sub-heading (line 11, `process.audience_heading`): `Who may apply` + **loop** `process.audience_cards` (line 12) — **3 cards** (`base.php:109–114`): `School leavers` — `Ask about entry requirements for the online BBA or your selected GAU BSc programme.`; `Applicants comparing online and campus study` — `Check location, attendance and weekly study expectations for each route.`; `Applicants with prior study` — `Provide transcripts and award documents for an individual route review.`

### 2.12 §12 — Documents required (`sections/documents-required-for-admission.blade.php:1–22`, `#admission-documents`)

- Eyebrow (`ui.eyebrows.documents`): `Admissions checklist`
- H2 (line 5, `documents.heading`): `Documents Required for Admission`
- Intro (line 6, `documents.intro`): `Use this as a preparation checklist. Your written offer confirms the final documents for your chosen route.`
- **Loop** `documents.groups` (line 8) — **3 groups** (`base.php:115–124`); each card: **decorative number `{{ $group['number'] }}` (line 10, `01`/`02`/`03` — see §5)**, `<h3>{title}` + optional `<small>{qualifier}</small>`, `<ul>` of `{text}` items:
  1. `01` **Personal documents** — `Passport copy`, `Passport-size photograph`, `Emirates ID copy, if applicable`, `Updated CV, if applicable`
  2. `02` **Academic documents** — `High school / Grade 12 certificate or equivalent`, `Transcripts / mark sheets`, `Previous diploma documents, if applicable`, `English evidence, if required`
  3. `03` **On-campus / visa stage** (qualifier `GAU track only`) — `Financial proof, if required`, `Accommodation details, if required`, `Travel insurance, if required`, `Medical documents, if required`, `Documents requested by the embassy or university`
- Fine print (line 20, `documents.note`): `The final list is confirmed in your written offer — requirements vary by track.`

### 2.13 §13 — Cost & time advantage (`sections/cost-time-advantage.blade.php:1–20`, `#cost-time-advantage`, dark)

- Eyebrow (`ui.eyebrows.value`): `Compare the commitment`
- H2 (line 6, `value.heading`): `Compare cost and study duration`
- Intro (line 7, `value.intro`): `Study duration and total fees vary by programme and intake. Compare current information from each institution before deciding which route to pursue.`
- **Loop** `value.cards` (line 9) — **3 cards** (`base.php:125–133`), each `<span class="bachelor-value-card__label">` + `<h3>` + `<p>` + optional link:
  1. Label `TIME` — `Compare stated durations` — `Rushford lists its online BBA at 20–24 months. GAU duration depends on the specific degree; compare each current study plan rather than assuming the same timeline across programmes.`
  2. Label `COST` — `Ask for the full fee plan` — `Request a written quotation covering tuition, registration, VAT where applicable, project or attestation costs, instalments and refund terms.` — `Review Fees` → `#fees`
  3. Label `FLEXIBILITY` — `Online or on campus` — `Study the Rushford BBA online from the UAE/GCC. For GAU, confirm the programme’s location and classroom attendance requirements with the university before planning travel.`

### 2.14 §14 — Fees comparison (`sections/fees-comparison-dark.blade.php:1–18`, `#fees`, dark — shared partial)

- **Mechanism (lines 2–11):** clones `$bachelorFeesComparison` (`GbpComparisonSettings`), applies optional overrides from `data_get($pageContent, 'fees_comparison')` for keys `heading`, `cards`, `callout_label`, `callout_value`, `callout_description` — **this key has no config default** (absent from `base.php`), so it exists only if saved in the settings row (*unavailable*).
- Then `@include('pages.global-bachelors-pathway.comparison', ['comparison' => …, 'comparisonHeading' => data_get($pageContent,'fees_comparison.heading', "Bachelor's Degree Fees in UAE & GCC: Compare Study Costs"), 'comparisonEyebrow' => data_get($pageContent,'ui.eyebrows.fees','Fees and payment details'), 'bachelorFeesSection' => true])`.
- **Shared partial** `pages/global-bachelors-pathway/comparison.blade.php` (113 lines): when `$bachelorFeesSection` is true renders `<section class="gbp-comparison gbp-comparison--bachelor theme-dark" id="fees" aria-label="Bachelor fees and pathway comparison" data-testid="gbp-comparison">`; eyebrow; H2 via `rich_html()`; card grid from `$comparison->cards` (title, duration, bullets, tagline, price panel single/rows, `is_recommended` badge) as `data-testid="gbp-comparison-card-{n}"`; callout (`callout_label` / `callout_value` / `callout_description`) as `data-testid="gbp-comparison-callout"`. Section only renders when heading, cards or callout are present (`$showComparison`, lines 8–9).
- **Content source:** `GbpComparisonSettings` (group `gbp_comparison`) — **DB, live values unavailable**. Repository defaults: `database/settings/2026_08_21_203000_create_gbp_page_settings.php:184–240` — heading `<p>Compare the Traditional Route with Maverick's <em>Smart Bachelor's Pathway</em></p>` (the Bachelor page overrides the heading with its own default, above), `cards` array (lines 185–237), callout `TIME SAVING` / `Up to 12 Months (Hungary)` / `<p>A smarter pathway for students and parents seeking lower cost, reduced duration.</p>`. The feature test (with migrations applied) asserts the rendered card titles `Traditional Route`, `Maverick Hybrid / Online Route`, `Maverick On-Campus Route` and the figure `EUR 58,000` — those are migration-seeded values; a live admin edit would change them and cannot be detected here.
- **Note:** the shared partial is also used by `/global-bachelors-pathway` in light mode — any edit must keep the `$bachelorFeesSection` branch behaviour identical for that page.

### 2.15 §15 — Route checklist (`sections/route-checklist-light.blade.php:1–22`, `#route-checklist`)

- Eyebrow (`ui.eyebrows.checklist`): `Before you apply`
- H2 (line 5, `checklist.heading`): `What to confirm for your bachelor’s route`
- Intro (line 6, `checklist.intro`): `Admissions support covers programme information, application documents and fee details for the listed routes. For requirements outside those areas, contact the relevant organisation directly.`
- **Loop** `checklist.items` (line 8) — **4 items** (`base.php:151–160`); each card: **decorative index `sprintf('%02d', $loop->iteration)` → `01`–`04` (line 11, see §5)**, checkmark SVG, `<h3>{title}</h3>`, copy `{text}`:
  1. `Programme and awarding body` — `Confirm the exact programme title, awarding institution and qualification stated in your application documents.`
  2. `Study format and location` — `Confirm whether your selected route is online or on campus, its duration, attendance expectations and study location.`
  3. `Entry and documents` — `Ask for an individual entry decision and the final document list in your written offer.`
  4. `Fees and terms` — `Request the itemised fee plan, payment schedule and refund terms before you enrol.`

### 2.16 §16 — Counsellor (`sections/counsellor-light.blade.php:1–19`, `#counsellor`)

- Eyebrow (`ui.eyebrows.counsellor`): `Admissions support`
- H2 (line 5, `counsellor.heading`): `Talk through the route details with admissions`
- Intro (line 8, `counsellor.intro`): `Share your preferred programme, current location and previous study. Admissions can explain the listed route format, help identify which documents to prepare and direct you to the written fee details for your chosen intake.`
- Secondary (line 9, `counsellor.secondary`): `If you are comparing study from the UAE/GCC with the GAU campus route, ask specifically about duration, attendance, location and any route-specific application requirements.`
- Actions (line 10): `Ask admissions a question` → `#hero-enquiry` (`ui.actions.counsellor_primary`); `Compare the programmes` → `#programmes` (`ui.actions.counsellor_secondary`).
- Image (lines 12–16): `media.counsellor_image` (settings/DB, *unavailable*) else Unsplash `photo-1573497491208-6b1acb260507?w=800&q=80&auto=format&fit=crop`; alt default `Admissions adviser speaking with a prospective student`.

### 2.17 §17 — FAQ (`sections/faq-light.blade.php:1–22`, `#faq`)

- Eyebrow (`ui.eyebrows.faq`): `FAQ`
- H2 (line 5, `faq.heading`): `Bachelor’s route questions`
- **Loop** `@foreach($faqItems …)` (line 7) — `$faqItems` = `data_get($pageContent,'faq.items')` (controller line 35) — **7 default items** (`base.php:166–177`). Accordion button: **prefix `{{ $index + 1 }}.` (line 10 — decorative numbering, see §5)** + question text + `.faq-plus`; `aria-expanded="false"`, `aria-controls="faq-answer-{index}"`; answer div `aria-hidden="true" inert` with optional link. Inline JS (index 911–932) enforces single-open accordion, sets `aria-hidden`/`inert`/`max-height`.
  1. `Which routes are featured here?` — `The main options featured are Rushford’s online BBA and GAU’s BSc programmes. A UWS partner listing also names BA Global Business (Level 9), and eligible applicants may ask about top-up study. Confirm the current award and delivery details with the relevant institution.`
  2. `How long are the Rushford BBA and GAU BSc routes?` — `Rushford lists its online BBA at 20–24 months. GAU duration is programme-specific; request the current study plan and intake dates directly from the university.`
  3. `What entry details are listed?` — `Admission and English-language requirements are set by the relevant university and can depend on the programme and applicant. Request an individual written assessment before applying.`
  4. `Is classroom attendance required for GAU Business & Economics programmes?` — `GAU’s Business & Economics faculty states that classroom attendance is required for its courses. Confirm the current location and attendance rules for your specific programme and intake with the university.`
  5. `What documents should I prepare?` — `Start with the personal and academic documents in the checklist. Further documents may be requested for the GAU on-campus or visa stage. The final list is confirmed in your written offer.` — link `See the admission documents checklist` → `#admission-documents`
  6. `How do I find out the fees?` — `Request an itemised, current quotation for your chosen route and intake. Check included charges, instalments and refund terms before making a decision.` — link `Review fee guidance` → `#fees`
  7. `Can previous diploma or university study be reviewed?` — `Share your award certificates and transcripts with admissions for an individual route review. Any entry or credit decision should be confirmed in writing by the relevant institution.`

### 2.18 §18 — Final CTA (`sections/final-cta-dark.blade.php:1–23`, `#cta`, dark)

- Background image (lines 3–6): `media.final_cta_background` (DB, *unavailable*) else Unsplash `photo-1512453979798-5ea266f8880c?w=1600&q=80&auto=format&fit=crop`; alt default `Dubai skyline`.
- Eyebrow (`ui.eyebrows.final`): `Admissions enquiry`
- H2 (line 10, `final.heading`): `Let’s discuss your bachelor’s study options.`
- Panel (lines 12–15): `final.intro` — `Use the enquiry form to share your preferred route, current location and any previous study you would like admissions to review.` + `Go to the enquiry form` → `#hero-enquiry` (`ui.actions.final_primary`).
- **Reassurance grid** (lines 17–21, loop `final.reassurance` — **4 items** `base.php:178–185`): `coins` `Request current fee details.`; `phone` `Ask admissions about the route you selected.`; `file-check` `Request programme, awarding body and payment terms in writing.`; `message` `Include your route and document questions.`

### 2.19 Footer & floating CTA (`index.blade.php:754–766`)

- `<footer class="theme-dark">` (754–764):
  - Brand (line 757, `ui.chrome.footer_brand`): `MAVERICK` + `<span>.</span>`; description (`ui.chrome.footer_description`): `Maverick Business Academy — programme information and admissions guidance for students comparing bachelor’s routes in the UAE and GCC.`
  - Column `Programmes` (line 758): `BBA`, `BSc`, `BA Global Business listing`, `Top-up route` — all → `#programmes`
  - Column `Company` (line 759): `Universities`→`#partners`, `Fees`→`#fees`, `Before you apply`→`#route-checklist`, `FAQ`→`#faq`
  - Column `Contact` (line 760): `Contact options`, `Request an admissions call`, `Send a programme question` — all → `/contact`
  - Bottom (line 762): `© <span id="currentYear">2026</span> Maverick Business Academy.` (`#currentYear` is overwritten with the live year by JS, line 872 — a genuine date, keep).
- Floating button (line 766): `→ #hero-enquiry`, `aria-label` `Open the bachelor programme enquiry form` (`ui.chrome.floating_form_label`).

### 2.20 Inline page script (`index.blade.php:768–1027`) — behaviour inventory

Enquiry form: lazy `fetch('/bachelor-enquiry/config')` on first focus; loads `https://www.google.com/recaptcha/api.js?render=explicit` when `recaptcha_enabled`; renders widget into `#heroCaptcha`; submit handler prevents default, gates on config/captcha, POSTs `FormData` to `form.action` with `Accept: application/json`, writes first validation error or success message into `#heroFormStatus`, resets form + captcha. Year, preloader dismiss, custom cursor, scroll progress + `.scrolled` navbar, `IntersectionObserver` reveals (`.reveal`, `.reveal--scale`, `.mask`, `.step`, `.route-flow`, `.stepper`) with reduced-motion/no-IO fallback that marks everything visible, route-card `data-toggle-route` toggles, FAQ accordion, catalogue filter buttons (updates `#catalogueTotal`, per-filter counts, `#catalogueCount`, row visibility), burger menu (inline style injection).

---

## 3. Existing design tokens with evidence

All tokens are declared in the inline `<style>` of `resources/views/pages/bachelor-landing-page/index.blade.php:68–655` unless noted. **No new palette or font family may be introduced.**

### 3.1 Colour tokens (`:root`, index:70–81)

| Token | Value |
|---|---|
| `--color-black` | `#000000` |
| `--color-near-black` | `#0a0a0a` |
| `--color-dark-charcoal` | `#111111` |
| `--color-muted-grey` | `#2a2a2a` |
| `--color-light-grey` | `#a0a0a0` |
| `--color-mba-blue` | `#0f2983` |
| `--color-mba-dark-blue` | `#071444` |
| `--color-mba-red` | `#b20202` |
| `--color-warm-white` | `#f5f0eb` |
| `--color-white` | `#ffffff` |
| `--color-accent` | `#ebebf3` |
| `--color-accent-light` | `#beafff` |

Theme contexts (index:123–134):
- `.theme-light`: `--bg:#f5f0eb`, `--surface:#ffffff`, `--surface-2:rgba(10,10,10,.03)`, `--text-h:#0a0a0a`, `--text-body:rgba(10,10,10,.64)`, `--text-strong:#111111`, `--border:rgba(10,10,10,.1)`, `--accent:#0f2983`, `--accent-2:#b20202`, `--chip-bg:rgba(15,41,131,.07)`, `--icon-bg:rgba(15,41,131,.08)`.
- `.theme-dark`: `--bg:#071444`, `--surface:rgba(255,255,255,.05)`, `--surface-2:rgba(255,255,255,.03)`, `--text-h:#ffffff`, `--text-body:rgba(245,240,235,.68)`, `--text-strong:#f5f0eb`, `--border:rgba(255,255,255,.14)`, `--accent:#beafff`, `--accent-2:#b20202`, `--chip-bg:rgba(255,255,255,.07)`, `--icon-bg:rgba(255,255,255,.09)`.
- Second-pass refinement block (index:447–450): `--motion-expo: cubic-bezier(.16,1,.3,1)`, `--radius-card: 20px`, `--shadow-blue: 0 24px 64px rgba(7,20,68,.14)`.

Section-specific existing palettes (retain; do not “clean up”): `#questions` uses `#6957a0` / `#252d4b` / `#d48770` / `#b9abe9` and card gradients `#fbfaff`→`#f0eef9` (`bachelor-landing-sections.css:1150–1195`); catalogue glow/grid styles in the same file; dark sections inherit `--color-mba-dark-blue`.

### 3.2 Typography

| Token / role | Value | Evidence |
|---|---|---|
| `--font-display` | `"PP Neue Montreal", "Helvetica Neue", Arial, sans-serif` | index:83 |
| `--font-body` | `"Poppins", sans-serif` | index:84 |
| Body default | `font-family: var(--font-body); font-size: var(--fs-body); line-height: 1.65` | index:111 |
| Headings h1–h4 | `var(--font-display); font-weight: var(--fw-semibold); line-height: 1.15; letter-spacing: -0.02em` | index:116 |
| Weights | `--fw-light:300; --fw-regular:400; --fw-medium:500; --fw-semibold:600; --fw-bold:700` | index:93 |
| `--fs-hero` | `clamp(42px, 8vw, 120px)` | index:86 |
| `--fs-hero-sub` | `clamp(32px, 5vw, 72px)` | index:87 |
| `--fs-section-title` | `clamp(32px, 4.2vw, 56px)` | index:88 |
| `--fs-card-title` | `clamp(20px, 2.5vw, 32px)` | index:89 |
| `--fs-body` | `clamp(15px, 1.2vw, 18px)` | index:90 |
| `--fs-caption` | `13px` | index:91 |
| Actual H1 size | `clamp(24px, 2.8vw, 42px)`, weight 700, line-height 1.32 | index:224 |
| Eyebrow | caption size, uppercase, `letter-spacing:.16em`, `--accent` colour, semibold, with 26px `--accent-2` rule | index:138–139 |

**Font loading evidence (finding):** the page head imports only Poppins (`index.blade.php:57–59`). The `PP Neue Montreal` webfont stylesheet is loaded only in `resources/views/layouts/app.blade.php:35–38` (`https://fonts.cdnfonts.com/css/pp-neue-montreal` + bold woff preload), a layout this page does not extend. No `@font-face`/`cdnfonts` rule exists in any `bachelor-landing-*.css` file. On this page the display font therefore resolves to the `Helvetica Neue`/`Arial` fallbacks unless something out of scope loads it. Preserve the declared family either way; changing font loading is a decision for implementation, not this audit.

### 3.3 Spacing / layout / motion tokens

- `--section-padding: clamp(40px,4.5vw,64px)`, `--container-padding: clamp(24px,5vw,80px)`, `--grid-gap:32px`, `--grid-gap-tight:24px`, `--grid-gap-loose:48px` (index:95–98)
- `--max-width: 1400px`, `--navbar-height: 80px` (index:100–101)
- `--transition-fast: .3s ease`; `--transition-normal: .6s cubic-bezier(.25,.46,.45,.94)`; `--transition-slow: 1s cubic-bezier(.25,.46,.45,.94)` (index:103–105)
- Z-index scale `--z-base…--z-cursor` (index:106)
- Reveal rhythm: `.reveal` `opacity/transform .9s cubic-bezier(.25,.46,.45,.94)` (index:204–206, refined at 481 to `translate3d(0,32px,0)` + `--motion-expo`); mask `1s cubic-bezier(.19,1,.22,1)` / `--motion-expo` (index:211–213, 483)
- `bachelor-landing-motion.css`: `transition-timing-function: var(--motion-expo, cubic-bezier(.16,1,.3,1))`, stagger `calc(var(--motion-order,0) * 55ms)`, hero parallax via `translate: 0 var(--hero-parallax)`; reduced-motion resets parallax.

### 3.4 Buttons / radii / shadows

- `.btn`: `padding:13px 26px; font-size:14px; font-weight:600; border-radius:100px` (index:191) — later override `border-radius: var(--radius-card)` (=20px) + `transition:transform .35s var(--motion-expo),box-shadow …` (index:476), so **the effective button radius on this page is 20px**.
- `.btn-primary`: `background: linear-gradient(135deg, var(--color-mba-blue), var(--color-mba-dark-blue))` (index:192), later overridden to solid `var(--color-mba-blue)` (index:477); hover shadow `0 14px 34px rgba(7,20,68,.28)` (index:478).
- `.btn-outline`: `border:1.5px solid var(--border)` (index:194); light hover → mba-blue (index:195); dark hover → accent-light (index:196).
- Radii in use: cards/panels `var(--radius-card)` 20px (index:479) with earlier per-component values 14/16/20/22/30px (e.g. `.form-panel` 20px index:262; `.audience-card` 20px index:355; `.accred-card` 16px index:289; questions cards 22/30px `bachelor-landing-sections.css:1169/1184`); icon badges 10–12px; `.step-num` 50% (index:371); `.wa-float` 50% (index:441); hero secondary button has an inline `border-radius` via `.btn` only.
- Shadows: `--shadow-blue` (index:450); hero panel `0 40px 90px rgba(7,20,68,.18)` (index:262); card hovers `0 20px 40px rgba(10,10,10,.06)` etc.

### 3.5 Assets to retain

- Logo: `public/assets/images/logo.png` (154 KB; navbar, `index.blade.php:717–718`); `logo-white.png` exists in the same folder.
- Inline SVG icon sprite (index:663–696) — 29 symbols listed in §2.0; all section icons reference it (`#i-*`).
- Decorative CSS art already in the tokens: `.blob`, `.dot-grid`, `.diag-lines`, `.ring-decor` (index:144–149), hero surreal layer, partners orbit, degree model, catalogue glows, CTA aurora (index:514).
- Images: hero preload; audience trio; counsellor photo; final-CTA background — each with the Unsplash fallbacks quoted in §2 (remote origins `images.unsplash.com` / `plus.unsplash.com`).

---

## 4. Asset and functionality inventory

### 4.1 Build system and page assets

- **Build:** Vite 8 (`package.json` scripts: `build: vite build`, `dev: vite`, `test: node --test tests/js/*.test.cjs`); devDependencies only: `vite ^8`, `laravel-vite-plugin ^3`, `tailwindcss ^4`, `@tailwindcss/vite ^4`, `concurrently ^9`. **No runtime dependencies — no React/Next/Three.js/GSAP npm packages.** The page does **not** use Vite/Tailwind output; it serves static files from `public/` versioned by `cached_asset()` (`app/helpers.php:107–118`, mtime query string) so far-future immutable caching stays safe. New assets must be referenced through `cached_asset()`/`media_url()` (also `helpers.php:69–91`).
- **Page CSS (all via `cached_asset()`, this page only unless noted):**

  | File | Loaded at | Test-locked |
  |---|---|---|
  | `assets/css/bachelor-landing-motion.css` (938 B) | index:61 | yes |
  | `assets/css/bachelor-landing-hero-form.css` | index:62 | — |
  | `assets/css/bachelor-landing-sections.css` | index:63 | — |
  | `assets/css/bachelor-landing-shared.css` | index:64 | yes |
  | `assets/css/voices-testimonials.css` (**shared** with the component) | index:65 + component `@push` | yes |
  | `assets/css/bachelor-landing-cover.css` | index:656 | — |
  | `assets/css/bachelor-landing-surreal.css` | index:657 | — |
  | `assets/css/bachelor-landing-cards-3d.css` | index:658 | — |
  | `assets/css/bachelor-landing-responsive.css` | index:659 | yes |

  Test also asserts `assets/css/main.css` is **not** referenced (`BachelorLandingPageTest` line ~108) — the page must stay off the global stylesheet.

- **Page JS:** `assets/js/bachelor-landing-motion.js` (62 lines, defer, index:65) — logo-slider cloning for `[data-bachelor-logo-slider]`, `--motion-order` stagger over 12 selector groups, hero `--hero-parallax` scroll handler (rAF), draw-observer for `.stepper`/`.timeline`; respects `prefers-reduced-motion`. `assets/js/voices-testimonials.js` (**shared**, defer, index:66). Plus the large inline script (§2.20).
- **Third-party runtime:** Google Fonts (Poppins), Google reCAPTCHA (`www.google.com/recaptcha/api.js`, loaded lazily by the inline script), remote Unsplash images. **No analytics/tracking snippet found in this template** (JSON-LD only).

### 4.2 Animation libraries — precise status

- **Three.js: not present anywhere** (`package.json` has no dependencies; no `three` import; no `public/assets/lib/`; no WebGL/canvas code in page CSS/JS).
- **GSAP 3.12.5 + ScrollTrigger + ScrollToPlugin, Lenis 1.0.42, lucide, `main.js`, `navigation.js`, `animations*.js` are loaded only by `resources/views/layouts/app.blade.php:118–136`** — the shared layout for *other* pages. **This Bachelor page does not extend that layout and does not load any of them.** Its motion stack is IntersectionObserver + CSS transitions + rAF handlers, all inline or in `bachelor-landing-motion.js`. (The earlier session note to “reuse already-loaded GSAP/Lenis” describes the site-wide layout, not this page; adding them here would mean adding new `<script>` tags to this template only.)

### 4.3 Blade rendering / caching

- Views are ordinary Blade templates rendered per request; the page is fully server-rendered (SEO/JSON-LD in the response, no Livewire/SPA).
- No compiled-view artefacts are committed; if a deployment ever runs `php artisan view:clear`/`optimize` it affects only compiled copies, not source. Nothing in the redesign needs to change here.
- Output escaping: plain settings strings are escaped with `{{ }}`; whitelisted rich-text fields are pre-sanitised by `BachelorLandingPageContentSanitizer::renderRichText()` + `MlpProse::inline()` and emitted with `{!! !!}` only inside those fields (e.g. comparison heading). Keep this contract — the test injects `<script>alert(1)</script>` into settings and asserts it is escaped.

### 4.4 Forms, CSRF, validation, states

- **CSRF:** `@csrf` hidden `_token` (test asserts `name="_token"`); the POST route keeps the `web` middleware group with `ValidateCsrfToken` **not** excluded (`BachelorLandingEnquiryTest::test_bachelor_enquiry_route_keeps_the_web_csrf_stack_and_throttle`), plus `throttle:5,1`.
- **Validation** (`app/Http/Requests/BachelorLandingEnquiryRequest.php:17–44`): required `name` (string ≤100), `email` (email ≤150), `phone` (≤30); nullable `country` (≤100), `program` ∈ {`BBA (Rushford)`, `BSc (GAU)`, `BA Global Business (UWS listing)`, `Top-up route`, `Help me choose`}, `start_timeline` ∈ {`1-3-months`, `3-6-months`, `more-than-6-months`, `not-decided`}, `website` (honeypot ≤100), `g-recaptcha-response` (≤5000). **The page must not emit fields named `programme` or `qualification`** (test asserts `assertDontSee` for both; those names exist only inside the Zapier payload).
- **Server behaviour** (`BachelorLandingEnquiryController::submit`, lines 26–92): honeypot filled → generic `200 Your enquiry has been received.` with no side effects; reCAPTCHA fail → `422` with `errors.recaptcha` + message `Complete the security check and try again.`; timeline slugs mapped to display labels (`1–3 months`, `3–6 months`, `More than 6 months`, `Not decided`); `FormMailer::send` with reply-to = visitor email, subject `Bachelor programme enquiry[: program]`; Zapier `PROGRAM_ENQUIRY_SUBMITTED` dispatched regardless of mail result (payload includes `program`, `programme`, `start_timeline` label, `qualification: ''`); mail failure → `503 We could not send your enquiry just now. Please try again in a moment.`; success → `200 Thank you. Your enquiry has been sent to admissions.`
- **Config endpoint** (`config()`, lines 17–24): returns only `recaptcha_enabled` + `recaptcha_site_key` (test asserts the secret key is never exposed).
- **Client states:** `#heroFormStatus` `role="status" aria-live="polite"` receives wait / captcha-error / captcha-required / success / error strings from `data-*` attributes; submit button disabled + label swapped to `Sending…` during flight; form reset + captcha reset on success.
- **Old-input:** not applicable — submissions are fetch-based JSON with no full-page round-trip; the form never repopulates from server old-input.
- **Catalogue filtering** is pure client-side (DOM rows already server-rendered); counts update `#catalogueTotal`, `.filter-count`, `#catalogueCount` (`aria-live`).

### 4.5 Filament / Livewire coupling

- Nine Filament admin pages edit this page’s settings: `app/Filament/Pages/BachelorLandingPage/{ManageHero, ManageExploreDegree, ManagePartners, ManageProgrammes, ManageContent, ManageGuidance, ManageAdmissions, ManageFeesFaqs, ManageSeo}.php` — all read/write `BachelorLandingPageSettings->content` (and SEO settings) through the same keys documented in §1.5/§2. **The settings schema (keys, repeater shapes, icon/anchor option lists in `BachelorLandingPageOptions`) is a contract with admin UI and tests; a redesign must not rename/remove keys or change repeater structure.**
- No Livewire components render on the public page (server-rendered; `Livewire` is imported only by tests to exercise Filament pages).
- Filament admin styling lives under `app/Filament` + its own views/assets — untouched by a scoped public-page redesign.

### 4.6 Shared styles — blast radius

| Artefact | Also used by | Risk if changed |
|---|---|---|
| `sections/accreditations.blade.php` | home, mba-masters-landing | header markup/classes shared |
| `pages/global-bachelors-pathway/comparison.blade.php` | `/global-bachelors-pathway` | must keep `$bachelorFeesSection=false` branch identical |
| `pages/mba-masters-landing/testimonials.blade.php` + `components/voices-testimonials.blade.php` | mba-masters-landing (+ component consumers) | id/props contract |
| `voices-testimonials.css` / `.js` | component consumers | shared motion/controls |
| `HomepageChromeSettings` | home/MBA accreditation headers | values shared |
| `bachelor-landing-*.css` (9 files) | **this page only** (verified by repo-wide grep) | safe to restyle within tokens |
| `cached_asset()` | site-wide | new files must use it |

### 4.7 Responsive & accessibility provisions (existing)

- Dedicated `bachelor-landing-responsive.css` (test-locked) + breakpoints in the inline style: hero grid collapses at 1000px (index:222), nav switches to burger below 1200px (index:198–202), guide grid single-column at 760px (index:640–642), `scroll-padding-top` for sticky navbar (index:453).
- Reduced motion: head gate script (index:6–10) only adds `js-motion` when IO exists and reduced-motion is off; the inline script marks all reveal targets visible otherwise (index:~832–840); `bachelor-landing-motion.js` and `bachelor-landing-motion.css` short-circuit/reset under `prefers-reduced-motion`; `@media (prefers-reduced-motion:reduce)` blocks orbit animations (index:643–648).
- Semantics: single `<h1>`; sections with `aria-labelledby` where present; decorative layers `aria-hidden`; `role="status"` live regions for form + catalogue count; FAQ `aria-expanded`/`aria-hidden`/`inert`; burger `aria-expanded`/`aria-controls`; table with `<th scope="col">`.
- **Gaps to preserve-or-improve consciously:** no skip-to-content link found; `cursor:none` on body (with touch fallback); custom cursor only on fine pointers.

### 4.8 Performance risks

- Hero image: eager + `fetchpriority="high"` + `<link rel="preload">` (good LCP path) but points at a remote Unsplash URL when unconfigured.
- Render-blocking: ~590-line inline `<style>` + 9 stylesheets in `<head>`; two JSON-LD blocks; font CSS from Google/cdnfonts origins.
- Runtime: `filter: blur(70px)` blobs, `backdrop-filter` navbar, infinite marquee/aurora/pulse keyframes, custom-cursor rAF loop, logo-slider DOM cloning, `will-change` on hero image/progress bar. Reveal observers are one-shot (unobserve after intersect).
- Remote third parties (Unsplash, Google Fonts, reCAPTCHA) add latency/availability risk; reCAPTCHA is intentionally deferred until form focus.

### 4.9 Test contracts that constrain any redesign

`tests/Feature/BachelorLandingPageTest.php` (1417 lines) — key locks:
- Title, canonical, H1 copy, `#catalogueTable`, `_token`, field names `name/phone/email/country/program/start_timeline` present; `programme`/`qualification` absent.
- Asset references present: `bachelor-landing-motion.css`, `bachelor-landing-motion.js`, `bachelor-landing-shared.css`, `voices-testimonials.css`, `bachelor-landing-responsive.css`, `voices-testimonials.js`; `main.css` absent.
- Exactly **4** occurrences of `partner-university-card reveal card-3d`; accreditation section conditional; `data-bachelor-logo-slider`; three named university logo `src` strings.
- Ordering assertions (lines 159–163) and single-occurrence assertions for `#accreditations` / `#mlp-testimonials` (lines 164–165) — see the contradiction recorded in §7.
- Fee card testids/titles/figure (`Traditional Route`, `Maverick Hybrid / Online Route`, `Maverick On-Campus Route`, `EUR 58,000`, `id="fees"`).
- Escaping test, settings-driven copy test, admin-editor round-trip tests, fallback test (line 1285+, ordering at 1299).
`tests/Feature/BachelorLandingEnquiryTest.php` (259 lines) — the full form contract in §4.4.
`tests/js/*.test.cjs` — 6 Node tests (`bachelor-checklist-design`, `bachelor-enquiry-setup`, `bachelor-page-improvements`, `bachelor-testimonials-design`, `mlp-hero-lcp`, `voices-autoplay`); `npm test` passed (6/6) after the revert. **Any asset addition must be additive; assertion changes must be deliberate and justified.**

---

## 5. Structural counter inventory (remove under the numbering rule)

Decorative structural numbering found in the rendered page — each must be removed at implementation time **without touching meaningful numbers**:

| # | Where | Exact markup / rule | Evidence |
|---|---|---|---|
| 1 | Overview four-question guide | `<li><span>01</span>` … `<span>04</span>` | `sections/online-bachelor-s-routes-seo-overview.blade.php:40,41,42,43` |
| 2 | Overview route cards | `<span class="study-route-card__number">01</span>` / `02` / `03` (styled large, low-opacity, `index.blade.php:554`) | same file lines **54, 61, 68** |
| 3 | Document group cards | `<span class="bachelor-document-card__number">{{ $group['number'] ?? '' }}</span>` — values `01`,`02`,`03` come from `base.php:119–121` (`'number' => …`) | `sections/documents-required-for-admission.blade.php:10`; CSS at `bachelor-landing-sections.css:740,815` |
| 4 | Route checklist cards | `<span class="bachelor-checklist-card__number">{{ sprintf('%02d', $loop->iteration) }}</span>` → `01`–`04`; CSS `bachelor-landing-sections.css:1336` | `sections/route-checklist-light.blade.php:11` |
| 5 | FAQ buttons | `<span>{{ $index + 1 }}. {{ $item['question'] }}</span>` → `1.`–`7.` | `sections/faq-light.blade.php:10` |
| 6 | Route questions cards (CSS-generated) | `#questions .questions-grid { counter-reset: question-card; }` (line 1164), `#questions .qa-item { counter-increment: question-card; }` (line 1176), `#questions .qa-item::after { content: counter(question-card, decimal-leading-zero); … }` (line 1192) → `01`–`06` rendered bottom-right of each card | `public/assets/css/bachelor-landing-sections.css` |

**Not counters — preserve (meaningful numbers):** `#catalogueTotal` / `#catalogueCount` / `.filter-count` (genuine programme counts); `#currentYear` (copyright year); duration figures `20–24 months`; `Five GAU BSc titles` (prose); fee figures (`EUR 58,000`, callout `Up to 12 Months (Hungary)`); timeline labels `1–3 months` / `3–6 months` / `More than 6 months`; labels `TIME` / `COST` / `FLEXIBILITY`; step icons (no numerals); `index`/`stack_caption` settings fields (DB, unknown rendering). The GBP stages `year => 01…04` live in `gbp_overview` settings and are **not** rendered by this page.

**Method note:** no destructive DB/schema change may be used to hide a counter — counters 3 (config `number` values) and 6 (CSS) are the only ones with data/CSS footing; all removals are presentation-layer (Blade markup/CSS), keeping the settings keys intact for the Filament editors.

---

## 6. Technical constraints and risks

1. **Stack is Laravel Blade + vanilla JS.** No framework rewrite (Vite/Tailwind exist as devDeps but the page bypasses them; `main.css` must stay unreferenced per test).
2. **Content pipeline is sacred:** `config defaults → settings merge → sanitizer → escaped/rich-text render`. Copy edits belong in settings/Filament, not hardcoded into Blade; the redesign may restyle but must not fork the pipeline.
3. **Settings schema stability:** nine Filament pages and multiple tests bind to the exact keys documented in §1.5/§2 (`hero.*`, `overview.*`, `ui.*`, repeater shapes, icon/anchor allowlists in `app/Support/BachelorLandingPageOptions.php`). Renaming a key silently empties a section (merge only fills *missing* keys).
4. **Test-locked structure:** exact 4 partner cards; conditional `#accreditations`; asset references (motion/shared/voices/responsive; no `main.css`); section ids and the ordering chain (with one known contradiction, §7); form field names; fee-card strings. Additive asset changes only; assertion edits need explicit justification.
5. **Shared partials:** edits to `sections/accreditations.blade.php`, `pages/global-bachelors-pathway/comparison.blade.php`, `pages/mba-masters-landing/testimonials.blade.php`, `components/voices-testimonials.blade.php`, `voices-testimonials.*` leak to home/MBA/GPB pages — prefer page-local changes; guard any shared change behind existing flags (`$bachelorLanding`, `$bachelorFeesSection`, props).
6. **No DB/schema changes** for presentation reasons (counters, hidden sections). Catalogue, logos, testimonials, fee cards, accreditation labels are DB-backed — the redesign must render whatever the DB returns (including empty/edge states: zero accreditation logos hides the section; zero programme rows render an empty table with `Showing 0 programmes`).
7. **Forms/CRM:** keep CSRF, throttle, honeypot, reCAPTCHA flow, allowlists, JSON messages, Zapier payload shape and the `program`/`start_timeline` field names byte-stable; `programme`/`qualification` must not become input names.
8. **Assets:** new CSS/JS must be page-scoped files in `public/assets/…` referenced via `cached_asset()`; no bundler entry exists for this page; keep `bachelor-landing-*.css` page-only.
9. **Motion:** existing stack = CSS transitions/keyframes + IntersectionObserver + rAF (§4.2). GSAP/Lenis are *not* on this page; if a later phase wants them, they must be added deliberately (CDN or local), animate `transform`/`opacity` only, and keep the reduced-motion fallback that leaves all content visible (already required by the head gate + inline fallback).
10. **SEO/structured data:** `<title>`, meta description, canonical, OG/Twitter, two JSON-LD blocks and the `<h1>` are test-locked — visual redesign must not touch `<head>` semantics or heading text.
11. **External origins:** fonts.googleapis/gstatic, (cdnfonts on layout pages), google recaptcha, images.unsplash — any new external origin is a privacy/perf decision; prefer existing tokens/assets.
12. **Performance:** keep the hero preload/eager path; avoid adding blur/backdrop/`will-change` hot spots; new motion must stay compositor-friendly.
13. **Accessibility baseline to not regress:** one `h1`, live regions, aria-expanded/inert FAQ, decorative `aria-hidden`, reduced-motion fallback, keyboard-operable filters/accordion/burger (custom `cursor:none` already exists — don’t rely on hover-only affordances).
14. **Verification limits:** no browser/PHP here — before merge, run `npm test` (Node suite) and the PHP feature suite in an environment that has them; the ordering-assertion contradiction (§7) must be resolved there, not guessed here.

---

## 7. Unresolved questions / unavailable content

1. **DB-backed values unavailable locally** (must be read from the environment or Filament before implementation relies on them):
   - Saved `bachelor_landing_page.content` overrides of any §2 default (Filament `Manage*` pages).
   - `bachelor_landing_seo.*` row (repo defaults: `database/settings/2026_12_07_180100_…`).
   - `gbp_comparison.cards/callout_*` and any `fees_comparison` override inside `content` (repo defaults: `database/settings/2026_08_21_203000_…:184–240`; `fees_comparison` has **no config default at all**).
   - `mba_masters_testimonials.label/heading/intro/stack_caption/show_section` + `OurStoryTestimonial` rows (seed chain `2026_08_23_215000` → `2026_09_22_*`).
   - `HomepageChromeSettings.accred_*` (accreditation section header/trust copy).
   - `PartnerLogo` rows (accreditation slider contents), `GupPartnerUniversity` logo URLs, `MediaAsset`-resolved media fields (hero/counsellor/CTA/audience images).
   - **Catalogue rows + filter counts** (`Program`/`ProgramCategory` with slugs `bachelors`/`bachelors`, `UniversityPartner` names) — row count is unknowable from the repository; do not assert a number.
   - reCAPTCHA enabled flag/site key (`config/services.php` runtime config).
2. **Mutually contradictory test assertions (must be resolved with PHP available):** `BachelorLandingPageTest` line 163 `assertGreaterThan($testimonialsStart, $catalogueStart)` requires `#catalogue` **after** `#mlp-testimonials`, while line 1299 `assertLessThan($testimonialsPosition, $cataloguePosition)` requires `#catalogue` **before** `#mlp-testimonials`. The source include order (`index.blade.php:739–740`) puts `programme-directory` (`#catalogue`) before `testimonials` (`#mlp-testimonials`), so under standard PHPUnit semantics line 1299 matches the source and line 163 cannot pass. PHP/Composer are unavailable here, so the suite was not executed; whoever runs it must decide whether to fix the assertion or the order — **do not change section order casually, and do not weaken tests without recording why.**
3. **Display font loading gap:** `--font-display` names `PP Neue Montreal`, but this standalone page imports only Poppins (§3.2). Whether the live page actually renders PP Neue Montreal (e.g. via browser cache or an out-of-scope loader) cannot be verified without rendering; the redesign must keep the declared stack either way.
4. **Doc-vs-code catalogue counts:** `docs/bachelors-source-gate-2026-10-15.md` (67 approved + 3 drafts = 70 seed rows; 8 distinct Bachelor rows), `docs/bachelors-staging-handover.md` (older five-GAU scope; 121→126 totals; explicitly superseded) and `docs/bachelors-admin-draft-evidence-2026-10-15.md` describe **seeder/database state**, not this page’s rendered rows, and conflict with each other. PHP/DB unavailable → recorded as a data-source limitation, not a page defect; the page renders whatever active `Program` rows exist.
5. **Live visual state unknown:** no rendered page, screenshot or live-URL fetch was performed; hover/animation timing, image choices actually configured in the media library, and the appearance of the accreditation/testimonial sections are unverified.
6. **`MbaMastersTestimonialsSettings.index` = `'14'`** (seed migration): purpose/visibility of this field on this page was not established (the component receives `stack-caption`, not `index`); confirm before touching testimonials markup.
7. **Analytics:** no tracking snippet found in this template; if the live page has one injected elsewhere (layout/CDN), it is out of scope of this repository view — confirm during implementation.

---

## Summary

The URL `/bachelor-degrees-uae-gcc` is served by exactly one chain — `routes/web.php:34–35` → `BachelorLandingPageController::show` → standalone Blade document `pages/bachelor-landing-page/index.blade.php` with 18 includes in a fixed, test-guarded order (hero → overview → accreditations → partners → programmes → catalogue → testimonials → questions → benefits → audience → process → documents → cost/time → fees → checklist → counsellor → FAQ → CTA), plus page chrome (preloader, marquee, navbar, footer, floating CTA) and an inline enquiry script. Copy lives in `config/bachelor_landing_page/{base,microcopy,remaining}.php` merged under Filament-editable Spatie settings; the catalogue, logos, testimonials, fee cards and accreditation labels are DB-derived and unavailable in this workspace. The brand system is fully declared in the page’s inline token block (Poppins + PP Neue Montreal stack, the 12-colour MBA palette, 20px card/pill buttons, `cubic-bezier` reveal rhythm) with nine page-local stylesheets and two page-local scripts loaded through `cached_asset()`; the page is vanilla (no Three.js, no GSAP/Lenis — those live only in the shared layout used by other pages). Six decorative counter sites must be removed (guide `01–04`, route-card `01–03`, document `01–03`, checklist `01–04`, FAQ `1.–7.`, and the `#questions` CSS counter) while every genuine number (counts, durations, fees, years) stays. Hard constraints: keep the content pipeline, settings schema, form/CRM contract, test-locked structure and shared-partial blast radius intact; animation additions must be page-scoped, transform/opacity-based and reduced-motion-safe. Two items require an environment with PHP before implementation proceeds: the contradictory section-order assertions (`BachelorLandingPageTest:163` vs `:1299`) and any decision that depends on live DB values — both are recorded above rather than guessed.
