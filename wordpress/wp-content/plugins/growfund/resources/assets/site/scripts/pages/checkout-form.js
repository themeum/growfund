/*
 * Checks the checkout form as people fill it in, instead of only after a failed submit. The server still
 * checks everything; this just says what is missing right away, next to the field.
 */
(function () {
  const config = window.growfundCheckout || { messages: {}, strings: {}, fields: [] };

  function isShown(element) {
    if (!element) return false;
    if (element.closest('.growfund-hidden, [hidden]')) return false;
    return element.getClientRects().length > 0;
  }

  // The box a field lives in: where its message goes.
  function boxFor(field) {
    return (
      field.closest('.growfund-field, .growfund-field-check') ||
      field.closest('.growfund-number-field-main-wrapper') ||
      field.parentElement
    );
  }

  function setError(field, message) {
    const box = boxFor(field);
    if (!box) return;

    let note = box.querySelector(':scope > [data-js-error]');

    if (!message) {
      note?.remove();
      field.removeAttribute('aria-invalid');
      field.removeAttribute('aria-describedby');
      return;
    }

    // Server messages are already there on a reload; ours replace them rather than stacking.
    box.querySelectorAll(':scope > .growfund-form-error:not([data-js-error])').forEach(function (old) {
      old.remove();
    });

    if (!note) {
      note = document.createElement('span');
      note.className = 'growfund-form-error';
      note.setAttribute('data-js-error', '');
      note.setAttribute('role', 'alert');
      box.appendChild(note);
    }

    note.textContent = message;
    if (field.id) {
      note.id = field.id + '-error';
      field.setAttribute('aria-describedby', note.id);
    }
    field.setAttribute('aria-invalid', 'true');
  }

  function fieldsNamed(form, name) {
    return Array.prototype.slice.call(form.elements).filter(function (element) {
      return element.name === name;
    });
  }

  // Returns the message for one named field, or '' when it is fine (or does not apply right now).
  function problemWith(form, name) {
    const fields = fieldsNamed(form, name);
    if (!fields.length) return '';

    const first = fields[0];
    const isRadio = first.type === 'radio';
    // Radios are drawn as cards, so the card is what has to be on screen, not the input.
    const anchor = first.type === 'hidden' ? boxFor(first) : isRadio ? first.closest('label') || first : first;

    if (!isShown(anchor)) return '';

    const message = config.messages[name] || config.strings.required;

    if (isRadio) {
      const usable = fields.filter(function (radio) {
        return !radio.disabled;
      });

      return usable.length === 0 || usable.some(function (radio) {
        return radio.checked;
      })
        ? ''
        : message;
    }

    const value = (first.value || '').trim();

    if (!value) return message;

    if (/\[email\]$|^email$/.test(name) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      return config.strings.email;
    }

    return '';
  }

  function amountProblem(form) {
    const amounts = fieldsNamed(form, 'amount');
    if (!amounts.length) return null;

    const ruleHolder = form.querySelector('[data-amount-rules]');
    let rules = null;

    try {
      rules = ruleHolder ? JSON.parse(ruleHolder.dataset.amountRules) : null;
    } catch (error) {
      rules = null;
    }

    if (!rules) {
      const chosen = amounts.some(function (field) {
        if (field.type === 'radio') return field.checked;
        return parseFloat(field.value) > 0;
      });

      return chosen ? '' : config.strings.amount;
    }

    // The typed amount is what gets sent when there is a box for it; otherwise the picked option.
    const input = form.querySelector('#growfund_donation_custom_amount');
    let value;

    if (input) {
      value = (input.value || '').trim() === '' ? 0 : Number(input.value.trim());
    } else {
      const picked = amounts.find(function (field) {
        return field.type === 'radio' && field.checked;
      });
      value = picked ? Number(picked.value) : 0;
    }

    if (!(value > 0)) return config.strings.amount;

    // A suggested amount is always fine; the limits are for amounts the donor types in.
    const isSuggested = (rules.suggested || []).some(function (amount) {
      return Math.abs(Number(amount) - value) < 0.005;
    });

    if (isSuggested) return '';
    if (!rules.custom) return rules.notAllowed;
    if (rules.min > 0 && value < rules.min) return rules.minError;
    if (rules.max > 0 && value > rules.max) return rules.maxError;

    return '';
  }

  function validate(form, onlyField) {
    const problems = [];

    (config.fields || []).forEach(function (name) {
      if (onlyField && onlyField.name !== name) return;

      const message = problemWith(form, name);
      const field = fieldsNamed(form, name)[0];
      if (!field) return;

      setError(field, message);
      if (message) problems.push(field);
    });

    if (!onlyField || onlyField.name === 'amount') {
      const message = amountProblem(form);

      if (message !== null) {
        const input =
          form.querySelector('#growfund_donation_custom_amount') || fieldsNamed(form, 'amount')[0];
        const note = form.querySelector('[data-error-for="amount"]');

        if (note) {
          note.textContent = message;
          note.setAttribute('role', 'alert');

          if (input && input.type !== 'radio') {
            if (message) {
              note.id = note.id || 'growfund_amount_error';
              input.setAttribute('aria-invalid', 'true');
              input.setAttribute('aria-describedby', note.id);
            } else {
              input.removeAttribute('aria-invalid');
              input.removeAttribute('aria-describedby');
            }
          }
        } else if (input) {
          setError(input, message);
        }

        if (message && input) problems.push(input);
      }
    }

    const terms = form.querySelector('#terms_agreement_checkbox');

    if (terms && (!onlyField || onlyField === terms)) {
      const note = form.querySelector('[data-terms-error]') || terms.closest('label');
      let message = terms.checked ? '' : config.strings.terms;

      if (note) {
        let error = note.parentElement.querySelector('[data-terms-error]');

        if (message && !error) {
          error = document.createElement('p');
          error.className = 'growfund-form-error';
          error.setAttribute('data-terms-error', '');
          error.setAttribute('role', 'alert');
          note.insertAdjacentElement('afterend', error);
        }

        if (error) {
          error.textContent = message;
          if (!message) error.remove();
        }
      }

      if (message) problems.push(terms);
    }

    return problems;
  }

  // Replaces the options of a state list with the ones for a country.
  function fillStates(select, countryCode) {
    if (!select) return null;

    const countries = window.growfundCountries || [];
    const country = countries.find(function (item) {
      return item.value === countryCode;
    });
    const states = (country && country.states) || [];
    const placeholder = select.options.length ? select.options[0].text : '';

    select.innerHTML = '';
    select.appendChild(new Option(placeholder, ''));
    states.forEach(function (state) {
      if (state.value) select.appendChild(new Option(state.label, state.value));
    });
    select.value = '';

    return select;
  }
  window.growfundFillStates = fillStates;

  document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form.growfund-co-form');
    if (!form) return;

    // The page's HTML is filtered on output, which drops the novalidate attribute. Our own inline
    // messages do the checking, so the browser's pop-up bubbles must stay off.
    form.noValidate = true;

    // Check a field when someone leaves it, and clear the message as soon as they fix it.
    form.addEventListener('focusout', function (event) {
      const field = event.target;
      if (!field.name) return;
      if (field.name !== 'amount' && (config.fields || []).indexOf(field.name) === -1) return;
      validate(form, field);
    });

    form.addEventListener('input', function (event) {
      const field = event.target;
      if (field.getAttribute && field.getAttribute('aria-invalid') === 'true') {
        validate(form, field);
      }
    });

    form.addEventListener('change', function (event) {
      const field = event.target;
      if (
        field.name === 'payment_method' ||
        field.id === 'terms_agreement_checkbox' ||
        (field.name === 'amount' && field.type === 'radio')
      ) {
        validate(form, field);
      }
    });

    // The order summary is open beside the form on a wide screen and folded under a bar on a phone.
    const summary = form.querySelector('.growfund-co-summary-details');

    if (summary) {
      const wide = window.matchMedia('(min-width: 901px)');
      const mirror = summary.querySelector('[data-mirror]');
      const source = mirror && document.getElementById(mirror.dataset.mirror);

      const sync = function () {
        summary.open = wide.matches;
      };

      sync();
      wide.addEventListener('change', sync);

      if (source) {
        new MutationObserver(function () {
          mirror.textContent = source.textContent;
        }).observe(source, { childList: true, characterData: true, subtree: true });
      }
    }

    // The pay button names what it will do, and with which payment method.
    const payButton = form.querySelector('.growfund-co-submit');
    const payLabel = payButton ? payButton.querySelector('.growfund-co-submit-label') : null;

    function paymentSuffix() {
      const chosen = form.querySelector('input[name="payment_method"]:checked');
      return chosen && chosen.dataset.suffix ? chosen.dataset.suffix : '';
    }

    function paintLabel() {
      if (payButton && payLabel) payLabel.textContent = payButton.dataset.baseLabel + paymentSuffix();
    }

    window.growfundCheckoutSetLabel = function (label) {
      if (!payButton) return;
      payButton.dataset.baseLabel = label;
      paintLabel();
    };

    form.addEventListener('change', function (event) {
      if (event.target && event.target.name === 'payment_method') paintLabel();
    });
    paintLabel();

    // Choosing a country fills the state list that goes with it.
    form.addEventListener('change', function (event) {
      const country = event.target;
      const targetId = country.dataset ? country.dataset.stateSelect : '';
      if (!targetId) return;

      const states = fillStates(document.getElementById(targetId), country.value);
      if (states) states.dispatchEvent(new Event('change', { bubbles: true }));
    });

    form.addEventListener('submit', function (event) {
      const problems = validate(form);
      if (!problems.length) return;

      event.preventDefault();
      event.stopImmediatePropagation();

      // Let the page's own "one press only" guard re-arm: nothing was sent.
      const submit = form.querySelector('[type="submit"]');
      if (submit) submit.disabled = false;

      // The top most one on the page, which is not always the first one checked.
      const target = problems.sort(function (a, b) {
        return a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
      })[0];
      const visible = target.type === 'hidden' ? boxFor(target) : target;
      visible.scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (target.type !== 'hidden' && target.focus) target.focus({ preventScroll: true });
    }, true);
  });
})();
