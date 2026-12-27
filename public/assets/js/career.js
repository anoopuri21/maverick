(function () {
    'use strict';

    const MAX_RESUME_BYTES = 5 * 1024 * 1024;
    const ALLOWED_RESUME = /\.(pdf|doc|docx)$/i;

    function init() {
        const modal = document.querySelector('[data-career-modal]');

        if (!modal) {
            return;
        }

        const dialog = modal.querySelector('[role="dialog"]');
        const form = modal.querySelector('[data-career-form]');
        const positionInput = modal.querySelector('[data-career-position-id]');
        const positionLabel = modal.querySelector('[data-career-modal-position]');
        const submitButton = modal.querySelector('[data-career-submit]');
        const submitLabel = submitButton ? submitButton.querySelector('span') : null;
        const resumeInput = modal.querySelector('[data-career-resume]');
        const fileError = modal.querySelector('[data-career-file-error]');
        let lastTrigger = null;

        function renderRecaptcha() {
            const widget = modal.querySelector('.g-recaptcha');

            if (!widget || !window.grecaptcha || typeof window.grecaptcha.render !== 'function') {
                return;
            }

            if (widget.dataset.rendered === 'true' || widget.children.length > 0) {
                widget.dataset.rendered = 'true';
                return;
            }

            try {
                const widgetId = window.grecaptcha.render(widget, {
                    sitekey: widget.dataset.sitekey
                });
                widget.dataset.rendered = 'true';
                widget.dataset.widgetId = String(widgetId);
            } catch (error) {
                // The automatic reCAPTCHA renderer may already own the widget.
            }
        }

        function resetRecaptcha() {
            if (!window.grecaptcha || typeof window.grecaptcha.reset !== 'function') {
                return;
            }

            try {
                window.grecaptcha.reset();
            } catch (error) {
                // The widget may not have finished loading yet.
            }
        }

        function openModal(positionId, positionTitle, trigger) {
            if (positionId && positionInput) {
                positionInput.value = positionId;
            }

            if (positionTitle && positionLabel) {
                positionLabel.textContent = positionTitle;
            }

            if (trigger) {
                lastTrigger = trigger;
            }

            modal.hidden = false;
            document.body.classList.add('career-modal-open');
            renderRecaptcha();

            const firstField = form
                ? form.querySelector('input[name="name"], input[name="email"], textarea, input[type="file"]')
                : null;

            if (firstField) {
                firstField.focus();
            } else if (dialog) {
                dialog.focus();
            }
        }

        function closeModal() {
            if (modal.hidden) {
                return;
            }

            modal.hidden = true;
            document.body.classList.remove('career-modal-open');
            resetRecaptcha();

            if (lastTrigger && document.contains(lastTrigger)) {
                lastTrigger.focus();
            }

            lastTrigger = null;
        }

        document.querySelectorAll('[data-career-apply]').forEach((button) => {
            button.addEventListener('click', () => {
                openModal(button.dataset.positionId, button.dataset.positionTitle, button);
            });
        });

        modal.querySelectorAll('[data-career-close]').forEach((button) => {
            button.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', (event) => {
            if (modal.hidden) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal();
                return;
            }

            if (event.key !== 'Tab' || !dialog) {
                return;
            }

            const focusable = Array.from(dialog.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )).filter((element) => !element.hidden);

            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });

        // Native details/summary provides the no-JS accordion. Keep its ARIA
        // state in sync for assistive technology and for custom styling.
        document.querySelectorAll('[data-career-position]').forEach((position) => {
            const toggle = position.querySelector('[data-career-toggle]');

            if (!toggle) {
                return;
            }

            const syncState = () => toggle.setAttribute('aria-expanded', position.open ? 'true' : 'false');
            position.addEventListener('toggle', syncState);
            syncState();
        });

        function validateResume() {
            if (!resumeInput) {
                return true;
            }

            const file = resumeInput.files && resumeInput.files[0];
            let message = '';

            if (file && !ALLOWED_RESUME.test(file.name)) {
                message = 'Please choose a PDF, DOC or DOCX resume.';
            } else if (file && file.size > MAX_RESUME_BYTES) {
                message = 'Your resume must not be larger than 5 MB.';
            }

            if (fileError) {
                fileError.textContent = message;
                fileError.hidden = message === '';
            }

            resumeInput.setCustomValidity(message);

            return message === '';
        }

        if (resumeInput) {
            resumeInput.addEventListener('change', validateResume);
        }

        if (form) {
            form.addEventListener('submit', (event) => {
                if (!validateResume()) {
                    event.preventDefault();
                    return;
                }

                if (submitButton) {
                    submitButton.disabled = true;
                }

                if (submitLabel) {
                    submitLabel.textContent = 'Submitting Application...';
                }
            });
        }

        window.addEventListener('pageshow', () => {
            if (submitButton) {
                submitButton.disabled = false;
            }

            if (submitLabel) {
                submitLabel.textContent = 'Submit Application';
            }
        });

        // After a server-side validation error, reopen the form with old input.
        if (modal.dataset.openOnLoad === 'true') {
            openModal(null, null, null);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
