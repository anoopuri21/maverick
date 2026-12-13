const assert = require('node:assert/strict');
const fs = require('node:fs');

const css = fs.readFileSync('public/assets/css/bachelor-landing-sections.css', 'utf8');
const bachelorOverrides = css.slice(css.indexOf('/* Bachelor testimonials: compact 3D stage'));

assert.match(bachelorOverrides, /#mlp-testimonials \.archive-voices__stage\s*\{[^}]*align-items: start;[^}]*perspective: 1100px/);
assert.match(bachelorOverrides, /#mlp-testimonials \.archive-voices__stack\[data-testimonial-portraits\]\s*\{[^}]*align-self: start;[^}]*width: min\(100%, 18rem\)[^}]*rotateY\(-5deg\)/s);
assert.match(bachelorOverrides, /#mlp-testimonials \.luxury-testimonial__author img,[\s\S]*?width: 3rem;[\s\S]*?height: 3rem;[\s\S]*?flex-basis: 3rem;/);
assert.match(bachelorOverrides, /@supports \(animation-timeline: view\(\)\)/);
assert.match(bachelorOverrides, /animation-timeline: view\(\)/);
assert.match(bachelorOverrides, /@media \(max-width: 900px\)[\s\S]*?width: min\(100%, 18rem\)/);
assert.match(bachelorOverrides, /@media \(max-width: 620px\)[\s\S]*?width: min\(100%, 16rem\)/);
assert.match(bachelorOverrides, /@media \(prefers-reduced-motion: reduce\)[\s\S]*?animation: none/);

console.log('Bachelor testimonials 3D scroll, image sizing, responsiveness, and reduced-motion checks passed');
