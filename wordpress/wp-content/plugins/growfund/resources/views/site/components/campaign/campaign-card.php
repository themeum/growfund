<?php
/**
 * @var Growfund\Views\Components\Campaign\CampaignCard $campaign_card
 */

defined( 'ABSPATH' ) || exit;

use Growfund\Constants\Campaign\GoalType;
use Growfund\Supports\CampaignGoal;
use Growfund\Supports\Currency;
use Growfund\Supports\Date;
use Growfund\Supports\User;
use Growfund\Views\Components\Campaign\CampaignBookmarkButton;
use Growfund\Views\Components\UI\Avatar;

if (empty($campaign_card->campaign)) {
    return;
}   

$growfund_campaign_goal_percentage = CampaignGoal::goal_achieved_percentage($campaign_card->campaign);
$growfund_campaign_goal_info = CampaignGoal::get_goal_info_for_display($campaign_card->campaign);
$growfund_campaign_author_avatar = $campaign_card->campaign->author->image ?? null;


$growfund_campaign_image = $campaign_card->campaign->images[0]['url'] ?? null;
$growfund_campaign_url = growfund_campaign_url($campaign_card->campaign->slug ?? $campaign_card->campaign->id);

$growfund_time = '';

if (!empty($campaign_card->campaign->end_date)) {
    $growfund_time = trim(preg_replace('/\s+/', ' ', Date::human_readable_time_diff($campaign_card->campaign->end_date)));

    if (!Date::is_date_in_future_or_present($campaign_card->campaign->end_date)) {
        $growfund_time = __('Ended', 'growfund');
    }
}

// The growth ring fills as money comes in and turns solid once the goal is met.
$growfund_has_goal = !empty($campaign_card->campaign->has_goal);
$growfund_percent = (int) floor($growfund_campaign_goal_percentage);
$growfund_angle = 2 * M_PI * min(99.9, max(0, $growfund_campaign_goal_percentage)) / 100;
$growfund_arc = sprintf('M24 4 A20 20 0 %d 1 %.2F %.2F', $growfund_angle > M_PI ? 1 : 0, 24 + 20 * sin($growfund_angle), 24 - 20 * cos($growfund_angle));

$growfund_amount = $growfund_campaign_goal_info;
$growfund_amount_note = '';

if ($growfund_has_goal && GoalType::RAISED_AMOUNT === $campaign_card->campaign->goal_type) {
    // Whole amounts read better without their empty cents.
    $growfund_short = function ($amount) {
        return preg_replace('/[.,]00(?!\d)/', '', Currency::format($amount ?? 0));
    };
    $growfund_amount = $growfund_short($campaign_card->campaign->fund_raised);
    /* translators: %s: goal amount, shown after the amount raised, as in "$90 of $100" */
    $growfund_amount_note = sprintf(__('of %s', 'growfund'), $growfund_short($campaign_card->campaign->goal_amount));
}

?>

<div class="growfund-campaign-card-wrapper">
    <div class="growfund-campaign-card">
        <div class="growfund-campaign-card-media">
            <a href="<?php echo esc_url($growfund_campaign_url); ?>" class="growfund-campaign-card-link">
                <div class="growfund-campaign-card-image">
                    <?php if (!empty($growfund_campaign_image)) { ?>
                        <img 
                            src="<?php echo esc_url($campaign_card->campaign->images[0]['url']); ?>" 
                            alt="<?php echo esc_attr($campaign_card->campaign->title); ?>" 
                            class="growfund-campaign-thumbnail" 
                        />
                    <?php } else { ?>
                        <div class="growfund-campaign-card-image-placeholder">
                            <span><?php echo esc_html(ucfirst(substr($campaign_card->campaign->title, 0, 1))); ?></span>
                        </div>
                    <?php } ?>
                </div>
            </a>

            <?php if ($growfund_has_goal) : ?>
                <div 
                    class="growfund-campaign-card-ring<?php echo $growfund_percent >= 100 ? ' is-funded' : ''; ?>"
                    role="img"
                    aria-label="<?php /* translators: %s: share of the goal raised */ echo esc_attr(sprintf(__('%s%% funded', 'growfund'), number_format_i18n($growfund_percent))); ?>"
                >
                    <svg viewBox="0 0 48 48" width="56" height="56" fill="none" aria-hidden="true">
                        <circle class="growfund-campaign-card-ring-track" cx="24" cy="24" r="20" stroke-width="4"></circle>
                        <?php if ($growfund_campaign_goal_percentage > 0 && $growfund_percent < 100) : ?>
                            <path class="growfund-campaign-card-ring-fill" d="<?php echo esc_attr($growfund_arc); ?>" stroke-width="4" stroke-linecap="round"></path>
                        <?php endif; ?>
                    </svg>
                    <span><?php echo esc_html(number_format_i18n($growfund_percent)); ?><small>%</small></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="growfund-campaign-card-content">
            <div class="growfund-campaign-card-creator-info">
                <?php 
                    $growfund_avatar = new Avatar();

                    $growfund_avatar->avatar_name = $campaign_card->campaign->author->display_name ?? ''; 
                    $growfund_avatar->use_acronym = true; 
                    $growfund_avatar->src = $growfund_campaign_author_avatar['url'] ?? '';
                    $growfund_avatar->classname = 'growfund-campaign-card-creator-avatar';

                    growfund_render($growfund_avatar);
                ?>
                <span class="growfund-campaign-card-creator-name"><?php echo esc_html($campaign_card->campaign->author->display_name ?? ''); ?></span>
            </div>

            <div class="growfund-campaign-card-heading">
                <a href="<?php echo esc_url($growfund_campaign_url); ?>" class="growfund-campaign-card-link">
                    <h3 class="growfund-campaign-card-title"><?php echo esc_html($campaign_card->campaign->title); ?></h3>
                </a>
                <?php 
                if (!growfund_user()->is_admin()) {
                    $growfund_bookmark_button = new CampaignBookmarkButton();
                    $growfund_bookmark_button->campaign = $campaign_card->campaign;
                    $growfund_bookmark_button->classname = 'growfund-campaign-card-bookmark-button';
                    $growfund_bookmark_button->has_label = false;

                    growfund_render($growfund_bookmark_button);
                }
                ?>
            </div>

            <div class="growfund-campaign-card-footer">
                <div class="growfund-campaign-card-raised">
                    <span class="growfund-campaign-card-fund-amount"><?php echo esc_html($growfund_amount); ?></span>
                    <?php if ($growfund_amount_note) : ?>
                        <span class="growfund-campaign-card-fund-note"><?php echo esc_html($growfund_amount_note); ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($growfund_time) : ?>
                    <span class="growfund-campaign-card-time-left"><?php echo esc_html($growfund_time); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
