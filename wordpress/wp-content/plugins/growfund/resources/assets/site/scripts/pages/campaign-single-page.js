(function () {
  document.addEventListener('DOMContentLoaded', function () {
    const backButtons = document.querySelectorAll('.growfund-campaign-contribution-button');

    backButtons.forEach(function (button) {
      button.addEventListener('click', function (e) {
        const modal = document.getElementById('growfund_pledge_modal');

        if (!modal) return;

        growfundOpenModal(modal);
      });
    });

    document.addEventListener('click', function (e) {
      if (
        e.target.closest('.growfund-modal-close-button-icon') ||
        e.target.closest('.growfund-modal-cancel-button')
      ) {
        const modal = document.getElementById('growfund_pledge_modal');

        if (!modal) return;

        growfundCloseModal(modal);
      }
    });

    const showAllBtn = document.querySelector(
      '.growfund-campaign-single-page-right-content-creator-list-show-all-toggle-btn',
    );

    const showLessBtn = document.querySelector(
      '.growfund-campaign-single-page-right-content-creator-list-show-less-toggle-btn',
    );

    if (showAllBtn) {
      showAllBtn.addEventListener('click', function (e) {
        e.preventDefault();
        const container = document.querySelector(
          '.growfund-campaign-single-page-right-content-creator-list-container',
        );
        if (!container) return;
        container.classList.add('is-expanded');
      });
    }

    if (showLessBtn) {
      showLessBtn.addEventListener('click', function (e) {
        e.preventDefault();
        const container = document.querySelector(
          '.growfund-campaign-single-page-right-content-creator-list-container',
        );
        if (!container) return;
        container.classList.remove('is-expanded');
      });
    }

    // Donation layout: the sections are all on the page, so load what the tabs used to load on click.
    document.querySelectorAll('[data-growfund-section]').forEach(function (section) {
      document.dispatchEvent(
        new CustomEvent('growfund:tab-trigger', {
          detail: { key: section.dataset.growfundSection },
        }),
      );
    });

    const give = document.querySelector('.growfund-donation-give');

    if (give) {
      const other = give.querySelector('.growfund-donation-other');
      const impact = give.querySelector('.growfund-donation-impact');
      const submit = give.querySelector('.growfund-donation-submit');

      // Says what is about to be given, and what it does, as soon as an amount is picked.
      const update = function () {
        const picked = give.querySelector('input[name="amount"]:checked');
        const typed = other && other.value > 0 ? submit.dataset.currency.replace('%s', other.value) : '';
        const label = typed || (picked ? picked.dataset.label : '');

        submit.textContent = label ? submit.dataset.give.replace('%s', label) : submit.dataset.label;
        impact.textContent = !typed && picked ? picked.dataset.description : '';
        impact.hidden = !impact.textContent;
        point();
      };

      // The pointer on the note sits under the amount it describes.
      const point = function () {
        const picked = give.querySelector('input[name="amount"]:checked');
        if (!picked || impact.hidden) return;

        const chip = picked.parentElement.getBoundingClientRect();
        const note = impact.getBoundingClientRect();
        impact.style.setProperty('--growfund-point', chip.left + chip.width / 2 - note.left + 'px');
      };
      window.addEventListener('resize', point);
      window.addEventListener('load', point);

      // The box waits behind a button. Without scripts it is simply there.
      const toggle = give.querySelector('.growfund-donation-other-toggle');

      if (toggle && other) {
        const reveal = function (open) {
          toggle.hidden = false;
          toggle.classList.toggle('is-active', open);
          toggle.setAttribute('aria-expanded', open);
          other.hidden = !open;
        };

        reveal(false);
        toggle.addEventListener('click', function () {
          reveal(true);
          give.querySelectorAll('input[name="amount"]').forEach((radio) => (radio.checked = false));
          update();
          other.focus();
        });
        give.addEventListener('change', (e) => e.target.name === 'amount' && reveal(false));
        window.addEventListener('pageshow', () => other.value && reveal(true));
      }

      give.addEventListener('input', function (e) {
        if (e.target === other && other.value) {
          give.querySelectorAll('input[name="amount"]').forEach((radio) => (radio.checked = false));
        } else if (e.target.name === 'amount' && other) {
          other.value = '';
        }
        update();
      });
      window.addEventListener('pageshow', update);
      update();
    }

    // Reward mode: the rewards sit under the pledge card on wide screens, and after the story otherwise.
    const side = document.querySelector('.growfund-reward-side');
    const rewards = side && document.querySelector('.growfund-reward-layout #rewards');

    if (rewards) {
      const home = document.createComment('rewards');
      rewards.before(home);

      const wide = window.matchMedia('(min-width: 901px)');
      const place = function () {
        if (wide.matches) {
          side.appendChild(rewards);
        } else {
          home.after(rewards);
        }
        // The page had already scrolled to the address by the time this moved.
        if (window.location.hash === '#rewards') rewards.scrollIntoView();
      };
      wide.addEventListener('change', place);
      place();
    }

    document.querySelector('.growfund-rewards-more')?.addEventListener('click', function () {
      this.closest('.growfund-donation-section').classList.add('is-showing-all');
      this.remove();
    });

    // Reward mode: a way to pledge stays on screen once the card has gone.
    const bar = document.querySelector('.growfund-pledge-bar');
    const card = document.querySelector('.growfund-reward-side .growfund-campaign-single-page-right-content-wrapper');

    if (bar && card) {
      const narrow = window.matchMedia('(max-width: 900px)');
      const links = bar.querySelectorAll('[data-growfund-bar-link]');
      let waiting = false;

      const follow = function () {
        waiting = false;
        const rect = card.getBoundingClientRect();
        // At the bottom of a phone it also helps before the card is reached, which is far down.
        const gone = rect.bottom < 0 || (narrow.matches && rect.top > window.innerHeight);
        bar.hidden = !gone;

        // The link of the section being read gets the underline: the last one whose top has passed the bar.
        let current = null;
        links.forEach(function (link) {
          const section = document.getElementById(link.dataset.growfundBarLink);
          if (section && section.getBoundingClientRect().top <= window.innerHeight * 0.35) {
            current = link;
          }
        });
        links.forEach(function (link) {
          const on = link === current;
          link.classList.toggle('is-active', on);
          on ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current');
        });
      };
      const later = function () {
        if (!waiting) {
          waiting = true;
          window.requestAnimationFrame(follow);
        }
      };
      window.addEventListener('scroll', later, { passive: true });
      window.addEventListener('resize', later);
      follow();
    }

    // "Back this campaign": the button says what the choice costs, and the form sends only that choice.
    const choose = document.querySelector('.growfund-pledge-choose');

    if (choose) {
      const reward = choose.querySelector('input[type="hidden"][name="reward_id"]');
      const price = choose.querySelector('input[type="hidden"][name="amount"]');
      const own = choose.querySelector('.growfund-pledge-option-amount');
      const submit = choose.querySelector('.growfund-pledge-choose-foot button');

      const update = function () {
        const picked = choose.querySelector('input[name="growfund_choice"]:checked');
        const free = !!picked && !picked.value;

        reward.disabled = price.disabled = !picked || free;
        reward.value = picked?.value || '';
        price.value = picked?.dataset.amount || '';
        if (own) {
          own.disabled = !free;
          own.required = free;
        }

        const label = free
          ? own.value > 0 && submit.dataset.currency.replace('%s', own.value)
          : picked?.dataset.label;
        submit.textContent = label ? submit.dataset.pledge.replace('%s', label) : submit.dataset.label;
      };

      choose.addEventListener('change', function (e) {
        update();
        if (e.target.name === 'growfund_choice' && !e.target.value) own.focus();
      });
      choose.addEventListener('input', update);
      window.addEventListener('pageshow', update);
      update();
    }

    // Donation layout: an update's replies open under it, so it is always clear whose they are.
    document.addEventListener('click', function (e) {
      const toggle = e.target.closest('.growfund-update-replies-toggle');
      const more = e.target.closest('.growfund-update-replies .growfund-comment-load-more');

      if (more) {
        growfundFetchComments(more.parentElement.querySelector('.growfund-comment-content-list'));
        return;
      }

      if (!toggle) return;

      const panel = toggle.closest('.growfund-update-tab-content-card').querySelector('.growfund-update-replies');
      const open = panel.hidden;
      panel.hidden = !open;
      toggle.setAttribute('aria-expanded', open);

      if (!open || panel.childElementCount) return;

      toggle.classList.add('is-loading');
      growfundAjaxClient
        .get('growfund_ajax_get_campaign_post_update_detail', { id: toggle.dataset.update })
        .then(function (response) {
          if (!response.success || !response.data?.html) return;

          const detail = new DOMParser().parseFromString(response.data.html, 'text/html');
          const parts = detail.querySelectorAll('.growfund-update-detail-login, .growfund-update-detail-comment');
          parts.forEach((part) => panel.appendChild(part));

          const container = panel.querySelector('.growfund-comment-container');
          if (!container) return;
          // Several updates can be open at once, so none of them may share an id.
          container.removeAttribute('id');

          const box = panel.querySelector('.growfund-comment-input-box');
          if (box) {
            box.querySelector('textarea').placeholder = toggle.closest('[data-reply-placeholder]').dataset.replyPlaceholder;
            box.querySelector('.growfund-comment-post-btn').textContent = toggle.closest('[data-reply-label]').dataset.replyLabel;
          }

          window.growfundInitializeCommentBoxes?.();
          growfundFetchComments(panel.querySelector('.growfund-comment-content-list'));
        })
        .finally(() => toggle.classList.remove('is-loading'));
    });

    // Threads work the familiar way: "Reply" under each message opens a box in that thread.
    const thread = document.querySelector('.growfund-donation-body');

    const dress = function (item) {
      if (item.dataset.dressed) return;
      item.dataset.dressed = '1';

      const details = item.querySelector(':scope > .growfund-comment-details');
      const text = details?.querySelector(':scope > .growfund-comment-text');
      const top = item.closest('.growfund-comment-item:not(.growfund-is-reply)');
      if (!text || !top) return;

      // A reply that opens with the name of someone in the thread shows it as a mention.
      const names = [...top.querySelectorAll('.growfund-comment-author')].map((el) => el.textContent.trim());
      const named = names.find((name) => name && text.textContent.startsWith(name + ' '));
      if (named && item !== top) {
        const mention = Object.assign(document.createElement('span'), { className: 'growfund-mention', textContent: named });
        text.replaceChildren(mention, text.textContent.slice(named.length));
      }

      // Only people who have a box can reply.
      if (item.closest('.growfund-comment-container')?.querySelector(':scope > .growfund-comment-input-box')) {
        text.after(Object.assign(document.createElement('button'), { type: 'button', className: 'growfund-meta-reply', textContent: thread.dataset.replyLabel }));
      }
    };

    if (thread) {
      const dressAll = () => thread.querySelectorAll('.growfund-comment-item').forEach(dress);
      dressAll();
      new MutationObserver(dressAll).observe(thread, { childList: true, subtree: true });
    }

    const closeThreadBoxes = function () {
      thread?.querySelectorAll('.growfund-comment-reply-input-box').forEach((box) => box.classList.add('growfund-hidden'));
    };

    document.addEventListener('click', function (e) {
      const reply = e.target.closest('.growfund-meta-reply');
      if (!reply) return;

      const item = reply.closest('.growfund-comment-item');
      const top = item.closest('.growfund-comment-item:not(.growfund-is-reply)');
      const box = top.querySelector('.growfund-comment-reply-input-box');
      if (!box) return;

      const name = item.querySelector('.growfund-comment-author').textContent.trim();
      const textarea = box.querySelector('textarea');

      closeThreadBoxes();
      box.classList.remove('growfund-hidden');
      textarea.placeholder = thread.dataset.replyPlaceholderTo.replace('%s', name);
      // Answering an answer names the person, as both sit in the same thread.
      textarea.value = item === top ? '' : name + ' ';
      textarea.focus();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && e.target.closest?.('.growfund-comment-reply-input-box')) closeThreadBoxes();
    });

    // Enter sends and Shift+Enter starts a new line, as in any chat.
    document.addEventListener('keydown', function (e) {
      const textarea = e.target.closest?.('.growfund-donation-body .growfund-comment-input-box textarea');
      if (!textarea || e.key !== 'Enter' || e.shiftKey || e.isComposing) return;

      e.preventDefault();
      const box = textarea.closest('.growfund-comment-input-box');
      if (box.dataset.sending || !textarea.value.trim()) return;

      box.dataset.sending = '1';
      box.querySelector('.growfund-comment-post-btn').click();
      setTimeout(() => delete box.dataset.sending, 1500);
    });

    document.querySelector('.growfund-updates-earlier')?.addEventListener('click', function () {
      this.closest('.growfund-donation-section').classList.add('is-showing-all');
      this.remove();
    });

    // The sticky card is its own layer, so a pop-up left inside it slides under the page.
    const donorModal = document.getElementById('growfund_donor_list_modal');
    const page = document.querySelector('.growfund-campaign-single-page');

    if (donorModal && page && donorModal.closest('.growfund-donation-card')) {
      page.appendChild(donorModal);
    }

    const shareModal = document.getElementById('growfund_share_modal');

    document.querySelectorAll('.growfund-donation-share').forEach(function (button) {
      button.addEventListener('click', function () {
        const { url, title } = button.dataset;

        // Phones have a good share sheet of their own; elsewhere ours is clearer.
        if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
          navigator.share({ title, url }).catch(function () {});
          return;
        }

        growfundOpenModal(shareModal);
        shareModal.querySelector('.growfund-share-sheet-link button').focus();
      });
    });

    const more = shareModal && shareModal.querySelector('.growfund-share-sheet-more');

    if (more && navigator.share) {
      more.hidden = false;
      more.querySelector('button').addEventListener('click', function () {
        const { url, title } = this.dataset;
        navigator.share({ title, url }).catch(function () {});
      });
    }

    const copy = shareModal && shareModal.querySelector('.growfund-share-sheet-link button');

    if (copy) {
      const field = shareModal.querySelector('.growfund-share-sheet-link input');
      const label = copy.textContent;

      copy.addEventListener('click', function () {
        const done = function () {
          copy.textContent = copy.dataset.copied;
          setTimeout(() => (copy.textContent = label), 2000);
        };
        // The clipboard API needs https, so select and copy where it is missing.
        const bySelection = function () {
          field.select();
          if (document.execCommand('copy')) done();
        };

        if (navigator.clipboard) {
          navigator.clipboard.writeText(field.value).then(done, bySelection);
        } else {
          bySelection();
        }
      });
    }
  });
})();
