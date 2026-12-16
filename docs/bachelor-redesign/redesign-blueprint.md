# Redesign Blueprint — Bachelor Degrees UAE/GCC Landing Page

**Scope:** complete top-to-bottom redesign plan for `/bachelor-degrees-uae-gcc`, produced from `docs/bachelor-redesign/source-audit.md` and re-inspection of the source files cited below.
**Phase:** planning only. No production template, CSS, JavaScript, PHP, route or database file has been modified in this phase; this document is the only artefact.
**Evidence limits:** all claims come from repository files at branch `arena/a0b706b7-maverick` (commit `de84e04`). No live URL, screenshot or rendered page was inspected. The reference website informs **motion-quality principles only** — no visual audit of that site is claimed or performed, and no text, colour, font, logo, imagery, model, texture or code may be taken from it.
**Standing guardrails carried forward from the audit (non-negotiable):** exact copy and source order preserved; existing font families and colour scheme preserved (only typography scale, spacing, layout and visual treatment may change); no fabricated content; no added or removed sections; no decorative structural numbering (remove the six sites listed in audit §5, keep all meaningful numbers); no destructive DB/schema changes; page-scoped changes only — Filament admin and unrelated pages unaffected; test-locked strings and classes preserved or changed only with explicit justification.

---

## A. Overall visual direction

**Narrative: one connected global academic journey.** A single persistent WebGL world sits behind the semantic DOM for the whole page, evolving through six scroll-driven states (§C). The page reads as a cinematic editorial magazine laid over that world — not as a template with a globe bolted on.

**What this must not look like (and how each is avoided):**

| Rejected pattern | How the design avoids it |
|---|---|
| Corporate template + rotating globe | The globe is never a static ornament: it dollies, re-frames, transforms structurally and dissolves as a continuous function of scroll (§C, §D). Section layouts are asymmetric editorial compositions, not stacked centred containers. |
| Generic dark-neon SaaS | The source page is light-dominant (`--color-warm-white` body, light sections) with an existing dark brand (`#071444` hero, dark act-breaks). The redesign keeps light as the default reading environment and uses `--color-mba-dark-blue`/`--color-mba-blue` selectively for cinematic depth (hero, transformation peak, closing). No glow-neon language; accents are hairlines, orbital lines and restrained rim light. |
| Disconnected animation demos | One scene, one camera, one progress function. DOM reveals share the existing `--motion-expo` rhythm; there is no second animation language and no pinned “demo” sections. |
| Card-heavy rounded boxes | Repeated floating cards are replaced by editorial rows, divided lists, hairline rules and media compositions (§E per section). Existing cards that carry meaning (form panel, comparison cards) keep opaque surfaces. |
| Pointer-controlled showcase | Pointer contributes ±subtle secondary depth only (§D); it never drives the camera or scene state. |

**Brand-derived scene language (no new hue):**
- Globe body: `--color-mba-dark-blue` `#071444` → `--color-mba-blue` `#0f2983` shading.
- Wireframe / lat-long / shell points: `--color-accent-light` `#beafff` and `--color-accent` `#ebebf3` at low opacity.
- Arcs: mostly `#ebebf3`/`#beafff`; `--color-mba-red` `#b20202` used sparingly as a single accent arc family (existing eyebrow-rule accent).
- Light: key light tinted `#f5f0eb` (warm-white), fill from `#0f2983`, rim from `#beafff`. All tints/opaquities are alpha variations of existing tokens.
- Surfaces over the scene: `--color-white`, `--color-warm-white`, `rgba(10,10,10,…)` scrims — all existing.
- Existing off-`:root` colour `#202947` (already in `bachelor-landing-sections.css` and test-locked) is retained where it already appears; it introduces nothing new.

**Typographic character:** `--font-display` (“PP Neue Montreal”, Helvetica Neue, Arial) for headings at fluid editorial scale; `--font-body` (Poppins 300–700) for reading copy. Display type grows toward the already-declared `--fs-hero`/`--fs-hero-sub` tokens in the hero and section openers; body stays at `--fs-body` within a comfortable measure. Eyebrows keep their existing uppercase/`0.16em` treatment.

**Atmosphere:** thin dividers (1px `--border`), subtle grid/orbital line fields, generous negative space, varied section rhythm (dense sections tighten, cinematic sections breathe). Decorative CSS art that the scene supersedes (`.blob` fields, partner orbit rings beyond the test-locked markup) is retired or dimmed; decorative layers stay `aria-hidden`.

**Light/dark discipline:** light remains the page’s home. Dark is used exactly where the source already uses it — hero, `#benefits`, `#catalogue`, `#cost-time-advantage`, `#fees`, `#cta`, footer — and there only, plus scene lighting. Partner/accreditation/logo marks keep their own colours; nothing is recoloured.

---

## B. Global desktop composition

**Grid.** A 12-column editorial grid inside the existing `--max-width: 1400px` shell. New layout tokens live only in the new page-scoped stylesheet (values are spacing/layout, explicitly allowed to change):

- `--page-gutter: clamp(20px, 3vw, 40px)` — outer margin.
- `--grid-gap-x` derived from existing `--grid-gap*` family.
- `--measure: 62ch` comfortable reading measure; `--measure-narrow: 46ch` for copy columns beside the 3D scene.
- Section rhythm: `--space-section-cinema: clamp(96px, 12vh, 160px)` (open, scene-led sections) and `--space-section-dense: clamp(56px, 7vh, 96px)` (tables, forms, FAQ) — replacing the single `--section-padding` per section by density, not one global value.

**Composition patterns (used across §E, not repeated identically):**
1. **Copy column + open 3D space** — 5/7 or 4/8 split; copy in `--measure-narrow` on one side, globe occupying the other half of the viewport.
2. **Full-width editorial list** — hairline-divided rows spanning the grid (guides, checklists, route rows).
3. **Structured information layout** — sidebar + content (catalogue), or labelled rows (TIME/COST/FLEXIBILITY).
4. **Media composition** — image + text pairings with masked reveals (audience, counsellor).
5. **Reading slab** — a solid/sufficiently opaque surface (white or warm-white panel, or full-section opaque fill) wherever text crosses dense scene areas.

**Hero** uses `min-height: calc(100svh - 80px)` (existing) with content vertically centred and never clipped; the scene composes around the copy, not vice versa.

**Reading-surface rule (critical for layering):** the canvas is a fixed layer *behind* content. Sections whose text sits over visible scene must either (a) stay transparent and put copy on local opaque panels, or (b) carry a solid/≥0.86-alpha section fill. Dense blocks (catalogue table, documents, fees, FAQ answers, form) always get fully opaque surfaces. Transitions between opaque and open sections are the “visual handoffs” between content areas.

**Spacing variety:** section padding varies by density (above); asymmetric column starts (some sections start at column 2, some full-bleed); no full-viewport empty sections and no artificial scroll spacers — every screenful carries content or the scene itself.

**WebGL never replaces content:** the canvas is `position: fixed; inset: 0; pointer-events: none; aria-hidden`; all copy, links, forms and tables remain ordinary DOM above it.

---

## C. Connected 3D narrative

**Architecture:** one `WebGLRenderer` (alpha, transparent clear), one `PerspectiveCamera`, one scene graph, one globe group, one rAF loop. All state is a **pure function of scroll position** (§D), so reverse scroll reconstructs earlier states exactly. States below are *scene behaviours*, not page sections — they never appear as numbered UI, labels, dots or step indicators.

**Globe construction (single object, multiple treatments, all brand-derived):**
- Solid shaded sphere (deep blue gradient via lighting, not new colours).
- Latitude/longitude line overlay (thin, `#beafff` low alpha).
- Surface point field (small `Points`, `#ebebf3`).
- Wireframe overlay (crossfades against the solid surface).
- Orbital ring set (latitude bands that can detach — the transformation armature).
- Arc family (restrained great-circle tubes/lines between abstract surface points — decorative; no named endpoints unless copy supports them, see decision D5).
- Lighting rig: key + fill + rim as in §A. Optional very subtle starfield/dust points at `#ebebf3` 8–12% alpha for depth.

**Scroll→state mapping (piecewise, measured from live section offsets so conditional sections — `#accreditations`, `#fees`, hidden testimonials — are handled):**

| State | Sections (source order) | Behaviour |
|---|---|---|
| **1. Establishing** | `#hero` | Wide, stable establishing shot. Globe composed centre-right at ~55–60% viewport width, slightly above centre; restrained shaded surface with faint lat/long and a few orbital points. Left third stays clear for the hero copy; the form panel is an opaque surface overlapping the globe’s lower-right edge. No labels, no campus/location claims. |
| **2. Narrative opening** | `#online-degrees-uae` | Real scroll dollies the camera closer and orbits ~20–30°; the globe shifts right to open the left copy column; surface detail (points, lat/long) becomes more visible. The hero composition transforms continuously — no cut. |
| **3. Exploration** | `#accreditations` → `#partners` → `#programmes` → `#catalogue` | Arcs and point-network treatments progressively reveal; material mix interpolates (solid→slight wireframe hint); arcs fade in staged by sub-progress. Geographic emphasis only where existing copy supports it (decision D5) and never with invented labels. At `#catalogue` the globe recedes to a side lane, dims to low contrast and slows — dense table reading wins. |
| **4. Transformation** | `#mlp-testimonials` → `#questions` → `#benefits` | Visible structural transformation, continuous and reversible: latitude bands separate into an orbital ring system, the surface point field expands into a secondary shell, and the solid surface crossfades into the structured wireframe/point composition. Camera reframes the transformed object (pulls to a ¾ view, slight tilt) instead of watching it rotate. Peaks at `#benefits` where the dark act-break gives the transformed silhouette contrast. |
| **5. Resolution** | `#audience` → `#process` → `#admission-documents` → `#cost-time-advantage` → `#fees` → `#route-checklist` → `#counsellor` | Separated elements converge/reassemble; rings settle back, shell contracts, wireframe softens into the calm solid. Globe becomes smaller, quieter, lower-contrast, parked to one edge — motion settles before documents, fees, checklist and all form-adjacent reading. |
| **6. Closing** | `#faq` → `#cta` → `footer` | Camera pulls back slightly; arcs and lighting soften to near-stillness through the FAQ. At `#cta` the globe sits small and calm behind the panel. Canvas opacity eases to 0 across the `#cta`→footer boundary and the rAF pauses — the footer is conventional, stable, fully interactive, with no canvas covering it. |

**Handoffs:** continuity comes from the single camera path plus per-section background handoffs already in the source (`#partners` rounded-top edge + shadow at `index.blade.php:456`, dark act-breaks, `#questions` existing tinted gradient). Tints crossfade over `--transition-normal`-length timing so scene visibility changes never snap.

---

## D. Scroll and DOM motion rules

1. **Native document scroll is the only scroll input.** `html { scroll-behavior: smooth }` and `scroll-padding-top` stay for anchor links. No Lenis/hijack, no wheel interception, no `preventDefault` scrolling, no scroll-jacking on any axis.
2. **Scrubbing:** camera, globe, material mixes, arc/shell opacities and canvas fade are computed each frame from a single scroll-derived story position (piecewise section mapping, §C). The mapping is a pure function — reverse scrolling reconstructs earlier states with no “once-triggered” camera logic.
3. **No pinning:** no `position: sticky` sections, no pinned scroll sequences, no artificial spacers. (The sticky navbar is navigation, not a scroll effect, and stays.)
4. **Pointer:** fine-pointer only, ±1.5° camera-target offset and ±2° globe offset, damped, layered *on top of* the scroll pose. Disabled for touch and reduced-motion. It never changes state, only adds depth.
5. **DOM reveals:** restrained `opacity` + `translateY` (+ clip-path/mask for media), reusing the existing `.reveal` / `.mask` system and `--motion-expo` timing with the existing stagger (`--motion-order`). One-shot IntersectionObserver entries remain idempotent under reverse scroll.
6. **Text:** headings stay accessible DOM text; nothing essential enters the canvas. No character splitting, no blur-in on body copy, no continuous motion behind paragraphs — scene motion behind reading surfaces is paused/dimmed (§B reading-surface rule).
7. **Not an autoplay timeline:** nothing animates unless the user scrolls (or a one-shot reveal enters view). Idle page = still scene.
8. **Reduced motion:** the entire scene and all non-essential reveals disable (§F.6); content is fully visible and usable.

---

## E. Section-by-section design map

Source order is the audit’s §1.3 order (test-locked). **Content rule for every row:** all copy, links, counts and markup contracts stay verbatim; decorative counters are removed only where audit §5 lists them.

### E.0 Page chrome

**Row 0 — Header chrome (preloader, progress bar, topbar, navbar)** — `index.blade.php:700–731`
- **Existing content that must remain:** preloader words `MAVERICK BUSINESS ACADEMY` (settings), topbar marquee text (settings), logo image + alt, six nav links + `Enquire` CTA (settings) with their anchors, burger aria contract.
- **New layout:** preloader retired as a blocking overlay (it is already dismissed instantly — see decision D4); navbar becomes a slim translucent warm-white bar (`backdrop-filter` already present) floating over the scene; topbar becomes a single static centred line (decision D2); progress bar kept, 2px, brand gradient.
- **Typography:** nav links keep 13px medium Poppins; marquee line at `--fs-caption`, uppercase tracking like eyebrows.
- **Background/surface:** navbar `rgba(245,240,235,.82)` + blur over scene; scrolled state as existing.
- **Asset treatment:** `logo.png` unchanged (colours untouched).
- **Desktop:** navbar full width inside 1400px shell; burger hidden ≥1200px (existing breakpoints).
- **Mobile:** existing burger behaviour and inline panel retained; marquee line may wrap or truncate to one line.
- **Entrance/exit:** navbar slides border in on scroll (existing `.scrolled`); no exit animation.
- **Globe/camera:** state 1 begins behind chrome; chrome never animates the scene.
- **Connection:** chrome is constant across all states — the stillness anchor.
- **Reduced-motion:** static marquee line, no marquee animation, progress bar still updates (it is position feedback, not decoration).
- **Functional preserved:** all anchors, burger `aria-expanded/controls`, `#progressBar`, logo link to `#hero`.

**Row 1 — Hero** — `sections/hero.blade.php` (`#hero`)
- **Existing content:** H1, subheading, 4 highlight points with icons, both CTAs, form panel (kicker, H2, intro, all fields/options, honeypot, captcha mount, submit, privacy line, status region) — verbatim.
- **New layout:** asymmetric 55/45: left copy column (folio mark → H1 → sub → highlights as a hairline-divided list → CTA row); right the existing form panel as a solid white reading slab. Globe composes centre-right behind/around the panel.
- **Typography:** H1 scaled up toward `--fs-hero-sub` (clamp within existing tokens), display font, weight 700; sub at `--fs-body` in `--measure-narrow`; highlights 14px with icon + hairline separators (not a 2×2 box grid).
- **Background/surface:** existing dark `#071444` base retained; hero photo kept (LCP, test-locked) at reduced opacity (~0.35) beneath the globe in cinema mode; form panel fully opaque white (existing `.form-panel`).
- **Asset treatment:** hero `<img>` unchanged (attrs test-locked); surreal folio (`BACHELOR'S`, `UAE · GCC · ONLINE`) retained as an editorial folio mark, restyled, `aria-hidden` decorative layer kept.
- **Desktop:** `min-height: calc(100svh - 80px)`; copy left, form right (existing 1.08fr/.92fr grid retained, refreshed); globe never sits behind form inputs at contrast-killing brightness.
- **Mobile:** single column (existing 1000px collapse): globe upper field as atmosphere, copy, then full-width form slab; scene quality reduced (§F.6).
- **Entrance/exit:** existing masked H1 rise + fade-up stagger (test-locked script strings untouched); exit = scroll-driven camera dolly (state 1→2), no DOM exit animation.
- **Globe/camera:** **State 1 — establishing.**
- **Connection:** establishes the world the whole page lives in; first dolly begins as hero bottom leaves viewport.
- **Reduced-motion:** scene off; photo at full opacity; all copy visible with no entrance animation (existing fallback).
- **Functional preserved:** entire form contract (§F.8), `#hero-enquiry` anchor, `#heroFormStatus`, lazy reCAPTCHA, focusin setup (test-locked strings).

**Row 2 — SEO overview** — `sections/online-bachelor-s-routes-seo-overview.blade.php` (`#online-degrees-uae`)
- **Existing content:** eyebrow, H2, intro, secondary, degree-model figure (aria-label, overline, YOUR/DEGREE, issuer lines, caption, four city nodes), four-question guide (kicker, H3, intro, 4 label/text pairs), CTA row, three route cards (icon, title, body, link), closing shield callout — verbatim. **Counters `01–04` and route-card `01–03` removed** (audit §5 #1, #2).
- **New layout:** editorial split — left narrow copy column (eyebrow, H2, both paragraphs, CTA row); right open 3D space with the degree-model figure kept as a smaller “credential” editorial figure floating in the scene column; four-question guide becomes a full-width hairline-divided list (label column + text column per row); three route cards become divided editorial rows (icon + title left, body right, link as arrow text) — not floating cards; closing callout as a bordered note strip.
- **Typography:** H2 at `--fs-section-title`; guide labels in display semibold; route titles at `--fs-card-title`.
- **Background/surface:** transparent over scene; copy column gets no panel (globe composed clear of it); guide/route rows sit on hairlines only.
- **Asset treatment:** degree-model CSS figure retained (existing content incl. city nodes), restyled with thinner orbital lines; no new imagery.
- **Desktop:** 5/7 split for opener; full-grid rows below; asymmetric — guide starts at column 2.
- **Mobile:** everything single column; degree-model after intro; route rows stack; city nodes remain readable.
- **Entrance/exit:** existing mask/reveal rhythm; rows stagger by `--motion-order`; exit = camera continues dolly/orbit into exploration.
- **Globe/camera:** **State 2 — narrative opening** (dolly closer, shift right, detail up).
- **Connection:** hero composition transforms continuously into this one — same camera path, no cut at the section boundary.
- **Reduced-motion:** static split layout, scene off, figure static.
- **Functional preserved:** all four guide pairs, all three route links (`#programmes`, `#catalogue`, `#programmes`), CTA anchors (`#programmes`, `#route-checklist`), `aria-labelledby="study-overview-title"`.

**Row 3 — Accreditations** — `resources/views/sections/accreditations.blade.php` (`#accreditations`, conditional, **shared — CSS-only restyle**)
- **Existing content:** all `$homepageChrome` labels/heading lines/subtitle/trust (DB), every logo image with its `name` alt, section `aria-label`. Renders only when logos exist — that conditional stays.
- **New layout:** left header block (label, two heading lines, subtitle) + right static logo grid (auto-fit minmax); trust statement as a full-width pull-quote beneath with hairline rules. **No continuously moving marquee** — the `data-bachelor-logo-slider` attribute stays (test-locked) but the clone-loop behaviour is retired (decision D3); logos render once, statically.
- **Typography:** heading lines display font at section scale; trust text at `--fs-body` italic-free, generous measure.
- **Background/surface:** transparent-to-light: section sits on `--color-warm-white` at ≥0.9 alpha so logos keep their own colours against a calm field.
- **Asset treatment:** logos untouched (no recolour, no grayscale filter), lazy loading kept, accessible names kept.
- **Desktop:** 4/8 header/grid split; grid 4–6 across by count.
- **Mobile:** header stacked, grid 2–3 across, wraps — no horizontal motion.
- **Entrance/exit:** one-shot fade-up of grid items; no exit animation.
- **Globe/camera:** early **State 3 — exploration** (first arcs reveal behind, low contrast).
- **Connection:** overview’s shifted globe now opens arcs as this section arrives; rounded/edge handoff is the section’s top hairline.
- **Reduced-motion:** identical static grid (never moved anyway once clone-loop is retired).
- **Functional preserved:** conditional render, logo links/names, `data-bachelor-logo-slider`, single `#accreditations` id, position between `#online-degrees-uae` and `#partners` (test-locked).

**Row 4 — Partners** — `sections/partners-light.blade.php` (`#partners`)
- **Existing content:** eyebrow, H2, intro, 4 provider cards’ titles/descriptions/tag links, optional DB logos with alts, decorative orbit markup (`partners-orbit__ring--blue/red` — **test-locked, must remain in DOM**).
- **New layout:** four full-width editorial rows — logo/name column (left), description (middle), tag link (right) — divided by hairlines; no rounded card boxes. Orbit rings stay in DOM as subdued background linework (`aria-hidden`), visually quieter so the scene arcs take the lead.
- **Typography:** provider names display semibold; descriptions at `--fs-body` in `--measure`.
- **Background/surface:** keep the existing rounded-top handoff (`border-radius: 28px 28px 0 0` + top shadow, `index.blade.php:456`) — it is the visual handoff from overview; fill = warm-white ≥0.92 (reading slab) so rows read cleanly.
- **Asset treatment:** DB logos at natural colour; icon badges only for the pathway card (no logo), as today.
- **Desktop:** rows span columns 2–11; orbit visible at section edges.
- **Mobile:** rows stack (logo, text, link); orbit rings fade to very low alpha.
- **Entrance/exit:** rows fade-up staggered; rounded-top edge slides over the scene (existing z-index:3 behaviour).
- **Globe/camera:** **State 3 — exploration** (arcs building; globe holds centre-right behind the slab edge).
- **Connection:** the rounded-top slab “lifts” over the scene from the overview — the page’s signature handoff.
- **Reduced-motion:** static rows; orbit rings static.
- **Functional preserved:** exactly 4 `partner-university-card reveal card-3d` articles (**exact class string test-locked**), tag links, logo alt texts, `#partners` id.

**Row 5 — Programme overview** — `sections/programme-overview-light.blade.php` (`#programmes`)
- **Existing content:** eyebrow, H2, intro, route-flow strip (4 flow labels + icons), 4 route entries (icon, title, subtitle, description, tags) with `data-toggle-route` accordions, prior-study H3 + 3 checker texts — verbatim.
- **New layout:** flow strip becomes a horizontal connective rail (icon + label nodes joined by a hairline) — a wayfinding line, not cards; the 4 routes become expandable editorial rows (title + subtitle visible, description/tags in the existing toggle body) divided by hairlines; prior-study becomes 3 divided info columns with a shared top rule.
- **Typography:** route titles `--fs-card-title`; subtitles small caps-ish caption style (existing `.uni`); tags as small chips (existing `.route-tags`, radius from `--radius-card`).
- **Background/surface:** transparent upper half (scene shows through the rail), warm-white slab for the route rows where copy is dense.
- **Asset treatment:** existing icons only.
- **Desktop:** rail full-width; rows 8-col offset left with open right margin for scene; prior-study 3 columns.
- **Mobile:** rail wraps vertically or scrolls horizontally *as static content* (no auto-motion); rows stack; accordions keep `+` toggle.
- **Entrance/exit:** rail line draws once (existing `route-flow::before` draw behaviour); rows fade-up; accordion is functional, not animated beyond height.
- **Globe/camera:** late **State 3** — arcs at full restraint, globe preparing to recede for the catalogue.
- **Connection:** rail visually continues the overview’s route rows; scene holds steady so the dense section after can take over.
- **Reduced-motion:** static rail, accordions still toggle (instant height).
- **Functional preserved:** `data-toggle-route` toggles, all 4 routes’ links/tags, flow labels, `#programmes` id (test-locked position), programme icon-badge gradient rules (test-locked CSS).

**Row 6 — Programme directory** — `sections/programme-directory.blade.php` (`#catalogue`, dark)
- **Existing content:** eyebrow, H2, intro, `#catalogueTotal` + “programme listings”, filter sidebar (Browse subjects / Select one to filter / All subjects + per-subject counts / availability note), Browse the listings, `#catalogueCount` live region, `#catalogueTable` (3 columns, all DB rows), footnote — verbatim; all counts genuine, all kept.
- **New layout:** dense reading slab: full-section opaque deep surface (existing dark `#071444` family at ≥0.97 or solid) with the table as the hero element — generous cell padding, thin row rules, sticky-ish header row on scroll (CSS only, not a pin of the section); filters as a left rail list (existing structure) with count badges; index counter becomes a large display numeral in the header (it is a real count, allowed).
- **Typography:** table body `--fs-body` 15–16px minimum; headings display; counts tabular-nums.
- **Background/surface:** opaque — the globe is dimmed to a faint side presence and does not compete.
- **Asset treatment:** none new; existing catalogue glows can stay at low opacity.
- **Desktop:** sidebar 3 / content 9 split (existing shell refreshed); table full width of content column.
- **Mobile:** filters wrap as static chip rows; table keeps horizontal readability via the existing responsive rules (no chart/effects on data); counts remain visible.
- **Entrance/exit:** header fades up; rows appear with the table (no per-row animation that delays scanning).
- **Globe/camera:** end of **State 3 → recede:** globe parks far-left, dim, slow — dense information wins.
- **Connection:** programme rows above flow naturally into the full catalogue; scene steps back rather than switching.
- **Reduced-motion:** identical, minus scene.
- **Functional preserved:** filter buttons + `data-filter`/`aria-pressed` JS, `#catalogueTable`, `#catalogueTotal`, `#catalogueCount` (`role="status"`), `data-subject` rows, footnote, empty-state (`Showing 0 programmes`) behaviour.

**Row 7 — Testimonials** — `pages/mba-masters-landing/testimonials.blade.php` + `components/voices-testimonials.blade.php` (`#mlp-testimonials`, **shared — CSS-only restyle + autoplay guard**)
- **Existing content:** label, heading, intro, stack-caption, every quote/name/role/photo (DB), prev/next/toggle controls — exact attribution kept. No autoplay (brief) — implemented via decision D6.
- **New layout:** editorial quote feature: one dominant quote at `--fs-hero-sub`-scale display type with attribution beneath in caption style; remaining quotes as smaller divided entries; the portrait stack kept (test-locked CSS in `bachelor-landing-sections.css` from the `/* Bachelor testimonials: compact 3D stage` marker — those rules stay).
- **Typography:** quotes in display font (or Poppins light at large size — choose display for editorial voice); attribution exactly as stored.
- **Background/surface:** warm-white transparent-to-opaque gradient; quotes on local slabs so scene (now transforming) never sits behind text.
- **Asset treatment:** existing portraits at existing sizes; no new images.
- **Desktop:** 6/6 quote + stack split, quote left-aligned at column 2 (asymmetric).
- **Mobile:** stack shrinks per existing locked media rules (18rem/16rem); quote full width.
- **Entrance/exit:** gentle fade-up; portrait stack keeps its restrained 3D tilt (static, test-locked).
- **Globe/camera:** early **State 4 — transformation begins** (bands start separating, low-key, behind the slab).
- **Connection:** quiet reading beat while the scene quietly starts transforming — sets up the questions/benefits peak.
- **Reduced-motion:** static quote layout; carousel manual-only (its own script already respects reduced motion).
- **Functional preserved:** `#mlp-testimonials` single id + position after `#programmes` (test-locked), `data-testimonial-prev/next/toggle`, `data-voices-section`, `show_section` conditional, component props contract.

**Row 8 — Route questions** — `sections/route-questions-light.blade.php` (`#questions`)
- **Existing content:** eyebrow, H2, 6 Q/A items (icon, question, answer, 2 optional links) — verbatim. **CSS counter `01–06` removed** (audit §5 #6).
- **New layout:** two-column editorial Q&A grid (desktop) with hairline dividers instead of the numbered card grid; question in display semibold, answer in body; optional links as arrow text. Keep the section’s existing tinted gradient background (existing palette, `index.blade.php:459`) as a soft scene-crossfade plane at reduced opacity so the transforming globe reads through faintly at the edges.
- **Typography:** questions at `--fs-card-title`; answers `--fs-body`.
- **Background/surface:** existing `#questions` gradient kept but opened up (less opaque centre) — or kept opaque if contrast testing demands; decision stays with reading comfort.
- **Asset treatment:** existing icons in small badges.
- **Desktop:** 2×3 divided grid; generous gutters.
- **Mobile:** single column, dividers only.
- **Entrance/exit:** items fade-up staggered; no counter animations (counters gone).
- **Globe/camera:** mid **State 4** — transformation visible in margins; centre kept calm behind dividers.
- **Connection:** testimonials’ quiet beat escalates into the transformation here.
- **Reduced-motion:** static grid, tint kept.
- **Functional preserved:** both optional links (`#admission-documents`, `#fees`), icons, `#questions` id.

**Row 9 — Benefits** — `sections/benefits-dark.blade.php` (`#benefits`, dark)
- **Existing content:** eyebrow, H2, intro, 3 benefit entries (icon, title, body, 2 with links), callout (strong lead + text + link) — verbatim.
- **New layout:** three stacked editorial rows on the dark act-break — big display title left, body right, hairline dividers in `rgba(255,255,255,.14)`; callout as a highlighted strip with left rule. No floating stat cards.
- **Typography:** titles at `--fs-section-title`-adjacent scale; strong lead of callout in display.
- **Background/surface:** dark `#071444` at ~0.8 alpha over the scene so the **transformation peak** (detached rings, expanded shell, wireframe silhouette) glows through between rows; text on the alpha-dark field stays ≥7:1 via existing `--text-h`/`--text-body`.
- **Asset treatment:** existing icons only.
- **Desktop:** rows span columns 2–11; scene peak occupies the negative space right of titles.
- **Mobile:** rows stack; alpha raised to ~0.94 for legibility.
- **Entrance/exit:** rows fade-up; scene peak is scroll-scrubbed (reversible).
- **Globe/camera:** **State 4 peak** — camera at ¾ reframed view of the fully transformed structure.
- **Connection:** questions’ faint transformation completes here at maximum (but restrained) contrast.
- **Reduced-motion:** static dark section, no scene.
- **Functional preserved:** both links (`#cost-time-advantage`, `#admission-documents`), callout link (`#route-checklist`), `#benefits` id.

**Row 10 — Who it’s for** — `sections/who-it-s-for-light.blade.php` (`#audience`)
- **Existing content:** eyebrow, H2, 3 audience entries (image + alt, title, body, link) — verbatim; media settings + Unsplash fallbacks as today.
- **New layout:** staggered media compositions — image/text pair alternating left/right (3 rows), images with clip-path masked reveals and very slight parallax (transform-only, ≤24px); not a 3-card grid.
- **Typography:** titles `--fs-card-title`; body in measure.
- **Background/surface:** white (existing `#audience` white override kept) — first solid reading plane of the resolution act; scene visible only at section edges.
- **Asset treatment:** existing three images, lazy kept, alts kept; masks reveal from existing images only.
- **Desktop:** alternating 5/7 and 7/5 rows; images 4:3 as today.
- **Mobile:** single column, image above text, masks become simple fades.
- **Entrance/exit:** masked reveal one-shot; no exit motion.
- **Globe/camera:** **State 5 — resolution begins** — elements converging, globe shrinking to edge presence.
- **Connection:** benefits’ dark peak exhales into this calm light plane; scene visibly settles as the first white slab rises.
- **Reduced-motion:** static images, no masks/parallax.
- **Functional preserved:** all three links (`#programmes` ×2, `#admission-documents`), image alts, `#audience` id.

**Row 11 — Enrolment process** — `sections/enrolment-process-light.blade.php` (`#process`, white)
- **Existing content:** eyebrow, H2, 4 steps (icon, title, body), “Who may apply” + 3 audience items — verbatim. Steps have no numerals (keep it that way).
- **New layout:** horizontal process rail on desktop — 4 icon nodes joined by a drawn hairline, titles + bodies under each node (the existing stepper structure, widened); “Who may apply” as 3 divided columns beneath a rule.
- **Typography:** step titles display semibold; bodies 14–15px.
- **Background/surface:** white slab (existing) — reading settles further.
- **Asset treatment:** existing step icons.
- **Desktop:** rail full-width; who-may-apply 3 columns.
- **Mobile:** rail becomes vertical (existing pattern), who-may-apply stacks.
- **Entrance/exit:** line draws once on enter (existing `.stepper::before` behaviour retained); nodes fade in sequence via `--motion-order`.
- **Globe/camera:** mid **State 5** — calm, small, edge-parked.
- **Connection:** audience’s alternating rows resolve into a single linear rail — order without numbers.
- **Reduced-motion:** rail fully drawn, all nodes visible.
- **Functional preserved:** `#process` id, stepper semantics, all 4 step texts, 3 who-may-apply texts.

**Row 12 — Documents required** — `sections/documents-required-for-admission.blade.php` (`#admission-documents`)
- **Existing content:** eyebrow, H2, intro, 3 groups (title, qualifier, every list item), fine print — verbatim. **Group numbers `01–03` removed** (audit §5 #3) while the settings `number` keys stay untouched in config (no DB/schema change).
- **New layout:** three clear information groupings as divided columns (desktop) — group title + optional qualifier (`GAU track only` as a small tag), then the item list with thin check/dot markers; fine print under a rule. Fully opaque reading surface.
- **Typography:** group titles display; items at `--fs-body` with generous line-height.
- **Background/surface:** warm-white solid (≥0.97) — motion fully settled while users read requirements.
- **Asset treatment:** none (no icons required; keep existing if present).
- **Desktop:** 3 columns with vertical hairline dividers; asymmetric start at column 2.
- **Mobile:** groups stack; lists remain complete and scannable.
- **Entrance/exit:** one-shot fade only — no stagger that delays reading.
- **Globe/camera:** **State 5, settled** — globe minimal, barely present at edge.
- **Connection:** process rail ends; documents begin as the quietest reading plane yet.
- **Reduced-motion:** identical.
- **Functional preserved:** all 13 list items, qualifier, fine print, `aria-labelledby`, `#admission-documents` id; `documents.groups[].number` keys unchanged in config (only the Blade render span is dropped).

**Row 13 — Cost & time advantage** — `sections/cost-time-advantage.blade.php` (`#cost-time-advantage`, dark)
- **Existing content:** eyebrow, H2, intro, 3 value entries with labels `TIME` / `COST` / `FLEXIBILITY` (title, body, one link) — verbatim; label words are content and stay.
- **New layout:** three full-width labelled rows — label word as large display type in the left column, title+body right, hairline dividers; `Review Fees` link as arrow text. Not cards.
- **Typography:** labels at `--fs-section-title` scale in `--color-accent-light`; body in `--text-body` dark theme.
- **Background/surface:** dark section kept; alpha ~0.88 over scene (scene calm — no competition).
- **Asset treatment:** none.
- **Desktop:** 3/9 label/content split per row.
- **Mobile:** label above content, rows stack.
- **Entrance/exit:** rows fade-up; labels may clip-reveal once.
- **Globe/camera:** late **State 5** — reassembled, quiet.
- **Connection:** documents’ stillness continues; dark band echoes the benefits act-break at lower intensity.
- **Reduced-motion:** static.
- **Functional preserved:** `#cost-time-advantage` id, `aria-labelledby`, link `#fees`, all three labels/titles/bodies.

**Row 14 — Fees comparison** — `sections/fees-comparison-dark.blade.php` → shared `pages/global-bachelors-pathway/comparison.blade.php` (`#fees`, dark, **shared — CSS-only restyle**)
- **Existing content:** eyebrow, heading (rich HTML), all comparison cards (title, duration, bullets, tagline, price panel, recommended badge), callout (label/value/description), every testid — verbatim; DB-driven.
- **New layout:** structured information layout — 3-card comparison grid becomes a divided column table-like arrangement with strong price typography (prices at display weight), thin vertical rules instead of floating card boxes; callout as a full-width strip. **Tabular meaning and mobile readability preserved — no visual effects on data.**
- **Typography:** card titles display; prices tabular display bold; bullets body.
- **Background/surface:** opaque dark slab (existing theme-dark) — dense numbers get full contrast.
- **Asset treatment:** none.
- **Desktop:** 3 equal columns + callout strip; recommended badge kept.
- **Mobile:** columns stack to rows; prices never below 18px; no horizontal scroll for core figures.
- **Entrance/exit:** one-shot fade; no number animations (no count-ups on fees).
- **Globe/camera:** **State 5, quietest** — near-still.
- **Connection:** cost/time labels flow directly into the fee figures they reference.
- **Reduced-motion:** identical.
- **Functional preserved:** `data-testid="gbp-comparison"`, card testids, `id="fees"`, `$bachelorFeesSection` branch (the GBP page’s light branch untouched), all figures (`EUR 58,000` etc. as rendered from DB), eyebrow rule (test-locked `#202947` CSS retained).

**Row 15 — Route checklist** — `sections/route-checklist-light.blade.php` (`#route-checklist`)
- **Existing content:** eyebrow, H2, intro, 4 items (title + body each), checkmark marks — verbatim. **`01–04` indices removed** (audit §5 #4).
- **New layout:** four full-width divided rows — checkmark in a small circle, title + body on one line-pair; hairline separators. No numbered cards.
- **Typography:** titles display semibold; body in measure.
- **Background/surface:** warm-white solid; quiet.
- **Asset treatment:** existing checkmark SVG.
- **Desktop:** rows span columns 2–11.
- **Mobile:** stack; marks inline.
- **Entrance/exit:** rows fade-up, quick.
- **Globe/camera:** **State 5** continuing — calm.
- **Connection:** fees figures resolve into the “what to confirm” list — a natural exhale.
- **Reduced-motion:** static.
- **Functional preserved:** exact strings `id="route-checklist" aria-labelledby="route-checklist-title"` and `class="bachelor-checklist-card reveal"` (**test-locked**), all 4 items, `#route-checklist` id, and the test-locked grid CSS rules in `bachelor-landing-sections.css` (new layout may add rules after them; it may not delete them).

**Row 16 — Counsellor** — `sections/counsellor-light.blade.php` (`#counsellor`)
- **Existing content:** eyebrow, H2, both paragraphs, both CTAs, counsellor image + alt (settings/Unsplash fallback) — verbatim.
- **New layout:** split media composition — copy left (two paragraphs + CTA pair), photo right with a masked reveal and slight parallax; photo given editorial framing (thin rule or offset crop), not a rounded card.
- **Typography:** H2 section scale; paragraphs in `--measure`.
- **Background/surface:** warm-white with generous space — the last calm human beat before FAQ/CTA.
- **Asset treatment:** existing image only, lazy kept, alt kept.
- **Desktop:** 6/6 split, photo bleeding slightly toward the page edge (asymmetric).
- **Mobile:** copy then image, full width.
- **Entrance/exit:** copy fades; image mask-reveals once.
- **Globe/camera:** **State 5 → transition to 6** — globe begins its final repositioning behind the photo side.
- **Connection:** checklist rows end; the photo introduces warmth after information density.
- **Reduced-motion:** static image, no mask.
- **Functional preserved:** both CTA links (`#hero-enquiry`, `#programmes`), image alt, `#counsellor` id.

**Row 17 — FAQ** — `sections/faq-light.blade.php` (`#faq`, white)
- **Existing content:** eyebrow, H2, all 7 questions + answers + 2 optional links — verbatim, all answers in the DOM. **Numeric prefixes `1.`–`7.` removed** (audit §5 #5).
- **New layout:** full-width accordion list — question rows with hairline dividers, question text at display scale, `+`/`−` indicator (existing `.faq-plus`), answers expanding in the normal document flow on an opaque white surface. Semantic buttons stay.
- **Typography:** questions `--fs-card-title`; answers `--fs-body` at `--measure`.
- **Background/surface:** white (existing `#faq` white override) — fully settled reading before conversion.
- **Asset treatment:** none.
- **Desktop:** single column list across columns 2–11 (long questions need width).
- **Mobile:** same, full-bleed within gutters.
- **Entrance/exit:** rows fade-up one-shot; accordion height transitions existing.
- **Globe/camera:** **State 6 — closing begins:** pull-back starts, arcs soften; motion settles *before* this section per brief.
- **Connection:** counsellor calm deepens into stillness; scene visibly quieting.
- **Reduced-motion:** accordion toggles instantly; no scene.
- **Functional preserved:** `data-faq` buttons, `aria-expanded`, `aria-controls`, `aria-hidden`/`inert` answer contract, single-open behaviour, both links (`#admission-documents`, `#fees`), `#faq` id.

**Row 18 — Final CTA** — `sections/final-cta-dark.blade.php` (`#cta`, dark)
- **Existing content:** background image + alt (settings/Unsplash fallback), eyebrow, H2, intro, `Go to the enquiry form` link, 4 reassurance items with icons — verbatim.
- **New layout:** centred but not templated — eyebrow + H2 at display scale over the calm scene; intro + CTA on an opaque panel (existing `.form-panel` treatment, restrained); reassurance items as a single divided chip row beneath. Background photo kept dim (~0.3) under the scene for brand continuity.
- **Typography:** H2 at `--fs-hero-sub` scale; reassurance 12–13px caption.
- **Background/surface:** dark alpha over the resolving scene; panel opaque white or `rgba(255,255,255,.06)` dark surface with high-contrast text (choose by contrast test; text must stay ≥7:1).
- **Asset treatment:** existing CTA image (alt kept), existing icons.
- **Desktop:** content max-width 640px centred; globe small behind, offset above the panel.
- **Mobile:** stack; panel full-width; globe fades earlier on small screens.
- **Entrance/exit:** H2 mask-reveals; panel fades; **scene opacity eases toward 0 across this section’s end.**
- **Globe/camera:** **State 6 — resolution:** pull-back complete, lighting soft, globe small/calm; fade-out begins.
- **Connection:** FAQ stillness opens into the final invitation; scene lets go gracefully.
- **Reduced-motion:** static photo + panel, no scene.
- **Functional preserved:** CTA anchor `#hero-enquiry`, all 4 reassurance texts, image alt, `#cta` id (ordering: last section before footer).

**Row 19 — Footer + floating CTA** — `index.blade.php:754–766`
- **Existing content:** brand, description, 3 link columns (11 links), copyright + `#currentYear`, floating button label/anchor — verbatim.
- **New layout:** conventional, stable, unchanged in structure; only surface/typography polish (existing theme-dark). **Canvas fully faded and rAF paused before footer top — no canvas over footer interactions.** Floating enquiry button kept, restyled to tokens only.
- **Typography:** unchanged roles (caption links, display brand).
- **Background/surface:** solid `--color-mba-dark-blue` (opaque).
- **Asset treatment:** none new.
- **Desktop:** existing 4-column grid.
- **Mobile:** existing 2-column collapse.
- **Entrance/exit:** none — the footer must feel like arrival, not animation.
- **Globe/camera:** **scene released** (opacity 0, loop paused).
- **Connection:** the fade curve from `#cta` ends exactly at footer top.
- **Reduced-motion:** identical (already static).
- **Functional preserved:** every link/anchor, `#currentYear` JS, floating button `aria-label`, `scroll-padding-top` anchor behaviour for all nav links.

---

## F. Technical implementation plan

### F.1 Smallest maintainable file-change plan

**New files (all page-scoped, served from `public/` via `cached_asset()`):**

| File | Purpose |
|---|---|
| `public/assets/css/bachelor-landing-cinema.css` | Single new stylesheet entry: editorial grid/layout tokens, scene layer styles, reading-surface rules, per-section layout overrides (loaded **after** existing page CSS so the cascade wins), reduced-motion block, counter-removal leftovers. Existing 9 stylesheets stay linked and mostly untouched. |
| `public/assets/lib/three.module.js` | Vendored Three.js ES module (version pinned; delivery method = decision D1). |
| `public/assets/js/bachelor-scene/states.js` | Six state parameter sets + pure interpolation helpers (unit-testable without WebGL). |
| `public/assets/js/bachelor-scene/scroll-progress.js` | Measures section offsets → piecewise story position; rAF-throttled; re-measures on resize and on conditional-section presence. |
| `public/assets/js/bachelor-scene/globe.js` | Globe build/transform: sphere, lat/long, wireframe, points shell, orbital rings, arcs, materials/lights — all colours from existing tokens. |
| `public/assets/js/bachelor-scene/scene.js` | Renderer/camera/loop/resize/pointer-parallax/dispose; applies interpolated state each frame; canvas opacity + pause logic. |
| `public/assets/js/bachelor-landing-scene.js` | Entry module: capability gates (reduced-motion, WebGL, quality heuristic), imports the modules above, wires scroll + cleanup; no-ops into fallback on any gate failure. |

**Modified files (implementation phase — page-scoped only):**

| File | Change |
|---|---|
| `resources/views/pages/bachelor-landing-page/index.blade.php` | Additive only in `<head>` (cinema.css link after existing page CSS; optional `modulepreload` for three) and after `<body>` (`<canvas id="bachelor-scene" aria-hidden="true" …>` + scene module script tag). Chrome rows restyled (static marquee line, preloader handling per D4). **All test-locked strings preserved** (§F.8). |
| 16 page-local section partials under `pages/bachelor-landing-page/sections/` | Layout redesign markup per §E + removal of the four page-local decorative counters (guide spans, route-card numbers, document number span, checklist index span) and FAQ numeric prefix. Class/id contracts in §F.8 kept. |
| `public/assets/js/bachelor-landing-motion.js` | Retire the accreditation clone-marquee loop (attribute stays); keep/rehome stagger + hero parallax if still needed, or reduce to a stub that the scene module supersedes — file reference itself is test-locked. |
| `public/assets/css/bachelor-landing-sections.css` (and other page CSS) | Prefer **no deletions** (test-locked rules live here); optional additive tidy only. All new rules go in `bachelor-landing-cinema.css`. |
| `public/assets/js/voices-testimonials.js` (**shared**) | Only if D6 approved: additive `data-autoplay="false"` opt-out read inside `startTimer()` — default behaviour unchanged for every other page. |
| `tests/js/*` (new tests) | Add scene tests (§F.8); no weakening of existing assertions. |

**Explicitly untouched:** `routes/web.php`, all controllers, requests, settings classes, `config/bachelor_landing_page/*`, `database/**`, Filament pages/views, `layouts/app.blade.php`, `sections/accreditations.blade.php`, `pages/mba-masters-landing/testimonials.blade.php`, `pages/global-bachelors-pathway/comparison.blade.php`, `components/voices-testimonials.blade.php` (except optional D6 line), `voices-testimonials.css`, all other pages.

### F.2 Module boundaries

```
bachelor-landing-scene.js        ← entry: gates, wiring, fallback class on <html>
 ├─ scroll-progress.js           ← pure: scrollY + section offsets → story position ∈ [0..6]
 ├─ states.js                    ← pure: STATE params + lerp/interpolate (unit-testable)
 ├─ globe.js                     ← builds/updates globe group from a param object
 └─ scene.js                     ← renderer, camera, lights, rAF, pointer, resize, dispose
```

- `states.js` and `scroll-progress.js` are framework-free pure modules → Node-testable in the existing `node --test` suite.
- `globe.js` receives fully interpolated parameters — it never reads scroll itself.
- `scene.js` owns the single rAF loop and is the only module touching WebGL APIs.
- ES modules loaded natively (`type="module"` = deferred); no bundler introduced (page stays off Vite; §F.4).

### F.3 Blade hooks and DOM contract

- Canvas: `<canvas id="bachelor-scene" class="scene-layer" aria-hidden="true" data-scene-layer></canvas>` immediately after `<body>`; CSS: `position: fixed; inset: 0; width: 100%; height: 100%; z-index: 0; pointer-events: none;`. Content stacking: sections `position: relative; z-index: 1` (already relative; cinema.css sets the stacking order), navbar/progress/cursor/floating button keep z ≥ 1000.
- **Scene mapping is keyed by section `id` in `scroll-progress.js`** (single source of truth: `#hero → S1 … #cta → S6`), so **shared partials need no markup edits**. Optional `data-scene-state` attributes may be added to page-local partials as overrides later; ids remain authoritative.
- Reading surfaces: cinema.css classes (e.g. `.scene-slab`, `.scene-tint-dark`, `.scene-open`) applied to page-local section wrappers; shared sections styled through their existing ids (`#accreditations`, `#mlp-testimonials`, `#fees`) exactly as bachelor overrides already do today.
- No changes to any form, table, button, or heading markup contracts listed in §F.8.

### F.4 Asset-loading strategy

- All new assets through `cached_asset()` (mtime versioning, immutable caching preserved).
- `bachelor-landing-cinema.css` appended after `bachelor-landing-responsive.css` (index:659) — additive, order-safe for `assertSee` locks.
- Scene entry as `<script type="module" …>` at the end of `<body>` (after existing deferred scripts, before/after the inline script per load testing — recommendation: after the inline enquiry script so form logic boots first). Optional `<link rel="modulepreload" href="…/three.module.js">` in `<head>` to hide import latency.
- Three.js vendored (D1): no new external origin; record upstream version + licence header in the repo. Alternative (CDN import map) only if D1 chooses it.
- Hero image preload/eager path untouched (LCP + test-locked). Scene never blocks first paint: canvas is transparent until the module initialises.
- No Vite/Tailwind involvement; `main.css` stays unreferenced (test-locked).

### F.5 Cleanup strategy

- Single rAF loop in `scene.js`; cancelled on `dispose()`.
- Pause (not destroy) when: tab hidden (`visibilitychange`), canvas opacity reaches 0 (footer boundary), or page entering bfcache (`pagehide` → full `dispose()`: geometry/material/texture disposal, renderer.dispose(), listener removal, context loss handler removed).
- Scroll/resize/pointer listeners registered once, removed on dispose; scroll handler only marks dirty, rAF reads.
- Resize: re-measure section offsets (debounced), recompute camera aspect, clamp DPR.
- `webglcontextlost` → add `scene-off` fallback class, never auto-retry loop.
- Context: page is a full document load — no SPA teardown concerns beyond the above.

### F.6 Reduced-motion and no-WebGL fallback

Gates checked **before any WebGL work**, in this order:
1. `prefers-reduced-motion: reduce` → never init (head gate already exists for `js-motion`; reuse the same media query).
2. No WebGL context (`canvas.getContext('webgl2'/'web')` try/catch) → never init.
3. Quality heuristic (`deviceMemory ≤ 2` or `hardwareConcurrency ≤ 2`) → `data-scene-quality="low"`: DPR ≤ 1.5, half the arcs/points, simplified transformation (skip shell expansion), same state mapping.
4. Mobile (<768px): scene runs at low quality by default; scene opacity reduced where reading slabs dominate.

Fallback behaviour (any gate): `<html class="scene-off">` — hero photo at full opacity (existing visual), CSS atmosphere retained (existing gradients/rules), all `.reveal` content forced visible by the existing fallback path, zero canvas element paint, no layout shift (canvas is fixed and transparent either way). Content, links and forms are identical in every mode. JS-off: server-rendered DOM complete; canvas simply stays blank/transparent.

### F.7 Isolation — Filament, Livewire, forms, shared layouts

- **Filament:** admin pages read/write the same settings keys; the redesign changes no settings schema, no config keys, no Blade used by admin. Untouched by construction.
- **Livewire:** none renders on this page (audit §1.4). No interaction.
- **Forms:** canvas is `pointer-events: none` and `aria-hidden` permanently — it can never intercept clicks, focus or reCAPTCHA iframes; form panels are opaque slabs above the scene; `tabindex` never added to canvas; scene pauses subtle motion behind `#hero-enquiry` when focused (focusin → temporarily damp pointer parallax).
- **Shared layouts:** the page is standalone; only additive tags in `index.blade.php`. `layouts/app.blade.php` untouched → all other pages unaffected.
- **Shared partials:** untouched (id-keyed scene mapping + id-scoped CSS). Only D6, if approved, adds a default-off line to shared `voices-testimonials.js`.
- **Other pages’ CSS/JS:** untouched; `bachelor-landing-*.css` remain page-only (verified in audit §4.6).
- **DB:** no migrations, no settings writes, no schema changes; counters removed only at render time.

### F.8 Test contracts and counter removal

**Must stay green (existing locks):**
- PHP `BachelorLandingPageTest`: asset references (`bachelor-landing-motion.css/.js`, `bachelor-landing-shared.css`, `voices-testimonials.css/.js`, `bachelor-landing-responsive.css`, no `main.css`); exact 4× `partner-university-card reveal card-3d`; `data-bachelor-logo-slider`; `partners-orbit__ring--blue/red`; section ids + ordering chain; `#catalogueTable`; form field names (`programme`/`qualification` absent); `_token`; fee testids/figures; escaping; accreditation conditionality; H1/canonical/title.
- PHP `BachelorLandingEnquiryTest`: full form/CSRF/throttle/honeypot/reCAPTCHA/Zapier contract — zero changes.
- JS suite (6 files): `bachelor-checklist-design` (fees eyebrow `#202947` rule; `id="route-checklist" aria-labelledby="route-checklist-title"`; `class="bachelor-checklist-card reveal"`; checklist grid media rules; flow-node badge gradient rules), `bachelor-enquiry-setup` (bounded enquiry script markers, focusin/prepareEnquiryForm strings), `bachelor-page-improvements` (hero preload/img attrs, SEO PHP strings, `transform = \`scaleX(`), `bachelor-testimonials-design` (locked `#mlp-testimonials` block in sections.css from the `/* Bachelor testimonials: compact 3D stage` marker), `mlp-hero-lcp`, `voices-autoplay` (shared autoplay mechanism behaviour — unaffected by a default-off opt-out).
- **Known contradiction (audit §7.2):** `BachelorLandingPageTest:163` vs `:1299` disagree on `#catalogue`/`#mlp-testimonials` order; source order (catalogue first) matches `:1299`. Requires PHP environment + approval (D7) — do not touch until then.

**Counter removal (implementation, presentation-layer only):** guide spans (overview lines 40–43), route-card numbers (54/61/68), document number span (documents line 10 — config `number` keys untouched), checklist `sprintf` index (checklist line 11), FAQ `{{ $index + 1 }}.` prefix (faq line 10), `#questions` CSS counter trio (`bachelor-landing-sections.css:1164/1176/1192` — add `counter-reset: none` overrides in cinema.css rather than editing locked file, or edit those three rules with explicit justification). Meaningful numbers untouched (`#catalogueTotal`, `#catalogueCount`, filter counts, `20–24 months`, fee figures, timeline labels, `#currentYear`).

**New JS tests to add (`tests/js/`):**
1. `bachelor-scene-states.test.cjs` — state param sets exist for all six states; interpolation is monotonic/reversible (same input → same output; lerp endpoints exact).
2. `bachelor-scene-scroll.test.cjs` — piecewise mapping over a mocked section layout (incl. missing `#accreditations`/`#fees`) yields story position within bounds, monotonic in scroll, and canvas-opacity curve hits 0 at footer.
3. `bachelor-scene-gates.test.cjs` — reduced-motion and no-WebGL paths never call renderer construction; `scene-off` class applied; content-visible fallback intact.
4. `bachelor-scene-markup.test.cjs` — index contains canvas with `aria-hidden` + `pointer-events: none` CSS, cinema.css link, module tag; all §F.8 locked strings still present.

**Verification loop per section:** `npm test` after each batch; PHP suite where available; manual pass checklist in §G; performance check (scene idle CPU, scroll smoothness) and contrast check on every reading surface before marking “Reviewed”.

---

## G. Section implementation checklist

Status markers for later prompts: `[x]` = done. Planned → Implemented → Reviewed, in that order. Cross-cutting rows first, then every existing area in source order.

| # | Area (file) | Planned | Implemented | Reviewed | Notes |
|---|---|---|---|---|---|
| — | Scene core (states/scroll/globe/scene/entry modules) | [ ] | [ ] | [ ] | gates + dispose + pure-function tests |
| — | `bachelor-landing-cinema.css` entry + layer stacking | [ ] | [ ] | [ ] | cascade after existing CSS |
| — | Vendored Three.js + loading strategy (D1) | [ ] | [ ] | [ ] | |
| — | Counter removal (all six sites) | [ ] | [ ] | [ ] | presentation-layer only |
| — | New JS tests (4) + full `npm test` + PHP suite | [ ] | [ ] | [ ] | PHP env needed for feature suite |
| 0 | Header chrome: preloader/progress/topbar/navbar (`index:700–731`) | [ ] | [ ] | [ ] | static marquee (D2), preloader (D4) |
| 1 | Hero `#hero` (`sections/hero.blade.php`) | [x] | [x] | [ ] | form contract untouched; state 1. Phase 5: CSS-only composition (foundation §5) + establishing-state recomposition + responsive crescent + `#online-degrees-uae` handoff band; markup untouched. Reviewed pending manual visual pass (scrim contrast, surreal placement, H1 scale feel, seam tone). |
| 2 | Overview `#online-degrees-uae` (`…seo-overview.blade.php`) | [x] | [x] | [ ] | counters 01–04 removed (Phase 3); state 2. Phase 6: editorial split opener, hairline guide rows, divided route rows, bordered callout, one `.study-overview__reading` slab + scene lane ≥1120; `data_get`/links/figure verbatim. Reviewed pending manual visual pass (slab edge over scene, lane width, row rhythm, mobile stack). |
| 3 | Accreditations `#accreditations` (shared partial, CSS-only) | [ ] | [ ] | [ ] | static logos (D3); conditional kept |
| 4 | Partners `#partners` (`partners-light.blade.php`) | [ ] | [ ] | [ ] | 4-card class string + orbit markup locked |
| 5 | Programme overview `#programmes` (`programme-overview-light.blade.php`) | [ ] | [ ] | [ ] | accordions + flow rail |
| 6 | Catalogue `#catalogue` (`programme-directory.blade.php`) | [ ] | [ ] | [ ] | table/filters/counts locked; opaque slab |
| 7 | Testimonials `#mlp-testimonials` (shared, CSS-only) | [ ] | [ ] | [ ] | no autoplay (D6); locked CSS block kept |
| 8 | Route questions `#questions` (`route-questions-light.blade.php`) | [ ] | [ ] | [ ] | CSS counter removed; state 4 mid |
| 9 | Benefits `#benefits` (`benefits-dark.blade.php`) | [ ] | [ ] | [ ] | transformation peak; state 4. Phase 8: scene-window background alpha applied per §E (~0.8 + text-alpha contrast guard); layout redesign still pending. |
| 10 | Audience `#audience` (`who-it-s-for-light.blade.php`) | [ ] | [ ] | [ ] | masked media rows; state 5 begins |
| 11 | Process `#process` (`enrolment-process-light.blade.php`) | [ ] | [ ] | [ ] | horizontal rail, no numerals |
| 12 | Documents `#admission-documents` (`…documents-required…blade.php`) | [ ] | [ ] | [ ] | 01–03 render removed; all items kept |
| 13 | Cost/time `#cost-time-advantage` (`cost-time-advantage.blade.php`) | [ ] | [ ] | [ ] | TIME/COST/FLEXIBILITY kept as content. Phase 8: scene-window background alpha applied per §E (~0.88 + text-alpha contrast guard); layout redesign still pending. |
| 14 | Fees `#fees` (shared comparison partial, CSS-only) | [ ] | [ ] | [ ] | tabular integrity; testids kept |
| 15 | Checklist `#route-checklist` (`route-checklist-light.blade.php`) | [ ] | [ ] | [ ] | index removed; locked classes/CSS kept |
| 16 | Counsellor `#counsellor` (`counsellor-light.blade.php`) | [ ] | [ ] | [ ] | split media composition |
| 17 | FAQ `#faq` (`faq-light.blade.php`) | [x] | [x] | [ ] | numeric prefix removed (Phase 3); aria contract kept. Phase 7: CSS-only §7 — full-width hairline rows (cols 2–11 ≥1120), questions at `--fs-card-title`, answers at `--fs-body`/`--measure`, flat rows, brand links; markup/loop/buttons untouched; accordion height → scroll refresh already covered by body ResizeObserver. Reviewed pending manual visual pass (row rhythm, question scale, link styling). |
| 18 | Final CTA `#cta` (`final-cta-dark.blade.php`) | [x] | [x] | [ ] | scene fade begins; state 6. Phase 7: CSS-only §8 + one `reveal` class on the panel — dark-alpha surface reveals the resolving globe, photo ~0.3, aurora stilled, H2 `--fs-hero-sub` @640px, reassurance = one chip row; anchor `#hero-enquiry` + 4 items + alt verbatim. Reviewed pending manual visual pass (alpha contrast, chip wrap, panel over globe). |
| 19 | Footer + floating CTA (`index:754–766`) | [x] | [x] | [ ] | scene released before footer; links kept. Phase 7: CSS-only §9 — solid dark-blue surface, uppercase display column heads, link hover/focus, bottom-bar polish, wa-float token hover; content/links/`#currentYear`/aria-label verbatim; scene release verified (story 6 → opacity 0 → loop stop, pointer-events none). Reviewed pending manual visual pass (footer contrast, float overlap). |
| — | Cross: reduced-motion / no-WebGL / low-end passes | [ ] | [ ] | [ ] | Phase 8: no-JS content rescue (FAQ/route bodies/preloader) + gates verified statically; real-device spot check pending |
| — | Cross: performance (idle CPU, scroll fps, payload) + contrast audit | [ ] | [ ] | [ ] | Phase 8: render-on-change idle skip, resize-safe measurement, breakpoint-continuous responsive blend; measurement + contrast audit pending |
| — | Cross: content-fidelity diff (copy verbatim, order intact, no invented values) | [ ] | [ ] | [ ] | diff rendered text vs audit §2 |
| — | Cross: test-lock review (all §F.8 assertions) + decision log updated | [ ] | [ ] | [ ] | |

---

## Decisions requiring your input

1. **D1 — Three.js delivery.** Recommended: **vendor the official ES module** at `public/assets/lib/three.module.js` (version pinned, licence noted, served via `cached_asset()`) — no new external origin, works with the existing no-bundler page. Alternatives: CDN + import map (smaller repo, new origin + availability risk), or a Vite entry (build-pipeline change for a page that currently bypasses Vite entirely). Payload ≈ 600 KB gzipped-ish module, loaded deferred after first paint.
2. **D2 — Topbar marquee.** Recommended: keep the text, render it as a **static centred line** (one-time fade-in) — the brief discourages continuous motion. Alternative: keep the existing infinite marquee (it is chrome, not body copy).
3. **D3 — Accreditation logo strip.** Recommended: **static responsive grid**, retiring the clone-loop marquee in `bachelor-landing-motion.js` while keeping the test-locked `data-bachelor-logo-slider` attribute. Alternatives: finite controlled scroll with prev/next, or keep the slow infinite loop (conflicts with the brief’s “avoid a continuously moving marquee”).
4. **D4 — Preloader.** Recommended: **remove the overlay markup** (it is dismissed by script on load today, so users effectively never see it) and let the scene’s establishing state be the intro. Alternative: keep markup and turn it into a real scene-curtain reveal (more work, briefens first paint).
5. **D5 — Globe geography.** Recommended: **fully abstract** — lat/long, points and arcs with no city emphasis, safest against the no-invented-claims guardrail. Option B: unlabeled soft glow points at the four cities the existing overview graphic already names (Dubai, Riyadh, Doha, Muscat) — supported by source copy, still no labels/markers text. Option C (not recommended): labelled markers.
6. **D6 — Testimonials autoplay.** The brief forbids autoplay; the shared `voices-testimonials.js` autoplays on intersection and a test locks that mechanism. Recommended: add a **default-off `data-autoplay="false"` opt-out** in the shared script (one guard inside `startTimer()`) and set the attribute from this page — other pages and the existing test unaffected. Alternatives: page-scoped pause hack (fragile), or leave autoplay (violates the brief).
7. **D7 — Contradictory PHP ordering assertion.** `BachelorLandingPageTest:163` (catalogue after testimonials) cannot pass with the current source order and contradicts `:1299` (catalogue before testimonials). Recommended: when a PHP environment is available, run the suite and **fix line 163 to match the actual include order** (align with `:1299`), documenting the change. Requires your approval to modify a test; the alternative — reordering sections — would break include order, `:1299`, and the redesign’s own source-order rule.
8. **D8 — PP Neue Montreal loading.** The audit found this page declares the display font but never imports it (only Poppins; the cdnfonts link lives in the layout this page doesn’t extend). Recommended: **add the same cdnfonts stylesheet link to this page** so the declared display family actually renders (matches “strong typography using existing font families”; the origin is already used site-wide). Alternative: leave the Helvetica/Arial fallback as-is.
9. **D9 — Custom cursor.** Recommended: **keep** the existing fine-pointer dot/ring cursor unchanged (it is subtle, existing behaviour, unrelated to scene control). Alternative: remove it during the redesign for a cleaner editorial feel.

No implementation begins until you confirm these decisions (or accept the recommendations wholesale).
