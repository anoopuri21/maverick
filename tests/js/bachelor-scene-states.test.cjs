const assert = require('node:assert/strict');
const path = require('node:path');
const { pathToFileURL } = require('node:url');

const statesUrl = pathToFileURL(
  path.resolve('public/assets/js/bachelor-scene/states.js')
).href;
const responsiveUrl = pathToFileURL(
  path.resolve('public/assets/js/bachelor-scene/responsive.js')
).href;

async function main() {
  const { STATE_KEYFRAMES, interpolateState, sceneOpacity } = await import(statesUrl);
  const { applyResponsiveState, isNarrowLayout } = await import(responsiveUrl);

  // — Keyframe track: one continuous0 → 6 story, strictly increasing ————
  const ats = STATE_KEYFRAMES.map((frame) => frame.at);
  assert.equal(ats[0], 0, 'story starts at 0 (establishing)');
  assert.equal(ats[ats.length - 1], 6, 'story releases at 6 (footer)');
  assert.ok(STATE_KEYFRAMES.length >= 6, 'enough keyframes to cover the six states');
  for (let i = 1; i < ats.length; i += 1) {
    assert.ok(ats[i] > ats[i - 1], `keyframe ${i} must advance (${ats[i - 1]} -> ${ats[i]})`);
  }

  // — Every keyframe carries the identical parameter shape ————————————
  const topLevel = Object.keys(STATE_KEYFRAMES[0]).sort();
  for (const frame of STATE_KEYFRAMES) {
    assert.deepEqual(Object.keys(frame).sort(), topLevel, `frame at ${frame.at} shape`);
  }
  for (const group of ['camera', 'globe', 'material', 'arc', 'transform', 'light']) {
    const shape = Object.keys(STATE_KEYFRAMES[0][group]).sort();
    assert.ok(shape.length > 0, `${group} group present`);
    for (const frame of STATE_KEYFRAMES) {
      assert.deepEqual(
        Object.keys(frame[group]).sort(),
        shape,
        `${group} group shape at ${frame.at}`
      );
    }
  }
  assert.equal(typeof STATE_KEYFRAMES[0].opacity, 'number');

  // — Boundary behaviour: clamps, never extrapolates ————————————————
  const stripAt = (frame) => {
    const { at, ...params } = frame;
    return params;
  };
  assert.deepEqual(interpolateState(0), stripAt(STATE_KEYFRAMES[0]));
  assert.deepEqual(interpolateState(-5), stripAt(STATE_KEYFRAMES[0]), 'clamps below track');
  assert.deepEqual(interpolateState(6), stripAt(STATE_KEYFRAMES[STATE_KEYFRAMES.length - 1]));
  assert.deepEqual(interpolateState(42), stripAt(STATE_KEYFRAMES[STATE_KEYFRAMES.length - 1]), 'clamps above track');

  // — Exact keyframe reproduction (scrubbing hits states precisely) ————
  for (const frame of STATE_KEYFRAMES) {
    const state = interpolateState(frame.at);
    const expected = stripAt(frame);
    assert.deepEqual(state, expected, `interpolateState(${frame.at}) reproduces its keyframe`);
  }

  // — Mid-segment interpolation stays between its neighbours ——————————
  const mid = interpolateState(0.5);
  const [first, second] = STATE_KEYFRAMES;
  assert.ok(
    mid.camera.z <= first.camera.z && mid.camera.z >= second.camera.z,
    'camera z moves toward the next keyframe'
  );
  assert.ok(
    mid.material.surface <= first.material.surface && mid.material.surface >= second.material.surface,
    'surface opacity interpolates between neighbours'
  );

  // — Canvas opacity: 1 through the story, fades to 0 at release ——————
  assert.equal(interpolateState(0).opacity, 1);
  assert.equal(interpolateState(5.5).opacity, 1, 'still fully visible at the pre-fade keyframe');
  const fade = interpolateState(5.75).opacity;
  assert.ok(fade > 0 && fade < 1, `footer fade interpolates through (got ${fade})`);
  assert.equal(interpolateState(6).opacity, 0, 'released at the footer');

  // — Pure + deterministic: repeated calls are identical ————————————————
  assert.deepEqual(interpolateState(3.33), interpolateState(3.33));
  assert.deepEqual(interpolateState(4.9), interpolateState(4.9));

  // — Convenience helper agrees with the state's opacity ————————————————
  for (const story of [0, 1.5, 3.6, 5.9, 6]) {
    assert.equal(sceneOpacity(story), interpolateState(story).opacity, `opacity at ${story}`);
  }

  // — Scroll-down / scroll-up symmetry across the whole track ——————————
  // Sample an exact shared series so forward and reverse visits compare
  // identical story positions (no float-accumulated steps).
  const series = Array.from({ length: 61 }, (_, i) => i * 0.1);
  const down = series.map((story) => interpolateState(story));
  const up = [...series].reverse().map((story) => interpolateState(story)).reverse();
  assert.deepEqual(up, down, 'reversing the story reproduces identical states');

  // — Responsive composition (bachelor-scene/responsive.js) ————————————
  assert.equal(isNarrowLayout(899), true, 'single-column layouts are narrow');
  assert.equal(isNarrowLayout(900), false, 'two-column layouts keep the desktop composition');
  assert.equal(isNarrowLayout(1440), false);

  const desktop = interpolateState(1.5);
  const desktopSnapshot = JSON.stringify(desktop);
  applyResponsiveState(desktop, { width: 1440, aspect: 1.78 });
  assert.equal(
    JSON.stringify(desktop),
    desktopSnapshot,
    'desktop composition passes through untouched'
  );

  const narrow0 = interpolateState(0);
  applyResponsiveState(narrow0, { width: 390, aspect: 0.46 });
  assert.ok(narrow0.globe.x > 0.5, 'narrow layouts push the globe right of the copy column');
  assert.ok(narrow0.globe.y > 1, 'narrow layouts lift the globe into the upper band');
  assert.ok(narrow0.globe.scale < 0.4, 'narrow layouts shrink the globe to a crescent');
  assert.ok(narrow0.camera.z > 4.6, 'narrow layouts pull the camera back');

  // Travel compression: the story still moves the globe, just less.
  const narrowA = interpolateState(0);
  const narrowB = interpolateState(1);
  applyResponsiveState(narrowA, { width: 390, aspect: 0.46 });
  applyResponsiveState(narrowB, { width: 390, aspect: 0.46 });
  const desktopA = interpolateState(0);
  const desktopB = interpolateState(1);
  const narrowTravel = Math.abs(narrowB.globe.x - narrowA.globe.x);
  const desktopTravel = Math.abs(desktopB.globe.x - desktopA.globe.x);
  assert.ok(
    narrowTravel > 0 && narrowTravel < desktopTravel,
    `narrow travel is reduced but non-zero (${narrowTravel} < ${desktopTravel})`
  );

  // The crescent anchor must stay on-screen at phone and tablet aspects.
  for (const [w, a] of [[390, 0.46], [768, 0.75], [899, 1.4]]) {
    const probe = interpolateState(0);
    applyResponsiveState(probe, { width: w, aspect: a });
    const halfHeight = Math.tan((42 * Math.PI) / 360) * probe.camera.z;
    const halfWidth = halfHeight * a;
    const screenX = 0.5 + (probe.globe.x - probe.camera.tx) / (2 * halfWidth);
    assert.ok(
      screenX > 0.7 && screenX < 1.2,
      `globe centre stays in the right band at ${w}px (got ${screenX.toFixed(3)})`
    );
  }

  console.log('Scene state keyframes: shape, boundaries, opacity fade, reversibility and responsive composition passed');
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
