const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/assets/js/blog.js', 'utf8');
const partial = fs.readFileSync('resources/views/partials/article-sidebar.blade.php', 'utf8');

test('table of contents works without animation libraries or IntersectionObserver', () => {
  let ready, click;
  const classes = new Set();
  const classList = {
    contains: name => classes.has(name),
    toggle: (name, enabled) => enabled ? classes.add(name) : classes.delete(name),
  };
  const list = { classList, hidden: false };
  const label = { textContent: 'Hide' };
  const toggle = {
    classList: { toggle() {} },
    addEventListener: (event, handler) => { click = handler; },
    querySelector: () => label,
    setAttribute: (key, value) => { toggle[key] = value; },
  };
  const document = {
    addEventListener: (event, handler) => { ready = handler; },
    getElementById: () => null,
    querySelector: selector => ({
      '.blog-detail, .news-detail': {},
      '.blog-toc__toggle': toggle,
      '.blog-toc__list': list,
    })[selector] || null,
    querySelectorAll: () => [],
  };
  const window = { matchMedia: () => ({ matches: false }) };
  vm.runInNewContext(source, { document, window });
  ready();
  click();
  assert.equal(list.hidden, true);
  assert.equal(toggle['aria-expanded'], 'false');
  assert.equal(label.textContent, 'Show');
  click();
  assert.equal(list.hidden, false);
  assert.equal(toggle['aria-expanded'], 'true');
  assert.equal(label.textContent, 'Hide');
});

test('sidebar remains visible without relying on scroll animations', () => {
  assert.doesNotMatch(source, /gsap\.fromTo\(['"](?:\.blog-toc|\.blog-share-bar|\.news-detail-sidebar \.blog-share-bar)/);
  assert.match(partial, /@if\(count\(\$headings \?\? \[\]\) > 0\)/);
  for (const path of ['resources/views/blogs/show.blade.php', 'resources/views/news/show.blade.php']) {
    const view = fs.readFileSync(path, 'utf8');
    assert.match(view, /partials\.article-sidebar/);
    assert.match(view, /css\/pages\/article-sidebar\.css/);
  }
});
