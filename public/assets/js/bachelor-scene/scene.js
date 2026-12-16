/*
 * Scene lifecycle: renderer, single rAF loop, measurement refresh,
 * visibility pausing, pointer damping, context-loss and full disposal.
 *
 * One WebGLRenderer · one THREE.Scene · one PerspectiveCamera · one globe
 * system (enforced by the module-level activeController singleton).
 *
 * Everything visible each frame is a pure function of window.scrollY via
 * scroll-director.js → states.js. There are no entrance triggers competing
 * over camera or globe properties, and nothing accumulates over time —
 * reverse scrolling reconstructs states exactly (the only history is the
 * camera rig's sub-100ms damping toward the current scroll pose, plus the
 * damped pointer offset). When the story, pose and pointer are all
 * unchanged the frame skips its GPU work, so an idle page renders nothing.
 *
 * Measurements (section tops) refresh after fonts are ready, on window
 * load, on resize, and via a ResizeObserver on <body> — which also catches
 * accordion/dynamic content changing page height (FAQ answers, route cards).
 */
import * as THREE from '../../lib/three.module.js';
import { createLightRig } from './materials.js';
import { createGlobe } from './globe.js';
import { createCameraRig } from './camera.js';
import { interpolateState } from './states.js';
import { applyResponsiveState } from './responsive.js';
import {
  SECTION_STATES,
  measureWaypoints,
  storyAt,
  DEFAULT_HOLD,
} from './scroll-director.js';

const FOV = 42;
const NEAR = 0.1;
const FAR = 60;
const MAX_DT = 0.05; // clamp long frames (tab restore) so motion stays stable
const POINTER_DAMP = 6;
const MEASURE_DEBOUNCE = 150;
const RENDER_MIN_OPACITY = 0.004;

let activeController = null;

/* Live handle for lifecycle control from the bootstrap (reduced-motion
   change, tests). Null when no scene instance is running. */
export function getActiveController() {
  return activeController;
}

export function startScene({ canvas, quality }) {
  if (activeController) return activeController;

  const html = document.documentElement;
  let running = true;
  let rafId = 0;
  let lastTime = 0;
  let appliedOpacity = -1;
  let waypoints = [{ top: 0, at: 0 }];
  let measureTimer = 0;
  let lastStory = NaN;
  let forceRender = true;

  // — Renderer / scene / camera (exactly one of each) ————————————
  const renderer = new THREE.WebGLRenderer({
    canvas,
    alpha: true,
    antialias: quality.antialias,
    stencil: false,
    powerPreference: 'high-performance',
  });
  renderer.setClearColor(0x000000, 0);

  const scene3 = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(FOV, 1, NEAR, FAR);

  const lights = createLightRig(scene3);
  const globe = createGlobe(quality);
  scene3.add(globe.group);
  const rig = createCameraRig(camera);

  // — Pointer (optional, subtle, never drives narrative state) ————
  const pointer = { x: 0, y: 0 };
  const pointerTarget = { x: 0, y: 0 };
  let pointerEnabled = false;
  const finePointerQuery =
    typeof window.matchMedia === 'function'
      ? window.matchMedia('(hover: hover) and (pointer: fine)')
      : null;

  const onPointerMove = (event) => {
    pointerTarget.x = (event.clientX / Math.max(window.innerWidth, 1)) * 2 - 1;
    pointerTarget.y = -((event.clientY / Math.max(window.innerHeight, 1)) * 2 - 1);
  };

  if (quality.pointer && finePointerQuery && finePointerQuery.matches) {
    pointerEnabled = true;
    window.addEventListener('mousemove', onPointerMove, { passive: true });
  }

  // — Measurement ————————————————————————————————————————————
  function measure() {
    if (!running) return;
    const present = SECTION_STATES.map(({ id }) => {
      const element =
        id === 'footer' ? document.querySelector('footer') : document.getElementById(id);
      if (!element) return { id, top: null };
      const rect = element.getBoundingClientRect();
      // Zero-size means the element is hidden (display:none / not rendered) —
      // its rect is all zeros and would poison the track with a fake top.
      const visible = rect.height > 0 || rect.width > 0;
      return { id, top: visible ? rect.top + window.scrollY : null };
    });
    waypoints = measureWaypoints(present);
  }

  function scheduleMeasure() {
    if (measureTimer) clearTimeout(measureTimer);
    measureTimer = setTimeout(() => {
      measureTimer = 0;
      measure();
    }, MEASURE_DEBOUNCE);
  }

  function handleResize() {
    const width = Math.max(window.innerWidth, 1);
    const height = Math.max(window.innerHeight, 1);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, quality.dprCap));
    renderer.setSize(width, height, false); // CSS owns the canvas box
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
    // Re-measure immediately so a resize never leaves the story mapped to
    // stale section tops (the debounced pass below catches late layout
    // settle: fonts, scrollbars, images).
    measure();
    forceRender = true;
    scheduleMeasure();
  }

  // — Loop ————————————————————————————————————————————————
  function tick(now) {
    rafId = requestAnimationFrame(tick);
    const dt = Math.min(Math.max((now - lastTime) / 1000, 0), MAX_DT);
    lastTime = now;

    const story = storyAt(window.scrollY || 0, waypoints, DEFAULT_HOLD);
    const state = applyResponsiveState(interpolateState(story), {
      width: window.innerWidth,
      aspect: camera.aspect,
    });

    if (pointerEnabled) {
      const rate = 1 - Math.exp(-POINTER_DAMP * dt);
      pointer.x += (pointerTarget.x - pointer.x) * rate;
      pointer.y += (pointerTarget.y - pointer.y) * rate;
    }

    const poseMoved = rig.update(state, pointer, dt);
    const changed = forceRender || story !== lastStory || poseMoved;
    lastStory = story;
    forceRender = false;

    // Still frame: story, pose and pointer all unchanged → skip globe,
    // lights and the GPU draw entirely (idle page = still + cheap).
    if (changed) {
      globe.update(state, dt, pointer);
      lights.update(state.light);

      const opacity = Math.round(state.opacity * 1000) / 1000;
      if (opacity !== appliedOpacity) {
        canvas.style.opacity = String(opacity);
        appliedOpacity = opacity;
      }

      // At the footer the canvas is fully released: stop rendering (and the
      // loop); a scroll listener restarts it if the visitor scrolls back up.
      if (state.opacity <= RENDER_MIN_OPACITY) {
        stopLoop();
        return;
      }
      renderer.render(scene3, camera);
    }
  }

  function startLoop() {
    if (!running || rafId) return;
    lastTime = performance.now();
    rafId = requestAnimationFrame(tick);
  }

  function stopLoop() {
    if (rafId) cancelAnimationFrame(rafId);
    rafId = 0;
  }

  const onScroll = () => {
    if (!rafId) startLoop(); // cheap restart when released/stopped
  };

  const onVisibility = () => {
    if (document.visibilityState === 'hidden') stopLoop();
    else startLoop();
  };

  const onContextLost = (event) => {
    event.preventDefault(); // allow a clean fall back instead of a frozen canvas
    html.classList.add('scene-off');
    dispose();
  };

  const bodyObserver =
    typeof ResizeObserver === 'function' ? new ResizeObserver(scheduleMeasure) : null;
  bodyObserver?.observe(document.body);

  window.addEventListener('resize', handleResize);
  window.addEventListener('scroll', onScroll, { passive: true });
  document.addEventListener('visibilitychange', onVisibility);
  canvas.addEventListener('webglcontextlost', onContextLost);
  window.addEventListener('pagehide', dispose);
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(scheduleMeasure).catch(() => {});
  }
  const onLoad = scheduleMeasure;
  window.addEventListener('load', onLoad, { once: true });

  // — Boot ————————————————————————————————————————————————
  // scene-live switches the hero into cinema mode (dimmed photo, transparent
  // section fill) only once the renderer is actually up — so scene-off and
  // reduced-motion visitors keep the full-opacity photo fallback, and the
  // handover fades instead of flashing.
  html.classList.add('scene-live');
  measure();
  handleResize();
  startLoop();

  function dispose() {
    if (!running) return;
    running = false;
    stopLoop();
    if (measureTimer) clearTimeout(measureTimer);

    window.removeEventListener('resize', handleResize);
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('load', onLoad);
    window.removeEventListener('pagehide', dispose);
    document.removeEventListener('visibilitychange', onVisibility);
    canvas.removeEventListener('webglcontextlost', onContextLost);
    if (pointerEnabled) window.removeEventListener('mousemove', onPointerMove);
    bodyObserver?.disconnect();

    globe.dispose();
    lights.dispose();
    rig.dispose();
    renderer.dispose();

    canvas.style.opacity = '';
    html.classList.remove('scene-live');
    appliedOpacity = -1;
    activeController = null;
  }

  activeController = { dispose };
  return activeController;
}
