/*
 * WebGL capability detection and init gates (pure decision logic —
 * browser probes are injectable so the gate matrix is unit-testable).
 *
 * Gates run BEFORE any dynamic import: when a gate fails, Three.js is
 * never fetched and the page falls back to its static branded composition
 * (hero photo + CSS atmosphere + fully visible content).
 */

/**
 * Decide whether the scene may initialise.
 * @param {{reducedMotion?: boolean, webgl?: boolean, saveData?: boolean}} input
 * @returns {{ok: boolean, reason: string|null}}
 */
export function evaluateGates({ reducedMotion = false, webgl = true, saveData = false } = {}) {
  if (reducedMotion) return { ok: false, reason: 'reduced-motion' };
  if (!webgl) return { ok: false, reason: 'webgl-unavailable' };
  if (saveData) return { ok: false, reason: 'save-data' };
  return { ok: true, reason: null };
}

/* Does the current browser expose a usable WebGL context? Creates and
   immediately releases a probe context so nothing is leaked. */
export function hasWebGL(doc = globalThis.document) {
  try {
    if (!doc || typeof doc.createElement !== 'function') return false;
    const canvas = doc.createElement('canvas');
    const gl = canvas.getContext('webgl2') || canvas.getContext('webgl');
    if (!gl) return false;
    gl.getExtension('WEBGL_lose_context')?.loseContext();
    return true;
  } catch {
    return false;
  }
}

export function prefersReducedMotion(win = globalThis) {
  try {
    return Boolean(win.matchMedia && win.matchMedia('(prefers-reduced-motion: reduce)').matches);
  } catch {
    return false;
  }
}

export function prefersSaveData(nav = globalThis.navigator) {
  try {
    return Boolean(nav && nav.connection && nav.connection.saveData);
  } catch {
    return false;
  }
}
