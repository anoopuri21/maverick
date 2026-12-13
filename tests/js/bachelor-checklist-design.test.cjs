const assert = require('node:assert/strict');
const fs = require('node:fs');

const css = fs.readFileSync('public/assets/css/bachelor-landing-sections.css', 'utf8');
const checklist = fs.readFileSync('resources/views/pages/bachelor-landing-page/sections/route-checklist-light.blade.php', 'utf8');

assert.match(css, /#fees\.gbp-comparison--bachelor > \.container > \.eyebrow\s*\{\s*color:\s*#202947;/);
assert.match(checklist, /id="route-checklist" aria-labelledby="route-checklist-title"/);
assert.match(checklist, /class="bachelor-checklist-card reveal"/);
assert.match(css, /#route-checklist \.bachelor-checklist__grid\s*\{[^}]*grid-template-columns:\s*repeat\(auto-fit, minmax\(min\(100%, 245px\), 1fr\)\)/s);
assert.match(css, /@media \(max-width: 599px\)\s*\{\s*#route-checklist \.bachelor-checklist__grid \{ grid-template-columns: minmax\(0, 1fr\)/);

console.log('Bachelor fees eyebrow contrast and responsive checklist design checks passed');
