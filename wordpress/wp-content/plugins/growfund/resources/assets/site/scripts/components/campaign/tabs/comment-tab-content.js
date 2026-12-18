document.addEventListener('growfund:tab-trigger', function (e) {
  if (e.detail && e.detail.key === 'comments') {
    const commentContainer = document.querySelector('#growfund_campaign_comment_container');
    if (commentContainer) {
      const list = commentContainer.querySelector('.growfund-comment-content-list');
      // Opening the tab again keeps what is there; "Load more" fetches further pages.
      if (list && !parseInt(list.getAttribute('data-current-page') || 0)) {
        growfundFetchComments(list);
      }
    }
  }
});
