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

  const runSubmitScenario = async (payload) => {
    const scenarioEvents = {};
    const windowEvents = {};
    const scenarioStatus = { textContent: '', dataset: {} };
    const scenarioLabel = { textContent: '' };
    const scenarioButton = {
      disabled: false,
      dataset: { label: 'Send enquiry' },
      querySelector: selector => selector === 'span' ? scenarioLabel : null
    };
    let resetCalls = 0;
    const scenarioForm = {
      action: '/bachelor-enquiry',
      dataset: form.dataset,
      addEventListener: (name, handler) => { scenarioEvents[name] = handler; },
      querySelector: selector => selector === 'button[type="submit"]' ? scenarioButton : null,
      reset: () => { resetCalls += 1; }
    };
    let assignedUrl = null;
    vm.runInNewContext(source, {
      document: {
        getElementById: id => id === 'heroEnquiryForm' ? scenarioForm : scenarioStatus
      },
      window: {
        location: {
          origin: 'https://mbalondon.org.uk',
          assign: url => { assignedUrl = url; }
        },
        addEventListener: (name, handler) => { windowEvents[name] = handler; }
      },
      URL,
      FormData: class {},
      fetch: url => {
        if (url === '/bachelor-enquiry/config') {
          return Promise.resolve({
            ok: true,
            json: () => Promise.resolve({ recaptcha_enabled: false, recaptcha_site_key: null })
          });
        }
        return Promise.resolve({
          ok: true,
          json: () => Promise.resolve(payload)
        });
      }
    });

    await scenarioEvents.submit({ preventDefault() {} });
    return { assignedUrl, resetCalls, button: scenarioButton, label: scenarioLabel, status: scenarioStatus, windowEvents };
  };

  const okPayload = redirectUrl => ({
    message: 'Thank you. Your enquiry has been sent to admissions.',
    redirect_url: redirectUrl
  });

  const sameOrigin = await runSubmitScenario(okPayload('https://mbalondon.org.uk/thank-you'));
  assert.equal(sameOrigin.assignedUrl, 'https://mbalondon.org.uk/thank-you', 'same-origin redirect_url should navigate to /thank-you');
  assert.equal(sameOrigin.resetCalls, 1, 'form should reset on success');
  assert.equal(sameOrigin.button.disabled, true, 'submit button should stay disabled while redirecting');
  sameOrigin.windowEvents.pageshow({ persisted: true });
  assert.equal(sameOrigin.button.disabled, false, 'pageshow from bfcache should re-enable submit button');
  assert.equal(sameOrigin.label.textContent, 'Send enquiry', 'pageshow from bfcache should restore button label');

  const relative = await runSubmitScenario(okPayload('/thank-you'));
  assert.equal(relative.assignedUrl, 'https://mbalondon.org.uk/thank-you', 'relative redirect_url should resolve against current origin');
  assert.equal(relative.button.disabled, true);

  for (const unsafeUrl of ['https://evil.example/phish', '//evil.example/phish', 'javascript:alert(1)']) {
    const blocked = await runSubmitScenario(okPayload(unsafeUrl));
    assert.equal(blocked.assignedUrl, null, `unsafe redirect_url (${unsafeUrl}) must be ignored`);
    assert.equal(blocked.button.disabled, false, 'submit button should re-enable when not redirecting');
    assert.equal(blocked.status.dataset.state, 'success');
  }

  const nullBody = await runSubmitScenario(null);
  assert.equal(nullBody.assignedUrl, null, 'null JSON body should not throw or redirect');
  assert.equal(nullBody.button.disabled, false);

  console.log('Bachelor enquiry redirect tests passed');
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
