<?php
/**
 * The card for a reward campaign: how it stands, who backs it, and how far along it is.
 *
 * Included by campaign-card.php, which has worked out the values used here.
 *
 * @var Growfund\Views\Components\Campaign\CampaignCard $campaign_card
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Status\CampaignStatus;
use Growfund\Views\Components\Campaign\CampaignBookmarkButton;

$growfund_donation_mode = growfund_app()->is_donation_mode();
$growfund_backers = (int) ($campaign_card->campaign->number_of_contributors ?? 0);
$growfund_funded  = $growfund_has_goal && $growfund_percent >= 100;
$growfund_ended   = !empty($campaign_card->campaign->is_ended) || CampaignStatus::COMPLETED === $campaign_card->campaign->status || CampaignStatus::FUNDED === $campaign_card->campaign->status;

if (empty($campaign_card->campaign->is_launched)) {
    $growfund_state = __('Coming soon', 'growfund');
    $growfund_tone  = 'soon';
} elseif ($growfund_ended) {
    $growfund_state = $growfund_funded ? __('Funded', 'growfund') : __('Ended', 'growfund');
    $growfund_tone  = $growfund_funded ? 'funded' : 'ended';
} elseif ($growfund_funded) {
    $growfund_state = __('Funded', 'growfund');
    $growfund_tone  = 'funded';
} else {
    $growfund_state = $growfund_donation_mode ? __('Fundraising', 'growfund') : __('Funding', 'growfund');
    $growfund_tone  = 'live';
}
?>

<div class="growfund-campaign-card-wrapper">
    <div class="growfund-campaign-card is-reward">
        <div class="growfund-campaign-card-media">
            <a href="<?php echo esc_url($growfund_campaign_url); ?>" class="growfund-campaign-card-link" tabindex="-1" aria-hidden="true">
                <div class="growfund-campaign-card-image">
                    <?php if (!empty($growfund_campaign_image)) : ?>
                        <img src="<?php echo esc_url($growfund_campaign_image); ?>" alt="" class="growfund-campaign-thumbnail" loading="lazy" />
                    <?php else : ?>
                        <div class="growfund-campaign-card-image-placeholder">
                            <span><?php echo esc_html(ucfirst(substr($campaign_card->campaign->title, 0, 1))); ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </a>

            <?php if (!growfund_user()->is_admin()) : ?>
                <?php
                $growfund_bookmark_button = new CampaignBookmarkButton();
                $growfund_bookmark_button->campaign = $campaign_card->campaign;
                $growfund_bookmark_button->classname = 'growfund-campaign-card-bookmark-button growfund-reward-card-save';
                $growfund_bookmark_button->has_label = false;
                growfund_render($growfund_bookmark_button);
                ?>
            <?php endif; ?>

            <span class="growfund-reward-card-backers">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-4 0-8 2-8 5v2h16v-2c0-3-4-5-8-5Z"/></svg>
                <?php
                /* translators: %s: number of backers */
                echo esc_html($growfund_donation_mode
                    ? sprintf(_n('%s donor', '%s donors', $growfund_backers, 'growfund'), number_format_i18n($growfund_backers))
                    : sprintf(_n('%s backer', '%s backers', $growfund_backers, 'growfund'), number_format_i18n($growfund_backers)));
                ?>
            </span>
        </div>

        <div class="growfund-campaign-card-content">
            <p class="growfund-reward-card-state is-<?php echo esc_attr($growfund_tone); ?>">
                <strong><?php echo esc_html($growfund_state); ?></strong>
                <?php if ($growfund_time && 'live' === $growfund_tone) : ?>
                    <span><?php echo esc_html($growfund_time); ?></span>
                <?php endif; ?>
            </p>

            <a href="<?php echo esc_url($growfund_campaign_url); ?>" class="growfund-campaign-card-link">
                <h3 class="growfund-campaign-card-title"><?php echo esc_html($campaign_card->campaign->title); ?></h3>
            </a>

            <p class="growfund-reward-card-by">
                <?php
                /* translators: %s: creator name */
                echo esc_html(sprintf(__('by %s', 'growfund'), $campaign_card->campaign->author->display_name ?? ''));
                ?>
            </p>

            <div class="growfund-campaign-card-footer">
                <div class="growfund-campaign-card-raised">
                    <span class="growfund-campaign-card-fund-amount"><?php echo esc_html($growfund_amount); ?></span>
                    <span class="growfund-campaign-card-fund-note">
                        <?php echo esc_html($growfund_amount_note ? __('raised', 'growfund') . ' ' . $growfund_amount_note : __('raised', 'growfund')); ?>
                    </span>
                </div>
                <svg class="growfund-reward-card-arrow" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </div>
        </div>

        <?php if ($growfund_has_goal) : ?>
            <div class="growfund-reward-card-bar" role="img" aria-label="<?php /* translators: %s: share of the goal raised */ echo esc_attr(sprintf(__('%s%% funded', 'growfund'), number_format_i18n($growfund_percent))); ?>">
                <span style="width: <?php echo esc_attr(min(100, max(0, $growfund_campaign_goal_percentage))); ?>%;"></span>
            </div>
        <?php endif; ?>

        <a href="<?php echo esc_url($growfund_campaign_url); ?>" class="growfund-reward-card-cover" aria-label="<?php echo esc_attr($campaign_card->campaign->title); ?>"></a>
    </div>
</div>
