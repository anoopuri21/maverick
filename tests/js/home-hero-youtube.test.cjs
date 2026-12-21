const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('public/assets/js/home-hero-youtube.js', 'utf8');

function setup({ iframePresent = true, apiLoaded = false } = {}) {
  const iframe = {};
  const scripts = [];
  const warnings = [];
  const players = [];
  const window = {};
  const document = {
    querySelector(selector) {
      if (selector === '.hero__video--youtube iframe') return iframePresent ? iframe : null;
      return null;
    },
    createElement: () => ({}),
    head: { appendChild: script => scripts.push(script) },
  };
  function Player(element, options) { players.push({ element, options }); }
  if (apiLoaded) window.YT = { Player };
  vm.runInNewContext(source, { window, document, console: { warn: (...args) => warnings.push(args) } });
  return { window, iframe, scripts, warnings, players, Player };
}

test('only YouTube hero loads diagnostics; player is not replaced or commanded to replay', () => {
  assert.equal(setup({ iframePresent: false }).scripts.length, 0);
  const ctx = setup();
  assert.equal(ctx.scripts.length, 1);
  assert.equal(ctx.scripts[0].src, 'https://www.youtube.com/iframe_api');
  ctx.window.YT = { Player: ctx.Player };
  ctx.window.onYouTubeIframeAPIReady();
  assert.equal(ctx.players.length, 1);
  assert.equal(ctx.players[0].element, ctx.iframe);
  ctx.players[0].options.events.onAutoplayBlocked();
  ctx.players[0].options.events.onError({ data: 101 });
  assert.equal(ctx.warnings.length, 2);
  assert.match(ctx.warnings[0][0], /autoplay was blocked/);
  assert.equal(ctx.warnings[1][1], 101);
  ctx.window.onYouTubeIframeAPIReady();
  assert.equal(ctx.players.length, 1);
});

test('existing YouTube API is reused', () => {
  const ctx = setup({ apiLoaded: true });
  assert.equal(ctx.scripts.length, 0);
  assert.equal(ctx.players.length, 1);
});
