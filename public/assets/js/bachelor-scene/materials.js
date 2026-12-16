/*
 * Brand-derived materials and the soft lighting rig.
 *
 * Every hex value is copied verbatim from the audit token table
 * (docs/bachelor-redesign/source-audit.md §3.1) — no new hue is introduced
 * here or anywhere in the scene:
 *   --color-mba-dark-blue #071444 · --color-mba-blue #0f2983
 *   --color-mba-red       #b20202 · --color-warm-white #f5f0eb
 *   --color-accent        #ebebf3 · --color-accent-light #beafff
 */
import * as THREE from '../../lib/three.module.js';

export const PALETTE = Object.freeze({
  deepBlue: 0x071444,
  blue: 0x0f2983,
  red: 0xb20202,
  warmWhite: 0xf5f0eb,
  accent: 0xebebf3,
  accentLight: 0xbeafff,
});

/* Solid shaded sphere: brand blue, tinted toward deep blue by `tint`. */
export function makeSurfaceMaterial() {
  return new THREE.MeshStandardMaterial({
    color: PALETTE.blue,
    roughness: 0.55,
    metalness: 0.05,
    transparent: true,
    opacity: 1,
  });
}

/* Thin line treatment (lat/long, wireframe, bands, arcs). */
export function makeLineMaterial(color, opacity = 1) {
  return new THREE.LineBasicMaterial({
    color,
    transparent: true,
    opacity,
    depthWrite: false,
  });
}

/* Point treatments (surface field, expanding shell). */
export function makePointsMaterial(color, size, opacity = 1) {
  return new THREE.PointsMaterial({
    color,
    size,
    sizeAttenuation: true,
    transparent: true,
    opacity,
    depthWrite: false,
  });
}

/*
 * Soft brand-derived lighting: blue-tinted ambient so shadows stay in the
 * palette, warm-white key, blue fill, lavender rim. State intensities
 * (p.light.*) scale each light's base intensity every frame.
 */
export function createLightRig(scene) {
  const ambient = new THREE.AmbientLight(PALETTE.blue, 0.55);
  const key = new THREE.DirectionalLight(PALETTE.warmWhite, 1.6);
  key.position.set(3, 4, 5);
  const fill = new THREE.DirectionalLight(PALETTE.blue, 0.7);
  fill.position.set(-4, 1, 2);
  const rim = new THREE.DirectionalLight(PALETTE.accentLight, 1.1);
  rim.position.set(-2, 3, -5);

  scene.add(ambient, key, fill, rim);

  const base = { key: key.intensity, fill: fill.intensity, rim: rim.intensity };

  return {
    update(light = {}) {
      key.intensity = base.key * (light.key ?? 1);
      fill.intensity = base.fill * (light.fill ?? 1);
      rim.intensity = base.rim * (light.rim ?? 1);
    },
    dispose() {
      scene.remove(ambient, key, fill, rim);
      ambient.dispose();
      key.dispose();
      fill.dispose();
      rim.dispose();
    },
  };
}
