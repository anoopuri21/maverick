const assert = require('node:assert/strict');
const fs = require('node:fs');

const css = fs.readFileSync('public/assets/css/bachelor-landing-sections.css', 'utf8');
const bachelorOverrides = css.slice(css.indexOf('/* Bachelor testimonials: compact portrait'));

assert.match(bachelorOverrides, /#mlp-testimonials \.archive-voices__stack\[data-testimonial-portraits\]\s*\{[^}]*width: min\(100%, 20rem\)/s);
assert.match(bachelorOverrides, /#mlp-testimonials \.luxury-testimonial__author img,[\s\S]*?width: 3rem;[\s\S]*?height: 3rem;[\s\S]*?flex-basis: 3rem;/);
assert.match(bachelorOverrides, /@media \(max-width: 900px\)[\s\S]*?width: min\(100%, 23rem\)/);
assert.match(bachelorOverrides, /@media \(max-width: 620px\)[\s\S]*?width: min\(100%, 21rem\)/);
assert.match(bachelorOverrides, /\.luxury-testimonial\.is-entering\s*\{\s*animation: bachelorTestimonialEnter/);
assert.match(bachelorOverrides, /@media \(prefers-reduced-motion: reduce\)[\s\S]*?animation: none/);

console.log('Bachelor testimonials portrait sizing, responsive layout, and motion checks passed');
