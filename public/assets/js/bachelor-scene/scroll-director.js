/*
 * Scroll director (pure module — no DOM; measurement is injected).
 *
 * Maps real document scroll to one continuous story position:
 *   - SECTION_STATES connects every existing content area (source order,
 *     test-locked ids) to its story value — the single place where page
 *     sections meet scene states.
 *   - buildWaypoints() turns measured section tops into an ordered track.
 *   - storyAt() derives the story position for a scroll offset. Within a
 *     section the current state HOLDS for the first `hold` fraction of the
 *     section's span, then transitions smoothly (smoothstep) toward the
 *     next section's value as that section approaches. Pure function of
 *     (scrollY, measured geometry) — scrolling down and back up always
 *     reproduces the same state; nothing is once-triggered.
 *
 * Conditional sections (#accreditations, #fees, hidden testimonials) are
 * simply absent from the measurement list; the remaining waypoints keep
 * their pre-assigned story values, so the track stays monotonic.
 */

/*
 * Story values (aligned with STATE_KEYFRAMES in states.js):
 * 0 establishing · 1 narrative opening · 2→2.6 exploration (2.6 = recede at
 * the catalogue) · 3→3.6 transformation (peak) · 4→4.9 resolution ·
 * 5 closing · 5.5 pre-fade at the CTA · 6 released at the footer.
 */
export const SECTION_STATES = [
  { id: 'hero', at: 0 },
  { id: 'online-degrees-uae', at: 1 },
  { id: 'accreditations', at: 2 },
  { id: 'partners', at: 2.2 },
  { id: 'programmes', at: 2.4 },
  { id: 'catalogue', at: 2.6 },
  { id: 'mlp-testimonials', at: 3 },
  { id: 'questions', at: 3.3 },
  { id: 'benefits', at: 3.6 },
  { id: 'audience', at: 4 },
  { id: 'process', at: 4.15 },
  { id: 'admission-documents', at: 4.3 },
  { id: 'cost-time-advantage', at: 4.45 },
  { id: 'fees', at: 4.6 },
  { id: 'route-checklist', at: 4.75 },
  { id: 'counsellor', at: 4.9 },
  { id: 'faq', at: 5 },
  { id: 'cta', at: 5.5 },
  { id: 'footer', at: 6 },
];

/* Fraction of each section span during which its state holds before the
   transition to the next section begins. */
export const DEFAULT_HOLD = 0.5;

const smoothstep = (t) => t * t * (3 - 2 * t);
const lerp = (a, b, t) => a + (b - a) * t;

/**
 * Build the ordered waypoint track from measured sections.
 * @param {Array<{id: string, top: number}>} measured — document-space tops
 *   for the sections that exist on this render, in source order.
 * @returns {Array<{top: number, at: number}>} sorted by top, strictly
 *   increasing `at`, at least one entry.
 */
export function buildWaypoints(measured) {
  const points = measured
    .filter((entry) => entry && Number.isFinite(entry.top))
    .map((entry) => ({ top: entry.top, at: entry.at }))
    .sort((a, b) => a.top - b.top);

  // Drop any waypoint whose story value would break monotonicity
  // (defensive: a zero-height or overlapping element).
  const clean = [];
  for (const point of points) {
    if (clean.length === 0 || (point.top > clean[clean.length - 1].top && point.at > clean[clean.length - 1].at)) {
      clean.push(point);
    }
  }
  return clean.length ? clean : [{ top: 0, at: 0 }];
}

/**
 * Story position for a scroll offset (window.scrollY).
 * @param {number} y — scroll offset in document pixels.
 * @param {Array<{top: number, at: number>}>} waypoints — from buildWaypoints().
 * @param {number} [hold] — hold fraction per section span (0..0.95).
 * @returns {number} continuous story position (clamped to the track range).
 */
export function storyAt(y, waypoints, hold = DEFAULT_HOLD) {
  if (!waypoints.length) return 0;
  if (y <= waypoints[0].top) return waypoints[0].at;

  const last = waypoints[waypoints.length - 1];
  if (y >= last.top) return last.at;

  // Binary search for the segment [i, i+1] containing y.
  let lo = 0;
  let hi = waypoints.length - 1;
  while (hi - lo > 1) {
    const mid = (lo + hi) >> 1;
    if (waypoints[mid].top <= y) lo = mid;
    else hi = mid;
  }

  const a = waypoints[lo];
  const b = waypoints[hi];
  const span = b.top - a.top;
  if (span <= 0) return b.at;

  const t = (y - a.top) / span;
  const h = Math.min(Math.max(hold, 0), 0.95);
  const shaped = t <= h ? 0 : smoothstep((t - h) / (1 - h));
  return lerp(a.at, b.at, shaped);
}

/**
 * Join measured SECTION_STATES entries with their tops.
 * @param {Array<{id: string, top: number|null}>} present — one entry per
 *   section actually in the DOM (top null/undefined when absent).
 */
export function measureWaypoints(present) {
  const measured = [];
  for (const state of SECTION_STATES) {
    const match = present.find((entry) => entry.id === state.id);
    if (match && Number.isFinite(match.top)) {
      measured.push({ id: state.id, top: match.top, at: state.at });
    }
  }
  return buildWaypoints(measured);
}
