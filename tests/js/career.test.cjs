const assert = require('node:assert/strict');
const fs = require('node:fs');
const test = require('node:test');
const vm = require('node:vm');

const source = fs.readFileSync('public/assets/js/career.js', 'utf8');
const blade = fs.readFileSync('resources/views/pages/career.blade.php', 'utf8');

function element(overrides = {}) {
  const events = {};
  return {
    hidden: false,
    disabled: false,
    dataset: {},
    attributes: {},
    events,
    classList: {
      values: new Set(),
      add(value) { this.values.add(value); },
      remove(value) { this.values.delete(value); },
      contains(value) { return this.values.has(value); }
    },
    addEventListener(name, callback) { events[name] = callback; },
    setAttribute(name, value) { this.attributes[name] = value; },
    focus() {},
    setCustomValidity(message) { this.validationMessage = message; },
    ...overrides
  };
}

function setup() {
  const modal = element({ hidden: true, dataset: { openOnLoad: 'false' } });
  const dialog = element();
  const form = element();
  const positionInput = element({ value: '' });
  const positionLabel = element({ textContent: 'this position' });
  const submitLabel = element({ textContent: 'Submit Application' });
  const submitButton = element({ querySelector: () => submitLabel });
  const resumeInput = element({ files: [] });
  const fileError = element({ hidden: true, textContent: '' });
  const firstField = element();
  const closeButton = element();
  const applyButton = element({ dataset: { positionId: '42', positionTitle: 'Marketing Coordinator' } });
  const summary = element();
  const position = element({ open: false, querySelector: () => summary });
  const body = element();
  const documentEvents = {};
  const windowEvents = {};
  const focusable = [closeButton, firstField, submitButton];

  modal.querySelector = (selector) => ({
    '[role="dialog"]': dialog,
    '[data-career-form]': form,
    '[data-career-position-id]': positionInput,
    '[data-career-modal-position]': positionLabel,
    '[data-career-submit]': submitButton,
    '[data-career-resume]': resumeInput,
    '[data-career-file-error]': fileError
  })[selector] || null;
  modal.querySelectorAll = (selector) => selector === '[data-career-close]' ? [closeButton] : [];
  dialog.querySelectorAll = () => focusable;
  form.querySelector = () => firstField;

  const document = {
    readyState: 'complete',
    body,
    activeElement: null,
    querySelector: (selector) => selector === '[data-career-modal]' ? modal : null,
    querySelectorAll: (selector) => {
      if (selector === '[data-career-apply]') return [applyButton];
      if (selector === '[data-career-position]') return [position];
      return [];
    },
    addEventListener(name, callback) { documentEvents[name] = callback; },
    contains: () => true
  };
  const window = { addEventListener(name, callback) { windowEvents[name] = callback; } };

  vm.runInNewContext(source, { document, window, console });

  return {
    modal, dialog, form, positionInput, positionLabel, submitButton, submitLabel,
    resumeInput, fileError, firstField, closeButton, applyButton, summary, position,
    body, document, documentEvents
  };
}

test('career Blade exposes the secure application form contract', () => {
  assert.match(blade, /<details class="career-position" data-career-position>/);
  assert.match(blade, /data-career-apply/);
  assert.match(blade, /enctype="multipart\/form-data"/);
  assert.match(blade, /accept="\.pdf,\.doc,\.docx"/);
  assert.match(blade, /name="website"/);
  assert.match(blade, /@csrf/);
  assert.match(blade, /g-recaptcha/);
});

test('apply button binds the selected position and modal close restores focus', () => {
  const app = setup();
  let applyFocused = false;
  app.applyButton.focus = () => { applyFocused = true; };

  app.applyButton.events.click();
  assert.equal(app.modal.hidden, false);
  assert.equal(app.positionInput.value, '42');
  assert.equal(app.positionLabel.textContent, 'Marketing Coordinator');
  assert.equal(app.body.classList.contains('career-modal-open'), true);

  app.closeButton.events.click();
  assert.equal(app.modal.hidden, true);
  assert.equal(app.body.classList.contains('career-modal-open'), false);
  assert.equal(applyFocused, true);
});

test('Escape closes the modal and native accordion state stays in sync', () => {
  const app = setup();
  app.applyButton.events.click();
  let prevented = false;
  app.documentEvents.keydown({ key: 'Escape', preventDefault: () => { prevented = true; } });
  assert.equal(prevented, true);
  assert.equal(app.modal.hidden, true);

  assert.equal(app.summary.attributes['aria-expanded'], 'false');
  app.position.open = true;
  app.position.events.toggle();
  assert.equal(app.summary.attributes['aria-expanded'], 'true');
});

test('invalid resume is blocked client-side and a valid resume reaches submit', () => {
  const app = setup();
  app.resumeInput.files = [{ name: 'resume.exe', size: 100 }];
  app.resumeInput.events.change();
  assert.equal(app.fileError.hidden, false);
  assert.match(app.resumeInput.validationMessage, /PDF, DOC or DOCX/);

  let prevented = false;
  app.form.events.submit({ preventDefault: () => { prevented = true; } });
  assert.equal(prevented, true);
  assert.equal(app.submitButton.disabled, false);

  app.resumeInput.files = [{ name: 'resume.pdf', size: 100 }];
  app.resumeInput.events.change();
  assert.equal(app.fileError.hidden, true);
  app.form.events.submit({ preventDefault: () => { prevented = true; } });
  assert.equal(app.submitButton.disabled, true);
  assert.equal(app.submitLabel.textContent, 'Submitting Application...');
});
