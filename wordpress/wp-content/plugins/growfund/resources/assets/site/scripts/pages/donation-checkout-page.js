(function () {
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

    const chosen = document.getElementById('growfund_chosen_amount');

    if (chosen) chosen.textContent = growfundToCurrency(amount || 0).replace(/[.,]00(?!\d)/, '');

    // The button says what pressing it will give.
    const page = document.querySelector('.growfund-donation-checkout-page');

    if (page && window.growfundCheckoutSetLabel) {
      const shown = growfundToCurrency(amount || 0).replace(/[.,]00(?!\d)/, '');
      window.growfundCheckoutSetLabel(
        amount > 0 ? page.dataset.donate.replace('%s', shown) : page.dataset.donateEmpty,
      );
    }
  }
  // The button stays usable so that pressing it says what is missing, rather than sitting greyed
  // out without a reason. It is only disabled when there is no way to pay.
  function setUpSubmit() {
    const button = document.getElementById('growfund_checkout_page_donation_button');
    const terms = document.getElementById('terms_agreement_checkbox');
    const payment = document.querySelector('.growfund-pay');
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

        growfundTributeContent?.querySelectorAll('input[name="tribute_type"]').forEach(function (radio) {
          radio.checked = false;
        });

        const tributeNotificationType = document.getElementById('tribute_notification_type');

        if (tributeNotificationType) tributeNotificationType.value = '';
      });
    }

    const change = document.getElementById('growfund_change_amount');

    if (change) {
      change.addEventListener('click', function (event) {
        event.preventDefault();
        const wrapper = change.closest('.growfund-donation-checkout-page-donation-wrapper');
        wrapper.classList.remove('is-collapsed');
        change.remove();
        wrapper.querySelector('input:checked, #growfund_donation_custom_amount')?.focus();
      });
    }

    setUpSubmit();

    // The recipient only needs a postal address when a card is going by post.
    const tributeNotificationType = document.getElementById('tribute_notification_type');
    const recipientAddress = document.querySelector(
      '.growfund-donation-checkout-page-tribute-recipient-address',
    );

    if (tributeNotificationType && recipientAddress) {
      tributeNotificationType.addEventListener('change', function () {
        const byPost =
          tributeNotificationType.value === 'send-post-mail' ||
          tributeNotificationType.value === 'send-ecard-and-post-mail';

        recipientAddress.classList.toggle('growfund-hidden', !byPost);
      });
    }
  });
})();
