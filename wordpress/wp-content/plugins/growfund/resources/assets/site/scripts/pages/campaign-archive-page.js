(function () {
  function getPaginatedCampaigns() {
    let page = 1;
    let hasMore = false;
    let isLoading = false;

    const currentList = document.querySelector('#growfund_archive_page_campaigns_list');
    if (!currentList) return;

    hasMore = currentList.getAttribute('data-has-more') === 'true' ? true : false;

    const emptyState = document.querySelector('#growfund_archive_page_campaigns_empty');
    let requestId = 0;
    let timer = null;

    // A new search or sort replaces whatever is still loading, so the list always matches what was
    // chosen last. Loading further pages waits its turn.
    function fetchCampaigns(params, reset = false) {
      if (!reset && (!hasMore || isLoading)) return;

      if (reset) {
        clearTimeout(timer);
        requestId += 1;
      }

      const id = requestId;
      isLoading = true;

      timer = setTimeout(function () {
        growfundAjaxClient
          .get('growfund_ajax_get_paginated_campaigns', params)
          .then((response) => {
            if (id !== requestId || !response.success || !response.data) return;

            page = response.data.data.current_page;
            hasMore = response.data.data.has_more;

            const temp = document.createElement('div');
            temp.innerHTML = response.data.html || '';

            const newList = temp.querySelector('.growfund-ajax-campaign-list');
            const html = newList ? newList.innerHTML : '';

            if (reset) {
              currentList.innerHTML = html;
              emptyState?.classList.toggle('growfund-hidden', !!currentList.firstElementChild);
            } else {
              currentList.insertAdjacentHTML('beforeend', html);
            }
          })
          .finally(() => {
            if (id === requestId) isLoading = false;
          });
      }, 400);
    }

    document.addEventListener('growfund:filter-campaigns', function (event) {
      const { params } = event.detail;

      const featuredCampaignSection = document.querySelector('#growfund_featured_campaigns_slider');

      if (!params?.search && !params?.category_slug && !params?.orderby) {
        featuredCampaignSection?.classList.remove('growfund-hidden');

        if (growfundEvents.recalculateCampaignSlider) {
          growfundEvents.recalculateCampaignSlider();
        }
      } else {
        featuredCampaignSection?.classList.add('growfund-hidden');
      }

      fetchCampaigns(params, true);
    });

    document.addEventListener('growfund:infinite-scroll', function (event) {
      const { loader, isIntersecting } = event.detail;

      if (!hasMore) {
        loader?.classList.remove('growfund-show');
        return;
      }

      if (isIntersecting) {
        loader?.classList.add('growfund-show');
      } else {
        loader?.classList.remove('growfund-show');
      }

      const query = new URLSearchParams(window.location.search);
      query.set('page', page + 1);
      const params = Object.fromEntries(query.entries());
      fetchCampaigns(params);
    });
  }

  function getPaginatedFeaturedCampaigns() {
    let page = 1;
    let hasMore = false;
    let isLoading = false;

    const currentList = document.querySelector('#growfund_featured_campaigns_slider_campaign_list');
    if (!currentList) return;

    hasMore = currentList.getAttribute('data-has-more') === 'true' ? true : false;

    function fetchFeaturedCampaigns(pageNo) {
      if (!hasMore || isLoading) return;

      isLoading = true;

      const debounced = growfundDebounce(function () {
        growfundAjaxClient
          .get('growfund_ajax_get_featured_campaigns', { page: pageNo })
          .then((response) => {
            if (response.success && response.data && response.data.html) {
              page = response.data.data.current_page;
              hasMore = response.data.data.has_more;

              const temp = document.createElement('div');
              temp.innerHTML = response.data.html;

              const newList = temp.querySelector('.growfund-ajax-campaign-list');
              if (!newList) return;

              currentList.insertAdjacentHTML('beforeend', newList.innerHTML);

              if (growfundEvents.recalculateCampaignSlider) {
                growfundEvents.recalculateCampaignSlider();
              }
            }
          })
          .finally(() => {
            isLoading = false;
          });
      }, 500);

      debounced();
    }

    document.addEventListener('growfund:campaign-slider-ending', function (event) {
      fetchFeaturedCampaigns(page + 1);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    getPaginatedCampaigns();
    getPaginatedFeaturedCampaigns();
    growfundObserveInfiniteScroll('#growfund_archive_page_campaigns_infinite_scroll');
  });
})();
