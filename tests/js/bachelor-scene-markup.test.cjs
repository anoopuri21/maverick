const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const read = (relative) => fs.readFileSync(path.resolve(relative), 'utf8');

/* Recursively collect files under a directory (extension-filtered). */
function walk(dir, extensions) {
  const out = [];
  if (!fs.existsSync(dir)) return out;
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) out.push(...walk(full, extensions));
    else if (extensions.some((ext) => entry.name.endsWith(ext))) out.push(full);
  }
  return out;
}

const blade = read('resources/views/pages/bachelor-landing-page/index.blade.php');
const foundation = read('public/assets/css/bachelor-landing-foundation.css');
const bootstrap = read('public/assets/js/bachelor-landing-scene.js');
const sceneModule = read('public/assets/js/bachelor-scene/scene.js');

// — Canvas contract (decorative, inert, hidden without the scene) ——————
assert.match(
  blade,
  /<canvas id="bachelor-scene" class="scene-layer" aria-hidden="true" data-scene-layer><\/canvas>/,
  'canvas is decorative + aria-hidden with the scene-layer class'
);
assert.match(
  foundation,
  /\.scene-layer\s*\{[^}]*pointer-events:\s*none/s,
  'scene layer never intercepts links/forms/selection'
);
assert.match(
  foundation,
  /\.scene-layer\s*\{[^}]*z-index:\s*var\(--landing-z-scene\)/s,
  'scene sits at the documented z-index token'
);
assert.match(
  foundation,
  /\.scene-layer\s*\{[^}]*opacity:\s*0/s,
  'canvas starts invisible until the scene renders it'
);
assert.match(
  foundation,
  /html\.scene-off\s+\.scene-layer\s*\{[^}]*display:\s*none/s,
  'scene-off removes the canvas from rendering'
);
assert.match(
  foundation,
  /@media \(prefers-reduced-motion: reduce\)\s*\{\s*\.scene-layer\s*\{\s*display:\s*none/s,
  'reduced motion removes the canvas via CSS as well as gates'
);

// — Bootstrap: gates run before any scene (or Three.js) import —————————
assert.match(bootstrap, /evaluateGates\(/, 'bootstrap evaluates capability gates');
const gateIndex = bootstrap.indexOf('if (!gates.ok)');
const importIndex = bootstrap.indexOf("import('./bachelor-scene/scene.js')");
assert.ok(gateIndex !== -1 && importIndex !== -1, 'both the gate branch and the import exist');
assert.ok(gateIndex < importIndex, 'gates are checked before the dynamic import fires');
assert.match(bootstrap, /markSceneOff|scene-off/, 'failed gates mark the page scene-off');
assert.match(bootstrap, /prefersReducedMotion\(/, 'reduced motion gates the scene');
assert.match(bootstrap, /hasWebGL\(/, 'WebGL availability gates the scene');

// — Page-only loading: nothing outside this page references the scene ———
const viewFiles = walk('resources/views', ['.blade.php']);
const sceneViews = viewFiles.filter((file) => {
  const source = fs.readFileSync(file, 'utf8');
  return source.includes('bachelor-landing-scene') || source.includes('bachelor-scene');
});
assert.deepEqual(
  sceneViews.map((file) => file.split(path.sep).join('/')),
  ['resources/views/pages/bachelor-landing-page/index.blade.php'],
  'scene markup + bootstrap are referenced only by the target landing page'
);

const publicJs = walk('public/assets/js', ['.js']);
const referencingJs = publicJs.filter((file) => {
  const source = fs.readFileSync(file, 'utf8');
  return source.includes("bachelor-scene/");
});
assert.ok(
  referencingJs.every((file) => file.endsWith('bachelor-landing-scene.js') || file.includes(`${path.sep}bachelor-scene${path.sep}`)),
  'only the page bootstrap and the scene modules themselves import scene code'
);
assert.ok(
  referencingJs.some((file) => file.endsWith('bachelor-landing-scene.js')),
  'the page bootstrap exists'
);

// Scene modules are only referenced from the page bootstrap, never bundled
// into shared entry points (resources/js + other public JS stay untouched).
const sharedEntries = ['resources/js/app.js', 'public/assets/js/bachelor-landing-motion.js'];
for (const entry of sharedEntries) {
  if (!fs.existsSync(entry)) continue;
  assert.ok(
    !read(entry).includes('bachelor-scene'),
    `${entry} does not pull scene code into the shared bundle`
  );
}

// — Vendored Three.js: pinned, licensed, referenced only by the scene ———
const packageJson = JSON.parse(read('package.json'));
assert.equal(packageJson.devDependencies.three, '0.187.0', 'three is exact-pinned (no range)');

for (const file of ['public/assets/lib/three.module.js', 'public/assets/lib/three.core.js']) {
  const source = read(file);
  assert.match(source, /SPDX-License-Identifier: MIT/, `${file} carries its MIT licence`);
}
assert.match(
  read('public/assets/lib/three.module.js'),
  /from '\.\/three\.core\.js'/,
  'module build references its core file next to it'
);
const threeUsers = [...walk('public/assets/js', ['.js']), ...walk('resources', ['.js', '.blade.php'])].filter(
  (file) => fs.readFileSync(file, 'utf8').includes('lib/three')
);
assert.ok(
  threeUsers.length > 0 &&
    threeUsers.every((file) => file.includes(`bachelor-scene${path.sep}`)),
  'only the scene modules import the vendored Three.js build'
);

// — Cinema mode wiring: scene-live only when the renderer is up ————————
assert.match(sceneModule, /classList\.add\('scene-live'\)/, 'scene-live marks a running renderer');
assert.match(sceneModule, /classList\.remove\('scene-live'\)/, 'dispose releases cinema mode');
assert.match(sceneModule, /applyResponsiveState\(/, 'responsive composition applied per frame');
assert.match(foundation, /html\.scene-live #hero \{/, 'hero fill opens only in cinema mode');
assert.match(
  foundation,
  /html\.scene-live #hero \.hero-bg img \{[^}]*opacity:\s*0\.38/s,
  'hero photo dims beneath the globe in cinema mode'
);
assert.match(
  foundation,
  /#online-degrees-uae \{[^}]*background:\s*linear-gradient/s,
  'next section fades in over the inherited scene (handoff band)'
);
assert.match(
  foundation,
  /html\.js-motion body #hero \.hero__sub/,
  'hero entrance is gated on the motion class'
);

// — Single-instance architecture (static): one renderer/scene/camera ————
const sceneSources = walk('public/assets/js/bachelor-scene', ['.js'])
  .map((file) => fs.readFileSync(file, 'utf8'))
  .join('\n');
const count = (needle) => sceneSources.split(needle).length - 1;
assert.equal(count('new THREE.WebGLRenderer('), 1, 'exactly one WebGLRenderer');
assert.equal(count('new THREE.Scene('), 1, 'exactly one Three.js scene');
assert.equal(count('new THREE.PerspectiveCamera('), 1, 'exactly one perspective camera');
assert.equal(count('createGlobe('), 2, 'globe is created in one place (definition + call)');

// — Blade placement: canvas early, bootstrap module last ————————————————
const canvasIndex = blade.indexOf('<canvas id="bachelor-scene"');
const scriptIndex = blade.indexOf(
  `<script type="module" src="{{ cached_asset('assets/js/bachelor-landing-scene.js') }}"></script>`
);
assert.ok(canvasIndex !== -1, 'canvas markup present');
assert.ok(scriptIndex !== -1, 'page-scoped module script present via cached_asset');
assert.ok(canvasIndex < scriptIndex, 'canvas is defined before the bootstrap loads');
assert.ok(
  scriptIndex < blade.lastIndexOf('</body>'),
  'bootstrap script sits inside the body, at the end of the page'
);

// — No copied-reference or fake-claim content in scene code ————————————
// Structural: no external fetches (everything is local/procedural geometry)
// and no text-rendering APIs (a label/pin/claim can't be drawn at all).
const sceneSource = walk('public/assets/js/bachelor-scene', ['.js'])
  .map((file) => fs.readFileSync(file, 'utf8'))
  .join('\n');
assert.ok(
  !/https?:\/\//.test(sceneSource),
  'scene modules fetch nothing from the network (procedural geometry only)'
);
for (const api of ['TextGeometry', 'FontLoader', 'TextureLoader', 'CanvasTexture', 'Sprite(']) {
  assert.ok(!sceneSource.includes(api), `no text/label rendering API (${api}) in scene code`);
}
// Claim-like strings: allowed only inside explicit disclaimers, never as content.
const stripped = sceneSource.replace(/\/\*[\s\S]*?\*\//g, '').replace(/\/\/.*$/gm, '');
for (const term of ['students', 'campus', 'countries', 'enrolled', 'worldwide', 'ranking']) {
  assert.ok(
    !stripped.includes(term),
    `scene code must not contain claim-like content ("${term}")`
  );
}

console.log('Scene markup: canvas contract, gates-before-import, page-only loading and single-instance checks passed');
