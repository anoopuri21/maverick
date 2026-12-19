const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');

const css = fs.readFileSync('public/css/pages/blog.css', 'utf8');
const sidebarCss = fs.readFileSync('public/css/pages/article-sidebar.css', 'utf8');
const view = fs.readFileSync('resources/views/partials/article-sidebar.blade.php', 'utf8');
const blogView = fs.readFileSync('resources/views/blogs/show.blade.php', 'utf8');

test('share controls remain visible and accessible at narrow and short viewports', () => {
  assert.match(sidebarCss, /\.blog-share-bar__links\s*\{[^}]*flex-wrap:\s*wrap/s);
  assert.match(sidebarCss, /\.blog-share-bar__link\s*\{[^}]*width:\s*44px;[^}]*height:\s*44px/s);
  assert.match(sidebarCss, /\.blog-share-bar__link:focus-visible\s*\{[^}]*outline:/s);
  assert.match(css, /@media \(min-width: 1025px\) and \(max-height: 700px\)\s*\{\s*\.blog-detail-sidebar\s*\{\s*position:\s*static/s);
  assert.match(sidebarCss, /\.blog-share-bar:first-child\s*\{\s*margin-top:\s*0/s);
});

test('share links and copy action retain their accessible names and destinations', () => {
  for (const label of ['Share on LinkedIn', 'Share on X (Twitter)', 'Share on Facebook', 'Copy link to clipboard']) {
    assert.ok(view.includes(`aria-label="${label}"`));
  }
  assert.match(view, /linkedin\.com\/sharing\/share-offsite/);
  assert.match(view, /twitter\.com\/intent\/tweet/);
  assert.match(view, /facebook\.com\/sharer\/sharer\.php/);
  assert.match(view, /<button type="button" class="blog-share-bar__link"\s+data-copy-url=/);
  assert.match(blogView, /navigator\.clipboard\.writeText\(url\)/);
});
