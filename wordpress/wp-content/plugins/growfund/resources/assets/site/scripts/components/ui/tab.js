(function () {
  function dispatchTabTrigger(key) {
    document.dispatchEvent(
      new CustomEvent('growfund:tab-trigger', {
        detail: {
          key,
        },
      }),
    );
  }

  document.addEventListener('DOMContentLoaded', function () {
    const tabWrappers = document.querySelectorAll('[data-growfund-tab-contents]');

    tabWrappers.forEach((wrapper) => {
      const tabButtons = wrapper.querySelectorAll('[data-growfund-tab-contents-trigger]');
      const tabPanels = wrapper.querySelectorAll('[data-growfund-tab-contents-panel]');

      const firstKey = tabButtons[0]?.dataset.growfundTabContentsTrigger;

      // updateUrl is for tabs the visitor picks, so that loading a page leaves its address alone.
      function activateTab(key, updateUrl = false) {
        dispatchTabTrigger(key);
        tabButtons.forEach((btn) => {
          if (btn.dataset.growfundTabContentsTrigger === key) {
            btn.classList.add('active');
            btn.setAttribute('aria-selected', 'true');
          } else {
            btn.classList.remove('active');
            btn.setAttribute('aria-selected', 'false');
          }
        });

        tabPanels.forEach((panel) => {
          if (panel.dataset.growfundTabContentsPanel === key) {
            panel.style.display = 'block';
            panel.setAttribute('aria-hidden', 'false');
          } else {
            panel.style.display = 'none';
            panel.setAttribute('aria-hidden', 'true');
          }
        });

        // The first tab is the page itself, so it needs no hash.
        const hash = key === firstKey ? '' : `#${key}`;

        if (updateUrl && window.location.hash !== hash) {
          window.history.pushState(null, '', hash || window.location.pathname + window.location.search);
        }
      }

      // Add click events to tabs
      tabButtons.forEach((button) => {
        button.addEventListener('click', (e) => {
          e.preventDefault();
          const key = button.dataset.growfundTabContentsTrigger;
          activateTab(key, true);
        });
      });

      // Activate initial tab based on hash or first tab
      const initialHash = window.location.hash.slice(1);
      if (
        initialHash &&
        wrapper.querySelector(`[data-growfund-tab-contents-trigger="${initialHash}"]`)
      ) {
        activateTab(initialHash);
      } else if (firstKey) {
        activateTab(firstKey);
      }

      // Handle back/forward browser buttons
      window.addEventListener('popstate', () => {
        const currentHash = window.location.hash.slice(1);
        if (!currentHash && firstKey) {
          activateTab(firstKey);
        } else if (wrapper.querySelector(`[data-growfund-tab-contents-trigger="${currentHash}"]`)) {
          activateTab(currentHash);
        }
      });
    });
  });
})();
