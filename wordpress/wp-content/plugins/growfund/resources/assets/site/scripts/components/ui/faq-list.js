(function () {
  function setOpen(item, open) {
    item.classList.toggle('active', open);
    item.querySelector('.growfund-faq-list-question')?.setAttribute('aria-expanded', open);
  }

  // One listener for the page, so questions added later work and none is bound twice.
  document.addEventListener('click', (event) => {
    const button = event.target.closest('.growfund-faq-list-question');
    if (!button) return;

    const item = button.closest('.growfund-faq-list-item');
    const open = !item.classList.contains('active');

    // Only one answer is open at a time, within the same list.
    item
      .closest('.growfund-faq-list')
      .querySelectorAll('.growfund-faq-list-item.active')
      .forEach((other) => setOpen(other, false));

    setOpen(item, open);
  });

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.growfund-faq-list-item').forEach((item) => {
      setOpen(item, item.classList.contains('active'));
    });
  });
})();
