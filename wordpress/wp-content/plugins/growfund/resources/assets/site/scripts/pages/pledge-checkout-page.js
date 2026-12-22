(function () {
  function getAllAddressFields() {
    return {
      shippingField: {
        country: document.getElementById('shipping_country'),
        address: document.getElementById('shipping_address_1'),
        address_2: document.getElementById('shipping_address_2'),
        state: document.getElementById('shipping_state'),
        city: document.getElementById('shipping_city'),
        postalCode: document.getElementById('shipping_postal_code'),
      },
      sameAsShippingField: document.getElementById('is_billing_address_same'),
      billingField: {
        country: document.getElementById('billing_country'),
        address: document.getElementById('billing_address_1'),
        address_2: document.getElementById('billing_address_2'),
        state: document.getElementById('billing_state'),
        city: document.getElementById('billing_city'),
        postalCode: document.getElementById('billing_postal_code'),
      },
    };
  }

  function setBillingAddressSameAsShipping() {
    const { shippingField, sameAsShippingField, billingField } = getAllAddressFields();

    if (!sameAsShippingField?.checked) return;

    billingField.country.value = shippingField.country.value;
    window.growfundFillStates?.(billingField.state, billingField.country.value);
    billingField.state.value = shippingField.state.value;

    billingField.address.value = shippingField.address.value;
    billingField.address_2.value = shippingField.address_2.value;
    billingField.city.value = shippingField.city.value;
    billingField.postalCode.value = shippingField.postalCode.value;
  }

  function calculateTotalAmount() {
    const shippingAmountElement = document.getElementById('checkout_shipping_amount');
    const pledgeAmountInput = document.getElementById('growfund_pledge_amount_input');
    const totalAmountElement = document.getElementById('checkout_total_amount');
    let rewardAmount = 0;

    const rewardIdInput = document.getElementById('growfund_reward_id');
    if (rewardIdInput) {
      rewardAmount = rewardIdInput.getAttribute('data-pledge-amount')
        ? parseFloat(rewardIdInput.getAttribute('data-pledge-amount'))
        : 0;
    }

    const pledgeAmount = pledgeAmountInput?.value ? parseFloat(pledgeAmountInput.value) : 0;
    const shippingAmount = shippingAmountElement?.getAttribute('data-shipping-amount')
      ? parseFloat(shippingAmountElement.getAttribute('data-shipping-amount'))
      : 0;

    const totalAmount = rewardAmount + pledgeAmount + shippingAmount;
    totalAmountElement.textContent = growfundToCurrency(totalAmount.toFixed(2));

    const page = document.querySelector('.growfund-pledge-checkout-page');

    if (page && window.growfundCheckoutSetLabel) {
      window.growfundCheckoutSetLabel(
        page.dataset.pledge.replace('%s', growfundToCurrency(totalAmount.toFixed(2))),
      );
    }
  }

  function calculateShippingCost(shippingCountry, deliveryOption = 'home-delivery') {
    let finalCost = 0;

    if (deliveryOption === 'home-delivery') {
      const checkoutShippingSection = document.getElementById('checkout_shipping_section');

      const shippingCostsJson = checkoutShippingSection.getAttribute('data-shipping-costs');
      const shippingCosts = JSON.parse(shippingCostsJson);

      let shippingCost = shippingCosts.find((shipping) => shipping.location === shippingCountry);

      if (!shippingCost) {
        shippingCost = shippingCosts.find((shipping) => shipping.location === 'rest-of-the-world');
      }

      finalCost = shippingCost ? Number(shippingCost.cost) : 0;
    }

    const shippingAmountElement = document.getElementById('checkout_shipping_amount');
    if (shippingAmountElement) {
      shippingAmountElement.setAttribute('data-shipping-amount', finalCost);
      shippingAmountElement.textContent = growfundToCurrency(finalCost.toFixed(2));
    }

    calculateTotalAmount();
  }

  function setUpFieldHints() {
    document
      .getElementById('growfund-pledge-checkout-page-left-section-arrow-button')
      ?.setAttribute('aria-label', 'Back');
  }

  // The button stays usable so that pressing it says what is missing, rather than sitting greyed
  // out without a reason. It is only disabled when there is no way to pay.
  function setUpSubmit() {
    const button = document.getElementById('growfund_checkout_page_pledge_button');
    const terms = document.getElementById('terms_agreement_checkbox');
    const payment = document.querySelector('.growfund-pay');
    const canPay = !payment || !!payment.querySelector('input[name="payment_method"]:not(:disabled)');

    if (terms) terms.required = true;
    button.disabled = !canPay;

    // One pledge per press: a second click while the page is still loading must not send another.
    button.form.addEventListener('submit', function () {
      button.disabled = true;
    });
    window.addEventListener('pageshow', function () {
      button.disabled = !canPay;
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const pledgeAmountInput = document.getElementById('growfund_pledge_amount_input');

    if (pledgeAmountInput) {
      pledgeAmountInput.addEventListener('change', function () {
        calculateTotalAmount();
      });
      pledgeAmountInput.addEventListener('input', function () {
        calculateTotalAmount();
      });
    }

    const { shippingField, sameAsShippingField } = getAllAddressFields();

    document.getElementById('delivery_option')?.addEventListener('change', function (event) {
      const deliveryOption = event.target.value;

      if (deliveryOption === 'local-pickup') {
        document.getElementById('local_pickup_instructions')?.classList.remove('growfund-hidden');
        document.getElementById('shipping_address_section')?.classList.add('growfund-hidden');
        calculateShippingCost(null, deliveryOption);
      } else {
        document.getElementById('local_pickup_instructions')?.classList.add('growfund-hidden');
        document.getElementById('shipping_address_section')?.classList.remove('growfund-hidden');
        calculateShippingCost(shippingField.country?.value, deliveryOption);
      }
    });

    shippingField.country?.addEventListener('change', function (event) {
      setBillingAddressSameAsShipping();
      calculateShippingCost(event.target.value);
    });

    ['state', 'address', 'address_2', 'city', 'postalCode'].forEach(function (key) {
      shippingField[key]?.addEventListener('change', setBillingAddressSameAsShipping);
    });

    sameAsShippingField?.addEventListener('click', function (event) {
      const input = event.target;
      const billingSection = document.getElementById('checkout_billing_address_section');

      if (input.checked) {
        billingSection.classList.add('growfund-hidden');
        setBillingAddressSameAsShipping();
      } else {
        billingSection.classList.remove('growfund-hidden');
      }
    });

    setUpFieldHints();
    setUpSubmit();
  });
})();
