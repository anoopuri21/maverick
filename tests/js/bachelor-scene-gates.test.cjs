const assert = require('node:assert/strict');
const path = require('node:path');
const { pathToFileURL } = require('node:url');

const capabilitiesUrl = pathToFileURL(
  path.resolve('public/assets/js/bachelor-scene/capabilities.js')
).href;
const qualityUrl = pathToFileURL(
  path.resolve('public/assets/js/bachelor-scene/quality.js')
).href;

async function main() {
  const { evaluateGates, hasWebGL, prefersReducedMotion, prefersSaveData } = await import(
    capabilitiesUrl
  );
  const { pickQuality, QUALITY_TIERS } = await import(qualityUrl);

  // — Gate matrix: reduced motion wins, then WebGL, then save-data ————
  assert.deepEqual(evaluateGates({}), { ok: true, reason: null }, 'everything available passes');
  assert.deepEqual(
    evaluateGates({ reducedMotion: false, webgl: true, saveData: false }),
    { ok: true, reason: null }
  );
  assert.deepEqual(
    evaluateGates({ reducedMotion: true, webgl: true }),
    { ok: false, reason: 'reduced-motion' },
    'reduced motion disables the scene even with WebGL available'
  );
  assert.deepEqual(
    evaluateGates({ reducedMotion: true, webgl: false }),
    { ok: false, reason: 'reduced-motion' },
    'reduced motion is reported first when multiple gates fail'
  );
  assert.deepEqual(
    evaluateGates({ reducedMotion: false, webgl: false }),
    { ok: false, reason: 'webgl-unavailable' }
  );
  assert.deepEqual(
    evaluateGates({ reducedMotion: false, webgl: true, saveData: true }),
    { ok: false, reason: 'save-data' },
    'data-saver users never download scene code'
  );

  // — Browser probes are injectable ————————————————————————————————
  assert.equal(
    hasWebGL({ createElement: () => ({ getContext: () => null }) }),
    false,
    'no context → no WebGL'
  );
  assert.equal(
    hasWebGL({
      createElement: () => ({ getContext: () => ({ getExtension: () => null }) }),
    }),
    true,
    'a probe context counts as available'
  );
  assert.equal(hasWebGL(null), false, 'missing document degrades safely');
  assert.equal(hasWebGL(undefined), false);

  assert.equal(prefersReducedMotion({ matchMedia: () => ({ matches: true }) }), true);
  assert.equal(prefersReducedMotion({ matchMedia: () => ({ matches: false }) }), false);
  assert.equal(prefersReducedMotion({}), false, 'no matchMedia → not reduced');

  assert.equal(prefersSaveData({ connection: { saveData: true } }), true);
  assert.equal(prefersSaveData({ connection: { saveData: false } }), false);
  assert.equal(prefersSaveData(null), false, 'missing navigator degrades safely');

  // — Quality tiers: small screens and weak devices get the lean tier ——
  const high = pickQuality({ width: 1440, dpr: 2 });
  assert.equal(high.tier, 'high');
  assert.equal(high.antialias, true);
  assert.equal(high.pointer, true, 'full desktops allow pointer parallax');

  assert.equal(pickQuality({ width: 768, dpr: 2 }).tier, 'high', '768px is still high');
  assert.equal(pickQuality({ width: 767, dpr: 2 }).tier, 'low', 'below 768px drops to low');
  assert.equal(pickQuality({ width: 1440, deviceMemory: 2 }).tier, 'low', '2 GB devices drop');
  assert.equal(pickQuality({ width: 1440, deviceMemory: 8 }).tier, 'high');
  assert.equal(
    pickQuality({ width: 1440, hardwareConcurrency: 2 }).tier,
    'low',
    '2-core devices drop'
  );
  assert.equal(pickQuality({ width: 1440, hardwareConcurrency: 8 }).tier, 'high');

  // — DPR is clamped to the tier's pixel budget ————————————————————————
  assert.equal(pickQuality({ width: 1440, dpr: 3 }).dpr, 2, 'high tier clamps to 2');
  assert.equal(pickQuality({ width: 500, dpr: 3 }).dpr, 1.5, 'low tier clamps to 1.5');
  assert.equal(pickQuality({ width: 1440, dpr: 1 }).dpr, 1, 'never upscales');
  assert.equal(pickQuality({ width: 1440 }).dpr, 1, 'missing dpr is safe');

  // — Both tiers carry every budget the scene consumes ————————————————
  for (const tier of Object.values(QUALITY_TIERS)) {
    assert.ok(Number.isFinite(tier.dprCap) && tier.dprCap > 0, 'dprCap');
    assert.equal(typeof tier.antialias, 'boolean', 'antialias flag');
    assert.ok(Array.isArray(tier.sphereSegments) && tier.sphereSegments.length === 2, 'segments');
    assert.ok(tier.points > 0 && tier.shellPoints > 0, 'point budgets');
    assert.ok(tier.arcs >= 2, 'at least two arcs');
    assert.equal(typeof tier.pointer, 'boolean', 'pointer flag');
  }

  console.log('Scene gates: capability matrix, probes and responsive quality tiers passed');
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
