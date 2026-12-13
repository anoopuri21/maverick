const assert = require('node:assert/strict');
const fs = require('node:fs');

const page = fs.readFileSync('resources/views/pages/bachelor-landing-page/index.blade.php', 'utf8');
const hero = fs.readFileSync('resources/views/pages/bachelor-landing-page/sections/hero.blade.php', 'utf8');
const faq = fs.readFileSync('resources/views/pages/bachelor-landing-page/sections/faq-light.blade.php', 'utf8');
const controller = fs.readFileSync('app/Http/Controllers/BachelorLandingPageController.php', 'utf8');

assert.match(page, /\$heroBackgroundImage = \$heroBackgroundImage\s*\?\?/);
assert.match(page, /<link rel="preload" as="image" href="\{\{ \$heroBackgroundImage \}\}" fetchpriority="high">/);
assert.match(hero, /loading="eager" fetchpriority="high" decoding="async"/);
assert.match(hero, /width="1600" height="1000"/);
assert.match(page, /\$socialTitle = filled\(\$seo->og_title\) \? \$seo->og_title : \$metaTitle/);
assert.match(page, /'name' => \$metaTitle/);
assert.match(page, /'description' => \$metaDescription/);
assert.match(controller, /'heroBackgroundImage' => \$heroBackgroundImage/);
assert.match(page, /bachelorEnquiryForm\.addEventListener\('focusin'/);
assert.match(page, /const prepareEnquiryForm = \(\) =>/);
assert.match(page, /transform = `scaleX\(/);
assert.match(page, /if \('IntersectionObserver' in window && !reducedMotion\)/);
assert.match(faq, /<button type="button" class="faq-q" data-faq aria-expanded="false"/);
assert.match(page, /setAttribute\('aria-expanded', 'true'\)/);

console.log('Bachelor page performance, metadata, and progressive-enhancement checks passed');
