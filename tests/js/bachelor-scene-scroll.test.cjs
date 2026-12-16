const assert = require('node:assert/strict');
const path = require('node:path');
const { pathToFileURL } = require('node:url');

const directorUrl = pathToFileURL(
  path.resolve('public/assets/js/bachelor-scene/scroll-director.js')
).href;

/* The test-locked section order (BachelorLandingPageTest include chain)
   must match the scene's waypoint contract exactly. */
const EXPECTED_IDS = [
  'hero',
  'online-degrees-uae',
  'accreditations',
  'partners',
  'programmes',
  'catalogue',
  'mlp-testimonials',
  'questions',
  'benefits',
  'audience',
  'process',
  'admission-documents',
  'cost-time-advantage',
  'fees',
  'route-checklist',
  'counsellor',
  'faq',
  'cta',
  'footer',
];

async function main() {
  const { SECTION_STATES, DEFAULT_HOLD, buildWaypoints, storyAt, measureWaypoints } =
    await import(directorUrl);

  // — Waypoint contract: source order, one entry per content area ————
  assert.deepEqual(
    SECTION_STATES.map((entry) => entry.id),
    EXPECTED_IDS,
    'waypoint ids follow the test-locked section order'
  );
  assert.equal(new Set(EXPECTED_IDS).size, EXPECTED_IDS.length, 'ids are unique');
  assert.equal(SECTION_STATES[0].at, 0, 'hero starts the story');
  assert.equal(SECTION_STATES[SECTION_STATES.length - 1].at, 6, 'footer releases the story');
  for (let i = 1; i < SECTION_STATES.length; i += 1) {
    assert.ok(
      SECTION_STATES[i].at > SECTION_STATES[i - 1].at,
      `story value must increase at ${SECTION_STATES[i].id}`
    );
  }
  assert.ok(DEFAULT_HOLD > 0 && DEFAULT_HOLD < 1, 'hold fraction is inside (0, 1)');

  // — buildWaypoints: sorted, monotonic, defensive against empty input —
  const built = buildWaypoints([
    { id: 'cta', top: 900, at: 5.5 },
    { id: 'hero', top: 0, at: 0 },
    { id: 'bad', top: NaN, at: 3 },
    { id: 'footer', top: 1800, at: 6 },
  ]);
  assert.deepEqual(built.map((point) => point.top), [0, 900, 1800]);
  assert.deepEqual(built.map((point) => point.at), [0, 5.5, 6]);
  assert.deepEqual(buildWaypoints([]), [{ top: 0, at: 0 }], 'empty input degrades safely');

  // — measureWaypoints: conditional sections drop out cleanly ——————————
  const present = SECTION_STATES.map(({ id, at }) => ({
    id,
    at,
    top: id === 'accreditations' || id === 'fees' ? null : EXPECTED_IDS.indexOf(id) * 100,
  }));
  const measured = measureWaypoints(present);
  const measuredIds = measured.map((point) => point.id || null);
  assert.ok(
    !measured.some((point) => ['accreditations', 'fees'].includes(point.id)),
    'absent conditional sections are skipped'
  );
  assert.ok(measured.length === EXPECTED_IDS.length - 2, 'remaining sections kept');
  for (let i = 1; i < measured.length; i += 1) {
    assert.ok(measured[i].top > measured[i - 1].top, 'tops strictly increasing');
    assert.ok(measured[i].at > measured[i - 1].at, 'story values stay monotonic after skips');
  }
  void measuredIds;

  // — storyAt: exact state at every section boundary ————————————————
  const waypoints = measured;
  for (const point of waypoints) {
    assert.equal(
      storyAt(point.top, waypoints),
      point.at,
      `scroll ${point.top}px lands exactly on story ${point.at}`
    );
  }

  // — storyAt: hold inside a section, then transition to the next ————
  const a = waypoints[0];
  const b = waypoints[1];
  const span = b.top - a.top;
  const holdY = a.top + span * 0.25;
  assert.equal(storyAt(holdY, waypoints), a.at, 'state holds for the first part of a section');
  const lateY = a.top + span * 0.85;
  const lateStory = storyAt(lateY, waypoints);
  assert.ok(
    lateStory > a.at && lateStory < b.at,
    `transition is underway near the section end (got ${lateStory})`
  );

  // — Outside the track: clamp to first/last state ————————————————
  assert.equal(storyAt(-500, waypoints), waypoints[0].at, 'above the hero clamps to start');
  assert.equal(
    storyAt(waypoints[waypoints.length - 1].top + 5000, waypoints),
    waypoints[waypoints.length - 1].at,
    'past the footer clamps to release'
  );

  // — Pure function of scroll: identical input → identical output ————
  const samples = [];
  for (let y = 0; y <= waypoints[waypoints.length - 1].top; y += 97) samples.push(y);
  const forward = samples.map((y) => storyAt(y, waypoints));
  const reverse = [...samples].reverse().map((y) => storyAt(y, waypoints)).reverse();
  assert.deepEqual(reverse, forward, 'scrolling down and back up reproduces the same states');

  // — Story never runs backwards while scrolling down ————————————————
  for (let i = 1; i < forward.length; i += 1) {
    assert.ok(
      forward[i] >= forward[i - 1] - 1e-9,
      `story is non-decreasing at sample ${i} (${forward[i - 1]} -> ${forward[i]})`
    );
  }

  console.log('Scroll director: waypoint contract, hold/transition mapping and reversibility passed');
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
