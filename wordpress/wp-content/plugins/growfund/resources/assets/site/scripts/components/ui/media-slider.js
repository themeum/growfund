document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('.growfund-media-slider-container');
  const slides = document.querySelectorAll('.growfund-media-slider-item');
  const nextBtn = document.querySelector(
    '.growfund-media-slider-btn.growfund-media-slider-btn-next',
  );
  const prevBtn = document.querySelector(
    '.growfund-media-slider-btn.growfund-media-slider-btn-prev',
  );
  // Dots and thumbnails both point at slides, each list in slide order.
  const pickers = [
    ...document.querySelectorAll('.growfund-media-slider-thumb, .growfund-media-slider-dot'),
  ].reduce((lists, el) => {
    const key = el.classList.contains('growfund-media-slider-dot') ? 0 : 1;
    lists[key].push(el);
    return lists;
  }, [[], []]);

  if (!container || slides.length === 0) return;

  let index = 0;

  function updateSlide() {
    container.style.transform = `translateX(-${index * 100}%)`;

    slides.forEach((slide, i, slides) => {
      slide.classList.toggle('growfund-media-slider-item-active-item', i === index);

      if (index === 0) {
        prevBtn?.setAttribute('disabled', 'disabled');
      } else {
        prevBtn?.removeAttribute('disabled');
      }

      if (index === slides.length - 1) {
        nextBtn?.setAttribute('disabled', 'disabled');
      } else {
        nextBtn?.removeAttribute('disabled');
      }
    });

    pickers.forEach((list) => {
      list.forEach((el, i) => el.classList.toggle('active', i === index));
    });

    const videoContainers = document.querySelectorAll('[data-video-container]');
    videoContainers.forEach((videoContainer) => {
      const videoId = videoContainer.getAttribute('data-video-container');
      if (videoId) {
        const video = document.getElementById(videoId);
        if (video && typeof video.pause === 'function' && !video.paused) {
          video.pause();
        }
      }
    });
  }

  nextBtn?.addEventListener('click', () => {
    index = (index + 1) % slides.length;
    updateSlide();
  });

  prevBtn?.addEventListener('click', () => {
    index = (index - 1 + slides.length) % slides.length;
    updateSlide();
  });

  pickers.forEach((list) => {
    list.forEach((el, i) => {
      el.addEventListener('click', () => {
        index = i;
        updateSlide();
      });
    });
  });

  // Initialize first state
  updateSlide();
});
