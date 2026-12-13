// Run with: node tests/js/bachelor-enquiry-setup.test.cjs
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const blade = fs.readFileSync('resources/views/pages/bachelor-landing-page/index.blade.php', 'utf8');
const start = blade.indexOf('const bachelorEnquiryForm =');
const end = blade.indexOf("document.getElementById('currentYear')", start);
assert.notEqual(start, -1, 'Bachelor enquiry script should be present');
assert.notEqual(end, -1, 'Bachelor enquiry script should have a bounded section');
const source = blade.slice(start, end);

const events = {};
const status = { textContent: '', dataset: {} };
const buttonLabel = { textContent: '' };
const submitButton = {
  disabled: false,
  dataset: { label: 'Send enquiry' },
  querySelector: selector => selector === 'span' ? buttonLabel : null
};
const form = {
  action: '/bachelor-enquiry',
  dataset: {
    waitMessage: 'Preparing',
    captchaLoadError: 'Security setup failed; refresh and try again.',
    captchaRequired: 'Complete security check.',
    sendingLabel: 'Sending…',
    submitError: 'Submission failed.'
  },
  addEventListener: (name, handler) => { events[name] = handler; },
  querySelector: selector => selector === 'button[type="submit"]' ? submitButton : null
};

let fetchCalls = 0;
const document = {
  getElementById: id => id === 'heroEnquiryForm' ? form : status
};
vm.runInNewContext(source, {
  document,
  window: {},
  fetch: () => {
    fetchCalls += 1;
    return Promise.reject(new Error('config request unavailable'));
  }
});

(async () => {
  assert.equal(fetchCalls, 0, 'reCAPTCHA configuration is deferred until the form receives focus');
  events.focusin();

  // Let the asynchronous config request hit its catch handler.
  await new Promise(resolve => setTimeout(resolve, 0));

  let prevented = false;
  events.submit({ preventDefault() { prevented = true; } });

  assert.equal(prevented, true, 'form submission stays in the AJAX handler');
  assert.equal(status.textContent, 'Security setup failed; refresh and try again.');
  assert.equal(status.dataset.state, 'error');
  assert.equal(fetchCalls, 1, 'failed config must not trigger a POST to the enquiry endpoint');
  console.log('Bachelor enquiry setup failure guard passed');
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
