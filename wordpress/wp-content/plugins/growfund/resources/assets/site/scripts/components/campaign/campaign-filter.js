(function () {
  function dispatchFilterCampaign(params) {
    document.dispatchEvent(
      new CustomEvent('growfund:filter-campaigns', {
        detail: {
          params,
        },
      }),
    );
  }

  window.growfundEvents.dispatchFilterCampaign = dispatchFilterCampaign;

  document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('.growfund-campaign-filter');

    if (!form) return;

    // Everything applies as it changes, so there is nothing to submit.
    form.addEventListener('submit', function (event) {
      event.preventDefault();
    });

    form.querySelector('[name="category_slug"]')?.addEventListener('change', function (event) {
      const { name, value } = event.target;
      dispatchFilterCampaign({ ...growfundUpdateQueryParams(name, value) });
    });

    form.querySelector('[name="orderby"]')?.addEventListener('change', function (event) {
      const [orderby = '', order = ''] = event.target.value.split(':');

      growfundUpdateQueryParams('order', order);
      dispatchFilterCampaign({ ...growfundUpdateQueryParams(event.target.name, orderby) });
    });

    // Typing waits for a pause; the browser's own clear button sends a `search` event.
    const search = form.querySelector('[name="search"]');
    let timer;

    const applySearch = function () {
      clearTimeout(timer);
      dispatchFilterCampaign({ ...growfundUpdateQueryParams(search.name, search.value) });
    };

    search?.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(applySearch, 300);
    });
    search?.addEventListener('search', applySearch);
  });
})();
