/*
 * Scene state keyframes + interpolation (pure module — no DOM, no Three.js).
 *
 * One keyframe track drives every scroll-scrubbed property: camera pose,
 * globe placement/scale/spin, material opacities and tint, arc reveal,
 * latitude-band separation, secondary-shell expansion, light intensities
 * and canvas opacity. Story position is a continuous number produced by
 * scroll-director.js; this module turns it into a parameter object by
 * interpolating between neighbouring keyframes.
 *
 * Keyframe `at` values line up with the section story values in
 * scroll-director.js (0 = hero/establishing … 5 = closing … 6 = released
 * at the footer, where canvas opacity reaches 0). The six blueprint states
 * are conceptual scene behaviours — these numbers never surface as UI.
 *
 * All colour-derived values are opacities/tints over the brand palette;
 * actual hex colours live in materials.js and are taken verbatim from the
 * audit token table (no new hues).
 */

export const STATE_KEYFRAMES = [
  {
    // 0 — establishing: composed on load. The globe sits high centre-right so
    // its upper arc reads above the (bottom-anchored) form panel and its left
    // edge peeks through the column gap — never behind the dense copy column.
    at: 0,
    camera: { x: 0, y: 0.15, z: 4.6, tx: -0.5, ty: 0.05, tz: 0 },
    globe: { x: 0.55, y: 0.95, z: 0, scale: 0.98, spin: 1, rotY: 0 },
    material: { surface: 1, wire: 0.12, points: 0.18, latlong: 0.4, tint: 0 },
    arc: { reveal: 0.15 },
    transform: { bands: 0, shell: 0 },
    light: { key: 1, fill: 1, rim: 1 },
    opacity: 1,
  },
  {
    // 1 — narrative opening: real dolly closer + orbit; the globe sweeps
    // right-and-down from the establishing composition while surface detail
    // emerges — continuous with state 0, no cut at the hero boundary.
    at: 1,
    camera: { x: 0.7, y: 0.3, z: 3.9, tx: 0.15, ty: 0.08, tz: 0 },
    globe: { x: 1.05, y: 0.45, z: -0.05, scale: 1.06, spin: 1, rotY: 0.35 },
    material: { surface: 0.95, wire: 0.22, points: 0.4, latlong: 0.55, tint: 0.15 },
    arc: { reveal: 0.4 },
    transform: { bands: 0.08, shell: 0.05 },
    light: { key: 1.05, fill: 1, rim: 1.05 },
    opacity: 1,
  },
  {
    // 2 — exploration begins: arcs and point network progressively reveal.
    at: 2,
    camera: { x: 1.25, y: 0.45, z: 3.5, tx: 0.4, ty: 0.05, tz: 0 },
    globe: { x: 1, y: 0, z: -0.1, scale: 1.04, spin: 0.9, rotY: 0.8 },
    material: { surface: 0.9, wire: 0.3, points: 0.55, latlong: 0.6, tint: 0.3 },
    arc: { reveal: 0.65 },
    transform: { bands: 0.15, shell: 0.12 },
    light: { key: 1.05, fill: 1.05, rim: 1.1 },
    opacity: 1,
  },
  {
    // 2.6 — exploration recede (catalogue): side lane, dim, slow — reading wins.
    at: 2.6,
    camera: { x: 0.3, y: 0.35, z: 4.2, tx: -0.45, ty: 0, tz: 0 },
    globe: { x: -1.1, y: 0, z: -0.2, scale: 0.85, spin: 0.5, rotY: 1.15 },
    material: { surface: 0.8, wire: 0.22, points: 0.4, latlong: 0.45, tint: 0.3 },
    arc: { reveal: 0.5 },
    transform: { bands: 0.1, shell: 0.08 },
    light: { key: 0.8, fill: 0.85, rim: 0.9 },
    opacity: 1,
  },
  {
    // 3 — transformation begins: bands start separating, shell starts expanding.
    at: 3,
    camera: { x: -0.5, y: 0.6, z: 3.6, tx: 0.05, ty: 0.1, tz: 0 },
    globe: { x: -0.25, y: 0, z: 0, scale: 1, spin: 0.8, rotY: 1.6 },
    material: { surface: 0.75, wire: 0.45, points: 0.6, latlong: 0.5, tint: 0.45 },
    arc: { reveal: 0.7 },
    transform: { bands: 0.35, shell: 0.3 },
    light: { key: 1, fill: 1, rim: 1.15 },
    opacity: 1,
  },
  {
    // 3.6 — transformation peak (dark benefits act-break): full reframe, ¾ view.
    at: 3.6,
    camera: { x: -1.25, y: 0.95, z: 3.2, tx: 0.05, ty: 0.15, tz: 0 },
    globe: { x: 0, y: 0.05, z: 0, scale: 1.1, spin: 0.8, rotY: 2.1 },
    material: { surface: 0.3, wire: 0.85, points: 0.85, latlong: 0.55, tint: 0.9 },
    arc: { reveal: 0.85 },
    transform: { bands: 1, shell: 1 },
    light: { key: 0.9, fill: 1, rim: 1.35 },
    opacity: 1,
  },
  {
    // 4 — resolution begins: elements converge; globe smaller, edge-parked.
    at: 4,
    camera: { x: -0.6, y: 0.55, z: 3.7, tx: 0.2, ty: 0.05, tz: 0 },
    globe: { x: 0.6, y: 0, z: -0.05, scale: 0.92, spin: 0.7, rotY: 2.5 },
    material: { surface: 0.6, wire: 0.45, points: 0.5, latlong: 0.45, tint: 0.55 },
    arc: { reveal: 0.6 },
    transform: { bands: 0.5, shell: 0.45 },
    light: { key: 0.95, fill: 0.95, rim: 1.1 },
    opacity: 1,
  },
  {
    // 4.9 — resolution calm (counsellor): quiet, low contrast, near-still.
    at: 4.9,
    camera: { x: 0.25, y: 0.3, z: 4.3, tx: 0.55, ty: 0, tz: 0 },
    globe: { x: 1.05, y: -0.05, z: -0.1, scale: 0.74, spin: 0.45, rotY: 2.75 },
    material: { surface: 0.85, wire: 0.2, points: 0.3, latlong: 0.4, tint: 0.25 },
    arc: { reveal: 0.35 },
    transform: { bands: 0.12, shell: 0.1 },
    light: { key: 0.85, fill: 0.85, rim: 0.9 },
    opacity: 1,
  },
  {
    // 5 — closing: camera pulls back; arcs and lighting soften.
    at: 5,
    camera: { x: 0, y: 0.25, z: 4.7, tx: 0.35, ty: 0.05, tz: 0 },
    globe: { x: 0.8, y: 0.1, z: -0.05, scale: 0.66, spin: 0.4, rotY: 2.95 },
    material: { surface: 0.9, wire: 0.15, points: 0.22, latlong: 0.35, tint: 0.15 },
    arc: { reveal: 0.25 },
    transform: { bands: 0.08, shell: 0.06 },
    light: { key: 0.8, fill: 0.8, rim: 0.85 },
    opacity: 1,
  },
  {
    // 5.5 — CTA: globe small and calm behind the panel; fade begins here.
    at: 5.5,
    camera: { x: 0, y: 0.2, z: 5, tx: 0.25, ty: 0.1, tz: 0 },
    globe: { x: 0.45, y: 0.15, z: -0.1, scale: 0.6, spin: 0.3, rotY: 3.1 },
    material: { surface: 0.9, wire: 0.12, points: 0.18, latlong: 0.3, tint: 0.1 },
    arc: { reveal: 0.18 },
    transform: { bands: 0.06, shell: 0.04 },
    light: { key: 0.7, fill: 0.7, rim: 0.75 },
    opacity: 1,
  },
  {
    // 6 — released: canvas opacity 0 at the footer; rAF skips rendering.
    at: 6,
    camera: { x: 0, y: 0.2, z: 5.2, tx: 0.2, ty: 0.1, tz: 0 },
    globe: { x: 0.4, y: 0.15, z: -0.1, scale: 0.58, spin: 0.25, rotY: 3.2 },
    material: { surface: 0.9, wire: 0.1, points: 0.15, latlong: 0.28, tint: 0.1 },
    arc: { reveal: 0.12 },
    transform: { bands: 0.05, shell: 0.03 },
    light: { key: 0.6, fill: 0.6, rim: 0.65 },
    opacity: 0,
  },
];

const lerp = (a, b, t) => a + (b - a) * t;

/* Deep-lerp two parameter objects; every leaf must be a number. */
function lerpParams(a, b, t) {
  const out = {};
  for (const key of Object.keys(a)) {
    const av = a[key];
    const bv = b[key];
    out[key] =
      typeof av === 'number' && typeof bv === 'number'
        ? lerp(av, bv, t)
        : lerpParams(av, bv, t);
  }
  return out;
}

/* Smoothstep keeps section transitions free of linear kinks. */
const smoothstep = (t) => t * t * (3 - 2 * t);

/**
 * Interpolate the full parameter set for a continuous story position.
 * Values outside the keyframe range clamp to the first/last keyframe
 * (never extrapolates — reverse scroll always reproduces the same state).
 */
export function interpolateState(story) {
  const frames = STATE_KEYFRAMES;
  const first = frames[0];
  const last = frames[frames.length - 1];
  if (story <= first.at) return cloneParams(first);
  if (story >= last.at) return cloneParams(last);

  let i = 0;
  while (i < frames.length - 2 && frames[i + 1].at <= story) i += 1;
  const a = frames[i];
  const b = frames[i + 1];
  const t = smoothstep((story - a.at) / (b.at - a.at));

  const { at: _a, ...pa } = a;
  const { at: _b, ...pb } = b;
  return lerpParams(pa, pb, t);
}

/* Deep copy of a keyframe's parameters (minus its `at` marker). */
function cloneParams(frame) {
  const { at: _at, ...params } = frame;
  return JSON.parse(JSON.stringify(params));
}

/* Story value → canvas opacity (also carried in params; convenience helper). */
export function sceneOpacity(story) {
  return interpolateState(story).opacity;
}
