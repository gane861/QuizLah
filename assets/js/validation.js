(() => {
  'use strict';

  const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function setFieldState(input, message) {
    if (!input) return;

    const group = input.closest('.mb-3, .form-group') || input.parentElement;
    let feedback = group ? group.querySelector('.js-feedback') : null;

    if (!feedback && group) {
      feedback = document.createElement('div');
      feedback.className = 'invalid-feedback js-feedback';
      group.appendChild(feedback);
    }

    if (message) {
      input.classList.add('is-invalid');
      input.classList.remove('is-valid');
      if (feedback) {
        feedback.textContent = message;
        feedback.style.display = 'block';
      }
    } else {
      input.classList.remove('is-invalid');
      if (feedback) {
        feedback.textContent = '';
        feedback.style.display = 'none';
      }
    }
  }

  function validateForm(form) {
    let isValid = true;
    let firstInvalid = null;

    const fields = form.querySelectorAll('input, select, textarea');
    fields.forEach((field) => {
      if (field.type === 'hidden' || field.disabled) return;

      const value = field.value.trim();
      const label = field.dataset.label || field.name || 'This field';
      let error = '';

      if (field.hasAttribute('required') && value === '') {
        error = `${label} is required.`;
      } else if (field.type === 'email' && value !== '' && !EMAIL_REGEX.test(value)) {
        error = 'Please enter a valid email address.';
      } else if (field.dataset.minLength) {
        const min = Number(field.dataset.minLength);
        if (value !== '' && value.length < min) {
          error = `${label} must be at least ${min} characters.`;
        }
      } else if (field.dataset.match) {
        const target = form.querySelector(field.dataset.match);
        if (target && field.value !== target.value) {
          error = `${label} does not match.`;
        }
      } else if (field.dataset.positiveInt === 'true' && value !== '') {
        if (!/^\d+$/.test(value) || Number(value) <= 0) {
          error = `${label} must be a positive number.`;
        }
      }

      setFieldState(field, error);

      if (error && isValid) {
        isValid = false;
        firstInvalid = field;
      }
    });

    if (!isValid && firstInvalid) {
      firstInvalid.focus();
    }

    return isValid;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-validate="true"]');

    forms.forEach((form) => {
      form.addEventListener('submit', (event) => {
        if (!validateForm(form)) {
          event.preventDefault();
          event.stopPropagation();
        }
      });

      form.querySelectorAll('input, select, textarea').forEach((field) => {
        field.addEventListener('input', () => {
          if (field.classList.contains('is-invalid')) {
            validateForm(form);
          }
        });
      });
    });
  });
})();