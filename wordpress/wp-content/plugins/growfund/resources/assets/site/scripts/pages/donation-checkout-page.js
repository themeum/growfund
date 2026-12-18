(function () {
  function getStates(countryCode) {
    if (!countryCode) return [];

    const countries = window.growfundCountries ?? [];

    const country = countries.find((c) => c.value === countryCode);

    if (!country) {
      return [];
    }

    return country.states ?? [];
  }

  function makeStateDropdownItems(selectState, value) {
    const states = getStates(value);
    const labelText = selectState.querySelector('.growfund-select-dropdown-label');
    const placeholderText = selectState.querySelector('.growfund-select-dropdown-placeholder');

    labelText.classList.remove('show');
    placeholderText.classList.add('show');
    selectState.setAttribute('data-selected-value', '');

    const menu = selectState.querySelector('.growfund-select-dropdown-menu');
    const optionMenu = menu.querySelector('.growfund-select-dropdown-menu-options');
    optionMenu.remove();

    if (states.length > 0) {
      const optionMenu = document.createElement('div');
      optionMenu.classList.add('growfund-select-dropdown-menu-options');

      function getItem(value, label) {
        return `<div class="growfund-select-dropdown-item " data-value="${value}">${label}</div>`;
      }

      optionMenu.innerHTML = states.map((state) => getItem(state.value, state.label)).join('');

      menu.appendChild(optionMenu);
    }
  }
  function updateDonationAmount(amount) {
    const donationAmounts = document.querySelectorAll(
      '.growfund-donation-checkout-page-donation-amount',
    );

    donationAmounts.forEach(function (donationAmount) {
      if (donationAmount.value === amount) {
        donationAmount.checked = true;
        return;
      }
      donationAmount.checked = false;
    });

    const totalDonationAmount = document.getElementById('total_donation_amount');

    if (totalDonationAmount) totalDonationAmount.textContent = growfundToCurrency(amount || 0);

    const totalDueAmount = document.getElementById('total_due_amount');

    if (totalDueAmount) totalDueAmount.textContent = growfundToCurrency(amount || 0);

    // The button says what pressing it will give.
    const page = document.querySelector('.growfund-donation-checkout-page');
    const button = document.getElementById('growfund_checkout_page_donation_button');

    if (page && button) {
      const shown = growfundToCurrency(amount || 0).replace(/[.,]00(?!\d)/, '');
      button.textContent =
        amount > 0 ? page.dataset.donate.replace('%s', shown) : page.dataset.donateEmpty;
    }
  }
  // Lets browsers fill the form in one go.
  function setUpFieldHints() {
    const hints = {
      'contact_info[first_name]': 'given-name',
      'contact_info[last_name]': 'family-name',
      'contact_info[email]': 'email',
      'billing_address[address]': 'billing address-line1',
      'billing_address[address_2]': 'billing address-line2',
      'billing_address[city]': 'billing address-level2',
      'billing_address[zip_code]': 'billing postal-code',
    };

    Object.keys(hints).forEach(function (name) {
      const input = document.querySelector('input[name="' + name + '"]');
      if (!input) return;
      input.setAttribute('autocomplete', hints[name]);
      if (!input.getAttribute('aria-label') && !input.labels?.length) {
        input.setAttribute('aria-label', input.placeholder);
      }
    });
  }

  // The button stays usable so that pressing it says what is missing, rather than sitting greyed
  // out without a reason. It is only disabled when there is no way to pay.
  function setUpSubmit() {
    const button = document.getElementById('growfund_checkout_page_donation_button');
    const terms = document.getElementById('terms_agreement_checkbox');
    const payment = document.querySelector('.growfund-payment-method-card');
    const canPay = !payment || !!payment.querySelector('input[name="payment_method"]:not(:disabled)');

    if (terms) terms.required = true;
    button.disabled = !canPay;

    // One donation per press: a second click while the page is loading must not send another.
    button.form.addEventListener('submit', function () {
      button.disabled = true;
    });
    window.addEventListener('pageshow', function () {
      button.disabled = !canPay;
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const donationAmounts = document.querySelectorAll(
      '.growfund-donation-checkout-page-donation-amount',
    );

    donationAmounts.forEach(function (donationAmount) {
      donationAmount.addEventListener('click', function (event) {
        const amount = event.target.value;

        if (event.target.checked) {
          const donationAmountInput = document.getElementById('growfund_donation_custom_amount');

          if (donationAmountInput) donationAmountInput.value = amount;

          updateDonationAmount(amount);
        }
      });
    });

    const donationAmountInput = document.getElementById('growfund_donation_custom_amount');

    if (donationAmountInput) {
      donationAmountInput.addEventListener('input', function (event) {
        const amount = event.target.value;
        updateDonationAmount(amount);
      });

      donationAmountInput.addEventListener('change', function (event) {
        const amount = event.target.value;
        updateDonationAmount(amount);
      });
    }

    const growfundTributeCheckbox = document.getElementById('growfund_tribute_checkbox');
    const growfundTributeContent = document.getElementById('growfund_tribute_content');

    if (growfundTributeCheckbox) {
      growfundTributeCheckbox.addEventListener('click', function (event) {
        if (event.target.checked) {
          growfundTributeContent?.classList.remove('growfund-hidden');
          return;
        }

        growfundTributeContent?.classList.add('growfund-hidden');

        const dedicationOptionSection = document.querySelector(
          '.growfund-donation-checkout-page-tribute-dedication-type-options',
        );

        if (dedicationOptionSection) {
          dedicationOptionSection
            .querySelectorAll('.growfund-radio-input')
            .forEach((radioField) => {
              radioField.checked = false;
            });
        }

        const tributeNotificationType = document.querySelector('#tribute_notification_type');

        if (tributeNotificationType) {
          tributeNotificationType.querySelector('.growfund-select-dropdown-input').value = '';
        }
      });
    }

    const change = document.getElementById('growfund_change_amount');

    if (change) {
      change.addEventListener('click', function () {
        const wrapper = change.closest('.growfund-donation-checkout-page-donation-wrapper');
        wrapper.classList.remove('is-collapsed');
        change.parentElement.remove();
        wrapper.querySelector('input:checked, #growfund_donation_custom_amount')?.focus();
      });
    }

    setUpFieldHints();
    setUpSubmit();

    const billingCountry = document.getElementById('billing_country');
    if (billingCountry) {
      billingCountry.addEventListener('growfund:select-change', function (event) {
        const { value } = event.detail;
        const billingState = document.getElementById('billing_state');

        if (!billingState) return;

        makeStateDropdownItems(billingState, value);
      });
    }

    const recipientCountry = document.getElementById('recipient_country');
    if (recipientCountry) {
      recipientCountry.addEventListener('growfund:select-change', function (event) {
        const { value } = event.detail;
        const recipientState = document.getElementById('recipient_state');

        if (!recipientState) return;

        makeStateDropdownItems(recipientState, value);
      });
    }

    const tributeNotificationType = document.querySelector('#tribute_notification_type');

    if (tributeNotificationType) {
      tributeNotificationType.addEventListener('growfund:select-change', function (event) {
        const { value } = event.detail;

        const recipientAddress = document.querySelector(
          '.growfund-donation-checkout-page-tribute-recipient-address',
        );

        if (!recipientAddress) return;

        if (!value || value === 'send-ecard') {
          recipientAddress.classList.add('growfund-hidden');
          return;
        }

        if (value === 'send-post-mail' || value === 'send-ecard-and-post-mail') {
          recipientAddress.classList.remove('growfund-hidden');
          return;
        }
      });
    }
  });
})();
