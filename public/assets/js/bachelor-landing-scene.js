/*
 * Bachelor landing page — cinematic 3D scene bootstrap (page-scoped).
 *
 * Loaded ONLY by resources/views/pages/bachelor-landing-page/index.blade.php
 * as a deferred ES module. The public entry is intentionally tiny: it runs
 * synchronous capability gates first, and only imports the scene modules —
 * and therefore Three.js — when the gates pass. On any failure the page
 * falls back cleanly:
 *   - html.scene-off  → the canvas is removed from rendering entirely
 *   - no dynamic import ever fires, so ~2 MB of scene code is never fetched
 *   - all page content, styles and interactions stay fully intact
 *
 * Reduced-motion users get the static branded composition (hero photo +
 * CSS atmosphere + fully visible content) — camera scrubbing, ambient
 * rotation and pointer parallax never start.
 */
import {
  evaluateGates,
  hasWebGL,
  prefersReducedMotion,
  prefersSaveData,
} from './bachelor-scene/capabilities.js';
import { pickQuality } from './bachelor-scene/quality.js';

const root = document.documentElement;
const canvas = document.getElementById('bachelor-scene');

function markSceneOff() {
  root.classList.add('scene-off');
}

if (!canvas) {
  markSceneOff();
} else {
  const gates = evaluateGates({
    reducedMotion: prefersReducedMotion(window),
    webgl: hasWebGL(document),
    saveData: prefersSaveData(navigator),
  });

  if (!gates.ok) {
    markSceneOff();
  } else {
    const quality = pickQuality({
      width: window.innerWidth,
      deviceMemory: navigator.deviceMemory,
      hardwareConcurrency: navigator.hardwareConcurrency,
      dpr: window.devicePixelRatio,
    });

    import('./bachelor-scene/scene.js')
      .then(({ startScene }) => startScene({ canvas, quality }))
      .catch(() => {
        // Scene failed to arrive or initialise — degrade, never break the page.
        markSceneOff();
      });
  }
}

/*
 * Live gate: if the visitor turns reduced-motion on while the scene is
 * running, release the scene and leave the static composition in place
 * (dynamic imports keep the same module instance → the same controller).
 */
if (typeof window.matchMedia === 'function') {
  const query = window.matchMedia('(prefers-reduced-motion: reduce)');
  const onChange = (event) => {
    if (!event.matches) return;
    root.classList.add('scene-off');
    import('./bachelor-scene/scene.js')
      .then(({ getActiveController }) => getActiveController()?.dispose())
      .catch(() => {});
  };
  if (typeof query.addEventListener === 'function') {
    query.addEventListener('change', onChange);
  } else if (typeof query.addListener === 'function') {
    query.addListener(onChange);
  }
}