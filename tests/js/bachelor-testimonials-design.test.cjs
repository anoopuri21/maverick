const assert = require('node:assert/strict');
const fs = require('node:fs');

const css = fs.readFileSync('public/assets/css/bachelor-landing-sections.css', 'utf8');
const bachelorOverrides = css.slice(css.indexOf('/* Bachelor testimonials: compact 3D stage'));

assert.match(bachelorOverrides, /#mlp-testimonials \.archive-voices__intro\s*\{[^}]*grid-template-columns: minmax\(0, 1fr\)/s);
assert.match(bachelorOverrides, /#mlp-testimonials \.archive-voices__stage\s*\{[^}]*grid-template-columns: minmax\(0, 1fr\)[^}]*align-items: start/s);
assert.match(bachelorOverrides, /#mlp-testimonials \.archive-voices__stack\[data-testimonial-portraits\] \{ display: none; \}/);
assert.match(bachelorOverrides, /#mlp-testimonials \.luxury-testimonial\s*\{[^}]*display: flex;[^}]*flex-direction: column/s);
assert.match(bachelorOverrides, /#mlp-testimonials \.luxury-testimonial__author\s*\{[^}]*order: -1;[^}]*align-self: flex-start/s);
assert.match(bachelorOverrides, /font-size: clamp\(\.9rem, 1vw, 1rem\) !important/);
assert.match(bachelorOverrides, /@supports \(animation-timeline: view\(\)\)/);
assert.match(bachelorOverrides, /@media \(max-width: 620px\)[\s\S]*?\.luxury-testimonial__author img/);
assert.match(bachelorOverrides, /@media \(prefers-reduced-motion: reduce\)[\s\S]*?animation: none/);

console.log('Bachelor testimonials single-column flow, top-aligned portrait, compact type, and motion checks passed');
