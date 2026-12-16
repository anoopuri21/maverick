/*
 * Responsive scene composition (pure module — no DOM).
 *
 * On narrow layouts (single-column hero: width <= 900px, matching the
 * page's grid collapse at max-width:900) the desktop establishing
 * composition would place the globe behind the copy column. This module
 * re-anchors the globe to a shallow crescent in the upper-right of the
 * viewport — clear of the subheading paragraph, the points/CTA rows and
 * the form — and compresses story-driven travel so motion is shorter on
 * small screens.
 *
 * The narrow composition blends in continuously across a soft window
 * above the breakpoint (900 → 980px): full strength at <= 900 (exactly
 * where the CSS grid collapses), easing to the untouched desktop
 * composition at >= 980. Resizing across the breakpoint therefore never
 * snaps the camera or globe — there is no threshold jump.
 *
 * The camera FOV must match the FOV used by scene.js (42°).
 */

const FOV = 42;
const FOV_TAN = Math.tan((FOV * Math.PI) / 360);
const NARROW_MAX = 900; // matches the hero grid collapse in responsive.css
const BLEND_END = 980; // narrow strength reaches 0 here (soft resize window)

/* Screen fractions (0..1) the globe centre targets on narrow layouts. */
const NARROW_SCREEN = { x: 0.93, y: 0.16 };
/* Establishing keyframe — travel is measured relative to it so the mobile
   anchor never erases the scroll narrative, only shortens it. */
const BASE = { x: 0.55, y: 0.95 };
const TRAVEL_X = 0.5;
const TRAVEL_Y = 0.4;
const SCALE = 0.32;
const CAMERA_BACK = 0.5;
const AIM_DAMP = 0.3;

const smoothstep = (t) => t * t * (3 - 2 * t);

export function isNarrowLayout(width) {
  return width < NARROW_MAX;
}

/*
 * Narrow composition strength for a viewport width: 1 at <= 900 (the CSS
 * breakpoint), smoothly down to 0 at >= 980. Pure, monotonic, continuous —
 * a live resize across the band interpolates instead of jumping.
 */
export function narrowStrength(width) {
  if (width <= NARROW_MAX) return 1;
  if (width >= BLEND_END) return 0;
  return 1 - smoothstep((width - NARROW_MAX) / (BLEND_END - NARROW_MAX));
}

/**
 * Mutate an interpolated state for the current viewport.
 * Desktop layouts (>= 980px) pass through untouched; narrower layouts
 * blend toward the crescent anchor + reduced travel by the breakpoint
 * strength. Returns the same object for chaining.
 *
 * @param {object} state — result of interpolateState()
 * @param {{width?: number, aspect?: number}} view — viewport width and
 *   renderer aspect ratio (camera.aspect from scene.js)
 */
export function applyResponsiveState(state, view = {}) {
  const width = view.width ?? 1400;
  const f = narrowStrength(width);
  if (f <= 0) return state;

  const aspect = Math.max(view.aspect ?? 1, 0.3);

  // Narrow camera: further back + gentler aim, blended by strength f so
  // resizing through the breakpoint never snaps the pose.
  const camZ = state.camera.z + CAMERA_BACK * f;
  const aimX = 1 + (AIM_DAMP - 1) * f;
  state.camera.z = camZ;
  state.camera.tx *= aimX;
  state.camera.ty *= aimX;

  const halfHeight = FOV_TAN * camZ;
  const halfWidth = halfHeight * aspect;

  // Narrow anchor (full-strength formula on the blended camera), then the
  // final globe transform blends desktop ↔ narrow by f.
  const anchorX = state.camera.tx + (NARROW_SCREEN.x - 0.5) * 2 * halfWidth;
  const anchorY = state.camera.ty + (0.5 - NARROW_SCREEN.y) * 2 * halfHeight;

  const narrowX = anchorX + (state.globe.x - BASE.x) * TRAVEL_X;
  const narrowY = anchorY + (state.globe.y - BASE.y) * TRAVEL_Y;

  state.globe.x += (narrowX - state.globe.x) * f;
  state.globe.y += (narrowY - state.globe.y) * f;
  state.globe.scale *= 1 + (SCALE - 1) * f;

  return state;
}
