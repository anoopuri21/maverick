/*
 * Globe construction and per-frame parameter application.
 *
 * One abstract globe system, built entirely from local/procedural geometry
 * (no external models, textures, labels, pins or claims of any kind):
 *   - shaded spherical base (solid surface, opacity + tint interpolated)
 *   - latitude/longitude line overlay
 *   - wireframe overlay (crossfades against the solid surface)
 *   - surface point field + a secondary point shell that expands outward
 *   - three latitude bands that separate into an orbital ring system
 *   - restrained great-circle arcs with draw-range reveal progress
 *
 * update() is a pure application of the interpolated state — it never reads
 * scroll itself, so the scroll director stays the single source of truth.
 */
import * as THREE from '../../lib/three.module.js';
import {
  PALETTE,
  makeSurfaceMaterial,
  makeLineMaterial,
  makePointsMaterial,
} from './materials.js';

const ARC_POINTS = 64;
const ARC_LIFT = 0.22;
const SHELL_EXPANSION = 0.6;
const BAND_RADIUS_GROWTH = 0.55;
/* Rotation is fully scrubbed: every visible value is a pure function of
   the story position (plus the damped pointer offset). There is no
   time-accumulated drift — idle pages are still (blueprint §D7) and
   reverse scrolling reproduces earlier states exactly. The keyframe
   `spin` field stays in states.js as part of the uniform frame shape;
   it no longer feeds an ambient term here. */

/* Deterministic PRNG so the arc layout is identical on every load. */
function mulberry32(seed) {
  let a = seed >>> 0;
  return () => {
    a = (a + 0x6d2b79f5) >>> 0;
    let t = a;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

/* Fibonacci-sphere directions — even, deterministic point distribution. */
function fibonacciDirections(count) {
  const dirs = [];
  const golden = Math.PI * (3 - Math.sqrt(5));
  for (let i = 0; i < count; i += 1) {
    const y = 1 - (i / Math.max(count - 1, 1)) * 2;
    const radius = Math.sqrt(Math.max(0, 1 - y * y));
    const theta = golden * i;
    dirs.push(new THREE.Vector3(Math.cos(theta) * radius, y, Math.sin(theta) * radius));
  }
  return dirs;
}

/* Unit direction from spherical angles (degrees). */
function dirFrom(latDeg, lonDeg) {
  const lat = THREE.MathUtils.degToRad(latDeg);
  const lon = THREE.MathUtils.degToRad(lonDeg);
  return new THREE.Vector3(
    Math.cos(lat) * Math.cos(lon),
    Math.sin(lat),
    Math.cos(lat) * Math.sin(lon)
  );
}

/* Meridians + parallels as line segments at the given radius. */
function buildLatLongGeometry(radius, meridians = 24, parallels = 11, steps = 48) {
  const positions = [];
  const push = (a, b) => {
    positions.push(a.x, a.y, a.z, b.x, b.y, b.z);
  };

  for (let m = 0; m < meridians; m += 1) {
    const lon = (m / meridians) * 360;
    let prev = dirFrom(-90, lon).multiplyScalar(radius);
    for (let s = 1; s <= steps; s += 1) {
      const lat = -90 + (s / steps) * 180;
      const next = dirFrom(lat, lon).multiplyScalar(radius);
      push(prev, next);
      prev = next;
    }
  }

  for (let p = 1; p < parallels; p += 1) {
    const lat = -90 + (p / parallels) * 180;
    const ringRadius = radius * Math.cos(THREE.MathUtils.degToRad(lat));
    const y = radius * Math.sin(THREE.MathUtils.degToRad(lat));
    let prev = new THREE.Vector3(ringRadius, y, 0);
    for (let s = 1; s <= steps; s += 1) {
      const angle = (s / steps) * Math.PI * 2;
      const next = new THREE.Vector3(Math.cos(angle) * ringRadius, y, Math.sin(angle) * ringRadius);
      push(prev, next);
      prev = next;
    }
  }

  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
  return geometry;
}

/* Closed circle line in the XZ plane (latitude band primitive). */
function buildBandGeometry(radius = 1, segments = 96) {
  const points = [];
  for (let i = 0; i <= segments; i += 1) {
    const angle = (i / segments) * Math.PI * 2;
    points.push(new THREE.Vector3(Math.cos(angle) * radius, 0, Math.sin(angle) * radius));
  }
  return new THREE.BufferGeometry().setFromPoints(points);
}

/* One arc: normalized lerp between two surface directions with a lifted
   mid-span, sampled into a line the scroll director can draw progressively. */
function buildArcGeometry(startDir, endDir) {
  const positions = new Float32Array(ARC_POINTS * 3);
  for (let i = 0; i < ARC_POINTS; i += 1) {
    const t = i / (ARC_POINTS - 1);
    const dir = startDir.clone().lerp(endDir, t).normalize();
    const radius = 1 + ARC_LIFT * Math.sin(Math.PI * t);
    positions[i * 3] = dir.x * radius;
    positions[i * 3 + 1] = dir.y * radius;
    positions[i * 3 + 2] = dir.z * radius;
  }
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  geometry.setDrawRange(0, 0);
  return geometry;
}

function seededArcPairs(count, seed = 20261214) {
  const random = mulberry32(seed);
  const pairs = [];
  let guard = 0;
  while (pairs.length < count && guard < count * 40) {
    guard += 1;
    const a = dirFrom(random() * 140 - 70, random() * 360);
    const b = dirFrom(random() * 140 - 70, random() * 360);
    if (a.dot(b) < 0.75) pairs.push([a, b]); // avoid near-degenerate arcs
  }
  while (pairs.length < count) {
    pairs.push([dirFrom(20, 40), dirFrom(-25, 200)]);
  }
  return pairs;
}

/**
 * Build the globe system.
 * @param {{sphereSegments: number[], points: number, shellPoints: number, arcs: number}} quality
 */
export function createGlobe(quality) {
  const group = new THREE.Group();
  const disposables = [];

  const track = (obj) => {
    disposables.push(obj);
    return obj;
  };

  // — Solid shaded base ————————————————————————————————————————
  const [segW, segH] = quality.sphereSegments;
  const surfaceGeometry = track(new THREE.SphereGeometry(1, segW, segH));
  const surfaceMaterial = track(makeSurfaceMaterial());
  const surface = new THREE.Mesh(surfaceGeometry, surfaceMaterial);
  surface.renderOrder = 0;
  group.add(surface);

  // — Latitude/longitude overlay ————————————————————————————————
  const latLongGeometry = track(buildLatLongGeometry(1.003));
  const latLongMaterial = track(makeLineMaterial(PALETTE.accentLight, 0.4));
  const latLong = new THREE.LineSegments(latLongGeometry, latLongMaterial);
  latLong.renderOrder = 1;
  group.add(latLong);

  // — Wireframe overlay ————————————————————————————————————————
  const wireSource = new THREE.SphereGeometry(1.005, 18, 12);
  const wireGeometry = track(new THREE.WireframeGeometry(wireSource));
  wireSource.dispose(); // edge data was copied; the source must not leak
  const wireMaterial = track(makeLineMaterial(PALETTE.accent, 0.12));
  const wire = new THREE.LineSegments(wireGeometry, wireMaterial);
  wire.renderOrder = 2;
  group.add(wire);

  // — Surface point field ——————————————————————————————————————
  const pointPositions = [];
  for (const dir of fibonacciDirections(quality.points)) {
    pointPositions.push(dir.x * 1.007, dir.y * 1.007, dir.z * 1.007);
  }
  const pointsGeometry = track(new THREE.BufferGeometry());
  pointsGeometry.setAttribute('position', new THREE.Float32BufferAttribute(pointPositions, 3));
  const pointsMaterial = track(makePointsMaterial(PALETTE.accent, 0.016, 0.18));
  const points = new THREE.Points(pointsGeometry, pointsMaterial);
  points.renderOrder = 3;
  group.add(points);

  // — Secondary shell (expands outward during transformation) ————
  const shellPositions = [];
  for (const dir of fibonacciDirections(quality.shellPoints)) {
    shellPositions.push(dir.x, dir.y, dir.z);
  }
  const shellGeometry = track(new THREE.BufferGeometry());
  shellGeometry.setAttribute('position', new THREE.Float32BufferAttribute(shellPositions, 3));
  const shellMaterial = track(makePointsMaterial(PALETTE.accentLight, 0.02, 0));
  const shell = new THREE.Points(shellGeometry, shellMaterial);
  shell.renderOrder = 4;
  shell.scale.setScalar(1);
  group.add(shell);

  // — Latitude bands → orbital ring system ————————————————————————
  const bandBaseTilts = [-0.5, 0.15, 0.65];
  const bandTiltShift = [0.45, -0.35, 0.55];
  const bands = bandBaseTilts.map((baseTilt, index) => {
    const pivot = new THREE.Object3D();
    const geometry = track(buildBandGeometry(1));
    const material = track(makeLineMaterial(PALETTE.accentLight, 0.1));
    const line = new THREE.Line(geometry, material);
    line.renderOrder = 5;
    pivot.add(line);
    pivot.userData = { baseTilt, shift: bandTiltShift[index], phase: index * 2.1 };
    group.add(pivot);
    return { pivot, line, material };
  });

  // — Restrained arc family (single red accent arc among neutral ones) ——
  const arcs = seededArcPairs(quality.arcs).map(([start, end], index) => {
    const geometry = track(buildArcGeometry(start, end));
    const isAccentArc = index === quality.arcs - 1 && quality.arcs > 2;
    const material = track(makeLineMaterial(isAccentArc ? PALETTE.red : PALETTE.accent, 0.75));
    const line = new THREE.Line(geometry, material);
    line.renderOrder = 6;
    group.add(line);
    return { line, geometry, phase: (index / Math.max(quality.arcs, 1)) * 0.3 };
  });

  const deepColor = new THREE.Color(PALETTE.deepBlue);
  const blueColor = new THREE.Color(PALETTE.blue);
  const timeColor = new THREE.Color(); // scratch for tint lerp

  /**
   * Apply one interpolated state.
   * @param {object} p — parameters from states.js
   * @param {number} dt — seconds since last frame (clamped by the caller)
   * @param {{x: number, y: number}} pointer — damped pointer offset (±1)
   */
  function update(p, dt, pointer) {
    // Placement, scale, rotation — all scrubbed (story) + pointer only.
    const pointerYaw = pointer ? pointer.x * 0.035 : 0;
    const pointerPitch = pointer ? pointer.y * 0.02 : 0;
    group.position.set(p.globe.x, p.globe.y, p.globe.z);
    group.scale.setScalar(p.globe.scale);
    group.rotation.y = p.globe.rotY + pointerYaw;
    group.rotation.x = pointerPitch;

    // Surface: opacity + palette tint interpolation.
    surfaceMaterial.opacity = p.material.surface;
    timeColor.lerpColors(deepColor, blueColor, p.material.tint);
    surfaceMaterial.color.copy(timeColor);

    // Detail crossfade.
    latLongMaterial.opacity = p.material.latlong;
    wireMaterial.opacity = p.material.wire;
    pointsMaterial.opacity = p.material.points;

    // Secondary shell expansion.
    const shellAmount = p.transform.shell;
    shell.scale.setScalar(1 + SHELL_EXPANSION * shellAmount);
    shellMaterial.opacity = p.material.points * shellAmount;

    // Latitude bands separating into an orbital system.
    for (const band of bands) {
      const { baseTilt, shift, phase } = band.pivot.userData;
      band.pivot.rotation.x = baseTilt + shift * p.transform.bands;
      band.pivot.rotation.y = phase * p.transform.bands;
      band.pivot.scale.setScalar(1.03 + BAND_RADIUS_GROWTH * p.transform.bands);
      band.material.opacity = 0.1 + 0.5 * p.transform.bands;
    }

    // Arc draw progress (staggered per arc, reversible).
    for (const arc of arcs) {
      const local = Math.min(Math.max((p.arc.reveal - arc.phase) / 0.7, 0), 1);
      const count = Math.floor(local * ARC_POINTS);
      arc.geometry.setDrawRange(0, count < 2 ? 0 : count);
    }
  }

  function dispose() {
    for (const object of disposables) object.dispose();
    group.clear();
    disposables.length = 0;
  }

  return { group, update, dispose };
}
